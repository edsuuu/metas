<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Experience;
use App\Models\Friendship;
use App\Models\Goal;
use App\Models\SocialPost;
use App\Models\SocialPostReport;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Dados fictícios da prova de tela (tests/telas/telas.spec.js). Nunca em produção: a senha é pública.
 */
final class ScreenSeeder extends Seeder
{
    private const string PASSWORD = 'Escalada#2026';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('ScreenSeeder é só para teste.');
        }

        $this->call(RoleSeeder::class);

        $climber = $this->createUser('Ana Exemplo', 'ana_exemplo');
        $friend = $this->createUser('Bruno Teste', 'bruno_teste');
        $requester = $this->createUser('Carla Modelo', 'carla_modelo');
        $stranger = $this->createUser('Davi Sugestão', 'davi_sugestao');
        $admin = $this->createUser('Equipe Everest', 'equipe_everest');
        $admin->assignRole('Administrador');

        $this->createGoals($climber);
        $this->createSocial($climber, $friend, $requester);
        $this->createTicket($climber, $admin);
        // Mais que uma página do perfil (10), para provar a rolagem.
        for ($day = 12; $day >= 1; $day--) {
            SocialPost::create(['user_id' => $stranger->id, 'content' => "Dia {$day} de treino para a serra."])
                ->forceFill(['created_at' => now()->subDays($day)])
                ->save();
        }
    }

    private function createUser(string $name, string $nickname): User
    {
        return User::factory()->create([
            'name' => $name,
            'nickname' => $nickname,
            'email' => "{$nickname}@example.test",
            'password' => self::PASSWORD,
        ]);
    }

    private function createGoals(User $climber): void
    {
        $running = $this->createGoal($climber, '00000000-0000-4000-8000-000000000001', [
            'title' => 'Correr 5 km sem parar',
            'category' => 'saude',
        ]);
        $running->microTasks()->createMany([
            ['title' => 'Comprar um tênis', 'is_completed' => true],
            ['title' => 'Caminhar 30 minutos', 'is_completed' => true],
            ['title' => 'Correr 1 km'],
            ['title' => 'Correr 3 km'],
        ]);

        $reading = $this->createGoal($climber, '00000000-0000-4000-8000-000000000002', [
            'title' => 'Ler todos os dias',
            'category' => 'pessoal',
            'is_streak_enabled' => true,
        ]);
        foreach ([1, 2, 3] as $daysAgo) {
            $reading->streaks()->create(['completed_date' => today()->subDays($daysAgo)->toDateString()]);
        }

        $travel = $this->createGoal($climber, '00000000-0000-4000-8000-000000000003', [
            'title' => 'Guardar dinheiro para a viagem',
            'category' => 'financeiro',
            'deadline' => today()->addDays(60),
        ]);
        $travel->microTasks()->create(['title' => 'Abrir a conta da viagem']);

        Experience::create([
            'user_id' => $climber->id,
            'amount' => 130,
            'description' => 'Pontos de teste',
            'source' => 'streak',
        ]);
    }

    private function createGoal(User $climber, string $uuid, array $attributes): Goal
    {
        $goal = $climber->goals()->create($attributes);
        // O modelo sorteia o uuid ao criar; a prova de tela precisa de endereço fixo.
        $goal->update(['uuid' => $uuid]);

        return $goal;
    }

    private function createSocial(User $climber, User $friend, User $requester): void
    {
        Friendship::create(['user_id' => $friend->id, 'friend_id' => $climber->id, 'status' => 'accepted']);
        Friendship::create(['user_id' => $requester->id, 'friend_id' => $climber->id, 'status' => 'pending']);

        $friendPost = SocialPost::create([
            'user_id' => $friend->id,
            'content' => 'Primeira trilha do ano concluída.',
        ]);
        $friendPost->comments()->create(['user_id' => $climber->id, 'content' => 'Boa! Na próxima eu vou junto.']);
        $friendPost->likes()->create(['user_id' => $climber->id]);

        $path = 'uploads/social_posts/feed_images/telas.svg';
        Storage::disk('local')->put($path, file_get_contents(public_path('favicon.svg')));
        $friendPost->files()->create([
            'path' => $path,
            'disk' => 'local',
            'filename' => 'trilha.svg',
            'mime_type' => 'image/svg+xml',
        ]);

        SocialPost::create([
            'user_id' => $climber->id,
            'content' => "Treino de hoje feito.\nAmanhã tem \"subida\" d'água.",
        ]);

        SocialPostReport::create([
            'user_id' => $requester->id,
            'post_id' => $friendPost->id,
            'reason' => 'spam',
            'details' => 'Denúncia de teste.',
            'status' => 'pending',
        ]);
    }

    private function createTicket(User $climber, User $admin): void
    {
        $ticket = SupportTicket::create([
            'protocol' => 'EV-teste-1',
            'name' => $climber->name,
            'email' => $climber->email,
            'subject' => 'Dúvida Técnica',
            'message' => 'Como faço para mudar o prazo de uma meta?',
            'status' => 'in_progress',
        ]);
        // Com o primeiro somam 23: mais que uma página da equipe (20), para provar a paginação.
        for ($number = 2; $number <= 23; $number++) {
            SupportTicket::create([
                'protocol' => "EV-teste-{$number}",
                'name' => 'Visitante de Teste',
                'email' => 'visitante@example.test',
                'subject' => 'Sugestão de Melhoria',
                'message' => 'Mensagem de teste.',
                'status' => ['pending', 'in_progress', 'resolved', 'closed'][$number % 4],
            ]);
        }
        $ticket->replies()->create([
            'user_id' => $admin->id,
            'message' => 'Abra a meta e toque em Editar meta.',
            'is_admin' => true,
        ]);
    }
}
