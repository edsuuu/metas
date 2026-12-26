{{-- Balão do chamado, na visão da pessoa e na da equipe. --}}
<div @class(['flex max-w-[85%] flex-col', 'ml-auto items-end' => $isMine, 'items-start' => !$isMine])>
    <p class="mb-1 text-sm text-muted"><strong class="text-ink">{{ $sender }}</strong> {{ $time }}</p>
    <div @class(['max-w-full rounded-xl px-4 py-3', 'bg-ink text-white on-ink' => $isMine, 'border border-line bg-surface' => !$isMine])>
        <p class="whitespace-pre-wrap">{{ $text }}</p>
        @if ($attachment)
            <a href="{{ $attachment }}" target="_blank" class="mt-3 block min-h-11 min-w-11">
                <img src="{{ $attachment }}" alt="Imagem anexada por {{ $sender }}" class="max-h-64 rounded-lg">
            </a>
        @endif
    </div>
</div>
