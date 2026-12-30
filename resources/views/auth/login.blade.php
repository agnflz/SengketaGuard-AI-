@extends('layouts.app')

@section('title', 'Masuk — SengketaGuard AI')
@section('body-class', 'auth-page')
@section('hide-nav', true)

@section('content')
<div class="auth-layout">
    <aside class="auth-brand">
        <div class="brand-logo">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 2.5L4.5 5.8v5.9c0 5 3.2 9.4 7.5 10.8 4.3-1.4 7.5-5.8 7.5-10.8V5.8L12 2.5Z"
                      stroke="#eed17a" stroke-width="2" stroke-linejoin="round" />
                <path d="M8.8 12.1l2.2 2.2 4.3-4.5"
                      stroke="#eed17a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span>SengketaGuard AI</span>
        </div>

        <div class="brand-hero">
            <h1>Pantau dan banding sengketa marketplace dengan Agen AI.</h1>
            <p>Semua bukti, selisih rupiah, dan draf banding di satu tempat.</p>
        </div>
    </aside>

    <section class="auth-panel">

        <div class="login-card">
            <div class="login-header">
                <h2>Masuk</h2>
                <p>Lanjutkan ke dasbor SengketaGuard AI Anda.</p>
            </div>

            <form id="loginForm">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input id="email" type="email" placeholder="nama@perusahaan.com" required>
                </div>

                <div class="form-group">
                    <label for="password">Kata Sandi</label>
                    <input id="password" type="password" placeholder="Masukkan kata sandi" required>
                </div>

                <div class="form-meta">
                    <a href="#" class="link-muted" id="forgotPasswordLink">Lupa kata sandi?</a>
                </div>

                <button type="submit" class="btn-primary-yellow btn-squishy">Masuk</button>
            </form>

            <div class="auth-footer">
                Belum punya akun? <a href="/register" id="registerLink">Daftar</a>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('loginForm');
        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                window.location.href = '/dashboard';
            });
        }

        const forgotLink = document.getElementById('forgotPasswordLink');
        if (forgotLink) {
            forgotLink.addEventListener('click', (e) => {
                e.preventDefault();
                alert('Fitur reset kata sandi (dummy) belum dihubungkan ke backend.');
            });
        }
    });
</script>
@endpush
