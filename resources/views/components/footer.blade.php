<footer class="border-t border-line bg-surface">
    <div class="shell flex flex-col gap-4 py-8 md:flex-row md:items-center md:justify-between">
        <p class="flex items-center gap-2 text-base font-bold">
            <img src="{{ asset('favicon.svg') }}" alt="" class="size-6">
            © {{ date('Y') }} Everest
        </p>
        <nav aria-label="Rodapé" class="-mx-3 flex flex-wrap">
            <a class="btn btn-quiet" href="{{ route('legal.privacy') }}" wire:navigate>Privacidade</a>
            <a class="btn btn-quiet" href="{{ route('legal.terms.index') }}" wire:navigate>Termos</a>
            <a class="btn btn-quiet" href="{{ route('support.index') }}" wire:navigate>Contato</a>
        </nav>
    </div>
</footer>
