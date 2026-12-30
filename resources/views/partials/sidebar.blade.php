<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sg-sidebar is-collapsed" id="appSidebar" aria-label="Sidebar Utama">
    <div class="sg-sidebar__header">
        <button type="button" class="sg-brand-toggle" id="sidebarLogoToggle" aria-expanded="false" aria-label="Buka atau tutup menu sidebar">
            <span class="sg-brand__circle" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <path d="M12 2.5L4.5 5.8v5.9c0 5 3.2 9.4 7.5 10.8 4.3-1.4 7.5-5.8 7.5-10.8V5.8L12 2.5Z"
                          stroke="#eed17a" stroke-width="2" stroke-linejoin="round" />
                    <path d="M8.8 12.1l2.2 2.2 4.3-4.5"
                          stroke="#eed17a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
            <span class="sg-brand__text">SengketaGuard AI</span>
        </button>
        <button type="button" class="sg-sidebar__close" id="sidebarClose" aria-label="Tutup menu">✕</button>
    </div>

    <nav class="sg-nav" aria-label="Menu Utama">
        <a href="{{ url('/dashboard') }}"
           class="sg-nav__item {{ request()->is('dashboard*') ? 'is-active' : '' }}">
            <span class="sg-nav__icon" aria-hidden="true">▦</span>
            <span class="sg-nav__label">Dasbor</span>
        </a>

        <a href="{{ url('/upload') }}"
           class="sg-nav__item {{ request()->is('upload*') ? 'is-active' : '' }}">
            <span class="sg-nav__icon" aria-hidden="true">⇪</span>
            <span class="sg-nav__label">Unggah Data</span>
        </a>

        <a href="{{ url('/disputes') }}"
           class="sg-nav__item {{ request()->is('disputes*') ? 'is-active' : '' }}">
            <span class="sg-nav__icon" aria-hidden="true">▤</span>
            <span class="sg-nav__label">Kasus Sengketa</span>
        </a>

        <a href="{{ url('/approval') }}"
           class="sg-nav__item {{ request()->is('approval*') ? 'is-active' : '' }}">
            <span class="sg-nav__icon" aria-hidden="true">✓</span>
            <span class="sg-nav__label">Perlu Persetujuan</span>
        </a>

        <a href="{{ url('/history') }}"
           class="sg-nav__item {{ request()->is('history*') ? 'is-active' : '' }}">
            <span class="sg-nav__icon" aria-hidden="true">▣</span>
            <span class="sg-nav__label">Riwayat &amp; Arsip</span>
        </a>

        <a href="{{ url('/simulation') }}"
           class="sg-nav__item {{ request()->is('simulation*') ? 'is-active' : '' }}">
            <span class="sg-nav__icon" aria-hidden="true">▷</span>
            <span class="sg-nav__label">Simulasi Shopee</span>
        </a>
    </nav>

    <div class="sg-sidebar__footer">
            <div class="sg-sidebar__footer">
        @php
            $sidebarPendingCount = $pendingApprovalCount ?? (isset($pendingCases) ? count($pendingCases) : 0);
        @endphp

        <div class="sg-perm-card" id="sidebarPermissionCard">
            <div class="sg-perm-card__title">Perlu Izin Anda</div>
            <p class="sg-perm-card__desc" id="sidebarPermissionText">
                @if ($sidebarPendingCount > 0)
                    {{ $sidebarPendingCount }} kasus menunggu persetujuan sebelum AI mengirim banding.
                @else
                    Belum ada kasus menunggu persetujuan sebelum AI mengirim banding.
                @endif
            </p>
            <a href="{{ url('/approval') }}" class="sg-perm-card__cta">Tinjau Kasus</a>
        </div>

        <a href="{{ url('/login') }}" class="sg-logout">
            <span class="sg-logout__icon" aria-hidden="true">↪</span>
            <span class="sg-logout__label">Keluar</span>
        </a>
    </div>

</aside>