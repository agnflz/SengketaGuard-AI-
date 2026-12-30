@extends('layouts.app')

@section('title', 'Perlu Persetujuan — SengketaGuard AI')

@section('content')
@php
    $pendingCases = $pendingCases ?? [];
    $pendingCount = count($pendingCases);
    $firstCase = $pendingCases[0] ?? null;
@endphp

<div
    class="sg-approval"
    id="sgApprovalPage"
    data-cases='@json($pendingCases)'
>
    {{-- header --}}
    <header class="sg-approval__header">
        <div>
            <div class="sg-approval__title-row">
                <h1 class="sg-approval__title">Perlu Persetujuan</h1>
                <span class="sg-approval__badge" id="approvalBadgeCount" @if($pendingCount === 0) hidden @endif>
                    {{ $pendingCount }}
                </span>
            </div>
            <p class="sg-approval__subtitle">
                Ruang Gerbang Persetujuan (Human-in-the-Loop) — AI tidak akan mengirim banding tanpa izin Anda
            </p>
        </div>

        <div class="sg-approval__controls">
            <div class="sg-approval__summary" id="approvalSummaryPill">
                <span class="sg-approval__summary-dot" id="approvalSummaryCount">{{ $pendingCount }}</span>
                <span>Kasus Menunggu Keputusan Anda</span>
            </div>

            <div class="sg-approval__toolbar">
                <label class="sg-search-box">
                    <svg class="sg-search-box__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8" />
                        <path d="M20 20l-3.6-3.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                    <input type="search" id="approvalSearchInput" placeholder="Cari kasus..." aria-label="Cari kasus">
                </label>

                <select id="approvalSortSelect" class="sg-sort-select" aria-label="Urutkan kasus">
                    <option value="deadline_asc" selected>Urutkan: Tenggat Terdekat</option>
                    <option value="amount_desc">Nilai Tertinggi</option>
                    <option value="newest">Terbaru</option>
                </select>
            </div>
        </div>
    </header>

    {{-- main grid --}}
    <div class="sg-approval__grid">
        {{-- daftar antrean kasus --}}
        <section class="sg-card sg-queue-card" aria-label="Daftar Antrean Kasus">
            <div class="sg-queue-card__head">
                <h2 class="sg-queue-card__title">
                    Daftar Antrean Kasus (<span id="queueCountText">{{ $pendingCount }}</span>)
                </h2>
                <p class="sg-queue-card__desc">
                    Kasus yang telah selesai dianalisis AI &amp; tertahan menunggu keputusan Anda:
                </p>
            </div>

            <div class="sg-queue-list" id="approvalQueueList"></div>

            <div class="sg-empty-state" id="approvalQueueEmpty" @if($pendingCount > 0) hidden @endif>
                <strong>Belum ada kasus yang diinput</strong>
                <p>Kasus yang menunggu persetujuan AI akan muncul di sini setelah owner mengunggah data.</p>
            </div>
        </section>

        {{-- detail & kartu keputusan --}}
        <section class="sg-card sg-detail-card" aria-label="Detail dan Kartu Keputusan">
            <div class="sg-detail-card__head">
                <h2 class="sg-detail-card__title" id="detailHeading">Detail &amp; Kartu Keputusan</h2>
                <span class="sg-detail-card__amount" id="detailAmount"></span>
            </div>

            <div id="approvalDetailContent" @if(!$firstCase) hidden @endif>
                <div class="sg-detail-meta">
                    <div class="sg-detail-case" id="detailCaseTitle"></div>
                    <div class="sg-detail-buyer" id="detailBuyer"></div>
                </div>

                <div class="sg-ai-box">
                    <div class="sg-ai-recommendation">
                        <span>Rekomendasi AI:</span>
                        <strong class="sg-ai-chip" id="detailRecommendation"></strong>
                    </div>
                    <p class="sg-ai-analysis" id="detailAnalysis"></p>
                </div>

                <div class="sg-metrics-row">
                    <div>
                        <small>Nilai Sengketa:</small>
                        <strong id="detailDisputeValue"></strong>
                    </div>
                    <div>
                        <small>Potongan:</small>
                        <strong id="detailDeduction"></strong>
                    </div>
                    <div>
                        <small>Potensi Dana Kembali:</small>
                        <strong id="detailPotentialReturn"></strong>
                    </div>
                </div>

                <div class="sg-deadline-box">
                    <small>Tenggat Waktu:</small>
                    <strong id="detailDeadline"></strong>
                </div>

                <div class="sg-pdf-preview">
                    <div class="sg-pdf-preview__title" id="detailPdfName"></div>
                    <div class="sg-pdf-preview__card">
                        <div class="sg-pdf-icon" aria-hidden="true">📄</div>
                        <div>
                            <div class="sg-pdf-doc-title">SURAT PERNYATAAN BANDING SENGKETA - SengketaGuard AI</div>
                            <ol class="sg-pdf-items">
                                <li>Bukti Foto Pengiriman...</li>
                                <li>Bukti Video Unboxing...</li>
                                <li>Bukti Kerusakan Kurir...</li>
                            </ol>
                            <div class="sg-pdf-actions">
                                <a href="#" id="detailPdfDownload">Unduh PDF</a>
                                <span>/</span>
                                <a href="#" id="detailPdfFullscreen">Lihat Fullscreen</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sg-revision-box">
                    <label for="revisionNotes">Catatan Revisi untuk AI (opsional):</label>
                    <textarea id="revisionNotes" rows="2" placeholder="Tulis instruksi tambahan jika draf alasan perlu diperbaiki..."></textarea>
                </div>

                <div class="sg-decision-actions">
                    <button type="button" class="sg-btn-action sg-btn-cancel" id="btnRejectCase">
                        <span>⊗ Batalkan Kasus</span>
                        <small>Pindahkan ke Arsip (Ditutup)</small>
                    </button>

                    <button type="button" class="sg-btn-action sg-btn-revise" id="btnReviseCase">
                        <span>↻ Revisi Draf AI</span>
                        <small>Minta AI perbaiki draf</small>
                    </button>

                    <button type="button" class="sg-btn-action sg-btn-approve" id="btnApproveCase">
                        <span>✓ Setujui &amp; Kirim Banding</span>
                        <small>AI akan mengirim via API ke Shopee</small>
                    </button>
                </div>
            </div>

            <div class="sg-empty-state sg-empty-state--detail" id="approvalDetailEmpty" @if($firstCase) hidden @endif>
                <strong>Belum ada detail kasus</strong>
                <p>Pilih salah satu kasus di Daftar Antrean Kasus untuk melihat analisis dan kartu keputusan.</p>
            </div>
        </section>
    </div>
</div>
@endsection