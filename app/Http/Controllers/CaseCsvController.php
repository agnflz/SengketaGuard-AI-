<?php

namespace App\Http\Controllers;

use App\Models\DisputeCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CaseCsvController extends Controller
{
    public function store(Request $request, string $caseId)
    {
        // Pastikan kasus milik seller yang sedang login
        $case = DisputeCase::where('user_id', Auth::id())
            ->findOrFail($caseId);

        // CSV hanya dapat diunggah pada kasus draft
        if ($case->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'CSV hanya dapat diunggah pada kasus dengan status draft.',
            ], 422);
        }

        // Validasi file
        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:csv,txt',
                'max:10240',
            ],
        ]);

        $file = $request->file('file');

        // Buka file CSV
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return response()->json([
                'success' => false,
                'message' => 'File CSV tidak dapat dibaca.',
            ], 422);
        }

        try {
            // Ambil header CSV
            $headers = fgetcsv($handle);

            if ($headers === false) {
                throw ValidationException::withMessages([
                    'file' => ['File CSV kosong atau tidak memiliki header.'],
                ]);
            }

            // Hilangkan BOM jika ada
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);

            $headers = array_map(
                fn ($header) => strtolower(trim($header)),
                $headers
            );

            // Format kolom yang diwajibkan
            $requiredHeaders = [
                'order_id',
                'product_name',
                'quantity',
                'product_price',
                'shipping_fee',
                'marketplace_fee',
                'actual_payout',
            ];

            $missingHeaders = array_diff($requiredHeaders, $headers);

            if (!empty($missingHeaders)) {
                throw ValidationException::withMessages([
                    'file' => [
                        'Kolom CSV belum sesuai. Kolom yang kurang: '
                        . implode(', ', $missingHeaders),
                    ],
                ]);
            }

            if (count($headers) !== count(array_unique($headers))) {
                throw ValidationException::withMessages([
                    'file' => ['Terdapat nama kolom yang duplikat.'],
                ]);
            }

            // Baca isi CSV
            $transactions = [];
            $rowNumber = 1;

            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;

                // Lewati baris kosong
                if ($row === [null] || $row === false) {
                    continue;
                }

                if (count($row) !== count($headers)) {
                    throw ValidationException::withMessages([
                        'file' => [
                            "Jumlah kolom pada baris {$rowNumber} tidak sesuai header.",
                        ],
                    ]);
                }

                $data = array_combine($headers, $row);

                $orderId = trim($data['order_id']);
                $productName = trim($data['product_name']);

                if ($orderId === '' || $productName === '') {
                    throw ValidationException::withMessages([
                        'file' => [
                            "Order ID dan nama produk wajib diisi pada baris {$rowNumber}.",
                        ],
                    ]);
                }

                // Validasi angka
                $numericFields = [
                    'quantity',
                    'product_price',
                    'shipping_fee',
                    'marketplace_fee',
                    'actual_payout',
                ];

                foreach ($numericFields as $field) {
                    if (
                        !isset($data[$field]) ||
                        trim($data[$field]) === '' ||
                        !is_numeric($data[$field])
                    ) {
                        throw ValidationException::withMessages([
                            'file' => [
                                "Kolom {$field} harus berupa angka pada baris {$rowNumber}.",
                            ],
                        ]);
                    }
                }

                if (
                    (float) $data['quantity'] <= 0 ||
                    (float) $data['product_price'] < 0 ||
                    (float) $data['shipping_fee'] < 0 ||
                    (float) $data['marketplace_fee'] < 0 ||
                    (float) $data['actual_payout'] < 0
                ) {
                    throw ValidationException::withMessages([
                        'file' => [
                            "Nilai transaksi tidak valid pada baris {$rowNumber}.",
                        ],
                    ]);
                }

                $transactions[] = [
                    'order_id' => $orderId,
                    'product_name' => $productName,
                    'quantity' => (float) $data['quantity'],
                    'product_price' => (float) $data['product_price'],
                    'shipping_fee' => (float) $data['shipping_fee'],
                    'marketplace_fee' => (float) $data['marketplace_fee'],
                    'actual_payout' => (float) $data['actual_payout'],
                ];
            }

            if (empty($transactions)) {
                throw ValidationException::withMessages([
                    'file' => ['CSV tidak memiliki data transaksi.'],
                ]);
            }

            // Simpan file dan data transaksi
            $path = $file->store(
                'csv-transactions/' . $case->id,
                'public'
            );

            try {
                DB::transaction(function () use ($case, $path, $transactions) {
                    $case->update([
                        'csv_file_path' => $path,
                        'transaction_data' => $transactions,
                    ]);
                });
            } catch (\Throwable $e) {
                Storage::disk('public')->delete($path);
                throw $e;
            }

            // Hapus file CSV lama jika ada
            if (
                $case->getOriginal('csv_file_path') &&
                $case->getOriginal('csv_file_path') !== $path
            ) {
                Storage::disk('public')->delete(
                    $case->getOriginal('csv_file_path')
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'CSV berhasil diunggah dan divalidasi.',
                'data' => [
                    'case_id' => $case->id,
                    'csv_file_path' => $path,
                    'total_transactions' => count($transactions),
                    'transactions' => $transactions,
                ],
            ], 201);

        } finally {
            fclose($handle);
        }
    }
}
