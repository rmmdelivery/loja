<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=AW-784388007"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());

        gtag('config', 'AW-784388007');
    </script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased" x-data>
    <div class="min-h-screen bg-gray-100 flex flex-col">

        {{-- Cabeçalho de navegação --}}
        @if(empty($hideNav))
        <div class="sticky top-0 z-40">
            @include('layouts.navigation')
        </div>
        @endif

        {{-- Header opcional (por página) --}}
        @isset($header)
            <header class="bg-white shadow-sm">
                <div class="max-w-7xl mx-auto py-2 px-4 sm:py-3 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </header>
        @endisset

        {{-- Conteúdo principal --}}
        <main class="flex-grow pb-6 sm:pb-8">
            @isset($slot)
                {{ $slot }}
            @else
                @yield('content')
            @endisset
        </main>

        @auth
            @if(auth()->user()->must_change_password)
                <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 p-4">
                    <div class="w-full max-w-md rounded-xl bg-white shadow-2xl">
                        <div class="border-b px-6 py-4">
                            <h3 class="text-lg font-semibold text-gray-900">Troca obrigatoria de senha</h3>
                            <p class="mt-1 text-sm text-gray-600">Este e seu primeiro acesso. Defina uma nova senha para continuar.</p>
                        </div>

                        <form method="POST" action="{{ route('first-access.password.update') }}" class="space-y-4 px-6 py-5">
                            @csrf

                            <div>
                                <label for="first_access_password" class="block text-sm font-medium text-gray-700">Nova senha</label>
                                <input id="first_access_password" type="password" name="password" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required autocomplete="new-password">
                            </div>

                            <div>
                                <label for="first_access_password_confirmation" class="block text-sm font-medium text-gray-700">Confirmar nova senha</label>
                                <input id="first_access_password_confirmation" type="password" name="password_confirmation" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required autocomplete="new-password">
                            </div>

                            @if ($errors->has('password'))
                                <p class="text-sm text-red-600">{{ $errors->first('password') }}</p>
                            @endif

                            <div class="pt-2">
                                <button type="submit" class="inline-flex w-full items-center justify-center rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                                    Salvar nova senha
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        @endauth

    </div>
</body>
</html>
