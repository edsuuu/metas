<x-admin-layout>
    <x-slot:title>Chamado</x-slot:title>
    <livewire:admin.ticket-show :protocol="request()->route('protocol')" />
</x-admin-layout>
