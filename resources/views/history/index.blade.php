@extends('layouts.app')

@section('title', 'Riwayat & Arsip — SengketaGuard AI')

@section('content')
@php
    $archiveCases = $archiveCases ?? [];
    $isArchivePlaceholder = count($archiveCases) === 0;
@endphp

<div
    class="sg-history"
    id="sgHistoryPage"
    data-cases='@json($archiveCases)'
    data-placeholder="{{ $isArchivePlaceholder ? '1' : '0' }}"
    data-export-url="{{ url('/history/export') }}"
>
    {{-- header & ekspor rekap bulanan --}}
    <header class="sg-history__header">
        <div>
            <h1 class="sg-history__title">Riwayat &amp; Arsip</h1>
            <p class="sg-history__subtitle">Lemari arsip digital &amp; audit trail semua kasus sengketa yang telah selesai</p>
        </div>

        <div class="sg-history__toolbar">
            <div class="sg-history__search-wrap">
                <input
                    type="search"
                    id="historySearchInput"
                    class="sg-history__search"
                    placeholder="Cari ID Kasus, nomor tiket..."
                    aria-label="Cari ID Kasus atau nomor tiket"
                >
            </div>

            <select id="historyStatusSelect" class="sg-history__select" aria-label="Filter status arsip">
                <option value="all">Semua Status</option>
                <option value="funds_recovered">Dana Dipulihkan</option>
                <option value="appeal_rejected">Banding Ditolak</option>
                <option value="closed">Ditutup</option>
            </select>

            <div class="sg-export-wrap">
                <button type="button" class="sg-btn-export" id="btnOpenExportPopover" aria-expanded="false">
                    ⬇ Ekspor Rekap Bulanan
                </button>

                <div class="sg-export-popover" id="exportMonthPopover" hidden>
                    <label for="exportMonthInput" class="sg-export-popover__label">
                        Pilih Bulan (Dana Dipulihkan &amp; Banding Ditolak)
                    </label>
                    <input
                        type="month"
                        id="exportMonthInput"
                        class="sg-export-popover__input"
                        value="2026-12"
                    >
                    <div class="sg-export-popover__hint" id="exportMonthPreview">
                        0 kasus siap diunduh
                    </div>
                    <div class="sg-export-popover__actions">
                        <button type="button" class="sg-export-popover__cancel" id="btnCancelExport">Batal</button>
                        <button type="button" class="sg-export-popover__confirm" id="btnConfirmExport">Unduh Rekap</button>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- 3 kartu KPI --}}
    <section class="sg-history__kpis" aria-label="Ringkasan Arsip">
        <article class="sg-history-kpi">
            <div class="sg-history-kpi__label">Total Arsip</div>
            <div class="sg-history-kpi__value" id="kpiTotalArchive">{{ $isArchivePlaceholder ? '—' : '0 Kasus' }}</div>
            <div class="sg-history-kpi__meta">
                {{ $isArchivePlaceholder ? 'Menunggu data arsip' : 'Telah selesai & diarsipkan' }}
            </div>
        </article>

        <article class="sg-history-kpi">
            <div class="sg-history-kpi__label">Dana Dipulihkan</div>
            <div class="sg-history-kpi__value" id="kpiArchiveRecovered">{{ $isArchivePlaceholder ? 'Rp —' : 'Rp 0' }}</div>
            <div class="sg-history-kpi__meta" id="kpiArchiveRecoveredMeta">
                {{ $isArchivePlaceholder ? 'Belum ada data' : 'Berhasil dipulihkan dari 0 kasus' }}
            </div>
        </article>

        <article class="sg-history-kpi">
            <div class="sg-history-kpi__label">Banding Ditolak / Ditutup</div>
            <div class="sg-history-kpi__value" id="kpiArchiveRejected">{{ $isArchivePlaceholder ? '—' : '0 Kasus' }}</div>
            <div class="sg-history-kpi__meta">Kasus ditolak atau dibatalkan owner</div>
        </article>
    </section>

    {{-- arsip kasus sengketa --}}
    <section class="sg-history__card" aria-label="Arsip Kasus Sengketa & Audit Trail">
        <h2 class="sg-history__card-title">Arsip Kasus Sengketa &amp; Audit Trail</h2>

        <nav class="sg-history__pills" id="historyFilterPills" aria-label="Filter Pill Arsip">
            <button type="button" class="sg-history-pill is-active" data-filter="all">
                Semua (<span data-hcount="all">0</span>)
            </button>
            <button type="button" class="sg-history-pill" data-filter="funds_recovered">
                Dana Dipulihkan (<span data-hcount="funds_recovered">0</span>)
            </button>
            <button type="button" class="sg-history-pill" data-filter="appeal_rejected">
                Banding Ditolak (<span data-hcount="appeal_rejected">0</span>)
            </button>
            <button type="button" class="sg-history-pill" data-filter="closed">
                Ditutup (<span data-hcount="closed">0</span>)
            </button>
        </nav>

        <div class="sg-history__table-wrap">
            <table class="sg-history-table">
                <thead>
                    <tr>
                        <th>ID Kasus</th>
                        <th>Toko ↔ Pembeli</th>
                        <th>Nilai</th>
                        <th>Status</th>
                        <th>No. Tiket &amp; Waktu Kirim</th>
                        <th>Disetujui Oleh</th>
                        <th>Dokumen</th>
                    </tr>
                </thead>
                <tbody id="historyTableBody"></tbody>
            </table>
        </div>

        <div class="sg-history__empty" id="historyEmptyState" hidden>
            Belum ada arsip kasus sengketa untuk ditampilkan.
        </div>

        <footer class="sg-history__footer">
            <div class="sg-history__info" id="historyPaginationInfo">Menampilkan 0 dari 0 kasus</div>
            <div class="sg-history__pagination" id="historyPaginationControls"></div>
        </footer>
    </section>

    {{-- catatan audit kasus ditutup --}}
    <div class="sg-modal-backdrop" id="historyNoteModal" hidden aria-hidden="true">
        <div class="sg-modal" role="dialog" aria-modal="true" aria-labelledby="historyNoteTitle">
            <div class="sg-modal__head">
                <div>
                    <h2 class="sg-modal__title" id="historyNoteTitle">Catatan Audit Kasus</h2>
                    <div class="sg-modal__meta" id="historyNoteMeta"></div>
                </div>
                <button type="button" class="sg-modal__close" id="closeHistoryNoteModal" aria-label="Tutup catatan">✕</button>
            </div>
            <div class="sg-modal__info-card" style="margin-top: 16px;">
                <dl class="sg-summary-list" id="historyNoteBody"></dl>
            </div>
        </div>
    </div>
</div>
@endsection
