<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SengketaGuard AI — Banding Sengketa Marketplace')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    @stack('styles')
</head>

<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script src="{{ asset('js/landing.js') }}"></script>


<body class="landing-page">
    <header class="lp-header" id="lpHeader">
        <div class="lp-container lp-header__inner">
            <a href="{{ url('/') }}" class="brand-logo lp-brand">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 2.5L4.5 5.8v5.9c0 5 3.2 9.4 7.5 10.8 4.3-1.4 7.5-5.8 7.5-10.8V5.8L12 2.5Z"
                          stroke="#eed17a" stroke-width="2" stroke-linejoin="round" />
                    <path d="M8.8 12.1l2.2 2.2 4.3-4.5"
                          stroke="#eed17a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span>SengketaGuard AI</span>
            </a>

            <nav class="lp-nav" aria-label="Navigasi Landing">
                <a href="#fitur">Fitur</a>
                <a href="#cara-kerja">Cara Kerja</a>
                <a href="{{ url('/login') }}" class="lp-nav__cta">Masuk</a>
            </nav>
        </div>
    </header>

    <main class="lp-main">
        @yield('content')
    </main>

    <footer class="lp-footer" id="footer">
            <div class="lp-footer__top">
                <div class="lp-footer__brand">
                    <a href="{{ url('/') }}" class="brand-logo lp-brand">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 2.5L4.5 5.8v5.9c0 5 3.2 9.4 7.5 10.8 4.3-1.4 7.5-5.8 7.5-10.8V5.8L12 2.5Z"
                                  stroke="#eed17a" stroke-width="2" stroke-linejoin="round" />
                            <path d="M8.8 12.1l2.2 2.2 4.3-4.5"
                                  stroke="#eed17a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span>SengketaGuard AI</span>
                    </a>
                    <p>
                        Asisten AI untuk membantu pemilik toko memantau selisih dana, merapikan bukti,
                        dan menyiapkan draf banding dengan persetujuan manusia.
                    </p>
                </div>

                <div class="lp-footer__cols">
                    <div class="lp-footer__col">
                        <h4>Navigasi</h4>
                        <a href="#fitur">Fitur</a>
                        <a href="#cara-kerja">Cara Kerja</a>
                        <a href="{{ url('/login') }}">Masuk Dasbor</a>
                    </div>
                    <div class="lp-footer__col">
                        <h4>Alur Kerja</h4>
                        <a href="{{ url('/disputes') }}">Kasus Sengketa</a>
                        <a href="{{ url('/approval') }}">Approval AI</a>
                        <a href="{{ url('/simulation') }}">Simulasi Shopee</a>
                    </div>
                </div>
            </div>

            <div class="lp-footer__bottom">
                <span>&copy; {{ date('Y') }} SengketaGuard AI. Semua hak dilindungi.</span>
                <span>Human-in-the-Loop Marketplace Dispute Assistant</span>
            </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
    <script src="{{ asset('js/landing.js') }}"></script>
    @stack('scripts')
</body>
</html>
