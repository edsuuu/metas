<div>
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <h1 class="page-title">Usuários</h1>
        <x-text-input wire:model.live.debounce.300ms="search" type="search" aria-label="Buscar usuários"
            placeholder="Nome ou e-mail" class="md:w-80!" />
    </div>

    @if ($users->isEmpty())
        <div class="card px-6 py-12 text-center">
            <p class="text-lg font-bold">Ninguém encontrado</p>
        </div>
    @else
        <div class="card hidden overflow-x-auto md:block">
            <table class="w-full text-left">
                <thead class="border-b border-line text-sm text-muted">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-bold">Pessoa</th>
                        <th scope="col" class="px-5 py-3 font-bold">Grupo</th>
                        <th scope="col" class="px-5 py-3 text-right font-bold">Metas</th>
                        <th scope="col" class="px-5 py-3 font-bold">Cadastro</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($users as $user)
                        <tr wire:key="row-{{ $user->id }}">
                            <td class="px-5 py-3">
                                <span class="flex items-center gap-3">
                                    <x-avatar :user="$user" class="size-10 text-base" />
                                    <span class="min-w-0">
                                        <span class="block font-bold">{{ $user->name }}</span>
                                        <span class="block text-sm wrap-anywhere text-muted"><x-email :address="$user->email" /></span>
                                    </span>
                                </span>
                            </td>
                            <td class="px-5 py-3">{{ $user->roles->pluck('name')->join(', ') ?: 'Cliente' }}</td>
                            <td class="px-5 py-3 text-right tabular-nums">{{ $user->goals_count }}</td>
                            <td class="px-5 py-3 whitespace-nowrap text-muted">{{ $user->created_at->format('d/m/Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="space-y-3 md:hidden">
            @foreach ($users as $user)
                <li wire:key="card-{{ $user->id }}" class="card p-4">
                    <div class="flex items-center gap-3">
                        <x-avatar :user="$user" class="size-11 text-lg" />
                        <div class="min-w-0">
                            <p class="font-bold">{{ $user->name }}</p>
                            <p class="text-sm wrap-anywhere text-muted"><x-email :address="$user->email" /></p>
                        </div>
                    </div>
                    <p class="mt-3 flex flex-wrap gap-x-5 border-t border-line pt-3 text-sm text-muted">
                        <span>{{ $user->roles->pluck('name')->join(', ') ?: 'Cliente' }}</span>
                        <span>{{ $user->goals_count }} {{ $user->goals_count === 1 ? 'meta' : 'metas' }}</span>
                        <span>Desde {{ $user->created_at->format('d/m/Y') }}</span>
                    </p>
                </li>
            @endforeach
        </ul>

        <div class="mt-6">{{ $users->links() }}</div>
    @endif
</div>
