
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DisputeCaseController;
use App\Http\Controllers\CaseEvidenceController;
use App\Http\Controllers\CaseCsvController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AiAnalysisController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\MockShopeeController;

// Register dan login
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Endpoint yang membutuhkan autentikasi
Route::middleware('auth:sanctum')->group(function () {

    // Mengambil data user yang sedang login
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'data' => $request->user(),
        ]);
    });

    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // CRUD kasus sengketa
    Route::apiResource('dispute-cases', DisputeCaseController::class);

    // Evidence
    Route::get(
        '/dispute-cases/{caseId}/evidences',
        [CaseEvidenceController::class, 'index']
    );

    Route::post(
        '/dispute-cases/{caseId}/evidences',
        [CaseEvidenceController::class, 'store']
    );

    Route::delete(
        '/dispute-cases/{caseId}/evidences/{evidenceId}',
        [CaseEvidenceController::class, 'destroy']
    );

    // Upload CSV transaksi
    Route::post(
        '/dispute-cases/{caseId}/upload-csv',
        [CaseCsvController::class, 'store']
    );

    // Hasil analisis AI
    Route::get(
        '/dispute-cases/{caseId}/analysis',
        [AiAnalysisController::class, 'show']
    );

    // Approval Workflow
    Route::post(
        '/dispute-cases/{caseId}/approve',
        [ApprovalController::class, 'approve']
    );

    Route::post(
        '/dispute-cases/{caseId}/revise',
        [ApprovalController::class, 'revise']
    );

    Route::post(
        '/dispute-cases/{caseId}/cancel',
        [ApprovalController::class, 'cancel']
    );

    // Riwayat approval
    Route::get(
        '/dispute-cases/{caseId}/approval-history',
        [ApprovalController::class, 'history']
    );

    // Archive
    Route::get(
        '/archives',
        [ArchiveController::class, 'index']
    );

    Route::get(
        '/archives/{archiveId}',
        [ArchiveController::class, 'show']
    );

    // Mock Shopee Inbox
    Route::post(
        '/dispute-cases/{caseId}/submit-report',
        [MockShopeeController::class, 'submit']
    );

    Route::get(
        '/mock-shopee/inbox',
        [MockShopeeController::class, 'index']
    );

});
