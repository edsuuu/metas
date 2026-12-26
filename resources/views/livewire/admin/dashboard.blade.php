<div>
    <h1 class="page-title">Resumo</h1>

    <dl class="card mt-6 grid grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Usuários', $stats['total_users'], 'admin.users.index'],
            ['Equipe', $stats['total_supports'], 'admin.users.index'],
            ['Chamados pendentes', $stats['pending_tickets'], 'admin.tickets.index'],
            ['Chamados em andamento', $stats['active_tickets'], 'admin.tickets.index'],
        ] as [$label, $value, $route])
            <div class="border-line p-4 odd:border-r sm:p-6 max-xl:nth-[n+3]:border-t xl:not-last:border-r">
                <dt><a href="{{ route($route) }}" class="inline-flex min-h-11 min-w-11 items-center text-muted hover:underline" wire:navigate>{{ $label }}</a></dt>
                <dd class="text-[2rem] leading-tight font-extrabold tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <h2 class="section-title mt-10 mb-4">Segurança, últimos 10 eventos</h2>
    <ul class="card divide-y divide-line">
        @forelse ($recentActivity as $activity)
            <li wire:key="activity-{{ $activity['id'] }}" class="grid gap-x-6 gap-y-1 p-4 sm:px-6 md:grid-cols-[1fr_auto] md:items-center">
                <div class="min-w-0">
                    <p @class(['font-bold', 'text-danger' => $activity['is_alert']])>{{ $activity['label'] }}</p>
                    <p class="text-sm break-words text-muted">{{ collect([$activity['user_name'], $activity['subject'], $activity['ip']])->filter()->join(', ') }}</p>
                </div>
                <p class="text-sm text-muted">{{ $activity['created_at_time'] }}</p>
            </li>
        @empty
            <li class="px-6 py-10 text-center text-muted">Nenhum evento registrado.</li>
        @endforelse
    </ul>
</div>
