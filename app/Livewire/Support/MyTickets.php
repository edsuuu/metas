<?php

namespace App\Livewire\Support;

use App\Models\SupportTicket;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class MyTickets extends Component
{
    #[Locked]
    public string $email = '';

    #[Locked]
    public bool $isVerified = false;

    public string $requestedEmail = '';
    public string $search = '';

    public function mount(): void
    {
        if (Auth::check()) {
            $this->email = Auth::user()->email;
            $this->isVerified = true;
            session(['support_email' => $this->email, 'support_verified' => true]);
        } else {
            $this->isVerified = session('support_verified', false);
            $this->email = $this->isVerified ? session('support_email', '') : '';
        }
    }

    public function requestAccess(): void
    {
        $this->validate([
            'requestedEmail' => 'required|email',
        ], [
            'requestedEmail.required' => 'O e-mail é obrigatório.',
            'requestedEmail.email' => 'Digite um e-mail válido.',
        ]);

        $throttleKey = 'support-code-send:' . Str::lower($this->requestedEmail);

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
            $this->addError('requestedEmail', "Muitos códigos pedidos para este e-mail. Tente de novo em {$minutes} min.");

            return;
        }

        RateLimiter::hit($throttleKey, 600);

        try {
            $code = random_int(100000, 999999);

            session()->forget(['support_email', 'support_verified']);
            session(['support_access_code' => $code, 'support_pending_email' => $this->requestedEmail]);

            Mail::send('emails.support.access-code', ['code' => $code], function ($message) {
                $message->to($this->requestedEmail)->subject('Código de acesso aos seus chamados - Everest');
            });

            $this->redirect(route('support.verify.view'), navigate: true);
        } catch (\Exception $e) {
            Log::error('Erro ao solicitar acesso ao suporte: ' . $e->getMessage(), [
                'email' => $this->requestedEmail,
                'exception' => $e,
            ]);
            $this->addError('requestedEmail', 'Não foi possível enviar o código de acesso.');
        }
    }

    public function render(): View
    {
        $tickets = collect();

        if ($this->isVerified && $this->email) {
            $tickets = SupportTicket::query()
                ->where('email', $this->email)
                ->when($this->search, function ($query, $search) {
                    $query->where('protocol', 'like', "%{$search}%");
                })
                ->latest()
                ->get();
        }

        return view('livewire.support.my-tickets', [
            'tickets' => $tickets,
        ]);
    }
}
