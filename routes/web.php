<?php

use App\Http\Controllers\ActiveIngredientController;
use App\Http\Controllers\ActivityDocumentationController;
use App\Http\Controllers\AssistanceController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\BastController;
use App\Http\Controllers\BrigadeAssetController;
use App\Http\Controllers\BrigadeReportController;
use App\Http\Controllers\CommodityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistributionController;
use App\Http\Controllers\DpiReportController;
use App\Http\Controllers\IsoAuditWorkflowController;
use App\Http\Controllers\IsoDocumentController;
use App\Http\Controllers\IsoDocumentHubController;
use App\Http\Controllers\IsoEquipmentAssessmentController;
use App\Http\Controllers\IsoEquipmentController;
use App\Http\Controllers\IsoExternalDocumentController;
use App\Http\Controllers\IsoInternalAuditController;
use App\Http\Controllers\IsoNonconformityController;
use App\Http\Controllers\IsoPersonnelController;
use App\Http\Controllers\IsoQualityControlController;
use App\Http\Controllers\IsoRecordArchiveController;
use App\Http\Controllers\IsoSampleController;
use App\Http\Controllers\IsoTestCatalogController;
use App\Http\Controllers\IsoTestParameterController;
use App\Http\Controllers\IsoTestRecordController;
use App\Http\Controllers\IsoTestRequestController;
use App\Http\Controllers\MasterData\ApiController as MasterDataApiController;
use App\Http\Controllers\MasterData\DashboardController as MasterDataDashboardController;
use App\Http\Controllers\MasterData\ResourcePageController as MasterDataResourcePageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OptAreaRecordingController;
use App\Http\Controllers\OptReportController;
use App\Http\Controllers\OptTargetController;
use App\Http\Controllers\PeriodReportingController;
use App\Http\Controllers\PesticideCategoryController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\PesticideController;
use App\Http\Controllers\PesticideRequestController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\ReferenceController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportVerificationController;
use App\Http\Controllers\RequestPrintController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockRequestController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use App\Support\MasterData\MasterResource;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    // Private uploads are never exposed through a public /storage alias.
    Route::get('private-file', [PrivateFileController::class, 'show'])
        ->middleware('signed')
        ->name('private.file');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('dashboard/brigade', [DashboardController::class, 'brigade'])
        ->middleware('module:brigade')
        ->name('dashboard.brigade');
    Route::inertia('layanan-brigade', '1bridage/brigade-services/index')
        ->middleware('module:brigade,reporting')
        ->name('brigade-services.index');
    Route::get('laporan-periode', [PeriodReportingController::class, 'index'])
        ->middleware(['module:reporting', 'permission:reports.period.view'])
        ->name('period-reporting.index');
    Route::get('rekapitulasi-opt/tambah', [OptReportController::class, 'create'])
        ->middleware(['module:reporting', 'permission:reports.opt.create'])
        ->name('opt-report-recap.create');
    Route::get('rekapitulasi-opt/keadaan-sebelumnya', [OptReportController::class, 'previousState'])
        ->middleware(['module:reporting', 'permission:reports.opt.create,reports.opt.update'])
        ->name('opt-report-recap.previous-state');
    Route::post('rekapitulasi-opt', [OptReportController::class, 'store'])
        ->middleware(['module:reporting', 'permission:reports.opt.create'])
        ->name('opt-report-recap.store');
    Route::patch('rekapitulasi-opt/{report}/verifikasi', [ReportVerificationController::class, 'verifyOpt'])
        ->middleware(['module:reporting', 'permission:reports.opt.verify'])
        ->name('opt-report-recap.verify');
    Route::get('rekapitulasi-opt/ekspor', [OptReportController::class, 'export'])
        ->middleware(['module:reporting', 'permission:reports.opt.export'])
        ->name('opt-report-recap.export');
    Route::get('rekapitulasi-opt/templat-impor', [OptReportController::class, 'template'])
        ->middleware(['module:reporting', 'permission:reports.opt.create'])
        ->name('opt-report-recap.template');
    Route::post('rekapitulasi-opt/impor', [OptReportController::class, 'import'])
        ->middleware(['module:reporting', 'permission:reports.opt.create'])
        ->name('opt-report-recap.import');
    Route::get('rekapitulasi-opt', [OptReportController::class, 'index'])
        ->middleware(['module:reporting', 'permission:reports.opt.view_scope,reports.opt.view_all'])
        ->name('opt-report-recap.index');
    Route::get('pendataan-opt', [OptAreaRecordingController::class, 'index'])
        ->middleware(['module:reporting', 'permission:reports.area.view_scope,reports.area.view_all'])
        ->name('opt-area-recap.index');
    Route::get('pendataan-opt/tambah', [OptAreaRecordingController::class, 'create'])
        ->middleware(['module:reporting', 'permission:reports.area.create'])
        ->name('opt-area-recap.create');
    Route::post('pendataan-opt', [OptAreaRecordingController::class, 'store'])
        ->middleware(['module:reporting', 'permission:reports.area.create'])
        ->name('opt-area-recap.store');
    Route::post('pendataan-opt/cek-duplikat', [OptAreaRecordingController::class, 'duplicateCheck'])
        ->middleware(['module:reporting', 'permission:reports.area.create'])
        ->name('opt-area-recap.duplicate-check');
    Route::get('pendataan-opt/templat', [OptAreaRecordingController::class, 'template'])
        ->middleware(['module:reporting', 'permission:reports.area.create'])
        ->name('opt-area-recap.template');
    Route::post('pendataan-opt/pratinjau', [OptAreaRecordingController::class, 'preview'])
        ->middleware(['module:reporting', 'permission:reports.area.create'])
        ->name('opt-area-recap.preview');
    Route::post('pendataan-opt/impor', [OptAreaRecordingController::class, 'import'])
        ->middleware(['module:reporting', 'permission:reports.area.create'])
        ->name('opt-area-recap.import');
    Route::get('pendataan-opt/laporan-kesalahan', [OptAreaRecordingController::class, 'errorReport'])
        ->middleware(['module:reporting', 'permission:reports.area.create'])
        ->name('opt-area-recap.error-report');
    Route::post('pendataan-opt/batalkan', [OptAreaRecordingController::class, 'cancelImport'])
        ->middleware(['module:reporting', 'permission:reports.area.create'])
        ->name('opt-area-recap.cancel-import');
    Route::get('pendataan-opt/ekspor', [OptAreaRecordingController::class, 'export'])
        ->middleware(['module:reporting', 'permission:reports.area.export'])
        ->name('opt-area-recap.export');
    Route::get('pendataan-opt/rekapitulasi', [OptAreaRecordingController::class, 'recap'])
        ->middleware(['module:reporting', 'permission:reports.area.view_scope,reports.area.view_all'])
        ->name('opt-area-recap.recap');
    Route::get('pendataan-opt/{optAreaRecord}', [OptAreaRecordingController::class, 'show'])
        ->middleware(['module:reporting', 'permission:reports.area.view_scope,reports.area.view_all'])
        ->name('opt-area-recap.show');
    Route::get('pendataan-opt/{optAreaRecord}/edit', [OptAreaRecordingController::class, 'edit'])
        ->middleware(['module:reporting', 'permission:reports.area.update'])
        ->name('opt-area-recap.edit');
    Route::put('pendataan-opt/{optAreaRecord}', [OptAreaRecordingController::class, 'update'])
        ->middleware(['module:reporting', 'permission:reports.area.update'])
        ->name('opt-area-recap.update');
    Route::delete('pendataan-opt/{optAreaRecord}', [OptAreaRecordingController::class, 'destroy'])
        ->middleware(['module:reporting', 'permission:reports.area.update'])
        ->name('opt-area-recap.destroy');
    Route::get('rekapitulasi-dpi/keadaan-sebelumnya', [DpiReportController::class, 'previousState'])
        ->middleware(['module:reporting', 'permission:reports.dpi.create,reports.dpi.update'])
        ->name('dpi-report-recap.previous-state');
    Route::patch('rekapitulasi-dpi/{report}/verifikasi', [ReportVerificationController::class, 'verifyDpi'])
        ->middleware(['module:reporting', 'permission:reports.dpi.verify'])
        ->name('dpi-report-recap.verify');
    Route::post('rekapitulasi-dpi/{hazardType}', [DpiReportController::class, 'store'])
        ->middleware(['module:reporting', 'permission:reports.dpi.create'])
        ->whereIn('hazardType', ['banjir', 'kekeringan', 'kebakaran'])
        ->name('dpi-report-recap.store');
    Route::get('rekapitulasi-dpi/{hazardType}/tambah', [DpiReportController::class, 'create'])
        ->middleware(['module:reporting', 'permission:reports.dpi.create'])
        ->whereIn('hazardType', ['banjir', 'kekeringan', 'kebakaran'])
        ->name('dpi-report-recap.create');
    Route::get('rekapitulasi-dpi/{hazardType}/ekspor', [DpiReportController::class, 'export'])
        ->middleware(['module:reporting', 'permission:reports.dpi.export'])
        ->whereIn('hazardType', ['banjir', 'kekeringan', 'kebakaran'])
        ->name('dpi-report-recap.export');
    Route::get('rekapitulasi-dpi/{hazardType}/templat-impor', [DpiReportController::class, 'template'])
        ->middleware(['module:reporting', 'permission:reports.dpi.create'])
        ->whereIn('hazardType', ['banjir', 'kekeringan', 'kebakaran'])
        ->name('dpi-report-recap.template');
    Route::post('rekapitulasi-dpi/{hazardType}/impor', [DpiReportController::class, 'import'])
        ->middleware(['module:reporting', 'permission:reports.dpi.create'])
        ->whereIn('hazardType', ['banjir', 'kekeringan', 'kebakaran'])
        ->name('dpi-report-recap.import');
    Route::get('rekapitulasi-dpi/{hazardType}', [DpiReportController::class, 'index'])
        ->middleware(['module:reporting', 'permission:reports.dpi.view_scope,reports.dpi.view_all'])
        ->whereIn('hazardType', ['banjir', 'kekeringan', 'kebakaran'])
        ->name('dpi-report-recap.index');
    Route::get('rekapitulasi-dpi', fn () => to_route('dpi-report-recap.index', ['hazardType' => 'banjir']))
        ->middleware(['module:reporting', 'permission:reports.dpi.view_scope,reports.dpi.view_all'])
        ->name('dpi-report-recap.home');
    Route::inertia('pelaporan-dpi', 'dpi-reporting/index')
        ->middleware('module:reporting')
        ->name('dpi-reporting.index');
    Route::get('dokumentasi-kegiatan', [ActivityDocumentationController::class, 'index'])
        ->middleware('module:brigade,reporting')
        ->name('activity-documentation.index');
    Route::post('dokumentasi-kegiatan', [ActivityDocumentationController::class, 'store'])
        ->middleware('module:brigade,reporting')
        ->name('activity-documentation.store');
    Route::post('dokumentasi-kegiatan/{activityDocumentation}/pemantauan', [ActivityDocumentationController::class, 'storeMonitoring'])
        ->middleware('module:brigade,reporting')
        ->name('activity-documentation.monitorings.store');

    Route::get('rekap-brigade', [BrigadeReportController::class, 'index'])
        ->middleware('module:brigade')
        ->name('brigade.reports.index');
    Route::get('rekap-brigade/ekspor', [BrigadeReportController::class, 'export'])
        ->middleware('module:brigade')
        ->name('brigade.reports.export');
    Route::get('rekap-brigade/cetak', [BrigadeReportController::class, 'print'])
        ->middleware('module:brigade')
        ->name('brigade.reports.print');

    Route::middleware('module:brigade')->prefix('brigade')->name('brigade.')->group(function () {
        Route::get('inventaris-aset', [BrigadeAssetController::class, 'index'])->name('assets.index')->middleware('permission:assets.brigade.view_scope,assets.brigade.view_all');
        Route::post('inventaris-aset', [BrigadeAssetController::class, 'store'])->name('assets.store')->middleware('permission:assets.brigade.create');
        Route::get('inventaris-aset/{asset}', [BrigadeAssetController::class, 'show'])->name('assets.show')->middleware('permission:assets.brigade.view_scope,assets.brigade.view_all');
        Route::put('inventaris-aset/{asset}', [BrigadeAssetController::class, 'update'])->name('assets.update')->middleware('permission:assets.brigade.update');
        Route::post('inventaris-aset/{asset}/pinjam', [BrigadeAssetController::class, 'borrow'])->name('assets.borrow')->middleware('permission:assets.brigade.loan');
        Route::post('peminjaman-aset/{loan}/kembali', [BrigadeAssetController::class, 'returnLoan'])->name('assets.return')->middleware('permission:assets.brigade.return');
        Route::post('inventaris-aset/{asset}/kerusakan', [BrigadeAssetController::class, 'reportDamage'])->name('assets.damage')->middleware('permission:assets.brigade.maintenance');
        Route::post('inventaris-aset/{asset}/pemeliharaan', [BrigadeAssetController::class, 'startMaintenance'])->name('assets.maintenance.start')->middleware('permission:assets.brigade.maintenance');
        Route::post('pemeliharaan-aset/{event}/selesai', [BrigadeAssetController::class, 'completeMaintenance'])->name('assets.maintenance.complete')->middleware('permission:assets.brigade.maintenance');
    });

    Route::post('notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');

    Route::middleware('iso.position')->group(function () {
        Route::get('iso-17025/audit-internal', [IsoInternalAuditController::class, 'index'])
            ->name('iso-17025.internal-audits.index');
        Route::post('iso-17025/audit-internal/program', [IsoInternalAuditController::class, 'storeProgram'])
            ->name('iso-17025.internal-audits.programs.store');
        Route::post('iso-17025/audit-internal/jadwal', [IsoInternalAuditController::class, 'storeAudit'])
            ->name('iso-17025.internal-audits.store');
        Route::post('iso-17025/audit-internal/{isoInternalAudit}/mulai', [IsoInternalAuditController::class, 'start'])
            ->name('iso-17025.internal-audits.start');
        Route::post('iso-17025/audit-internal/{isoInternalAudit}/checklist', [IsoInternalAuditController::class, 'storeChecklistItem'])
            ->name('iso-17025.internal-audits.checklist.store');
        Route::patch('iso-17025/audit-internal/{isoInternalAudit}/checklist/{item}', [IsoInternalAuditController::class, 'updateChecklistItem'])
            ->name('iso-17025.internal-audits.checklist.update');
        Route::post('iso-17025/audit-internal/{isoInternalAudit}/temuan', [IsoInternalAuditController::class, 'storeFinding'])
            ->name('iso-17025.internal-audits.findings.store');
        Route::post('iso-17025/audit-internal/{isoInternalAudit}/laporan', [IsoInternalAuditController::class, 'complete'])
            ->name('iso-17025.internal-audits.complete');
        Route::get('iso-17025/audit-internal/{isoInternalAudit}/laporan-unduh', [IsoInternalAuditController::class, 'downloadReport'])
            ->name('iso-17025.internal-audits.report');
        Route::get('iso-17025/audit-internal/checklist/{item}/bukti', [IsoInternalAuditController::class, 'downloadChecklistEvidence'])
            ->name('iso-17025.internal-audits.checklist-evidence');
        Route::get('iso-17025/audit-internal/daftar-periksa', [IsoInternalAuditController::class, 'manageChecklist'])
            ->name('iso-17025.internal-audits.checklist.manage');
        Route::post('iso-17025/audit-internal/daftar-periksa/{isoInternalAudit}/butir', [IsoInternalAuditController::class, 'storeChecklistItem'])
            ->name('iso-17025.internal-audits.checklist.items.store');
        Route::patch('iso-17025/audit-internal/daftar-periksa/{isoInternalAudit}/butir/{item}', [IsoInternalAuditController::class, 'updateChecklistDefinition'])
            ->name('iso-17025.internal-audits.checklist.items.update');
        Route::delete('iso-17025/audit-internal/daftar-periksa/{isoInternalAudit}/butir/{item}', [IsoInternalAuditController::class, 'destroyChecklistItem'])
            ->name('iso-17025.internal-audits.checklist.items.destroy');
        Route::get('iso-17025/audit-internal/{isoInternalAudit}/surat-tugas', [IsoAuditWorkflowController::class, 'assignment'])
            ->name('iso-17025.internal-audits.assignment');
        Route::post('iso-17025/audit-internal/{isoInternalAudit}/surat-tugas', [IsoAuditWorkflowController::class, 'storeAssignment'])
            ->name('iso-17025.internal-audits.assignment.store');
        Route::get('iso-17025/audit-internal/{isoInternalAudit}/surat-tugas/cetak', [IsoAuditWorkflowController::class, 'printAssignment'])
            ->name('iso-17025.internal-audits.assignment.print');
        Route::get('iso-17025/audit-internal/{isoInternalAudit}/audit-plan', [IsoAuditWorkflowController::class, 'plan'])
            ->name('iso-17025.internal-audits.plan');
        Route::post('iso-17025/audit-internal/{isoInternalAudit}/audit-plan', [IsoAuditWorkflowController::class, 'storePlanItem'])
            ->name('iso-17025.internal-audits.plan.items.store');
        Route::patch('iso-17025/audit-internal/{isoInternalAudit}/audit-plan/{item}', [IsoAuditWorkflowController::class, 'updatePlanItem'])
            ->name('iso-17025.internal-audits.plan.items.update');
        Route::delete('iso-17025/audit-internal/{isoInternalAudit}/audit-plan/{item}', [IsoAuditWorkflowController::class, 'destroyPlanItem'])
            ->name('iso-17025.internal-audits.plan.items.destroy');
        Route::get('iso-17025/audit-internal/{isoInternalAudit}/audit-plan/cetak', [IsoAuditWorkflowController::class, 'printPlan'])
            ->name('iso-17025.internal-audits.plan.print');
        Route::get('iso-17025/audit-internal/{isoInternalAudit}/daftar-periksa/cetak', [IsoAuditWorkflowController::class, 'printChecklist'])
            ->name('iso-17025.internal-audits.checklist.print');
        Route::get('iso-17025/audit-internal/{isoInternalAudit}/laporan/cetak', [IsoAuditWorkflowController::class, 'printReport'])
            ->name('iso-17025.internal-audits.report.print');
        Route::get('iso-17025/audit-internal/{isoInternalAudit}', [IsoInternalAuditController::class, 'show'])
            ->name('iso-17025.internal-audits.show');

        Route::get('iso-17025/ketidaksesuaian', [IsoNonconformityController::class, 'index'])
            ->name('iso-17025.nonconformities.index');
        Route::post('iso-17025/ketidaksesuaian', [IsoNonconformityController::class, 'store'])
            ->name('iso-17025.nonconformities.store');
        Route::get('iso-17025/ketidaksesuaian/{isoNonconformity}/bukti', [IsoNonconformityController::class, 'downloadEvidence'])
            ->name('iso-17025.nonconformities.evidence');
        Route::get('iso-17025/ketidaksesuaian/{isoNonconformity}/bukti-koreksi', [IsoNonconformityController::class, 'downloadCorrectionEvidence'])
            ->name('iso-17025.nonconformities.correction-evidence');
        Route::get('iso-17025/ketidaksesuaian/{isoNonconformity}/bukti-tindakan', [IsoNonconformityController::class, 'downloadCorrectiveEvidence'])
            ->name('iso-17025.nonconformities.corrective-evidence');
        Route::get('iso-17025/ketidaksesuaian/{isoNonconformity}/cetak', [IsoNonconformityController::class, 'print'])
            ->name('iso-17025.nonconformities.print');
        Route::patch('iso-17025/ketidaksesuaian/{isoNonconformity}/penugasan', [IsoNonconformityController::class, 'updateAssignment'])
            ->name('iso-17025.nonconformities.assignment');
        Route::patch('iso-17025/ketidaksesuaian/{isoNonconformity}/tindakan', [IsoNonconformityController::class, 'updateActions'])
            ->name('iso-17025.nonconformities.actions');
        Route::post('iso-17025/ketidaksesuaian/{isoNonconformity}/ajukan-verifikasi', [IsoNonconformityController::class, 'submitForVerification'])
            ->name('iso-17025.nonconformities.submit');
        Route::post('iso-17025/ketidaksesuaian/{isoNonconformity}/verifikasi', [IsoNonconformityController::class, 'verify'])
            ->name('iso-17025.nonconformities.verify');
        Route::post('iso-17025/ketidaksesuaian/{isoNonconformity}/efektivitas', [IsoNonconformityController::class, 'evaluateEffectiveness'])
            ->name('iso-17025.nonconformities.effectiveness');
        Route::get('iso-17025/ketidaksesuaian/{isoNonconformity}', [IsoNonconformityController::class, 'show'])
            ->name('iso-17025.nonconformities.show');

        Route::get('iso-17025/metode-reagen', [IsoTestCatalogController::class, 'index'])
            ->name('iso-17025.test-catalog.index');
        Route::post('iso-17025/metode-reagen/metode', [IsoTestCatalogController::class, 'storeMethod'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-catalog.methods.store');
        Route::patch('iso-17025/metode-reagen/metode/{isoTestMethod}', [IsoTestCatalogController::class, 'updateMethod'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-catalog.methods.update');
        Route::post('iso-17025/metode-reagen/reagen', [IsoTestCatalogController::class, 'storeReagent'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-catalog.reagents.store');
        Route::patch('iso-17025/metode-reagen/reagen/{isoReagent}', [IsoTestCatalogController::class, 'updateReagent'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-catalog.reagents.update');

        Route::get('iso-17025/verifikasi-hasil-uji', [IsoTestRecordController::class, 'verificationQueue'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-records.verification');
        Route::get('iso-17025/rekaman-pengujian', [IsoTestRecordController::class, 'index'])
            ->name('iso-17025.test-records.index');
        Route::get('iso-17025/rekaman-pengujian/{isoTestRecord}', [IsoTestRecordController::class, 'show'])
            ->name('iso-17025.test-records.show');
        Route::post('iso-17025/rekaman-pengujian/{isoTestRecord}/arsip', [IsoRecordArchiveController::class, 'storeWorksheet'])
            ->middleware('iso.position:analis')
            ->name('iso-17025.test-records.archives.store');
        Route::patch('iso-17025/rekaman-pengujian/{isoTestRecord}', [IsoTestRecordController::class, 'update'])
            ->middleware('iso.position:analis')
            ->name('iso-17025.test-records.update');
        Route::post('iso-17025/rekaman-pengujian/{isoTestRecord}/verifikasi', [IsoTestRecordController::class, 'verify'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-records.verify');
        Route::post('iso-17025/rekaman-pengujian/{isoTestRecord}/persetujuan', [IsoTestRecordController::class, 'approve'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-records.approve');

        Route::get('iso-17025/pengendalian-mutu', [IsoQualityControlController::class, 'index'])
            ->name('iso-17025.quality-control.index');
        Route::post('iso-17025/pengendalian-mutu/rencana', [IsoQualityControlController::class, 'storePlan'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.quality-control.plans.store');
        Route::patch('iso-17025/pengendalian-mutu/rencana/{isoQualityControlPlan}', [IsoQualityControlController::class, 'updatePlan'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.quality-control.plans.update');
        Route::post('iso-17025/pengendalian-mutu/rekaman', [IsoQualityControlController::class, 'storeRecord'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.quality-control.records.store');
        Route::get('iso-17025/pengendalian-mutu/{isoQualityControlRecord}', [IsoQualityControlController::class, 'show'])
            ->name('iso-17025.quality-control.show');
        Route::patch('iso-17025/pengendalian-mutu/{isoQualityControlRecord}/evaluasi', [IsoQualityControlController::class, 'reevaluate'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.quality-control.records.reevaluate');

        Route::get('iso-17025/sampel', [IsoSampleController::class, 'index'])
            ->name('iso-17025.samples.index');
        Route::get('iso-17025/sampel/{isoSample}/edit', [IsoSampleController::class, 'edit'])
            ->middleware('iso.position:pelayanan_konsumen')
            ->name('iso-17025.samples.edit');
        Route::patch('iso-17025/sampel/{isoSample}', [IsoSampleController::class, 'update'])
            ->middleware('iso.position:pelayanan_konsumen')
            ->name('iso-17025.samples.update');
        Route::get('iso-17025/sampel/{isoSample}', [IsoSampleController::class, 'show'])
            ->name('iso-17025.samples.show');

        Route::get('iso-17025/parameter-pengujian', [IsoTestParameterController::class, 'index'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-parameters.index');
        Route::get('iso-17025/parameter-pengujian/tambah', [IsoTestParameterController::class, 'create'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-parameters.create');
        Route::get('iso-17025/parameter-pengujian/{isoTestParameter}/edit', [IsoTestParameterController::class, 'edit'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-parameters.edit');
        Route::post('iso-17025/parameter-pengujian', [IsoTestParameterController::class, 'store'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-parameters.store');
        Route::put('iso-17025/parameter-pengujian/{isoTestParameter}', [IsoTestParameterController::class, 'update'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-parameters.update');
        Route::delete('iso-17025/parameter-pengujian/{isoTestParameter}', [IsoTestParameterController::class, 'destroy'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-parameters.destroy');
        Route::get('iso-17025/parameter-pengujian/{isoTestParameter}/formulir-kerja', [IsoTestParameterController::class, 'workForm'])
            ->name('iso-17025.test-parameters.work-form');

        Route::get('iso-17025/kaji-ulang', [IsoTestRequestController::class, 'reviewQueue'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-requests.review-queue');
        Route::get('iso-17025/permohonan-pengujian', [IsoTestRequestController::class, 'index'])
            ->name('iso-17025.test-requests.index');
        Route::get('iso-17025/permohonan-pengujian/tambah', [IsoTestRequestController::class, 'create'])
            ->middleware('iso.position:pelayanan_konsumen')
            ->name('iso-17025.test-requests.create');
        Route::post('iso-17025/permohonan-pengujian', [IsoTestRequestController::class, 'store'])
            ->middleware('iso.position:pelayanan_konsumen')
            ->name('iso-17025.test-requests.store');
        Route::get('iso-17025/permohonan-pengujian/{isoTestRequest}/edit', [IsoTestRequestController::class, 'edit'])
            ->name('iso-17025.test-requests.edit');
        Route::put('iso-17025/permohonan-pengujian/{isoTestRequest}', [IsoTestRequestController::class, 'update'])
            ->name('iso-17025.test-requests.update');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/ajukan', [IsoTestRequestController::class, 'submit'])
            ->middleware('iso.position:pelayanan_konsumen')
            ->name('iso-17025.test-requests.submit');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/formulir-bertanda-tangan', [IsoTestRequestController::class, 'uploadSignedForm'])
            ->middleware('iso.position:pelayanan_konsumen')
            ->name('iso-17025.test-requests.signed-form.store');
        Route::get('iso-17025/permohonan-pengujian/{isoTestRequest}/formulir-bertanda-tangan/unduh', [IsoTestRequestController::class, 'downloadSignedForm'])
            ->name('iso-17025.test-requests.signed-form.download');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/kaji-ulang', [IsoTestRequestController::class, 'review'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-requests.review');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/penunjukan-analis', [IsoTestRequestController::class, 'assignParameters'])
            ->middleware('iso.position:koordinator_teknis')
            ->name('iso-17025.test-requests.parameters.assign');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/pengujian', [IsoTestRequestController::class, 'startTest'])
            ->middleware('iso.position:analis')
            ->name('iso-17025.test-requests.start-test');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/selesai-uji', [IsoTestRequestController::class, 'completeTest'])
            ->middleware('iso.position:analis')
            ->name('iso-17025.test-requests.complete-test');
        // P0.1: jalur singkat penerbitan LHU dinonaktifkan. Rute ini pernah
        // mengizinkan publish tanpa pengesahan Kepala Laboratorium. Rute/controller
        // lama sengaja dipertahankan sebagai catatan historis, tetapi tidak lagi
        // didaftarkan. Satu-satunya jalur aktif adalah prepare -> submit -> approve.
        // Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/lhu', [IsoTestRequestController::class, 'issueLhu'])
        //     ->middleware('iso.position:koordinator_administrasi')
        //     ->name('iso-17025.test-requests.issue-lhu');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/lhu/draft', [IsoTestRequestController::class, 'prepareLhu'])
            ->middleware('iso.position:koordinator_administrasi')
            ->name('iso-17025.test-requests.lhu.prepare');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/lhu/pengesahan-ajuan', [IsoTestRequestController::class, 'submitLhuForApproval'])
            ->middleware('iso.position:koordinator_administrasi')
            ->name('iso-17025.test-requests.lhu.submit-approval');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/lhu/pengesahan', [IsoTestRequestController::class, 'approveLhu'])
            ->middleware('iso.position:kepala_laboratorium')
            ->name('iso-17025.test-requests.lhu.approve');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/lhu/amandemen', [IsoTestRequestController::class, 'amendLhu'])
            ->middleware('iso.position:koordinator_administrasi')
            ->name('iso-17025.test-requests.lhu.amend');
        Route::get('iso-17025/permohonan-pengujian/{isoTestRequest}/lhu/amandemen/{isoLhuAmendment}/unduh', [IsoTestRequestController::class, 'downloadAmendment'])
            ->name('iso-17025.test-requests.lhu.amendment.download');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/serah-terima', [IsoTestRequestController::class, 'handover'])
            ->middleware('iso.position:pelayanan_konsumen')
            ->name('iso-17025.test-requests.handover');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/selesai', [IsoTestRequestController::class, 'complete'])
            ->middleware('iso.position:koordinator_administrasi')
            ->name('iso-17025.test-requests.complete');
        Route::get('iso-17025/cetak-lhu', [IsoTestRequestController::class, 'lhuPrintQueue'])
            ->middleware('iso.position:koordinator_administrasi')
            ->name('iso-17025.test-requests.lhu-print-queue');
        Route::get('iso-17025/arsip-pengujian', [IsoRecordArchiveController::class, 'index'])
            ->middleware('iso.position:koordinator_administrasi')
            ->name('iso-17025.record-archives.index');
        Route::get('iso-17025/arsip-pengujian/{isoRecordArchive}/unduh', [IsoRecordArchiveController::class, 'download'])
            ->middleware('iso.position:analis,koordinator_administrasi,koordinator_teknis')
            ->name('iso-17025.record-archives.download');
        Route::get('iso-17025/arsip-pengujian/{isoRecordArchive}/lihat', [IsoRecordArchiveController::class, 'preview'])
            ->middleware('iso.position:analis,koordinator_administrasi,koordinator_teknis')
            ->name('iso-17025.record-archives.preview');
        Route::post('iso-17025/permohonan-pengujian/{isoTestRequest}/dokumen/{recordType}/arsip', [IsoRecordArchiveController::class, 'storeDocument'])
            ->middleware('iso.position:koordinator_administrasi')
            ->where('recordType', 'lhu|tanda_terima|formulir_bertanda_tangan|bukti_penyerahan')
            ->name('iso-17025.test-requests.archives.store');
        Route::get('iso-17025/permohonan-pengujian/{isoTestRequest}/lhu/draft/cetak', [IsoTestRequestController::class, 'printLhuDraft'])
            ->middleware('iso.position:koordinator_administrasi')
            ->name('iso-17025.test-requests.lhu.draft.print');
        Route::get('iso-17025/permohonan-pengujian/{isoTestRequest}/lhu/cetak', [IsoTestRequestController::class, 'printLhu'])
            ->middleware('iso.position:koordinator_administrasi')
            ->name('iso-17025.test-requests.lhu.print');
        Route::get('iso-17025/permohonan-pengujian/{isoTestRequest}/lhu/tanda-terima/cetak', [IsoTestRequestController::class, 'printLhuReceipt'])
            ->middleware('iso.position:koordinator_administrasi')
            ->name('iso-17025.test-requests.lhu.receipt.print');
        Route::get('iso-17025/permohonan-pengujian/{isoTestRequest}/lhu/lengkap/cetak', [IsoTestRequestController::class, 'printLhuWithReceipt'])
            ->middleware('iso.position:koordinator_administrasi')
            ->name('iso-17025.test-requests.lhu.combined.print');
        Route::get('iso-17025/permohonan-pengujian/{isoTestRequest}/lhu/unduh', [IsoTestRequestController::class, 'downloadLhu'])
            ->middleware('iso.position:koordinator_administrasi')
            ->name('iso-17025.test-requests.lhu.download');
        Route::get('iso-17025/permohonan-pengujian/{isoTestRequest}/label-sampel/cetak', [IsoTestRequestController::class, 'printSampleLabels'])
            ->name('iso-17025.test-requests.labels.print');
        Route::get('iso-17025/permohonan-pengujian/{isoTestRequest}/formulir/cetak', [IsoTestRequestController::class, 'printRequestForm'])
            ->name('iso-17025.test-requests.request-form.print');
        Route::get('iso-17025/permohonan-pengujian/{isoTestRequest}/formulir-label/cetak', [IsoTestRequestController::class, 'printRequestFormWithLabels'])
            ->name('iso-17025.test-requests.request-form-labels.print');
        Route::get('iso-17025/permohonan-pengujian/{isoTestRequest}', [IsoTestRequestController::class, 'show'])
            ->name('iso-17025.test-requests.show');
    });

    /*
    |--------------------------------------------------------------------------
    | Modul Admin
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {
        Route::inertia('iso-17025', 'iso-17025/index')
            ->name('iso-17025.index');
        Route::get('iso-17025/dokumen', [IsoDocumentController::class, 'index'])
            ->name('iso-17025.documents.index');
        Route::post('iso-17025/dokumen', [IsoDocumentController::class, 'store'])
            ->name('iso-17025.documents.store');
        Route::patch('iso-17025/dokumen/{isoDocument}', [IsoDocumentController::class, 'update'])
            ->name('iso-17025.documents.update');
        Route::patch('iso-17025/dokumen/{isoDocument}/arsip', [IsoDocumentController::class, 'archive'])
            ->name('iso-17025.documents.archive');
        Route::get('iso-17025/dokumen/{isoDocument}/unduh', [IsoDocumentController::class, 'download'])
            ->name('iso-17025.documents.download');
        Route::get('iso-17025/dokumen-eksternal', [IsoExternalDocumentController::class, 'index'])
            ->name('iso-17025.external-documents.index');
        Route::post('iso-17025/dokumen-eksternal', [IsoExternalDocumentController::class, 'store'])
            ->name('iso-17025.external-documents.store');
        Route::patch('iso-17025/dokumen-eksternal/{isoExternalDocument}', [IsoExternalDocumentController::class, 'update'])
            ->name('iso-17025.external-documents.update');
        Route::patch('iso-17025/dokumen-eksternal/{isoExternalDocument}/arsip', [IsoExternalDocumentController::class, 'archive'])
            ->name('iso-17025.external-documents.archive');
        Route::get('iso-17025/dokumen-eksternal/{isoExternalDocument}/unduh', [IsoExternalDocumentController::class, 'download'])
            ->name('iso-17025.external-documents.download');

        // Manajemen dokumen ISO (daftar induk internal dan eksternal)
        Route::get('iso-17025/manajemen-dokumen', [IsoDocumentHubController::class, 'index'])
            ->name('iso-17025.document-management.index');

        // Peralatan laboratorium
        Route::get('iso-17025/kalibrasi', [IsoEquipmentAssessmentController::class, 'index'])
            ->name('iso-17025.equipment-assessments.index');
        Route::post('iso-17025/peralatan/{isoEquipment}/penilaian', [IsoEquipmentAssessmentController::class, 'store'])
            ->name('iso-17025.equipment-assessments.store');
        Route::get('iso-17025/penilaian-peralatan/{isoEquipmentAssessment}/sertifikat', [IsoEquipmentAssessmentController::class, 'downloadCertificate'])
            ->name('iso-17025.equipment-assessments.certificate');
        Route::get('iso-17025/peralatan', [IsoEquipmentController::class, 'index'])
            ->name('iso-17025.equipment.index');
        Route::post('iso-17025/peralatan', [IsoEquipmentController::class, 'store'])
            ->name('iso-17025.equipment.store');
        Route::patch('iso-17025/peralatan/{isoEquipment}', [IsoEquipmentController::class, 'update'])
            ->name('iso-17025.equipment.update');
        Route::get('iso-17025/peralatan/{isoEquipment}', [IsoEquipmentController::class, 'show'])
            ->name('iso-17025.equipment.show');
        Route::post('iso-17025/peralatan/{isoEquipment}/riwayat', [IsoEquipmentController::class, 'storeHistory'])
            ->name('iso-17025.equipment.histories.store');

        // Personil laboratorium
        Route::get('iso-17025/personil', [IsoPersonnelController::class, 'index'])
            ->name('iso-17025.personnel.index');
        Route::post('iso-17025/personil', [IsoPersonnelController::class, 'store'])
            ->name('iso-17025.personnel.store');
        Route::patch('iso-17025/personil/{isoPersonnel}', [IsoPersonnelController::class, 'update'])
            ->name('iso-17025.personnel.update');
        Route::get('iso-17025/personil/{isoPersonnel}', [IsoPersonnelController::class, 'show'])
            ->name('iso-17025.personnel.show');
        Route::post('iso-17025/personil/{isoPersonnel}/pelatihan', [IsoPersonnelController::class, 'storeTraining'])
            ->name('iso-17025.personnel.trainings.store');
        Route::delete('iso-17025/personil/pelatihan/{isoPersonnelTraining}', [IsoPersonnelController::class, 'destroyTraining'])
            ->name('iso-17025.personnel.trainings.destroy');
        Route::get('iso-17025/personil/pelatihan/{isoPersonnelTraining}/sertifikat', [IsoPersonnelController::class, 'downloadCertificate'])
            ->name('iso-17025.personnel.trainings.certificate');

        Route::get('master-database', [MasterDataDashboardController::class, 'index'])
            ->name('master-database.index');

        // Komoditas — rute kanonik Master Data memakai halaman CommodityController.
        Route::get('master-data/commodities', [CommodityController::class, 'index'])->name('commodities.index');
        Route::get('master-data/commodities/ekspor', [CommodityController::class, 'export'])->name('commodities.export');
        Route::get('master-data/commodities/template-impor', [CommodityController::class, 'importTemplate'])->name('commodities.import-template');
        Route::post('master-data/commodities/impor', [CommodityController::class, 'import'])->name('commodities.import');
        Route::get('master-data/commodities/tambah', [CommodityController::class, 'create'])->name('commodities.create');
        Route::post('master-data/commodities', [CommodityController::class, 'store'])->name('commodities.store');
        Route::get('master-data/commodities/{commodity}/edit', [CommodityController::class, 'edit'])->name('commodities.edit');
        Route::put('master-data/commodities/{commodity}', [CommodityController::class, 'update'])->name('commodities.update');
        Route::delete('master-data/commodities/{commodity}', [CommodityController::class, 'destroy'])->name('commodities.destroy');
        Route::get('master-data/commodities/{commodity}/gambar', [CommodityController::class, 'photo'])->name('commodities.photo');
        Route::get('master-data/commodities/{commodity}', [CommodityController::class, 'show'])->name('commodities.show');

        Route::get('master-data/{resource}', [MasterDataResourcePageController::class, 'index'])
            ->whereIn('resource', MasterResource::keys())
            ->name('master-data.resources.index');

        // Master pestisida
        Route::get('pestisida', [PesticideController::class, 'index'])->name('pesticides.index');
        Route::get('pestisida/export', [PesticideController::class, 'export'])->name('pesticides.export');
        Route::get('pestisida/cetak', [PesticideController::class, 'print'])->name('pesticides.print');
        Route::get('pestisida/tambah', [PesticideController::class, 'create'])->name('pesticides.create');
        Route::post('pestisida', [PesticideController::class, 'store'])->name('pesticides.store');
        Route::get('pestisida/{pesticide}/edit', [PesticideController::class, 'edit'])->name('pesticides.edit');
        Route::put('pestisida/{pesticide}', [PesticideController::class, 'update'])->name('pesticides.update');
        Route::delete('pestisida/{pesticide}', [PesticideController::class, 'destroy'])->name('pesticides.destroy');
        Route::get('pestisida/{pesticide}/foto', [PesticideController::class, 'photo'])->name('pesticides.photo');
        Route::get('pestisida/{pesticide}', [PesticideController::class, 'show'])->name('pesticides.show');

        // Golongan
        Route::get('golongan', [PesticideCategoryController::class, 'index'])->name('categories.index');
        Route::post('golongan', [PesticideCategoryController::class, 'store'])->name('categories.store');
        Route::put('golongan/{category}', [PesticideCategoryController::class, 'update'])->name('categories.update');
        Route::delete('golongan/{category}', [PesticideCategoryController::class, 'destroy'])->name('categories.destroy');

        // OPT sasaran
        Route::get('opt-sasaran', [OptTargetController::class, 'index'])->name('opt-targets.index');
        Route::get('opt-sasaran/ekspor', [OptTargetController::class, 'export'])->name('opt-targets.export');
        Route::post('opt-sasaran/impor', [OptTargetController::class, 'import'])->name('opt-targets.import');
        Route::get('opt-sasaran/tambah', [OptTargetController::class, 'create'])->name('opt-targets.create');
        Route::post('opt-sasaran', [OptTargetController::class, 'store'])->name('opt-targets.store');
        Route::get('opt-sasaran/{optTarget}/edit', [OptTargetController::class, 'edit'])->name('opt-targets.edit');
        Route::put('opt-sasaran/{optTarget}', [OptTargetController::class, 'update'])->name('opt-targets.update');
        Route::delete('opt-sasaran/{optTarget}', [OptTargetController::class, 'destroy'])->name('opt-targets.destroy');
        Route::get('opt-sasaran/{optTarget}', [OptTargetController::class, 'show'])->name('opt-targets.show');

        // Master bahan aktif
        Route::get('bahan-aktif', [ActiveIngredientController::class, 'index'])->name('active-ingredients.index');
        Route::get('bahan-aktif/ekspor', [ActiveIngredientController::class, 'export'])->name('active-ingredients.export');
        Route::post('bahan-aktif', [ActiveIngredientController::class, 'store'])->name('active-ingredients.store');
        Route::put('bahan-aktif/{activeIngredient}', [ActiveIngredientController::class, 'update'])->name('active-ingredients.update');
        Route::delete('bahan-aktif/{activeIngredient}', [ActiveIngredientController::class, 'destroy'])->name('active-ingredients.destroy');

        // Master wilayah
        Route::get('wilayah', [RegionController::class, 'index'])->name('regions.index');
        Route::get('wilayah/ekspor', [RegionController::class, 'export'])->name('regions.export');
        Route::post('wilayah/impor', [RegionController::class, 'import'])->name('regions.import');
        Route::post('wilayah', [RegionController::class, 'store'])->name('regions.store');
        Route::put('wilayah/{region}', [RegionController::class, 'update'])->name('regions.update');
        Route::delete('wilayah/{region}', [RegionController::class, 'destroy'])->name('regions.destroy');

        // API Master Data 9.8B: additif, memakai session/CSRF yang sama dengan aplikasi.
        Route::prefix('master-data/api')->name('master-data.api.')->group(function () {
            Route::get('{resource}', [MasterDataApiController::class, 'index'])
                ->name('index')
                ->whereIn('resource', MasterResource::keys());
            Route::post('{resource}', [MasterDataApiController::class, 'store'])
                ->name('store')
                ->whereIn('resource', MasterResource::keys());
            Route::get('{resource}/{record}/history', [MasterDataApiController::class, 'history'])
                ->name('history')
                ->whereIn('resource', MasterResource::keys())
                ->whereNumber('record');
            Route::get('{resource}/{record}', [MasterDataApiController::class, 'show'])
                ->name('show')
                ->whereIn('resource', MasterResource::keys())
                ->whereNumber('record');
            Route::put('{resource}/{record}', [MasterDataApiController::class, 'update'])
                ->name('update')
                ->whereIn('resource', MasterResource::keys())
                ->whereNumber('record');
            Route::patch('{resource}/{record}/status', [MasterDataApiController::class, 'status'])
                ->name('status')
                ->whereIn('resource', MasterResource::keys())
                ->whereNumber('record');
            Route::delete('{resource}/{record}', [MasterDataApiController::class, 'destroy'])
                ->name('destroy')
                ->whereIn('resource', MasterResource::keys())
                ->whereNumber('record');
        });

        // Referensi teknis
        Route::get('referensi-pengendalian', [ReferenceController::class, 'index'])->name('reference.index');

        // Pengguna
        Route::get('pengguna', [UserController::class, 'index'])->name('users.index');
        Route::get('pengguna/tambah', [UserController::class, 'create'])->name('users.create');
        Route::post('pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('pengguna/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Stok
        Route::get('stok', [StockController::class, 'index'])->name('stock.index');
        Route::patch('stok/batch/{batch}/lokasi', [StockController::class, 'updateLocation'])->name('stock.batch.location');
        Route::get('stok/{pesticide}/kartu', [StockController::class, 'card'])->name('stock.card');

        // Pengadaan
        Route::get('pengadaan', [ProcurementController::class, 'index'])->name('procurements.index');
        Route::get('pengadaan/tambah', [ProcurementController::class, 'create'])->name('procurements.create');
        Route::post('pengadaan', [ProcurementController::class, 'store'])->name('procurements.store');
        Route::post('pengadaan/{procurement}/setujui', [ProcurementController::class, 'approve'])->name('procurements.approve');
        Route::post('pengadaan/{procurement}/proses', [ProcurementController::class, 'order'])->name('procurements.order');
        Route::get('pengadaan/{procurement}/penerimaan/tambah', [ProcurementController::class, 'createReceipt'])->name('procurements.receipts.create');
        Route::post('pengadaan/{procurement}/penerimaan', [ProcurementController::class, 'storeReceipt'])->name('procurements.receipts.store');
        Route::get('pengadaan/{procurement}', [ProcurementController::class, 'show'])->name('procurements.show');
        Route::post('pengadaan/{procurement}/terima', [ProcurementController::class, 'receive'])->name('procurements.receive');
        Route::post('pengadaan/penerimaan/{receipt}/verifikasi', [ProcurementController::class, 'verifyReceipt'])->name('procurements.receipts.verify');
        Route::get('pengadaan/penerimaan/{receipt}/dokumen', [ProcurementController::class, 'receiptDocument'])->name('procurements.receipts.document');
        Route::post('pengadaan/{procurement}/batal', [ProcurementController::class, 'cancel'])->name('procurements.cancel');
        Route::get('pengadaan/{procurement}/cetak', [ProcurementController::class, 'print'])->name('procurements.print');
        Route::get('pengadaan/{procurement}/dokumen', [ProcurementController::class, 'document'])->name('procurements.document');

        // Verifikasi permohonan
        Route::get('verifikasi', [VerificationController::class, 'index'])->name('verification.index')->middleware('permission:verification.workflow.view');
        Route::get('verifikasi/{pesticideRequest}', [VerificationController::class, 'show'])->name('verification.show')->middleware('permission:verification.workflow.view');
        Route::post('verifikasi/{pesticideRequest}/mulai', [VerificationController::class, 'beginVerification'])->name('verification.begin')->middleware('permission:verification.workflow.begin');
        Route::post('verifikasi/{pesticideRequest}/setujui', [VerificationController::class, 'approve'])->name('verification.approve')->middleware('permission:verification.workflow.approve');
        Route::post('verifikasi/{pesticideRequest}/siapkan', [VerificationController::class, 'prepare'])->name('verification.prepare')->middleware('permission:verification.workflow.prepare');
        Route::post('verifikasi/{pesticideRequest}/tolak', [VerificationController::class, 'reject'])->name('verification.reject')->middleware('permission:verification.workflow.reject');
        Route::post('verifikasi/{pesticideRequest}/perbaikan', [VerificationController::class, 'revision'])->name('verification.revision')->middleware('permission:verification.workflow.revision');

        // Pengeluaran / distribusi: pencatatan tetap admin-only.
        // Pembacaan riwayat dipindah ke grup module di bawah agar petugas
        // tetap bisa melihat distribusi terkait permohonannya.
        Route::post('permohonan/{pesticideRequest}/pengeluaran', [DistributionController::class, 'store'])->name('distributions.store')->middleware('permission:distributions.record.create');

        // BAST
        Route::get('bast', [BastController::class, 'index'])->name('bast.index')->middleware('permission:bast.document.view');
        Route::post('bast/{bast}/verifikasi', [BastController::class, 'verify'])->name('bast.verify')->middleware('permission:bast.document.verify');
        Route::post('bast/{bast}/perbaikan', [BastController::class, 'revision'])->name('bast.revision')->middleware('permission:bast.document.revision');

        // Permohonan stok
        Route::get('permohonan-stok', [StockRequestController::class, 'index'])->name('stock-requests.index');
        Route::post('permohonan-stok', [StockRequestController::class, 'store'])->name('stock-requests.store');
        Route::get('permohonan-stok/{stockRequest}', [StockRequestController::class, 'show'])->name('stock-requests.show');
        Route::put('permohonan-stok/{stockRequest}', [StockRequestController::class, 'update'])->name('stock-requests.update');
        Route::post('permohonan-stok/{stockRequest}/status', [StockRequestController::class, 'status'])->name('stock-requests.status');
        Route::get('permohonan-stok/{stockRequest}/cetak', [StockRequestController::class, 'print'])->name('stock-requests.print');
        Route::delete('permohonan-stok/{stockRequest}', [StockRequestController::class, 'destroy'])->name('stock-requests.destroy');

        // Laporan
        Route::get('laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('laporan/export', [ReportController::class, 'export'])->name('reports.export');
        // Alias lokal: URL berbahasa Indonesia tetap memakai action yang sama, tanpa duplikasi logika.
        Route::get('laporan/ekspor', [ReportController::class, 'export']);
        Route::get('laporan/cetak', [ReportController::class, 'print'])->name('reports.print');

        // AI Assistant
        Route::get('ai-assistant', [AssistantController::class, 'index'])->name('assistant.index');
        Route::post('ai-assistant', [AssistantController::class, 'store'])->name('assistant.store');
        Route::delete('ai-assistant/{conversation}', [AssistantController::class, 'destroy'])->name('assistant.destroy');

        // Audit log
        Route::get('log-aktivitas', [AuditController::class, 'index'])->name('audit.index');

        // Serangan OPT
        // Modul Serangan OPT
        Route::inertia('serangan-opt', 'SeranganOPT/Index')
            ->name('serangan-opt.index');
    });

    /*
    |--------------------------------------------------------------------------
    | Modul Petugas POPT (dan akses baca Admin)
    |--------------------------------------------------------------------------
    */
    Route::middleware('module:brigade,reporting')->group(function () {
        // Riwayat distribusi bersifat baca-saja; controller membatasi baris
        // sesuai permohonan milik petugas.
        Route::get('pengeluaran', [DistributionController::class, 'index'])->name('distributions.index')->middleware('permission:distributions.record.view');
        Route::get('pengeluaran/{distribution}', [DistributionController::class, 'show'])->name('distributions.show')->middleware('permission:distributions.record.view');

        Route::get('permohonan', [PesticideRequestController::class, 'index'])->name('requests.index')->middleware('permission:requests.pesticide_request.view_own,requests.pesticide_request.view_scope,requests.pesticide_request.view_all');
        Route::get('permohonan/buat', [PesticideRequestController::class, 'create'])->name('requests.create')->middleware('permission:requests.pesticide_request.create');
        Route::post('permohonan', [PesticideRequestController::class, 'store'])->name('requests.store')->middleware('permission:requests.pesticide_request.create');
        Route::get('permohonan/{pesticideRequest}/edit', [PesticideRequestController::class, 'edit'])->name('requests.edit')->middleware('permission:requests.pesticide_request.update');
        Route::put('permohonan/{pesticideRequest}', [PesticideRequestController::class, 'update'])->name('requests.update')->middleware('permission:requests.pesticide_request.update');
        Route::post('permohonan/{pesticideRequest}/ajukan', [PesticideRequestController::class, 'submit'])->name('requests.submit')->middleware('permission:requests.pesticide_request.submit');
        Route::post('permohonan/{pesticideRequest}/batal', [PesticideRequestController::class, 'cancel'])->name('requests.cancel')->middleware('permission:requests.pesticide_request.cancel');
        Route::get('permohonan/{pesticideRequest}/cetak', RequestPrintController::class)->name('requests.print')->middleware('permission:requests.pesticide_request.print');
        Route::get('permohonan/{pesticideRequest}/dokumen/{type}', [PesticideRequestController::class, 'document'])->name('requests.document')->middleware('permission:requests.pesticide_request.view_own,requests.pesticide_request.view_scope,requests.pesticide_request.view_all');
        Route::get('permohonan/{pesticideRequest}', [PesticideRequestController::class, 'show'])->name('requests.show')->middleware('permission:requests.pesticide_request.view_own,requests.pesticide_request.view_scope,requests.pesticide_request.view_all');
    });

    // Riwayat bantuan
    Route::middleware('module:brigade,reporting')->group(function () {
        Route::get('riwayat-bantuan', [AssistanceController::class, 'index'])->name('assistance.index');
        Route::get('riwayat-bantuan/{bast}', [AssistanceController::class, 'show'])->name('assistance.show');

        // BAST bersama
        Route::get('bast/{bast}', [BastController::class, 'show'])->name('bast.show')->middleware('permission:bast.document.view');
        Route::get('bast/{bast}/cetak', [BastController::class, 'print'])->name('bast.print')->middleware('permission:bast.document.view');
        Route::post('bast/{bast}/unggah', [BastController::class, 'upload'])->name('bast.upload')->middleware('permission:bast.document.upload');
        Route::get('bast/{bast}/dokumen/{upload}', [BastController::class, 'download'])->name('bast.download')->middleware('permission:bast.document.view');
    });
});

require __DIR__.'/settings.php';
