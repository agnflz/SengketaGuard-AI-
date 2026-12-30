<?php

namespace App\Http\Controllers;

use App\Models\DisputeCase;
use Illuminate\Support\Facades\Auth;

class AiAnalysisController extends Controller
{
    /**
     * Menampilkan hasil analisis AI dari suatu kasus.
     */
    public function show(string $caseId)
    {
        $case = DisputeCase::where('user_id', Auth::id())
            ->with([
                'aiActivityLogs',
                'evidences',
            ])
            ->findOrFail($caseId);

        return response()->json([
            'success' => true,
            'message' => 'Hasil analisis AI berhasil diambil.',
            'data' => [
                'case_id' => $case->id,
                'case_code' => $case->case_code,
                'marketplace' => $case->marketplace,
                'order_id' => $case->order_id,
                'status' => $case->status,

                'analysis' => [
                    'sales_amount' => $case->sales_amount,
                    'marketplace_fee' => $case->marketplace_fee,
                    'expected_payout' => $case->expected_payout,
                    'actual_payout' => $case->actual_payout,
                    'discrepancy_amount' => $case->discrepancy_amount,
                    'ai_recommendation' => $case->ai_recommendation,
                ],

                'appeal_text' => $case->appeal_text,
                'final_pdf_path' => $case->final_pdf_path,

                'ai_activity_logs' => $case->aiActivityLogs,
                'evidences' => $case->evidences,
            ],
        ]);
    }
}
