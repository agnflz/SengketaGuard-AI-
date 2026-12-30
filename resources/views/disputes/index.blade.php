@extends('layouts.app')

@section('title', 'Kasus Sengketa — SengketaGuard AI')

@section('content')
@php
    $disputeCases = $disputeCases ?? [];
    $isDisputePlaceholder = count($disputeCases) === 0;
@endphp

<div
    class="sg-disputes"
    id="sgDisputesPage"
    data-cases='@json($disputeCases)'
    data-placeholder="{{ $isDisputePlaceholder ? '1' : '0' }}"
    data-approval-url="{{ url('/approval') }}"
    data-upload-url="{{ url('/upload') }}"
    data-archive-url="{{ url('/history') }}"
    data-simulation-url="{{ url('/simulation') }}"
>
    {{-- header --}}
    <header class="sg-disputes__banner">
        <h1 class="sg-disputes__title">Kasus Sengketa</h1>
        <p class="sg-disputes__subtitle">Kelola, lacak dan tinjau semua sengketa transaksi yang sedang berjalan</p>
    </header>

    {{-- 3 kartu KPI --}}
    <section class="sg-disputes__kpis" aria-label="Ringkasan Kasus Sengketa">
        <article class="sg-dispute-kpi">
            <div class="sg-dispute-kpi__label">Kasus Aktif</div>
            <div class="sg-dispute-kpi__value" id="kpiActiveCases">{{ $isDisputePlaceholder ? '—' : '0' }}</div>
            <div class="sg-dispute-kpi__meta">
                {{ $isDisputePlaceholder ? 'Menunggu data owner' : 'Diinput oleh owner' }}
            </div>
        </article>

        <article class="sg-dispute-kpi">
            <div class="sg-dispute-kpi__label">Perlu Persetujuan</div>
            <div class="sg-dispute-kpi__value" id="kpiPendingApproval">{{ $isDisputePlaceholder ? '—' : '0' }}</div>
            <div class="sg-dispute-kpi__meta">
                {{ $isDisputePlaceholder ? 'Belum ada antrean' : 'Menunggu keputusan Anda' }}
            </div>
        </article>

        <article class="sg-dispute-kpi">
            <div class="sg-dispute-kpi__label">Dana Dipulihkan</div>
            <div class="sg-dispute-kpi__value" id="kpiRecoveredFunds">{{ $isDisputePlaceholder ? 'Rp —' : 'Rp 0' }}</div>
            <div class="sg-dispute-kpi__meta" id="kpiRecoveredMeta">
                {{ $isDisputePlaceholder ? 'Belum ada data' : 'Dari 0 kasus selesai' }}
            </div>
        </article>
    </section>

    {{-- status pills --}}
    <nav class="sg-disputes__filters" id="disputeFilterBar" aria-label="Filter Status Kasus">
        <button type="button" class="sg-filter-pill is-active" data-filter="all">
            Semua (<span data-count="all">0</span>)
        </button>
        <button type="button" class="sg-filter-pill" data-filter="pending_approval">
            Perlu Persetujuan (<span data-count="pending_approval">0</span>)
        </button>
        <button type="button" class="sg-filter-pill" data-filter="awaiting_evidence">
            Menunggu Bukti (<span data-count="awaiting_evidence">0</span>)
        </button>
        <button type="button" class="sg-filter-pill" data-filter="appeal_sent">
            Banding Dikirim (<span data-count="appeal_sent">0</span>)
        </button>
        <button type="button" class="sg-filter-pill" data-filter="funds_recovered">
            Dana Dipulihkan (<span data-count="funds_recovered">0</span>)
        </button>
        <button type="button" class="sg-filter-pill" data-filter="closed">
            Ditutup (<span data-count="closed">0</span>)
        </button>
    </nav>

    {{-- daftar kasus sengketa --}}
    <section class="sg-disputes__table-card" aria-label="Daftar Kasus Sengketa">
        <h2 class="sg-disputes__table-title">Daftar Kasus Sengketa</h2>

        <div class="sg-disputes__table-wrap">
            <table class="sg-disputes-table">
                <thead>
                    <tr>
                        <th>ID Kasus</th>
                        <th>Toko ↔ Pembeli</th>
                        <th>Jenis Masalah</th>
                        <th>Nilai Sengketa</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="disputeTableBody"></tbody>
            </table>
        </div>

        <div class="sg-disputes__empty" id="disputeEmptyState" hidden>
            Tidak ada kasus sengketa pada filter ini.
        </div>

        <footer class="sg-disputes__footer">
            <div class="sg-disputes__pagination-info" id="disputePaginationInfo">
                Menampilkan 0–0 dari 0 kasus
            </div>
            <div class="sg-disputes__pagination" id="disputePaginationControls"></div>
        </footer>
    </section>

    {{-- detail kasus --}}
    <div class="sg-modal-backdrop" id="disputeDetailModal" hidden aria-hidden="true">
        <div class="sg-modal" role="dialog" aria-modal="true" aria-labelledby="modalCaseTitle">
            <div class="sg-modal__head">
                <div>
                    <h2 class="sg-modal__title" id="modalCaseTitle">Detail Kasus</h2>
                    <div class="sg-modal__sub-row">
                        <span class="sg-status-chip" id="modalStatusChip"></span>
                        <span class="sg-modal__meta" id="modalTicketMeta"></span>
                    </div>
                </div>
                <button type="button" class="sg-modal__close" id="closeDisputeModal" aria-label="Tutup detail kasus">✕</button>
            </div>

            <section class="sg-modal__timeline-section">
                <h3 class="sg-modal__section-title">Linimasa Proses</h3>
                <div class="sg-timeline" id="modalTimeline"></div>
            </section>

            <div class="sg-modal__cards">
                <section class="sg-modal__info-card">
                    <h3 class="sg-modal__card-title">Ringkasan Kasus</h3>
                    <dl class="sg-summary-list" id="modalSummaryList"></dl>
                </section>

                <section class="sg-modal__info-card">
                    <h3 class="sg-modal__card-title">Berkas PDF Final</h3>
                    <div class="sg-pdf-box" id="modalPdfName"></div>
                    <div class="sg-pdf-btn-row">
                        <button type="button" class="sg-btn-navy" id="modalViewPdfBtn">Lihat PDF</button>
                        <button type="button" class="sg-btn-yellow" id="modalDownloadPdfBtn">Unduh</button>
                    </div>
                    <a href="{{ url('/simulation') }}" class="sg-modal__sim-link" id="modalSimulationLink">
                        Lihat di Simulasi Shopee →
                    </a>
                </section>
            </div>

            <hr class="sg-modal__divider">

            <div class="sg-modal__demo-footer">
                <div class="sg-modal__demo-label">Simulasi Hasil Akhir (Khusus Demo):</div>
                <div class="sg-modal__demo-actions">
                    <button type="button" class="sg-btn-demo-recover" id="btnMarkRecovered">
                        Tandai Dana Dipulihkan
                    </button>
                    <button type="button" class="sg-btn-demo-closed" id="btnMarkClosed">
                        Tandai Ditolak (Ditutup)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
