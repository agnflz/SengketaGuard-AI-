<?php

namespace App\Http\Controllers;

use App\Models\ArchiveRecord;
use App\Models\DisputeCase;
use App\Models\MockShopeeInbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MockShopeeController extends Controller
{
    public function submit(Request $request, string $caseId)
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $result = DB::transaction(function () use ($caseId, $validated) {
            $case = DisputeCase::where('user_id', Auth::id())
                ->lockForUpdate()
                ->findOrFail($caseId);

            if ($case->status !== 'approved') {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => 'Laporan hanya dapat dikirim setelah disetujui seller.',
                ];
            }

            if (
                $case->mockShopeeInbox()->exists() ||
                $case->archiveRecord()->exists()
            ) {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => 'Laporan untuk kasus ini sudah pernah diproses.',
                ];
            }

            if (empty($case->appeal_text)) {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => 'Draft pengajuan belum tersedia.',
                ];
            }

            $now = now();
            $ticketId = 'MOCK-' . strtoupper(Str::random(10));
            $archiveCode = 'ARC-' . strtoupper(Str::random(10));

            $payload = [
                'case_code' => $case->case_code,
                'marketplace' => $case->marketplace,
                'order_id' => $case->order_id,
                'claim_reason' => $case->claim_reason,
                'appeal_text' => $case->appeal_text,
                'final_pdf_path' => $case->final_pdf_path,
                'seller_notes' => $validated['notes'] ?? null,
            ];

            $inbox = $case->mockShopeeInbox()->create([
                'external_ticket_id' => $ticketId,
                'order_id' => $case->order_id,
                'subject' => 'Pengajuan Sengketa ' . $case->case_code,
                'message' => $case->appeal_text,
                'payload' => $payload,
                'status' => 'received',
                'sent_at' => $now,
                'received_at' => $now,
            ]);

            $case->update([
                'status' => 'submitted',
                'submitted_at' => $now,
            ]);

            $archive = ArchiveRecord::create([
                'case_id' => $case->id,
                'archive_code' => $archiveCode,
                'marketplace_ticket_id' => $ticketId,
                'final_pdf_path' => $case->final_pdf_path,
                'archive_status' => 'archived',
                'archived_at' => $now,
            ]);

            return [
                'success' => true,
                'status' => 201,
                'message' => 'Laporan berhasil diterima Mock Shopee Inbox dan diarsipkan.',
                'data' => [
                    'case_id' => $case->id,
                    'case_code' => $case->case_code,
                    'ticket_id' => $inbox->external_ticket_id,
                    'inbox_status' => $inbox->status,
                    'archive_code' => $archive->archive_code,
                    'case_status' => $case->fresh()->status,
                ],
            ];
        });

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => $result['data'] ?? null,
        ], $result['status']);
    }

    public function index()
    {
        $reports = MockShopeeInbox::whereHas(
            'disputeCase',
            function ($query) {
                $query->where('user_id', Auth::id());
            }
        )
            ->with([
                'disputeCase:id,user_id,case_code,marketplace,order_id,status',
            ])
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Daftar laporan Mock Shopee Inbox berhasil diambil.',
            'data' => $reports,
        ]);
    }
}
