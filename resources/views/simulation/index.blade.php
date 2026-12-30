@extends('layouts.app')

@section('title', 'Simulasi Shopee — SengketaGuard AI')
@section('page-title', 'Simulasi Shopee')

@section('content')
@php
    $simulationTickets = $simulationTickets ?? [];
    $endpointPath = '/api/mock-shopee/dispute';
    $endpointFullUrl = url($endpointPath);
@endphp

<div
    class="sg-sim"
    id="sgSimulationPage"
    data-tickets='@json($simulationTickets)'
    data-endpoint-path="{{ $endpointPath }}"
    data-endpoint-url="{{ $endpointFullUrl }}"
>
    {{-- header --}}
    <header class="sg-sim__header">
        <div>
            <h1 class="sg-sim__title">Simulasi Shopee</h1>
            <p class="sg-sim__subtitle">
                Mock API &amp; Pusat Resolusi — Endpoint: POST <code>{{ $endpointPath }}</code>
            </p>
        </div>

        <div class="sg-sim__actions">
            <span class="sg-sim__status-badge" id="simWebhookBadge">
                <span class="sg-sim__dot" aria-hidden="true"></span>
                Webhook Aktif
            </span>

            <button type="button" class="sg-sim__btn sg-sim__btn--ghost" id="btnResetSimDemo">
                Reset Demo
            </button>

            <button type="button" class="sg-sim__btn sg-sim__btn--yellow" id="btnCopyEndpoint">
                Salin Endpoint
            </button>
        </div>
    </header>

    {{-- 2 kartu KPI --}}
    <section class="sg-sim__kpis" aria-label="Ringkasan Simulasi Shopee">
        <article class="sg-sim-kpi">
            <div class="sg-sim-kpi__label">Tiket Masuk</div>
            <div class="sg-sim-kpi__value" id="simTicketCount">0 Tiket</div>
            <div class="sg-sim-kpi__meta">Banding diterima via Webhook API</div>
        </article>

        <article class="sg-sim-kpi">
            <div class="sg-sim-kpi__label">Lampiran PDF Terkirim</div>
            <div class="sg-sim-kpi__value" id="simPdfCount">0 Dokumen</div>
            <div class="sg-sim-kpi__meta">Verifikasi berkas &amp; bukti digital</div>
        </article>
    </section>

    {{-- kotak masuk customer care --}}
    <section class="sg-sim__inbox-card" aria-label="Kotak Masuk Customer Care">
        <div class="sg-sim__inbox-bar"></div>

        <div class="sg-sim__inbox-head">
            <h2 class="sg-sim__inbox-title">Kotak Masuk Customer Care</h2>
            <p class="sg-sim__inbox-subtitle">
                Mensimulasikan respons platform e-commerce menerima draf banding AI dari SengketaGuard
            </p>
        </div>

        <div class="sg-sim__ticket-list" id="simTicketList"></div>

        <div class="sg-sim__empty" id="simEmptyState">
            Belum ada tiket masuk. Data akan muncul setelah laporan disetujui owner dan dikirim ke Mock API.
        </div>

        <footer class="sg-sim__log" id="simRealtimeLog">
            Log Simulasi Real-Time: Menunggu payload POST {{ $endpointPath }}
        </footer>
    </section>
</div>
@endsection
