<?php

namespace App\Http\Controllers;

use App\Models\PesticideRequest;
use App\Support\AuditLogger;
use App\Support\Authorization\AuthorizationService;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class VerificationController extends Controller
{
    private function authorizeVerification(Request $request, string $permission): void
    {
        $user = $request->user();
        $auth = app(AuthorizationService::class);
        if (! $auth->can($user, $permission)) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }
    }

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'from', 'to']);

        $user = $request->user();
        $auth = app(AuthorizationService::class);
        $canViewAll = $auth->can($user, 'verification.workflow.view') && $user->isAdmin();
        $canViewScope = $auth->can($user, 'requests.pesticide_request.view_scope');

        $requests = PesticideRequest::query()
            ->with('user', 'commodity', 'optTarget', 'details')
            ->withCount('details')
            ->visibleTo($user, $canViewAll, $canViewScope)
            ->whereNotIn('status', [PesticideRequest::STATUS_DRAFT])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhere('farmer_group', 'like', "%{$search}%")
                        ->orWhere('kabupaten', 'like', "%{$search}%")
                        ->orWhere('kecamatan', 'like', "%{$search}%")
                        ->orWhere('desa', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('date', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('date', '<=', $date))
            ->latest('submitted_at')->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('bridage/verification/index', [
            'requests' => $requests,
            'filters' => $filters,
            'statuses' => PesticideRequest::STATUSES,
            'stats' => [
                'pending' => PesticideRequest::whereIn('status', [PesticideRequest::STATUS_SUBMITTED, PesticideRequest::STATUS_VERIFYING])->count(),
                'approved' => PesticideRequest::whereIn('status', [
                    PesticideRequest::STATUS_APPROVED,
                    PesticideRequest::STATUS_PREPARING,
                ])->count(),
                'rejected' => PesticideRequest::where('status', PesticideRequest::STATUS_REJECTED)->count(),
                'revision' => PesticideRequest::where('status', PesticideRequest::STATUS_REVISION)->count(),
            ],
        ]);
    }

    public function show(PesticideRequest $pesticideRequest): Response
    {
        $this->authorize('view', $pesticideRequest);
        $pesticideRequest->load([
            'user', 'approver', 'commodity', 'optTarget',
            'details' => fn ($query) => $query
                ->withSum('distributionDetails as quantity_distributed', 'quantity')
                ->with('pesticide.category'),
            'distribution.details',
        ]);

        return Inertia::render('bridage/verification/show', [
            'request' => $pesticideRequest,
            'stocks' => $pesticideRequest->details->mapWithKeys(function ($detail) {
                return [$detail->id => $detail->pesticide?->availableStock() ?? 0];
            }),
        ]);
    }

    public function beginVerification(Request $request, PesticideRequest $pesticideRequest)
    {
        $this->authorizeVerification($request, 'verification.workflow.begin');

        if ($pesticideRequest->status !== PesticideRequest::STATUS_SUBMITTED) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Permohonan tidak lagi menunggu verifikasi.']);

            return back();
        }

        DB::transaction(function () use ($pesticideRequest) {
            $locked = PesticideRequest::query()->lockForUpdate()->findOrFail($pesticideRequest->id);
            if ($locked->status !== PesticideRequest::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'request' => 'Hanya permohonan yang diajukan dapat mulai diverifikasi.',
                ]);
            }

            $locked->update(['status' => PesticideRequest::STATUS_VERIFYING]);
        });

        AuditLogger::log('request.verification_started', 'Memulai verifikasi permohonan '.$pesticideRequest->number, $pesticideRequest);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Verifikasi permohonan dimulai.']);

        return back();
    }

    public function approve(Request $request, PesticideRequest $pesticideRequest)
    {
        $this->authorizeVerification($request, 'verification.workflow.approve');

        if ($pesticideRequest->status !== PesticideRequest::STATUS_VERIFYING) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Status permohonan tidak dapat disetujui saat ini.']);

            return back();
        }

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'distinct', 'exists:pesticide_request_details,id'],
            'items.*.quantity_approved' => ['required', 'numeric', 'min:0'],
            'items.*.approval_reason' => ['nullable', 'string', 'max:1000'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $approvedTotal = collect($data['items'])->sum(fn ($item) => (float) $item['quantity_approved']);

        if ($approvedTotal <= 0) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Jumlah yang disetujui harus lebih dari nol untuk minimal satu item.']);

            return back();
        }

        DB::transaction(function () use ($pesticideRequest, $data, $request) {
            $locked = PesticideRequest::query()
                ->with('details.pesticide')
                ->lockForUpdate()
                ->findOrFail($pesticideRequest->id);
            if ($locked->status !== PesticideRequest::STATUS_VERIFYING) {
                throw ValidationException::withMessages([
                    'request' => 'Permohonan tidak lagi berada pada tahap verifikasi.',
                ]);
            }

            $details = $locked->details->keyBy('id');
            if ($details->count() !== count($data['items'])) {
                throw ValidationException::withMessages([
                    'items' => 'Rincian persetujuan harus mencakup setiap kebutuhan dalam permohonan ini.',
                ]);
            }

            foreach ($data['items'] as $index => $item) {
                $detail = $details->get((int) $item['id']);
                $quantity = (float) $item['quantity_approved'];
                if (! $detail || $quantity > (float) $detail->quantity_requested) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity_approved" => 'Jumlah yang disetujui tidak boleh melebihi jumlah yang dimohonkan.',
                    ]);
                }

                $available = (float) ($detail->pesticide?->availableStock() ?? 0);
                if ($quantity > $available) {
                    $name = $detail->pesticide?->trade_name ?? 'Pestisida';
                    $unit = $detail->pesticide?->unit ? ' '.$detail->pesticide->unit : '';

                    throw ValidationException::withMessages([
                        "items.{$index}.quantity_approved" => "Jumlah stok tidak cukup untuk {$name}. Stok tersedia ".number_format($available, 2, ',', '.')."{$unit}, disetujui ".number_format($quantity, 2, ',', '.')."{$unit}.",
                    ]);
                }

                $approvalReason = trim((string) ($item['approval_reason'] ?? ''));
                if (
                    round($quantity, 2) !== round((float) $detail->quantity_requested, 2)
                    && $approvalReason === ''
                ) {
                    throw ValidationException::withMessages([
                        "items.{$index}.approval_reason" => 'Alasan wajib diisi jika jumlah disetujui berbeda dari jumlah yang dimohon.',
                    ]);
                }

                $detail->update([
                    'quantity_approved' => $quantity,
                    'approval_reason' => $approvalReason !== '' ? $approvalReason : null,
                ]);
            }

            $locked->update([
                'status' => PesticideRequest::STATUS_APPROVED,
                'approved_at' => now(),
                'approved_by' => $request->user()->id,
                'admin_notes' => $data['admin_notes'] ?? null,
            ]);

            Notify::send(
                $locked->user_id,
                'Permohonan disetujui',
                'Permohonan '.$locked->number.' telah disetujui. Brigade akan menyiapkan barang sebelum penyerahan.',
                'success',
                '/permohonan/'.$locked->id,
            );
        });

        $pesticideRequest->load('details');
        AuditLogger::log(
            'request.approved',
            'Menyetujui permohonan '.$pesticideRequest->number,
            $pesticideRequest,
            [],
            ['items' => $pesticideRequest->details->map(fn ($detail) => [
                'pesticide_request_detail_id' => $detail->id,
                'quantity_requested' => (float) $detail->quantity_requested,
                'quantity_approved' => (float) $detail->quantity_approved,
                'approval_reason' => $detail->approval_reason,
            ])->all()],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permohonan disetujui. Stok belum berkurang hingga pengeluaran diproses.']);

        return to_route('verification.show', $pesticideRequest);
    }

    public function prepare(Request $request, PesticideRequest $pesticideRequest)
    {
        $this->authorizeVerification($request, 'verification.workflow.prepare');

        if ($pesticideRequest->status !== PesticideRequest::STATUS_APPROVED) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Hanya permohonan yang disetujui dapat disiapkan.']);

            return back();
        }

        $pesticideRequest->load('details.pesticide');
        foreach ($pesticideRequest->details->groupBy('pesticide_id') as $details) {
            $detail = $details->first();
            $quantity = (float) $details->sum('quantity_approved');
            if ($quantity > 0 && $detail->pesticide->availableStock() < $quantity) {
                throw ValidationException::withMessages([
                    'stock' => 'Stok '.$detail->pesticide->trade_name.' tidak mencukupi untuk penyiapan barang.',
                ]);
            }
        }

        DB::transaction(function () use ($pesticideRequest) {
            $locked = PesticideRequest::query()->lockForUpdate()->findOrFail($pesticideRequest->id);
            if ($locked->status !== PesticideRequest::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'request' => 'Permohonan tidak lagi berada pada tahap persetujuan.',
                ]);
            }

            $locked->update(['status' => PesticideRequest::STATUS_PREPARING]);
            Notify::send(
                $locked->user_id,
                'Penyiapan bantuan dimulai',
                'Barang untuk permohonan '.$locked->number.' sedang disiapkan sebelum penyerahan.',
                'info',
                '/permohonan/'.$locked->id,
            );
        });

        AuditLogger::log('request.preparation_started', 'Memulai penyiapan barang untuk permohonan '.$pesticideRequest->number, $pesticideRequest);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permohonan masuk tahap penyiapan barang. Stok belum berkurang.']);

        return back();
    }

    public function reject(Request $request, PesticideRequest $pesticideRequest)
    {
        $this->authorizeVerification($request, 'verification.workflow.reject');

        if ($pesticideRequest->status !== PesticideRequest::STATUS_VERIFYING) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Hanya permohonan dalam verifikasi yang dapat ditolak.']);

            return back();
        }

        $data = $request->validate([
            'admin_notes' => ['required', 'string', 'max:2000'],
        ]);

        $pesticideRequest->update([
            'status' => PesticideRequest::STATUS_REJECTED,
            'rejected_at' => now(),
            'admin_notes' => $data['admin_notes'],
        ]);

        Notify::send(
            $pesticideRequest->user_id,
            'Permohonan ditolak',
            'Permohonan '.$pesticideRequest->number.' ditolak. Alasan: '.$data['admin_notes'],
            'error',
            '/permohonan/'.$pesticideRequest->id,
        );

        AuditLogger::log('request.rejected', 'Menolak permohonan '.$pesticideRequest->number, $pesticideRequest);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permohonan telah ditolak dan alasan dikirim ke petugas.']);

        return to_route('verification.show', $pesticideRequest);
    }

    public function revision(Request $request, PesticideRequest $pesticideRequest)
    {
        $this->authorizeVerification($request, 'verification.workflow.revision');

        if ($pesticideRequest->status !== PesticideRequest::STATUS_VERIFYING) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Hanya permohonan dalam verifikasi yang dapat dikembalikan untuk perbaikan.']);

            return back();
        }

        $data = $request->validate([
            'admin_notes' => ['required', 'string', 'max:2000'],
        ]);

        $pesticideRequest->update([
            'status' => PesticideRequest::STATUS_REVISION,
            'admin_notes' => $data['admin_notes'],
        ]);

        Notify::send(
            $pesticideRequest->user_id,
            'Permohonan perlu perbaikan',
            'Permohonan '.$pesticideRequest->number.' dikembalikan untuk perbaikan. Catatan: '.$data['admin_notes'],
            'warning',
            '/permohonan/'.$pesticideRequest->id.'/edit',
        );

        AuditLogger::log('request.revision', 'Mengembalikan permohonan '.$pesticideRequest->number.' untuk perbaikan', $pesticideRequest);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permohonan dikembalikan ke petugas untuk perbaikan.']);

        return to_route('verification.show', $pesticideRequest);
    }
}
