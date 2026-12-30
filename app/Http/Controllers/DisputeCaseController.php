<?php

namespace App\Http\Controllers;

use App\Models\DisputeCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DisputeCaseController extends Controller
{
    /**
     * Menampilkan seluruh kasus milik user yang login.
     */
    public function index()
    {
        $cases = DisputeCase::where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Daftar kasus sengketa berhasil diambil.',
            'data' => $cases,
        ]);
    }

    /**
     * Membuat kasus sengketa baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'marketplace' => ['required', 'string', 'max:100'],
            'order_id' => ['nullable', 'string', 'max:255'],
            'dispute_category' => ['nullable', 'string', 'max:255'],
            'claim_reason' => ['nullable', 'string'],
            'deadline' => ['nullable', 'date'],
        ]);

        $case = DisputeCase::create([
            ...$validated,
            'user_id' => Auth::id(),
            'case_code' => 'SG-' . strtoupper(Str::random(10)),
            'status' => 'draft',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kasus sengketa berhasil dibuat.',
            'data' => $case,
        ], 201);
    }

    /**
     * Menampilkan detail kasus.
     */
    public function show(string $id)
    {
        $case = DisputeCase::where('user_id', Auth::id())
            ->with([
                'evidences',
                'aiActivityLogs',
                'approvalAudits',
                'archiveRecord',
                'mockShopeeInbox',
            ])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Detail kasus berhasil diambil.',
            'data' => $case,
        ]);
    }

    /**
     * Memperbarui data kasus.
     */
    public function update(Request $request, string $id)
    {
        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($id);

        if ($case->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya kasus dengan status draft yang dapat diubah.',
            ], 422);
        }

        $validated = $request->validate([
            'marketplace' => ['sometimes', 'required', 'string', 'max:100'],
            'order_id' => ['nullable', 'string', 'max:255'],
            'dispute_category' => ['nullable', 'string', 'max:255'],
            'claim_reason' => ['nullable', 'string'],
            'deadline' => ['nullable', 'date'],
        ]);

        $case->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kasus sengketa berhasil diperbarui.',
            'data' => $case,
        ]);
    }

    /**
     * Menghapus kasus draft.
     */
    public function destroy(string $id)
    {
        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($id);

        if ($case->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya kasus dengan status draft yang dapat dihapus.',
            ], 422);
        }

        $case->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kasus sengketa berhasil dihapus.',
        ]);
    }
}
