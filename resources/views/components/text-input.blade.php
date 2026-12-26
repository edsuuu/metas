@props(['disabled' => false])

@php
    $name = $attributes->get('name') ?? $attributes->whereStartsWith('wire:model')->first();
@endphp

<input @disabled($disabled) @if ($name && $errors->has($name)) aria-invalid="true" @endif {{ $attributes->class('field') }}>
