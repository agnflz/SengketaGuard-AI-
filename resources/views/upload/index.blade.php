@extends('layouts.app')

@section('title', 'Unggah Data — SengketaGuard AI')

@section('content')
<div class="sg-upload">
    <form class="sg-upload__form" id="sgUploadForm" action="{{ url('/upload') }}" method="POST" enctype="multipart/form-data">
        @csrf

        {{-- data transaksi & keuangan --}}
        <section class="sg-card sg-upload-card">
            <h2 class="sg-upload-card__title">1. Data Transaksi &amp; Keuangan</h2>

            <input type="hidden" name="marketplace" value="shopee">
                <div class="sg-marketplace-fixed" aria-label="Marketplace">
                    Marketplace: <strong>Shopee</strong>
                </div>

            <label class="sg-dropzone" id="csvDropzone" for="csvFileInput">
                <input type="file" id="csvFileInput" name="report_file" accept=".csv,.xlsx,.xls" hidden>
                <span class="sg-dropzone__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M12 16V4m0 0l-4 4m4-4l4 4M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3"
                              stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
                <span class="sg-dropzone__text" id="csvDropzoneText">
                    Seret file CSV / Excel di sini atau klik untuk memilih
                </span>
            </label>
        </section>

        {{-- bukti pendukung --}}
        <section class="sg-card sg-upload-card">
            <h2 class="sg-upload-card__title">2. Bukti Pendukung</h2>

            <div class="sg-evidence-grid">
                <label class="sg-evidence-box" for="evidenceProduct">
                    <input type="file" id="evidenceProduct" name="evidence_product" accept="image/*" hidden>
                    <span class="sg-evidence-box__label" data-default="Foto Produk Asli">Foto Produk Asli</span>
                </label>

                <label class="sg-evidence-box" for="evidenceUnboxing">
                    <input type="file" id="evidenceUnboxing" name="evidence_unboxing" accept="image/*,video/*" hidden>
                    <span class="sg-evidence-box__label" data-default="Foto/Video Unboxing">Foto/Video Unboxing</span>
                </label>

                <label class="sg-evidence-box" for="evidenceReceipt">
                    <input type="file" id="evidenceReceipt" name="evidence_receipt" accept="image/*,.pdf" hidden>
                    <span class="sg-evidence-box__label" data-default="Resi / Chat (Opsional)">Resi / Chat (Opsional)</span>
                </label>
            </div>
        </section>

        {{-- catatan untuk AI --}}
        <section class="sg-card sg-upload-card">
            <h2 class="sg-upload-card__title">3. Catatan untuk AI (Opsional)</h2>
            <textarea
                name="ai_notes"
                id="aiNotes"
                class="sg-textarea"
                rows="3"
                placeholder="Contoh: Tolong cek selisih potongan ongkir retur pada pesanan ini..."
            ></textarea>
        </section>

        <button type="submit" class="sg-btn-analyze" id="btnAnalyzeAI">
            Analisis dengan Agen AI
        </button>
    </form>

    {{-- status proses AI --}}
    <aside class="sg-card sg-status-card" aria-label="Status Proses AI">
        <h2 class="sg-status-card__title">Status Proses AI</h2>

        <ol class="sg-stepper" id="aiProcessStepper">
            <li class="sg-step is-pending" data-step="1">
                <span class="sg-step__dot" aria-hidden="true"></span>
                <div class="sg-step__body">
                    <div class="sg-step__title">Membaca laporan CSV</div>
                    <div class="sg-step__status">Menunggu</div>
                </div>
            </li>

            <li class="sg-step is-pending" data-step="2">
                <span class="sg-step__dot" aria-hidden="true"></span>
                <div class="sg-step__body">
                    <div class="sg-step__title">Menghitung selisih rupiah</div>
                    <div class="sg-step__status">Menunggu</div>
                </div>
            </li>

            <li class="sg-step is-pending" data-step="3">
                <span class="sg-step__dot" aria-hidden="true"></span>
                <div class="sg-step__body">
                    <div class="sg-step__title">Memeriksa kecocokan bukti</div>
                    <div class="sg-step__status">Menunggu</div>
                </div>
            </li>

            <li class="sg-step is-pending" data-step="4">
                <span class="sg-step__dot" aria-hidden="true"></span>
                <div class="sg-step__body">
                    <div class="sg-step__title">Menyusun draf PDF banding</div>
                    <div class="sg-step__status">Menunggu</div>
                </div>
            </li>

            <li class="sg-step is-pending" data-step="5">
                <span class="sg-step__dot" aria-hidden="true"></span>
                <div class="sg-step__body">
                    <div class="sg-step__title">Masuk ke Perlu Persetujuan</div>
                    <div class="sg-step__status">Menunggu</div>
                </div>
            </li>
        </ol>
    </aside>
</div>

<div class="sg-card sg-pdf-card" id="uploadPdfPreviewCard" hidden>
    <div class="sg-pdf-card__head">
        <h3>Draf PDF Banding</h3>
        <span class="sg-pdf-card__status">Siap Ditinjau</span>
    </div>

    <div class="sg-pdf-card__body">
        <div class="sg-pdf-card__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none">
                <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                <path d="M14 3v5h5M9 13h6M9 17h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </div>

        <div class="sg-pdf-card__meta">
            <strong id="uploadPdfFilename">Draf_Banding_Shopee.pdf</strong>
            <p>Draf surat pernyataan banding beserta lampiran bukti telah selesai disusun AI.</p>
        </div>
    </div>

    <div class="sg-pdf-card__actions">
        <a href="#" id="uploadPdfViewBtn" class="sg-btn-pdf sg-btn-pdf--outline" target="_blank" rel="noopener">
            Lihat Preview
        </a>
        <a href="#" id="uploadPdfDownloadBtn" class="sg-btn-pdf sg-btn-pdf--primary" download>
            Unduh PDF
        </a>
    </div>
</div>
@endsection
