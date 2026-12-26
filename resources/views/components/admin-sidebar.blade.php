@php
    $pendingTickets = \App\Models\SupportTicket::where('status', 'pending')->count();
@endphp

<aside id="admin-menu"
    class="invisible fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-line bg-surface transition-transform lg:visible lg:translate-x-0"
    :class="sidebarOpen && 'visible! translate-x-0!'">
    <div class="flex h-16 shrink-0 items-center gap-2 border-b border-line px-4 text-xl font-extrabold tracking-tight">
        <img src="{{ asset('favicon.svg') }}" alt="" class="size-8">
        Admin
        <button type="button" x-on:click="sidebarOpen = false" aria-label="Fechar menu"
            class="btn btn-quiet btn-icon ml-auto lg:hidden">
            <span class="icon" aria-hidden="true">close</span>
        </button>
    </div>

    <nav aria-label="Administração" class="flex flex-1 flex-col gap-1 overflow-y-auto p-4">
        <x-sidebar-link href="{{ route('admin.dashboard') }}" :active="request()->routeIs('admin.dashboard')" icon="dashboard">
            Resumo
        </x-sidebar-link>
        <x-sidebar-link href="{{ route('admin.users.index') }}" :active="request()->routeIs('admin.users.*')" icon="group">
            Usuários
        </x-sidebar-link>
        <x-sidebar-link href="{{ route('admin.tickets.index') }}" :active="request()->routeIs('admin.tickets.*')" icon="confirmation_number">
            Chamados
            @if ($pendingTickets > 0)
                <span class="tag ml-auto bg-danger text-white">{{ $pendingTickets }}<span class="sr-only"> pendentes</span></span>
            @endif
        </x-sidebar-link>
        <x-sidebar-link href="{{ route('admin.reports.index') }}" :active="request()->routeIs('admin.reports.*')" icon="report">
            Denúncias
        </x-sidebar-link>
        <x-sidebar-link href="{{ route('admin.notifications.index') }}" :active="request()->routeIs('admin.notifications.*')" icon="notifications">
            Notificações
        </x-sidebar-link>

        <x-sidebar-link href="{{ route('dashboard') }}" :active="false" icon="arrow_back" class="mt-auto">
            Voltar ao app
        </x-sidebar-link>
    </nav>
</aside>
