<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\TicketShow;
use App\Livewire\Support\Index;
use App\Livewire\Support\TicketDetails;
use App\Models\File;
use App\Models\SecurityEvent;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

final class SupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_visitor_replies_with_an_attachment(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        $ticket = $this->createTicket();
        session(['support_email' => $ticket->email, 'support_verified' => true]);

        $page = Livewire::test(TicketDetails::class, ['protocol' => $ticket->protocol])
            ->set('message', 'Segue a foto da tela.')
            ->set('attachment', UploadedFile::fake()->image('tela.png'))
            ->call('reply')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'Resposta enviada!', type: 'success')
            ->assertSee('Segue a foto da tela.');

        $reply = $ticket->replies()->sole();
        $this->assertNull($reply->user_id);
        $this->assertFalse((bool) $reply->is_admin);

        $attachment = route('files.show', File::query()->sole()->uuid);
        $page->assertSeeHtml($attachment);
        $this->get($attachment)->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->seed(RoleSeeder::class);
        $support = User::factory()->create()->assignRole('Suporte');
        Livewire::actingAs($support)->test(TicketShow::class, ['protocol' => $ticket->protocol])
            ->assertSeeInOrder(['Mensagem de teste.', 'Visitante', 'Segue a foto da tela.'])
            ->assertSeeHtml($attachment);
    }

    public function test_attachment_that_is_not_an_image_shows_the_error(): void
    {
        $ticket = $this->createTicket();
        session(['support_email' => $ticket->email, 'support_verified' => true]);

        Livewire::test(TicketDetails::class, ['protocol' => $ticket->protocol])
            ->set('message', 'Segue o arquivo.')
            ->set('attachment', UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf'))
            ->call('reply')
            ->assertSee('O anexo deve ser uma imagem.');
        $this->assertDatabaseCount('support_ticket_replies', 0);
    }

    public function test_confirmation_shows_the_protocol(): void
    {
        $page = Livewire::test(Index::class)
            ->assertDontSee('Problemas com Pagamento')
            ->set('name', 'Visitante')
            ->set('email', 'visitante@example.test')
            ->set('message', 'Não consigo editar a meta.')
            ->set('subject', 'Problemas com Pagamento')
            ->call('submit')
            ->assertHasErrors('subject')
            ->set('subject', 'Outros')
            ->call('submit')
            ->assertHasNoErrors();

        $page->assertSee(SupportTicket::query()->sole()->protocol)->assertDontSee('enviado para o seu e-mail');
    }

    public function test_admin_dashboard_counts_tickets_in_progress_and_shows_the_attempted_email(): void
    {
        $this->createTicket(['status' => 'in_progress']);
        $this->createTicket();
        SecurityEvent::create(['event_type' => 'login_failed', 'ip_address' => '203.0.113.7', 'details' => ['credentials' => ['email' => 'errado@example.test']]]);
        SecurityEvent::create(['event_type' => 'lockout', 'ip_address' => '203.0.113.7', 'details' => ['email' => 'bloqueado@example.test']]);
        $this->seed(RoleSeeder::class);

        $page = Livewire::actingAs(User::factory()->create()->assignRole('Administrador'))->test(Dashboard::class)
            ->assertSee('errado@example.test')
            ->assertSee('bloqueado@example.test');

        $this->assertSame(1, $page->viewData('stats')['active_tickets']);
        $this->assertSame(1, $page->viewData('stats')['pending_tickets']);
    }

    public function test_reply_email_links_to_the_ticket_by_protocol(): void
    {
        $ticket = $this->createTicket();
        $reply = $ticket->replies()->make(['message' => 'Resposta de teste.']);

        $this->view('emails.support.ticket-replied', ['ticket' => $ticket, 'reply' => $reply])
            ->assertSee(route('support.ticket.show', $ticket->protocol));
    }

    private function createTicket(array $attributes = []): SupportTicket
    {
        return SupportTicket::create([
            'name' => 'Visitante',
            'email' => 'visitante@example.test',
            'subject' => 'Outros',
            'message' => 'Mensagem de teste.',
            'status' => 'pending',
            ...$attributes,
        ]);
    }
}
