<div>
    <section class="card overflow-hidden">
        <div class="contours on-ink h-32 bg-ink sm:h-44"></div>

        <div class="flex flex-col gap-5 px-4 pb-6 sm:px-8 md:flex-row md:items-end">
            <div class="relative z-10 -mt-14 w-fit shrink-0">
                <x-avatar :user="$profileUser" class="size-28 border-4 border-surface text-[2.5rem] sm:size-36" />
                @if ($isOwnProfile)
                    <label class="btn btn-dark btn-icon absolute right-0 bottom-0 cursor-pointer rounded-full">
                        <span class="icon" aria-hidden="true">photo_camera</span>
                        <span class="sr-only">Trocar foto do perfil</span>
                        <input type="file" wire:model="avatar" class="sr-only" accept="image/*">
                    </label>
                @endif
            </div>
            <div class="min-w-0 flex-1 md:pt-4">
                <h1 class="page-title">{{ $profileUser->name }}</h1>
                @if ($profileUser->nickname)
                    <p class="text-muted">{{ '@' . $profileUser->nickname }}</p>
                @endif
                @error('avatar')
                    <p role="alert" class="field-error">{{ $message }}</p>
                @enderror
            </div>
            @if ($isOwnProfile)
                <a href="{{ route('profile.edit') }}" class="btn btn-secondary" wire:navigate>Editar perfil</a>
            @else
                <button type="button" wire:click="toggleFollow" wire:loading.attr="disabled"
                    @class(['btn', 'btn-secondary' => $isFollowing, 'btn-primary' => !$isFollowing])>
                    {{ $isFollowing ? 'Parar de seguir' : 'Adicionar amigo' }}
                </button>
            @endif
        </div>
    </section>

    <div class="mt-8 grid items-start gap-8 lg:grid-cols-[minmax(0,680px)_minmax(18rem,1fr)] lg:gap-10">
        <aside class="space-y-6 lg:order-2">
            <section class="card overflow-hidden">
                <div class="px-5 pt-5">
                    <h2 class="section-title">Nível {{ $xpInfo['level'] }}</h2>
                    <p class="mt-1 text-muted">{{ $xpInfo['levelXp'] }} de {{ $xpInfo['levelTarget'] }} XP para o nível {{ $xpInfo['level'] + 1 }}</p>
                </div>
                <div class="altitude mt-2 h-20" role="progressbar" aria-label="Progresso do nível"
                    aria-valuenow="{{ $xpInfo['progressPercentage'] }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="bg-primary-ink" style="width: {{ $xpInfo['progressPercentage'] }}%"></div>
                </div>
            </section>

            <ul class="card grid grid-cols-2">
                @foreach ([
                    [$streak, 'Dias de ofensiva'],
                    [$stats['completedGoals'], 'Metas batidas'],
                    [$stats['followers'], 'Seguidores'],
                    [$stats['following'], 'Seguindo'],
                ] as [$value, $label])
                    <li class="border-line p-4 odd:border-r nth-[n+3]:border-t sm:p-5">
                        <span class="block text-2xl font-extrabold tabular-nums">{{ $value }}</span>
                        <span class="text-sm text-muted">{{ $label }}</span>
                    </li>
                @endforeach
            </ul>
        </aside>

        <section class="lg:order-1">
            <div class="mx-auto max-w-[680px] space-y-6">
                <h2 class="section-title">Postagens</h2>

                @forelse ($posts as $post)
                    @include('livewire.social.post')
                @empty
                    <div class="card px-6 py-12 text-center">
                        <p class="text-lg font-bold">Nenhuma postagem ainda</p>
                        <p class="mt-1 text-muted">Ofensivas e metas concluídas aparecem aqui.</p>
                    </div>
                @endforelse

                @if ($posts->hasMorePages())
                    <div wire:key="more-after-{{ $posts->count() }}" x-intersect.margin.500px="$wire.loadMore()">
                        <x-social.post-skeleton />
                    </div>
                @endif
            </div>
        </section>
    </div>

    @include('livewire.social.post-modals')
</div>
