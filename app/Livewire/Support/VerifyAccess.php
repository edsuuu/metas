<?php

namespace App\Livewire\Support;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class VerifyAccess extends Component
{
    public string $code = '';

    #[Locked]
    public string $email = '';

    public function mount(): void
    {
        $this->email = session('support_pending_email', '');

        if (!$this->email) {
            $this->redirect(route('support.my-tickets'), navigate: true);
        }
    }

    public function submit(): void
    {
        $this->validate([
            'code' => 'required|digits:6',
        ], [
            'code.required' => 'O código é obrigatório.',
            'code.digits' => 'O código deve ter 6 dígitos.',
        ]);

        $email = (string) session('support_pending_email');
        $throttleKey = 'support-code-attempt:' . Str::lower($email);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
            $this->addError('code', "Muitas tentativas. Tente de novo em {$minutes} min.");

            return;
        }

        if (! hash_equals((string) session('support_access_code'), $this->code)) {
            RateLimiter::hit($throttleKey, 600);
            $this->addError('code', 'Código inválido.');

            return;
        }

        if (now()->timestamp > (int) session('support_code_expires_at')) {
            $this->addError('code', 'Código expirado. Peça outro.');

            return;
        }

        RateLimiter::clear($throttleKey);
        session()->forget(['support_access_code', 'support_code_expires_at', 'support_pending_email']);
        session(['support_email' => $email, 'support_verified' => true]);

        $this->redirect(route('support.my-tickets'), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.support.verify-access');
    }
}
