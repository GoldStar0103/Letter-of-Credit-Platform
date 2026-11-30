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
    <body class="min-h-screen bg-gray-50 text-gray-900 antialiased">
        <nav class="border-b border-gray-200 bg-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6 py-4">
                <a href="{{ route('cartas.index') }}" class="font-semibold text-gray-900">Cartas Contempladas</a>

                <div class="flex flex-wrap items-center gap-4 text-sm text-gray-600">
                    <a href="{{ route('cartas.index') }}" class="hover:text-gray-900">Catálogo</a>
                    <a href="{{ route('juncoes.index') }}" class="hover:text-gray-900">Junções</a>
                    <a href="{{ route('administradoras.index') }}" class="hover:text-gray-900">Administradoras</a>

                    @auth
                        <a href="{{ route('reservas.index') }}" class="hover:text-gray-900">Minhas reservas</a>
                        <a href="{{ route('notificacoes.index') }}" class="hover:text-gray-900">
                            Notificações
                            @php $naoLidas = auth()->user()->unreadNotifications()->count(); @endphp
                            @if ($naoLidas > 0)
                                <span class="ml-1 inline-flex min-w-[1.25rem] justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-medium text-white">{{ $naoLidas }}</span>
                            @endif
                        </a>

                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.importacoes.create') }}" class="hover:text-gray-900">Importar</a>
                            <a href="{{ route('admin.administradoras.index') }}" class="hover:text-gray-900">Admin: administradoras</a>
                            <a href="{{ route('admin.categorias.index') }}" class="hover:text-gray-900">Admin: categorias</a>
                            <a href="{{ route('admin.usuarios.index') }}" class="hover:text-gray-900">Admin: corretores</a>
                        @endif

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="hover:text-gray-900">Sair</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="hover:text-gray-900">Entrar</a>
                    @endauth
                </div>
            </div>
        </nav>

        <div class="mx-auto max-w-6xl px-6 py-10">
            @if (session('status'))
                <div class="mb-4 rounded-md border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('erro'))
                <div class="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ session('erro') }}
                </div>
            @endif

            @yield('content')
        </div>
    </body>
</html>
