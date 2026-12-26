<x-app-layout>
    <x-slot:title>{{ request()->route('uuid') ? 'Editar meta' : 'Nova meta' }}</x-slot:title>
    <livewire:goals.create-edit :uuid="request()->route('uuid')" />
</x-app-layout>
