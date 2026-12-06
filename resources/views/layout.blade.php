<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · DapurVilla</title>
    <link rel="icon" href="/images/dapur-villa/logo.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brand-cream font-sans text-brand-body antialiased">
    @yield('content')
</body>
</html>
