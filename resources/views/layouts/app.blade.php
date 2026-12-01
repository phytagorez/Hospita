<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="referrer" content="strict-origin-when-cross-origin">
        <link rel="icon" href="{{ asset('images/hospia-mark.png') }}" type="image/png" sizes="192x192">
        <link rel="apple-touch-icon" href="{{ asset('images/hospia-mark.png') }}">
        @yield('head')
        @stack('head')
    </head>
    <body class="font-sans antialiased">
        @yield('content')
        @stack('scripts')
    </body>
</html>
