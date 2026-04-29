{{-- resources/views/layouts/guest.blade.php --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'Laravel') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased bg-gradient-to-b from-gray-100 via-gray-50 to-white">
        <div class="min-h-screen flex flex-col justify-center items-center px-3 py-6 sm:px-4 sm:py-8">
            {{-- REMOVIDO: bloco do logo padrão do Breeze --}}
            <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white/95 px-4 py-5 shadow-lg backdrop-blur sm:px-6 sm:py-6">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
