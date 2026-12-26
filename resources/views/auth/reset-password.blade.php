<x-auth-layout>
    <x-slot:title>Nova senha</x-slot:title>
    <livewire:auth.reset-password :token="request()->route('token')" :email="request()->query('email')" />
</x-auth-layout>
