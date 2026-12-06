<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk Administrator · Dapur Villa</title>
    <link rel="icon" href="/images/dapur-villa/logo.png">
    @filamentStyles
    @vite(['resources/css/admin-login.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-brand-cream font-sans text-brand-body antialiased">
    {{ $slot }}
    @filamentScripts(withCore: true)
</body>
</html>
