<?php

namespace App\Http\Controllers;

use App\Models\ArchiveRecord;
use Illuminate\Support\Facades\Auth;

class ArchiveController extends Controller
{
    /**
     * Menampilkan daftar arsip milik seller yang sedang login.
     */
    public function index()
    {
        $archives = ArchiveRecord::whereHas('disputeCase', function ($query) {
                $query->where('user_id', Auth::id());
            })
            ->with([
                'disputeCase:id,user_id,case_code,marketplace,order_id,status',
            ])
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Daftar arsip berhasil diambil.',
            'data' => $archives,
        ]);
    }

    /**
     * Menampilkan detail satu arsip.
     */
    public function show(string $archiveId)
    {
        $archive = ArchiveRecord::whereHas('disputeCase', function ($query) {
                $query->where('user_id', Auth::id());
            })
            ->with([
                'disputeCase.evidences',
                'disputeCase.aiActivityLogs',
                'disputeCase.approvalAudits',
                'disputeCase.mockShopeeInbox',
            ])
            ->findOrFail($archiveId);

        return response()->json([
            'success' => true,
            'message' => 'Detail arsip berhasil diambil.',
            'data' => $archive,
        ]);
    }
}
