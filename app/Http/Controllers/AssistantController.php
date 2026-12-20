<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Services\BrigadeAssistant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssistantController extends Controller
{
    public function index(Request $request, BrigadeAssistant $assistant): Response
    {
        $user = $request->user();

        $conversations = AiConversation::where('user_id', $user->id)
            ->withCount('messages')
            ->latest('updated_at')
            ->get(['id', 'title', 'updated_at']);

        $active = null;

        if ($request->filled('conversation')) {
            $active = AiConversation::where('user_id', $user->id)
                ->with('messages')
                ->find($request->integer('conversation'));
        }

        $active ??= $conversations->isNotEmpty()
            ? AiConversation::with('messages')->find($conversations->first()->id)
            : null;

        return Inertia::render('assistant/index', [
            'conversations' => $conversations,
            'activeConversation' => $active,
            'suggestions' => [
                'Berapa total stok pestisida saat ini?',
                'Pestisida apa yang stoknya habis?',
                'Batch apa yang hampir kedaluwarsa?',
                'Berapa permohonan yang belum diproses?',
                'Berapa total pengadaan tahun ini?',
                'Berapa BAST yang belum diverifikasi?',
                'Buat narasi laporan bulanan',
                'Jelaskan prinsip PHT dan rotasi bahan aktif',
            ],
            'stats' => $assistant->stats(),
            'aiEnabled' => (bool) config('services.openai.key'),
        ]);
    }

    public function store(Request $request, BrigadeAssistant $assistant)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();

        $conversation = null;

        if (! empty($data['conversation_id'])) {
            $conversation = AiConversation::where('user_id', $user->id)->find($data['conversation_id']);
        }

        if (! $conversation) {
            $conversation = AiConversation::create([
                'user_id' => $user->id,
                'title' => mb_substr($data['message'], 0, 60),
            ]);
        }

        $conversation->messages()->create(['role' => 'user', 'content' => $data['message']]);

        $result = $assistant->answer($data['message']);

        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $result['answer'],
        ]);

        $conversation->touch();

        return to_route('assistant.index', ['conversation' => $conversation->id]);
    }

    public function destroy(Request $request, AiConversation $conversation)
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);
        $conversation->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Percakapan berhasil dihapus.']);

        return to_route('assistant.index');
    }
}
