<x-auth-layout>
    <x-slot:title>Nova senha</x-slot:title>
    <livewire:auth.reset-password :token="request()->route('token')" :email="request()->string('email')->value()" />
</x-auth-layout>
