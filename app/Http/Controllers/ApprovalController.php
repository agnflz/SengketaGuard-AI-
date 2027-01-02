<?php

namespace App\Http\Controllers;

use App\Models\DisputeCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ApprovalController extends Controller
{
    /**
     * Seller menyetujui hasil analisis AI.
     */
    public function approve(Request $request, string $caseId)
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($caseId);

        if ($case->status !== 'analyzed') {
            return response()->json([
                'success' => false,
                'message' => 'Kasus belum siap untuk disetujui.',
            ], 422);
        }

        if (empty($case->appeal_text)) {
            return response()->json([
                'success' => false,
                'message' => 'Draft pengajuan belum tersedia.',
            ], 422);
        }

        DB::transaction(function () use ($case, $validated) {
            $previousStatus = $case->status;

            $case->update([
                'status' => 'approved',
            ]);

            $case->approvalAudits()->create([
                'acted_by' => Auth::id(),
                'action' => 'approve',
                'notes' => $validated['notes'] ?? null,
                'previous_status' => $previousStatus,
                'new_status' => 'approved',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Hasil analisis berhasil disetujui.',
            'data' => $case->fresh(),
        ]);
    }

    /**
     * Seller meminta AI Agent memperbaiki draft pengajuan.
     */
    public function revise(Request $request, string $caseId)
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:2000'],
        ]);

        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($caseId);

        if ($case->status !== 'analyzed') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya kasus yang sudah dianalisis yang dapat direvisi.',
            ], 422);
        }

        if (empty($case->appeal_text)) {
            return response()->json([
                'success' => false,
                'message' => 'Draft pengajuan belum tersedia.',
            ], 422);
        }

        DB::transaction(function () use ($case, $validated) {
            $previousStatus = $case->status;

            $case->update([
                'status' => 'revision_requested',
            ]);

            $case->approvalAudits()->create([
                'acted_by' => Auth::id(),
                'action' => 'revise',
                'notes' => $validated['notes'],
                'previous_status' => $previousStatus,
                'new_status' => 'revision_requested',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Permintaan revisi berhasil dicatat. Draft menunggu perbaikan AI Agent.',
            'data' => $case->fresh(),
        ]);
    }

    /**
     * Seller membatalkan pengajuan.
     */
    public function cancel(Request $request, string $caseId)
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($caseId);

        if (!in_array($case->status, [
            'draft',
            'analyzed',
            'revision_requested',
        ])) {
            return response()->json([
                'success' => false,
                'message' => 'Kasus tidak dapat dibatalkan pada status saat ini.',
            ], 422);
        }

        DB::transaction(function () use ($case, $validated) {
            $previousStatus = $case->status;

            $case->update([
                'status' => 'cancelled',
            ]);

            $case->approvalAudits()->create([
                'acted_by' => Auth::id(),
                'action' => 'cancel',
                'notes' => $validated['notes'] ?? null,
                'previous_status' => $previousStatus,
                'new_status' => 'cancelled',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Kasus berhasil dibatalkan.',
            'data' => $case->fresh(),
        ]);
    }

    /**
     * Menampilkan riwayat approval suatu kasus.
     */
    public function history(string $caseId)
    {
        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($caseId);

        $history = $case->approvalAudits()
            ->with('actor:id,name')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Riwayat approval berhasil diambil.',
            'data' => $history,
        ]);
    }
}
