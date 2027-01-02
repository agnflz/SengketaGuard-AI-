<?php

namespace App\Http\Controllers;

use App\Models\DisputeCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AiAnalysisController extends Controller
{
    /**
     * Menjalankan analisis transaksi melalui FastAPI.
     */
    public function analyze(string $caseId)
    {
        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($caseId);

        if ($case->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya kasus berstatus draft yang dapat dianalisis.',
            ], 422);
        }

        $transactions = $case->transaction_data;

        if (empty($transactions) || !is_array($transactions)) {
            return response()->json([
                'success' => false,
                'message' => 'Data transaksi belum tersedia. Upload CSV terlebih dahulu.',
            ], 422);
        }

        $aiUrl = config('services.ai_agent.url');

        if (empty($aiUrl)) {
            return response()->json([
                'success' => false,
                'message' => 'Konfigurasi URL AI Agent belum tersedia.',
            ], 500);
        }

        $results = [];
        $totalSales = 0;
        $totalMarketplaceFee = 0;
        $totalExpectedPayout = 0;
        $totalActualPayout = 0;
        $totalDiscrepancy = 0;
        $recommendations = [];

        foreach ($transactions as $transaction) {
            $startedAt = hrtime(true);

            $log = $case->aiActivityLogs()->create([
                'activity_type' => 'analysis',
                'activity_status' => 'pending',
                'tool_name' => '/analyze',
                'description' => 'Mengirim transaksi ke FastAPI untuk dianalisis.',
                'input_data' => $transaction,
            ]);

            try {
                $response = Http::timeout(60)
                    ->post(rtrim($aiUrl, '/') . '/analyze', $transaction);

                $duration = (int) (
                    (hrtime(true) - $startedAt) / 1_000_000
                );

                $responseData = $response->json();

                if (
                    !$response->successful() ||
                    !is_array($responseData) ||
                    ($responseData['success'] ?? false) !== true ||
                    !isset($responseData['data']) ||
                    !is_array($responseData['data'])
                ) {
                    $log->update([
                        'activity_status' => 'failed',
                        'duration_ms' => $duration,
                        'output_data' => $responseData,
                        'error_message' => 'FastAPI gagal memberikan hasil analisis yang valid.',
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Analisis transaksi gagal. Periksa layanan FastAPI.',
                        'failed_order_id' => $transaction['order_id'] ?? null,
                    ], 502);
                }

                $result = $responseData['data'];

                $requiredFields = [
                    'order_id',
                    'product_name',
                    'expected_payout',
                    'actual_payout',
                    'discrepancy_amount',
                    'status',
                    'recommendation',
                ];

                foreach ($requiredFields as $field) {
                    if (!array_key_exists($field, $result)) {
                        throw new \UnexpectedValueException(
                            "Field hasil FastAPI tidak tersedia: {$field}"
                        );
                    }
                }

                $log->update([
                    'activity_status' => 'success',
                    'duration_ms' => $duration,
                    'description' => 'Analisis transaksi berhasil.',
                    'output_data' => $result,
                ]);

                $results[] = $result;

                $quantity = (float) $transaction['quantity'];
                $productPrice = (float) $transaction['product_price'];

                $totalSales += $quantity * $productPrice;

                $totalMarketplaceFee +=
                    (float) $transaction['marketplace_fee'];

                $totalExpectedPayout +=
                    (float) $result['expected_payout'];

                $totalActualPayout +=
                    (float) $result['actual_payout'];

                $totalDiscrepancy +=
                    (float) $result['discrepancy_amount'];

                $recommendations[] =
                    'Order ' . $result['order_id'] .
                    ' (' . $result['status'] . '): ' .
                    $result['recommendation'];

            } catch (Throwable $exception) {
                $duration = (int) (
                    (hrtime(true) - $startedAt) / 1_000_000
                );

                $log->update([
                    'activity_status' => 'failed',
                    'duration_ms' => $duration,
                    'error_message' => $exception->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat menghubungi AI Agent.',
                    'failed_order_id' => $transaction['order_id'] ?? null,
                ], 502);
            }
        }

        DB::transaction(function () use (
            $case,
            $totalSales,
            $totalMarketplaceFee,
            $totalExpectedPayout,
            $totalActualPayout,
            $totalDiscrepancy,
            $recommendations
        ) {
            $case->update([
                'sales_amount' => round($totalSales, 2),
                'marketplace_fee' => round($totalMarketplaceFee, 2),
                'expected_payout' => round($totalExpectedPayout, 2),
                'actual_payout' => round($totalActualPayout, 2),
                'discrepancy_amount' => round($totalDiscrepancy, 2),
                'ai_recommendation' => implode(
                    "\n\n",
                    $recommendations
                ),
                'status' => 'analyzed',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Analisis seluruh transaksi berhasil dilakukan.',
            'data' => [
                'case_id' => $case->id,
                'case_code' => $case->case_code,
                'status' => 'analyzed',
                'total_transactions' => count($results),
                'summary' => [
                    'sales_amount' => round($totalSales, 2),
                    'marketplace_fee' => round($totalMarketplaceFee, 2),
                    'expected_payout' => round($totalExpectedPayout, 2),
                    'actual_payout' => round($totalActualPayout, 2),
                    'discrepancy_amount' => round($totalDiscrepancy, 2),
                ],
                'recommendations' => $recommendations,
                'transactions' => $results,
            ],
        ]);
    }

    /**
     * Membuat draf keberatan melalui FastAPI.
     */
    public function generateAppeal(string $caseId)
    {
        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($caseId);

        if ($case->status !== 'analyzed') {
            return response()->json([
                'success' => false,
                'message' => 'Kasus harus dianalisis terlebih dahulu.',
            ], 422);
        }

        $transactions = $case->transaction_data;

        if (empty($transactions) || !is_array($transactions)) {
            return response()->json([
                'success' => false,
                'message' => 'Data transaksi tidak tersedia.',
            ], 422);
        }

        $aiUrl = config('services.ai_agent.url');

        if (empty($aiUrl)) {
            return response()->json([
                'success' => false,
                'message' => 'Konfigurasi URL AI Agent belum tersedia.',
            ], 500);
        }

        $drafts = [];

        foreach ($transactions as $transaction) {
            $startedAt = hrtime(true);

            $log = $case->aiActivityLogs()->create([
                'activity_type' => 'appeal',
                'activity_status' => 'pending',
                'tool_name' => '/appeal',
                'description' => 'Meminta AI membuat draf keberatan.',
                'input_data' => $transaction,
            ]);

            try {
                $response = Http::timeout(60)
                    ->post(rtrim($aiUrl, '/') . '/appeal', $transaction);

                $duration = (int) (
                    (hrtime(true) - $startedAt) / 1_000_000
                );

                $responseData = $response->json();

                if (
                    !$response->successful() ||
                    !is_array($responseData) ||
                    ($responseData['success'] ?? false) !== true ||
                    !array_key_exists('data', $responseData)
                ) {
                    $log->update([
                        'activity_status' => 'failed',
                        'duration_ms' => $duration,
                        'output_data' => $responseData,
                        'error_message' => 'FastAPI gagal membuat draf keberatan.',
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Gagal membuat draf keberatan.',
                        'failed_order_id' => $transaction['order_id'] ?? null,
                    ], 502);
                }

                $data = $responseData['data'];

                if ($data !== null && !is_array($data)) {
                    throw new \UnexpectedValueException(
                        'Format respons draf dari FastAPI tidak valid.'
                    );
                }

                $draft = is_array($data)
                    ? ($data['draft'] ?? null)
                    : null;

                if ($draft !== null && !is_string($draft)) {
                    throw new \UnexpectedValueException(
                        'Format teks draf keberatan tidak valid.'
                    );
                }

                $log->update([
                    'activity_status' => 'success',
                    'duration_ms' => $duration,
                    'description' => $draft
                        ? 'Draf keberatan berhasil dibuat.'
                        : 'Transaksi tidak memerlukan draf keberatan.',
                    'output_data' => $responseData,
                ]);

                if (is_string($draft) && trim($draft) !== '') {
                    $drafts[] = $draft;
                }

            } catch (Throwable $exception) {
                $duration = (int) (
                    (hrtime(true) - $startedAt) / 1_000_000
                );

                $log->update([
                    'activity_status' => 'failed',
                    'duration_ms' => $duration,
                    'error_message' => $exception->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat menghubungi AI Agent.',
                    'failed_order_id' => $transaction['order_id'] ?? null,
                ], 502);
            }
        }

        $appealText = !empty($drafts)
            ? implode("\n\n", $drafts)
            : null;

        $case->update([
            'appeal_text' => $appealText,
        ]);

        return response()->json([
            'success' => true,
            'message' => $appealText
                ? 'Draf keberatan berhasil dibuat.'
                : 'Tidak ada transaksi yang memerlukan draf keberatan.',
            'data' => [
                'case_id' => $case->id,
                'appeal_text' => $case->appeal_text,
                'total_drafts' => count($drafts),
            ],
        ]);
    }

    /**
     * Membuat dokumen PDF melalui FastAPI.
     */
    public function generatePdf(string $caseId)
    {
        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($caseId);

        if ($case->status !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Kasus harus disetujui terlebih dahulu.',
            ], 422);
        }

        $transactions = $case->transaction_data;

        if (empty($transactions) || !is_array($transactions)) {
            return response()->json([
                'success' => false,
                'message' => 'Data transaksi tidak tersedia.',
            ], 422);
        }

        if (empty($case->appeal_text)) {
            return response()->json([
                'success' => false,
                'message' => 'Draf keberatan belum tersedia.',
            ], 422);
        }

        $aiUrl = config('services.ai_agent.url');

        if (empty($aiUrl)) {
            return response()->json([
                'success' => false,
                'message' => 'Konfigurasi URL AI Agent belum tersedia.',
            ], 500);
        }

        $pdfFiles = [];

        foreach ($transactions as $transaction) {
            $startedAt = hrtime(true);

            $log = $case->aiActivityLogs()->create([
                'activity_type' => 'pdf',
                'activity_status' => 'pending',
                'tool_name' => '/pdf',
                'description' => 'Meminta FastAPI membuat dokumen PDF.',
                'input_data' => $transaction,
            ]);

            try {
                $response = Http::timeout(120)
                    ->post(
                        rtrim($aiUrl, '/') . '/pdf',
                        $transaction
                    );

                $duration = (int) (
                    (hrtime(true) - $startedAt) / 1_000_000
                );

                if (!$response->successful()) {
                    $log->update([
                        'activity_status' => 'failed',
                        'duration_ms' => $duration,
                        'error_message' => 'FastAPI gagal membuat PDF.',
                        'output_data' => [
                            'status' => $response->status(),
                            'body' => $response->json() ?? $response->body(),
                        ],
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Gagal membuat PDF melalui FastAPI.',
                        'failed_order_id' => $transaction['order_id'] ?? null,
                    ], 502);
                }

                $contentType = $response->header('Content-Type');

                // FastAPI dapat mengembalikan JSON data null
                // jika transaksi tidak memerlukan dokumen.
                if (
                    is_string($contentType) &&
                    str_contains(strtolower($contentType), 'application/json')
                ) {
                    $responseData = $response->json();

                    if (
                        is_array($responseData) &&
                        ($responseData['success'] ?? false) === true &&
                        array_key_exists('data', $responseData) &&
                        $responseData['data'] === null
                    ) {
                        $log->update([
                            'activity_status' => 'success',
                            'duration_ms' => $duration,
                            'description' => 'Transaksi tidak memerlukan dokumen PDF.',
                            'output_data' => $responseData,
                        ]);

                        continue;
                    }

                    $log->update([
                        'activity_status' => 'failed',
                        'duration_ms' => $duration,
                        'output_data' => $responseData,
                        'error_message' => 'FastAPI tidak mengembalikan dokumen PDF.',
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Respons PDF dari FastAPI tidak valid.',
                        'failed_order_id' => $transaction['order_id'] ?? null,
                    ], 502);
                }

                // Pastikan respons benar-benar berupa file PDF.
                if (
                    !is_string($contentType) ||
                    !str_contains(strtolower($contentType), 'application/pdf') ||
                    !str_starts_with($response->body(), '%PDF-')
                ) {
                    $log->update([
                        'activity_status' => 'failed',
                        'duration_ms' => $duration,
                        'error_message' => 'Respons FastAPI bukan file PDF yang valid.',
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'FastAPI tidak mengembalikan file PDF yang valid.',
                        'failed_order_id' => $transaction['order_id'] ?? null,
                    ], 502);
                }

                $directory = "pdf-disputes/{$case->id}";

                $safeOrderId = preg_replace(
                    '/[^A-Za-z0-9_-]/',
                    '_',
                    $transaction['order_id'] ?? 'order'
                );

                $filename = 'keberatan_' .
                    $safeOrderId . '_' . uniqid() . '.pdf';

                $path = "{$directory}/{$filename}";

                Storage::disk('local')->put(
                    $path,
                    $response->body()
                );

                $pdfFiles[] = $path;

                $log->update([
                    'activity_status' => 'success',
                    'duration_ms' => $duration,
                    'description' => 'Dokumen PDF berhasil dibuat dan disimpan.',
                    'output_data' => [
                        'file_path' => $path,
                        'order_id' => $transaction['order_id'] ?? null,
                    ],
                ]);

            } catch (Throwable $exception) {
                $duration = (int) (
                    (hrtime(true) - $startedAt) / 1_000_000
                );

                $log->update([
                    'activity_status' => 'failed',
                    'duration_ms' => $duration,
                    'error_message' => $exception->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat membuat dokumen PDF.',
                    'failed_order_id' => $transaction['order_id'] ?? null,
                ], 502);
            }
        }

        $case->update([
            'final_pdf_path' => !empty($pdfFiles)
                ? json_encode($pdfFiles)
                : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => !empty($pdfFiles)
                ? 'Dokumen PDF berhasil dibuat dan disimpan.'
                : 'Tidak ada transaksi yang menghasilkan dokumen PDF.',
            'data' => [
                'case_id' => $case->id,
                'total_pdf' => count($pdfFiles),
                'pdf_files' => $pdfFiles,
            ],
        ]);
    }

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
