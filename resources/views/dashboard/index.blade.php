@extends('layouts.app')

@section('title', 'Dashboard — SengketaGuard AI')
@section('page-title', 'Dashboard')

@section('content')
@php
    $dashboardCases = $dashboardCases ?? $deadlineCases ?? [];
@endphp

<div
    class="sg-dash"
    id="sgDashboardPage"
    data-cases='@json($dashboardCases)'
    data-approval-url="{{ url('/approval') }}"
>
    {{-- bagian atas --}}
    <section class="sg-dash__kpis" aria-label="Ringkasan Sengketa">
        <article class="sg-card sg-kpi">
            <h2 class="sg-kpi__title">Total Kasus Aktif</h2>
            <div class="sg-kpi__placeholder sg-kpi__placeholder--icon" id="dashActiveCasesBox">
                <span class="sg-folder-icon" aria-hidden="true">📁</span>
                <span class="sg-kpi__empty-text" id="dashActiveCasesText">Menunggu data toko</span>
            </div>
        </article>

        <article class="sg-card sg-kpi">
            <h2 class="sg-kpi__title">Perlu Persetujuan</h2>
            <div class="sg-kpi__placeholder sg-dashed-box" id="dashPendingApprovalBox">
                <span class="sg-kpi__empty-text" id="dashPendingApprovalText">Belum ada data</span>
            </div>
        </article>

        <article class="sg-card sg-kpi">
            <h2 class="sg-kpi__title">Dana Berhasil Dipulihkan</h2>
            <div class="sg-kpi__placeholder sg-dashed-box" id="dashRecoveredFundsBox">
                <span class="sg-kpi__empty-text" id="dashRecoveredFundsText">Belum ada data</span>
            </div>
        </article>
    </section>

    {{-- bagian tengah --}}
    <section class="sg-dash__main" aria-label="Analitik dan Tenggat Waktu">
        <article class="sg-card sg-chart-card">
            <h2 class="sg-chart-card__title">Grafik tren jumlah kasus retur/selisih Dana</h2>
            <div class="sg-chart-card__box sg-dashed-box" id="disputeTrendChartBox">
                <span class="sg-dashed-box__label">Gambar Grafik</span>
                <small class="sg-dashed-box__hint">Akan terisi setelah data diunggah oleh owner toko</small>
            </div>
        </article>

        <aside class="sg-card sg-deadline-card" aria-label="Peringatan tenggat waktu">
            <h2 class="sg-deadline-card__title">Peringatan<br>tenggat waktu</h2>
            <div class="sg-deadline-list" id="dashboardDeadlineList"></div>
            <div class="sg-deadline-empty sg-dashed-box" id="dashboardDeadlineEmpty" hidden>
                Belum ada kasus menunggu persetujuan
            </div>
        </aside>
    </section>
</div>
@endsection
