<!doctype html>
<html lang="ar" dir="rtl" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f5b45">
    <title>@yield('title', 'تسجيل الدخول | EV Yemen')</title>
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.rtl.min.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('admin/css/ev-yemen.css') }}">
    @stack('styles')
</head>
<body class="ev-login-page" data-page="login">
    <div id="evApp"></div>
    <script>
        window.EV_ADMIN_BASE = @json(url('/admin'));
        window.EV_LOGIN_ERRORS = @json($errors->all());
    </script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"></script>
    <script src="{{ asset('adminlte/dist/js/adminlte.min.js') }}"></script>
    <script src="{{ asset('admin/js/ev-yemen-admin.js') }}"></script>
    @stack('scripts')
</body>
</html>
