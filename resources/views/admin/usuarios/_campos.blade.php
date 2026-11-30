@php $editando = $usuario !== null; @endphp

<div>
    <label for="name" class="block text-sm font-medium text-gray-700">Nome</label>
    <input id="name" type="text" name="name" value="{{ old('name', $usuario?->name) }}" required autofocus
        class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
</div>

<div>
    <label for="email" class="block text-sm font-medium text-gray-700">E-mail</label>
    <input id="email" type="email" name="email" value="{{ old('email', $usuario?->email) }}" required
        class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
</div>

<div>
    <label for="password" class="block text-sm font-medium text-gray-700">Senha{{ $editando ? ' (deixe em branco para manter a atual)' : '' }}</label>
    <input id="password" type="password" name="password" {{ $editando ? '' : 'required' }}
        class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
</div>

<div>
    <label for="role" class="block text-sm font-medium text-gray-700">Perfil</label>
    <select id="role" name="role" required class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
        <option value="corretor" @selected(old('role', $usuario?->role ?? 'corretor') === 'corretor')>Corretor</option>
        <option value="admin" @selected(old('role', $usuario?->role) === 'admin')>Admin</option>
    </select>
</div>

<div>
    <label for="comissao_padrao" class="block text-sm font-medium text-gray-700">Comissão padrão (%)</label>
    <input id="comissao_padrao" type="number" step="0.01" min="0" max="5" name="comissao_padrao"
        value="{{ old('comissao_padrao', $usuario?->comissao_padrao) }}"
        class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
</div>

<div>
    <label for="categoria_interesse_id" class="block text-sm font-medium text-gray-700">Categoria de interesse</label>
    <select id="categoria_interesse_id" name="categoria_interesse_id" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-400 focus:outline-none">
        <option value="">Nenhuma</option>
        @foreach ($categorias as $categoria)
            <option value="{{ $categoria->id }}" @selected((string) old('categoria_interesse_id', $usuario?->categoria_interesse_id) === (string) $categoria->id)>{{ $categoria->nome }}</option>
        @endforeach
    </select>
    <p class="mt-1 text-xs text-gray-500">O corretor recebe uma notificação sempre que chegam cartas novas dessa categoria.</p>
</div>
