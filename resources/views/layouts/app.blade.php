<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', config('app.name', 'Laravel'))</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 antialiased">
        @php
            $navLink = fn (string $pattern) => request()->routeIs($pattern)
                ? 'rounded-lg bg-brand px-3 py-1.5 text-sm font-medium text-white'
                : 'rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900';
        @endphp

        <header class="sticky top-0 z-30 border-b-2 border-brand bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-6 py-3">
                <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold text-slate-900">
                    <img src="{{ asset('images/cotapro-icon.png') }}" alt="CotaPro" class="h-9 w-9">
                    <span class="leading-tight">
                        <span class="block">Cota<span class="text-brand">Pro</span></span>
                        <span class="block text-[10px] font-normal uppercase tracking-wide text-slate-500">HUB para Consórcios</span>
                    </span>
                </a>

                <nav class="flex flex-wrap items-center gap-1 text-sm">
                    <a href="{{ route('home') }}" class="{{ $navLink('home') }}">Buscar crédito</a>
                    <a href="{{ route('cartas.index') }}" class="{{ $navLink('cartas.*') }}">Catálogo</a>
                    <a href="{{ route('juncoes.index') }}" class="{{ $navLink('juncoes.*') }}">Junções</a>
                    <a href="{{ route('administradoras.index') }}" class="{{ $navLink('administradoras.*') }}">Administradoras</a>

                    @auth
                        <a href="{{ route('reservas.index') }}" class="{{ $navLink('reservas.index') }}">Minhas reservas</a>

                        <a href="{{ route('notificacoes.index') }}" class="{{ $navLink('notificacoes.*') }} inline-flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" class="h-4 w-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                            </svg>
                            Notificações
                            @php $naoLidas = auth()->user()->unreadNotifications()->count(); @endphp
                            @if ($naoLidas > 0)
                                <span class="inline-flex min-w-[1.25rem] justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-semibold text-white">{{ $naoLidas }}</span>
                            @endif
                        </a>

                        @if (auth()->user()->isAdmin())
                            <details class="group relative">
                                <summary class="flex cursor-pointer list-none items-center gap-1 rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 {{ request()->routeIs('admin.*') ? 'bg-slate-100 text-slate-900' : '' }}">
                                    Admin
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5 transition group-open:rotate-180">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </summary>

                                <div class="absolute right-0 z-40 mt-1 w-56 rounded-lg border border-slate-200 bg-white py-1.5 shadow-lg shadow-slate-900/10">
                                    <a href="{{ route('admin.importacoes.create') }}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50">Importar cartas</a>
                                    <a href="{{ route('admin.administradoras.index') }}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50">Administradoras</a>
                                    <a href="{{ route('admin.categorias.index') }}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50">Categorias</a>
                                    <a href="{{ route('admin.usuarios.index') }}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50">Corretores</a>
                                </div>
                            </details>
                        @endif

                        <form method="POST" action="{{ route('logout') }}" class="ml-1">
                            @csrf
                            <button type="submit" class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">Sair</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="ml-1 rounded-lg bg-brand px-3.5 py-1.5 text-sm font-medium text-white hover:bg-brand/90">Entrar</a>
                    @endauth
                </nav>
            </div>
        </header>

        <div class="mx-auto w-full max-w-6xl flex-1 px-6 py-10">
            @if (session('status'))
                <x-alert tone="success" class="mb-6">{{ session('status') }}</x-alert>
            @endif

            @if (session('erro'))
                <x-alert tone="error" class="mb-6">{{ session('erro') }}</x-alert>
            @endif

            @yield('content')
        </div>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-6 px-6 py-8 sm:flex-row sm:items-center">
                <div class="text-sm text-slate-600">
                    <p class="font-semibold text-slate-900">Cota Pro Hub</p>
                    <p class="mt-1">Av. do Oratório, 291 - 210 - Jardim Independência</p>
                    <p>São Paulo, SP - Brasil</p>
                    <p class="mt-2 text-slate-500">Atendimento técnico das 8h às 18h</p>
                </div>

                <a href="https://www.cotaprohub.com" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand/90">
                    Seja nosso parceiro
                </a>
            </div>
        </footer>
    </body>
</html>
