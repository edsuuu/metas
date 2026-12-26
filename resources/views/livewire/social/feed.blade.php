<div>
    <h1 class="page-title mb-6">Social</h1>

    <div class="grid items-start gap-8 lg:grid-cols-12">
        <aside class="hidden lg:col-span-3 lg:block">
            <div class="card overflow-hidden">
                <div class="contours on-ink h-20 bg-ink"></div>
                <div class="px-5 pb-5">
                    <x-avatar :user="Auth::user()" class="relative -mt-10 size-20 border-4 border-surface text-3xl" />
                    <p class="mt-3 text-lg leading-snug font-extrabold">{{ Auth::user()->name }}</p>
                    @if (Auth::user()->nickname)
                        <p class="text-sm text-muted">{{ '@' . Auth::user()->nickname }}</p>
                    @endif
                    <p class="mt-3 font-bold text-streak">
                        {{ Auth::user()->streak }} {{ Auth::user()->streak === 1 ? 'dia' : 'dias' }} de ofensiva
                    </p>
                    <a href="{{ route('social.profile') }}" class="btn btn-secondary mt-4 w-full" wire:navigate>Ver meu perfil</a>
                </div>
            </div>
        </aside>

        <div class="w-full space-y-6 lg:col-span-6 lg:mx-auto lg:max-w-[680px]">
            <form wire:submit="submitPost" class="card p-4 sm:p-5">
                <div class="flex items-start gap-3">
                    <x-avatar :user="Auth::user()" class="size-11 text-lg" />
                    <textarea wire:model="content" maxlength="1000" rows="2" aria-label="Texto da postagem"
                        placeholder="O que você conquistou hoje?" class="field resize-none"></textarea>
                </div>
                @error('content')
                    <p role="alert" class="field-error">{{ $message }}</p>
                @enderror
                @error('image')
                    <p role="alert" class="field-error">{{ $message }}</p>
                @enderror

                @if ($image?->isPreviewable())
                    <div class="relative mt-3 aspect-video overflow-hidden rounded-xl border border-line bg-paper">
                        <img src="{{ $image->temporaryUrl() }}" alt="Prévia da foto" class="size-full object-contain">
                        <button type="button" wire:click="$set('image', null)" aria-label="Tirar a foto"
                            class="btn btn-dark btn-icon absolute top-2 right-2">
                            <span class="icon" aria-hidden="true">close</span>
                        </button>
                    </div>
                @endif

                <div class="mt-3 flex items-center justify-between">
                    <label class="btn btn-quiet cursor-pointer">
                        <span class="icon" aria-hidden="true">image</span>
                        <span wire:loading.remove wire:target="image">{{ $image ? 'Foto anexada' : 'Foto' }}</span>
                        <span wire:loading wire:target="image">Enviando...</span>
                        <input type="file" wire:model="image" class="sr-only" accept="image/*">
                    </label>
                    <x-primary-button wire:loading.attr="disabled" ::disabled="!$wire.content.trim() && !$wire.image">
                        Postar
                    </x-primary-button>
                </div>
            </form>

            <h2 class="sr-only">Postagens</h2>

            @foreach ($posts as $post)
                @include('livewire.social.post', ['canInteract' => true])
            @endforeach

            @if ($posts->hasMorePages())
                <div wire:key="more-after-{{ $posts->count() }}" x-intersect.margin.500px="$wire.loadMore()">
                    <x-social.post-skeleton />
                </div>
            @elseif ($posts->isNotEmpty())
                <p class="py-6 text-center text-muted">Você viu todas as postagens.</p>
            @else
                <div class="card px-6 py-12 text-center">
                    <p class="text-lg font-bold">Nenhuma postagem ainda</p>
                    <p class="mx-auto mt-1 mb-5 max-w-sm text-muted">Aqui aparecem as suas conquistas e as dos seus amigos.</p>
                    <a href="{{ route('social.index') }}" class="btn btn-dark" wire:navigate>Procurar amigos</a>
                </div>
            @endif
        </div>

        <aside class="hidden lg:col-span-3 lg:block">
            <h2 class="section-title mb-4">Sugestões de amigos</h2>
            <ul class="card divide-y divide-line overflow-hidden">
                @forelse ($suggestions as $user)
                    <li wire:key="suggestion-{{ $user->id }}">
                        <a href="{{ route('social.profile', $user->nickname ?: $user->id) }}" wire:navigate
                            class="flex min-h-16 items-center gap-3 px-4 py-2 transition-colors hover:bg-paper">
                            <x-avatar :user="$user" class="size-10 text-base" />
                            <span class="min-w-0">
                                <span class="block truncate font-bold">{{ $user->name }}</span>
                                @if ($user->nickname)
                                    <span class="block truncate text-sm text-muted">{{ '@' . $user->nickname }}</span>
                                @endif
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-5 text-muted">Nenhuma sugestão agora.</li>
                @endforelse
            </ul>
        </aside>
    </div>

    @include('livewire.social.post-modals')
</div>
