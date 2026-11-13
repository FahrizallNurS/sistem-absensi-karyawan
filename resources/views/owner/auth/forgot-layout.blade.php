<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f5f7fc">
    <title>Lupa Password | Sistem Presensi Owner</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('owner/css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('owner/css/forgot-password.css') }}?v=8">
    @livewireStyles
</head>
<body class="owner-login-body">
    {{ $slot }}
    @livewireScripts
</body>
</html>
