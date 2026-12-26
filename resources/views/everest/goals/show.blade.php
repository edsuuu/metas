<x-app-layout>
    <x-slot:title>Detalhes da meta</x-slot:title>
    <livewire:goals.show :uuid="request()->route('uuid')" />
</x-app-layout>
