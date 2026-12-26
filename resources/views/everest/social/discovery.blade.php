<x-app-layout>
    <x-slot:title>Explorar</x-slot:title>
    <livewire:social.discovery :tab="request('tab')" :search="request('search')" />
</x-app-layout>
