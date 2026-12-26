<?php

namespace App\Livewire\Admin;

use App\Models\SecurityEvent;
use App\Models\SupportTicket;
use App\Models\User;
use Livewire\Component;
use Illuminate\View\View;

class Dashboard extends Component
{
    public function render(): View
    {
        $stats = [
            'total_users' => User::query()->count(),
            'total_supports' => User::role(['Administrador', 'Suporte'])->count(),
            'pending_tickets' => SupportTicket::query()->where('status', 'pending')->count(),
            'active_tickets' => SupportTicket::query()->where('status', 'in_progress')->count(),
        ];

        $recentActivity = SecurityEvent::query()
            ->with('user')
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($event) {
                return [
                    'id' => $event->id,
                    'label' => match ($event->event_type) {
                        'login' => 'Login realizado',
                        'logout' => 'Logout realizado',
                        'login_failed' => 'Falha de autenticação',
                        'lockout' => 'Login bloqueado por excesso de tentativas',
                        'unauthorized_access' => 'Acesso negado ao admin',
                        default => 'Evento de sistema',
                    },
                    'is_alert' => in_array($event->event_type, ['login_failed', 'lockout', 'unauthorized_access'], true),
                    'user_name' => $event->user->name ?? 'Sistema',
                    'ip' => $event->ip_address,
                    'subject' => $event->details['url'] ?? $event->details['credentials']['email'] ?? $event->details['email'] ?? null,
                    'created_at_time' => $event->created_at->diffForHumans(),
                ];
            });

        return view('livewire.admin.dashboard', [
            'stats' => $stats,
            'recentActivity' => $recentActivity,
        ]);
    }
}
