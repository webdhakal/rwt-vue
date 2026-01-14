<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/images/favicon.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/favicon.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/images/favicon.png') }}">
    <meta name="msapplication-TileColor" content="#da532c">
    <meta name="theme-color" content="#ffffff">
    <title inertia>{{ config('app.name', 'Medisafe Supply') }}</title>
    @php
        $primary_color = '#0067c2';
    @endphp
    <style>
        .primary-bg {
            background: {{ $primary_color }} !important;
        }

        .primary-bg-hover:hover {
            background: {{ $primary_color }} !important;
        }

        .primary-bg-light {
            background: {{ $primary_color }}20 !important;
        }

        .primary-text {
            color: {{ $primary_color }} !important;
        }

        .primary-border {
            border-color: {{ $primary_color }} !important;
        }

        .primary-border-focus:focus {
            border-color: {{ $primary_color }}50 !important;
        }

        .primary-hover:hover {
            color: {{ $primary_color }} !important;
        }
    </style>

    @routes
    @vite(['resources/css/app.css', 'resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
</head>

<body class="font-sans antialiased">
    @inertia
</body>

</html>
