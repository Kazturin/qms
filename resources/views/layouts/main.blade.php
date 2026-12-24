<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Электронды кезек</title>

        <meta name="csrf-token" content="{{ csrf_token() }}">
        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,600&display=swap" rel="stylesheet" />
        <link rel="shortcut icon" href="{{ setting_url('favicon', asset('favicon.ico')) }}">
        @vite('resources/css/app.css')
        @livewireStyles
        
        @stack('headScript')
    </head>
    <body class="antialiased h-screen">


          @yield('content')

      

       @stack('scripts')

    </body>
</html>
