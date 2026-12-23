<?php

namespace App\Http\Controllers;

use App\Models\CaseEvidence;
use App\Models\DisputeCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CaseEvidenceController extends Controller
{
    public function index(string $caseId)
    {
        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($caseId);

        return response()->json([
            'success' => true,
            'message' => 'Daftar evidence berhasil diambil.',
            'data' => $case->evidences,
        ]);
    }

    public function store(Request $request, string $caseId)
    {
        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($caseId);

        $validated = $request->validate([
            'evidence_type' => ['required', 'string', 'max:100'],
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,mp4',
                'max:20480',
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $file = $request->file('file');

        $path = $file->store(
            'case-evidences/' . $case->id,
            'public'
        );

        $evidence = CaseEvidence::create([
            'case_id' => $case->id,
            'evidence_type' => $validated['evidence_type'],
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Evidence berhasil diunggah.',
            'data' => $evidence,
        ], 201);
    }

    public function destroy(string $caseId, string $evidenceId)
    {
        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($caseId);

        $evidence = $case->evidences()
            ->findOrFail($evidenceId);

        Storage::disk('public')->delete($evidence->file_path);

        $evidence->delete();

        return response()->json([
            'success' => true,
            'message' => 'Evidence berhasil dihapus.',
        ]);
    }
}
