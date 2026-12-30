<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SengketaGuard AI')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    @stack('styles')
</head>
<body class="@yield('body-class', 'app-page')">

@hasSection('hide-nav')
    <main class="main-content--auth">
        @yield('content')
    </main>
@else
    <div class="app-shell">
        @include('partials.sidebar')

        <div class="app-main-wrapper">
            <header class="app-topbar">
                <div class="topbar-actions">
                    @yield('topbar-actions')
                </div>
            </header>

            <main class="main-content">
                @yield('content')
            </main>
        </div>
    </div>
@endif

<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
