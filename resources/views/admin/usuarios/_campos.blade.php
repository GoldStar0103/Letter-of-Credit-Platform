@php $editando = $usuario !== null; @endphp

<x-field label="Nome" name="name" :value="old('name', $usuario?->name)" required autofocus />

<x-field label="E-mail" name="email" type="email" :value="old('email', $usuario?->email)" required />

<x-field label="Senha{{ $editando ? ' (deixe em branco para manter a atual)' : '' }}" name="password" type="password" :required="! $editando" />

<div>
    <x-input-label for="role">Perfil</x-input-label>
    <x-select id="role" name="role" required class="mt-1">
        <option value="corretor" @selected(old('role', $usuario?->role ?? 'corretor') === 'corretor')>Corretor</option>
        <option value="admin" @selected(old('role', $usuario?->role) === 'admin')>Admin</option>
    </x-select>
</div>

<x-field label="Comissão padrão (%)" name="comissao_padrao" type="number" step="0.01" min="0" max="5" :value="old('comissao_padrao', $usuario?->comissao_padrao)" />

<div>
    <x-input-label for="categoria_interesse_id">Categoria de interesse</x-input-label>
    <x-select id="categoria_interesse_id" name="categoria_interesse_id" class="mt-1">
        <option value="">Nenhuma</option>
        @foreach ($categorias as $categoria)
            <option value="{{ $categoria->id }}" @selected((string) old('categoria_interesse_id', $usuario?->categoria_interesse_id) === (string) $categoria->id)>{{ $categoria->nome }}</option>
        @endforeach
    </x-select>
    <p class="mt-1 text-xs text-slate-500">O corretor recebe uma notificação sempre que chegam cartas novas dessa categoria.</p>
</div>
