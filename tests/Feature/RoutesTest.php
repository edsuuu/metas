<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\File;
use App\Models\Goal;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\ScreenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Abre toda rota GET nomeada do app como visitante, usuário e administrador.
 */
final class RoutesTest extends TestCase
{
    use RefreshDatabase;

    /** Número é o status; texto é o caminho para onde a rota redireciona. */
    private const array EXPECTED = [
        // rota => [visitante, usuário, administrador]
        'home' => [200, 200, 200],
        'pricing' => [200, 200, 200],
        'blog' => [200, 200, 200],
        'legal.privacy' => [200, 200, 200],
        'legal.terms.index' => [200, 200, 200],
        'legal.terms.intro' => [200, 200, 200],
        'legal.terms.data-collection' => [200, 200, 200],
        'legal.terms.security' => [200, 200, 200],
        'legal.terms.responsibilities' => [200, 200, 200],
        'files.show' => [200, 200, 200],
        'support.index' => [200, 200, 200],
        'support.my-tickets' => [200, 200, 200],
        'support.verify.view' => ['/suporte/meus-chamados', '/suporte/meus-chamados', '/suporte/meus-chamados'],
        'support.ticket.show' => ['/suporte/meus-chamados', 200, 403],

        'login' => [200, '/dashboard', '/dashboard'],
        'register' => [200, '/dashboard', '/dashboard'],
        'cadastro' => [200, '/dashboard', '/dashboard'],
        'password.request' => [200, '/dashboard', '/dashboard'],
        'password.reset' => [200, '/dashboard', '/dashboard'],
        'auth.google' => ['/o/oauth2/auth', '/o/oauth2/auth', '/o/oauth2/auth'],
        // Sem a volta do Google na requisição, o app desiste e manda ao login.
        'auth.google.callback' => ['/login', '/login', '/login'],

        'dashboard' => ['/login', 200, 200],
        'goals.index' => ['/login', 200, 200],
        // Meta de outra pessoa não existe para quem pergunta.
        'goals.form' => ['/login', 200, 404],
        'goals.show' => ['/login', 200, 404],
        'social.index' => ['/login', 200, 200],
        'social.feed' => ['/login', 200, 200],
        'social.profile' => ['/login', 200, 200],
        'profile.edit' => ['/login', 200, 200],
        'password.confirm' => ['/login', 200, 200],
        'password.update' => ['/login', 200, 200],
        'verification.notice' => ['/login', 200, 200],
        // O endereço do teste não tem assinatura.
        'verification.verify' => ['/login', 403, 403],

        'admin.dashboard' => ['/login', 403, 200],
        'admin.users.index' => ['/login', 403, 200],
        'admin.tickets.index' => ['/login', 403, 200],
        'admin.tickets.show' => ['/login', 403, 200],
        'admin.reports.index' => ['/login', 403, 200],
        'admin.notifications.index' => ['/login', 403, 200],
    ];

    private const array PACKAGES = ['debugbar.', 'ignition.', 'livewire.', 'log-viewer.', 'sanctum.', 'storage.'];

    private Redirector $redirector;

    public function test_every_named_get_route_answers_as_expected(): void
    {
        // O Livewire troca o redirecionador e não o devolve quando o mount aborta com 403.
        $this->redirector = $this->app->make('redirect');
        Storage::fake('local');
        config(['services.google' => ['client_id' => 'teste', 'client_secret' => 'teste', 'redirect' => 'http://localhost/oauth2/google/callback']]);
        $this->seed(ScreenSeeder::class);
        $user = User::query()->firstWhere('nickname', 'ana_exemplo');
        $administrator = User::query()->firstWhere('nickname', 'equipe_everest');

        $names = collect(Route::getRoutes()->getRoutesByMethod()['GET'])
            ->map(fn ($route) => $route->getName())
            ->filter(fn (?string $name): bool => !is_null($name) && !Str::startsWith($name, self::PACKAGES))
            ->values()
            ->all();
        $this->assertEqualsCanonicalizing(array_keys(self::EXPECTED), $names, 'Rota nova precisa entrar na tabela.');

        $actual = [];
        foreach (array_keys(self::EXPECTED) as $name) {
            foreach ([null, $user, $administrator] as $person) {
                $actual[$name][] = $this->visitAs($person, $name);
            }
        }

        $this->assertSame(self::EXPECTED, $actual);
    }

    private function visitAs(?User $person, string $name): int|string
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->app->instance('redirect', $this->redirector);
        if ($person) {
            $this->actingAs($person);
            // Meus Chamados libera na sessão os chamados do e-mail de quem está logado.
            $this->get(route('support.my-tickets'));
        }

        $response = $this->get(route($name, $this->parametersOf($name)));

        return $response->isRedirect()
            ? (string) parse_url((string) $response->headers->get('Location'), PHP_URL_PATH)
            : $response->getStatusCode();
    }

    private function parametersOf(string $name): array
    {
        return match ($name) {
            'files.show' => ['uuid' => File::query()->value('uuid')],
            'goals.form', 'goals.show' => ['uuid' => Goal::query()->value('uuid')],
            'support.ticket.show', 'admin.tickets.show' => ['protocol' => SupportTicket::query()->value('protocol')],
            'password.reset' => ['token' => 'teste'],
            'verification.verify' => ['id' => 1, 'hash' => 'teste'],
            default => [],
        };
    }
}
