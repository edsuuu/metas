<x-guest-layout>
    <x-slot:title>Chamado</x-slot:title>
    <livewire:support.ticket-details :protocol="request()->route('protocol')" />
</x-guest-layout>
