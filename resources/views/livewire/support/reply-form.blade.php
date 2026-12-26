{{-- Resposta ao chamado: texto e uma imagem. O componente tem $message, $attachment e reply(). --}}
<form wire:submit="reply" class="card p-4 sm:p-6">
    <x-input-label for="reply-message" value="Responder" />
    <textarea id="reply-message" rows="4" class="field" wire:model="message"></textarea>
    @error('message')
        <p role="alert" class="field-error">{{ $message }}</p>
    @enderror
    @if ($attachment?->isPreviewable())
        <div class="relative mt-3 w-fit">
            <img src="{{ $attachment->temporaryUrl() }}" alt="Prévia da imagem" class="max-h-40 min-h-16 rounded-xl border border-line">
            <button type="button" wire:click="$set('attachment', null)" aria-label="Tirar a imagem"
                class="btn btn-dark btn-icon absolute top-2 right-2">
                <span class="icon" aria-hidden="true">close</span>
            </button>
        </div>
    @endif
    @error('attachment')
        <p role="alert" class="field-error">{{ $message }}</p>
    @enderror
    <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:justify-between">
        <label class="btn btn-quiet cursor-pointer">
            <span class="icon" aria-hidden="true">image</span>
            <span wire:loading.remove wire:target="attachment">{{ $attachment ? 'Imagem anexada' : 'Anexar imagem' }}</span>
            <span wire:loading wire:target="attachment">Enviando...</span>
            <input type="file" wire:model="attachment" class="sr-only" accept="image/*">
        </label>
        <x-primary-button wire:loading.attr="disabled" wire:target="reply,attachment">Enviar resposta</x-primary-button>
    </div>
</form>
