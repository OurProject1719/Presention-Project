<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Absensi - PT Rakit Teknologi Sembada')</title>
    <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 46 52'%3E%3Cpolygon points='4,4 42,4 42,39 31,48 4,48' fill='%23FFFFFF' stroke='%2316A34A' stroke-width='3'/%3E%3Ccircle cx='15.5' cy='14' r='4.4' fill='%2316A34A'/%3E%3Cpolygon points='11.5,21.5 19.5,21.5 19.5,39.5 11.5,36.5' fill='%2314429A'/%3E%3Cpolygon points='24.5,13.5 32.5,11.2 32.5,39.8 24.5,42.5' fill='%2314429A'/%3E%3Cpolygon points='20.2,20.5 37.8,19.3 36.5,24.8 20.2,25.5' fill='%2314429A'/%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 text-slate-800 antialiased min-h-screen">
    @yield('content')

    @stack('scripts')
</body>

</html>