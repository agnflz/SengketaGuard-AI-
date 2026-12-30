@extends('layouts.landing')

@section('title', 'SengketaGuard AI — Banding Sengketa Marketplace')

@section('content')
    {{-- HERO --}}
    <section class="lp-hero">
        <div class="lp-hero__bg-shape lp-hero__bg-shape--left" data-parallax="0.22" aria-hidden="true"></div>
        <div class="lp-hero__bg-shape lp-hero__bg-shape--right" data-parallax="-0.18" aria-hidden="true"></div>

        <div class="lp-container lp-hero__inner">
            <div class="lp-hero__copy">
                <span class="lp-pill" data-hero-anim>Agen AI Sengketa Marketplace</span>
                <h1 data-hero-anim>
                    Banding sengketa marketplace, diperiksa Agen AI.
                </h1>
                <p data-hero-anim>
                    Unggah laporan transaksi, biarkan AI menghitung selisih rupiah dan menyusun draf banding.
                    Anda yang memutuskan.
                </p>
            </div>
        </div>
    </section>

    {{-- FITUR --}}
    <section id="fitur" class="lp-section lp-section--cream">
        <div class="lp-dots-decor" data-parallax="0.12" aria-hidden="true"></div>

        <div class="lp-container">
            <div class="lp-section__head" data-reveal>
                <h2>Fitur</h2>
                <p>Empat cara utama untuk memeriksa dan membanding sengketa.</p>
            </div>

            <div class="lp-grid-4">
                <article class="lp-feature-card" data-card-anim data-parallax-card="-14" style="--badge-bg:#ece4ff; --badge-fg:#6d4aff;">
                    <div class="lp-feature-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M12 16V4m0 0-4 4m4-4 4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <h3>Unggah Data</h3>
                    <p>Impor laporan CSV atau Excel dari marketplace Anda.</p>
                </article>

                <article class="lp-feature-card" data-card-anim data-parallax-card="12" style="--badge-bg:#d9f5f2; --badge-fg:#0f8a7d;">
                    <div class="lp-feature-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                            <path d="M14 3v5h5M9 13h6M9 17h4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <h3>Kasus Sengketa</h3>
                    <p>Pantau setiap kasus dan nilai selisihnya.</p>
                </article>

                <article class="lp-feature-card" data-card-anim data-parallax-card="-10" style="--badge-bg:#ffe6df; --badge-fg:#d4573b;">
                    <div class="lp-feature-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M4 7h16M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                            <path d="M10 11h4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <h3>Riwayat &amp; Arsip</h3>
                    <p>Simpan dan cari kembali semua banding lama.</p>
                </article>

                <article class="lp-feature-card" data-card-anim data-parallax-card="14" style="--badge-bg:#e2e8ff; --badge-fg:#3b5bdb;">
                    <div class="lp-feature-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/>
                            <path d="m10 8.5 6 3.5-6 3.5v-7Z" fill="currentColor"/>
                        </svg>
                    </div>
                    <h3>Simulasi Shopee</h3>
                    <p>Coba alur banding dengan data contoh Shopee.</p>
                </article>
            </div>
        </div>
    </section>

        {{-- CARA KERJA --}}
    <section id="cara-kerja" class="lp-section lp-section--yellow">
        <div class="lp-container">
            <div class="lp-section__head" data-reveal>
                <h2>Cara Kerja</h2>
                <p>Anda tetap memutuskan. AI hanya mengirim setelah Anda setuju.</p>
            </div>

            <div class="lp-grid-4">
                <article class="lp-step-card" data-step-anim style="--badge-bg:#e3ecff; --badge-fg:#3b5bdb;">
                    <div class="lp-step-card__top">
                        <div class="lp-step-card__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M12 16V4m0 0-4 4m4-4 4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <span class="lp-step-card__num">01</span>
                    </div>
                    <h3>Unggah data</h3>
                    <p>Impor laporan transaksi dan bukti.</p>
                </article>

                <article class="lp-step-card" data-step-anim style="--badge-bg:#d9f5f2; --badge-fg:#0f8a7d;">
                    <div class="lp-step-card__top">
                        <div class="lp-step-card__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/>
                                <path d="m20 20-3.6-3.6M11 8v6M8 11h6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <span class="lp-step-card__num">02</span>
                    </div>
                    <h3>AI memeriksa</h3>
                    <p>Agen AI memeriksa selisih dan menyusun PDF.</p>
                </article>

                <article class="lp-step-card" data-step-anim style="--badge-bg:#ffe6df; --badge-fg:#d4573b;">
                    <div class="lp-step-card__top">
                        <div class="lp-step-card__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M9 12.2 11.2 14.4 15.6 9.8" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M12 3.5 5.5 6.4v5.2c0 4.4 2.8 8.3 6.5 9.6 3.7-1.3 6.5-5.2 6.5-9.6V6.4L12 3.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <span class="lp-step-card__num">03</span>
                    </div>
                    <h3>Anda memverifikasi</h3>
                    <p>Setujui atau tolak laporan AI Anda.</p>
                </article>

                <article class="lp-step-card" data-step-anim style="--badge-bg:#ece4ff; --badge-fg:#6d4aff;">
                    <div class="lp-step-card__top">
                        <div class="lp-step-card__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M21 3 10 14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                <path d="m21 3-6.5 18-3.5-7-7-3.5L21 3Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <span class="lp-step-card__num">04</span>
                    </div>
                    <h3>Kirim dan arsipkan</h3>
                    <p>Setelah disetujui, kirim ke webhook dan arsipkan.</p>
                </article>
            </div>
        </div>
    </section>
@endsection
