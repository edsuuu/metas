<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Dashboard\Dashboard;
use App\Livewire\Goals\CreateEdit;
use App\Livewire\Goals\Index;
use App\Livewire\Goals\Show;
use App\Models\Goal;
use App\Models\User;
use App\Notifications\StreakReminderNotification;
use App\Services\ExperienceService;
use App\Services\NotificationService;
use App\Services\StreakService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class GoalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_goal_form_never_leaves_its_two_steps(): void
    {
        Livewire::actingAs(User::factory()->create())->test(CreateEdit::class)
            ->set('title', 'Ler todos os dias')
            ->call('nextStep')
            ->call('nextStep')
            ->assertSet('step', 2)
            ->call('prevStep')
            ->call('prevStep')
            ->assertSet('step', 1);
    }

    public function test_editing_a_goal_keeps_the_completed_tasks(): void
    {
        $goal = $this->createGoal();
        $done = $goal->microTasks()->create(['title' => 'Comprar um tênis', 'is_completed' => true]);
        $removed = $goal->microTasks()->create(['title' => 'Correr 1 km']);
        $accented = $goal->microTasks()->create(['title' => 'Tomar café', 'is_completed' => true]);

        Livewire::actingAs($goal->user)->test(CreateEdit::class, ['uuid' => $goal->uuid])
            ->set('title', 'Correr 10 km')
            ->call('removeMicroTask', 1)
            ->set('new_task_title', 'Correr 3 km')
            ->call('addMicroTask')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('goals.index'));

        $this->assertSame('Correr 10 km', $goal->fresh()->title);
        $this->assertTrue($done->fresh()->is_completed);
        $this->assertTrue($accented->fresh()->is_completed);
        $this->assertNull($removed->fresh());
        $this->assertSame(
            ['Comprar um tênis' => true, 'Tomar café' => true, 'Correr 3 km' => false],
            $goal->microTasks()->orderBy('id')->pluck('is_completed', 'title')->all(),
        );
    }

    public function test_the_client_only_defines_the_title_of_a_task(): void
    {
        Livewire::actingAs(User::factory()->create())->test(CreateEdit::class)
            ->set('title', 'Meta nova')
            ->set('micro_tasks', [['title' => 'Primeira', 'is_completed' => true]])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('micro_tasks', ['title' => 'Primeira', 'is_completed' => false]);
    }

    public function test_goal_validates_category_deadline_and_task_title(): void
    {
        $goal = $this->createGoal(['deadline' => today()->subDays(5)]);
        $goal->microTasks()->create(['title' => 'Correr 1 km']);
        $page = Livewire::actingAs($goal->user)->test(CreateEdit::class, ['uuid' => $goal->uuid]);

        $page->set('category', 'inventada')->call('nextStep')->assertHasErrors('category')->assertSet('step', 1);
        $page->set('category', 'pessoal')->set('micro_tasks', [['title' => str_repeat('a', 256)]])
            ->call('save')
            ->assertHasErrors('micro_tasks.0.title')
            ->assertHasNoErrors('deadline');
        $page->set('micro_tasks', [['title' => 'Correr 1 km']])
            ->set('deadline', today()->subDay()->toDateString())
            ->call('save')
            ->assertHasErrors('deadline');
        $page->set('deadline', today()->subDays(5)->toDateString())->call('save')->assertHasNoErrors();

        Livewire::actingAs($goal->user)->test(CreateEdit::class)
            ->set('title', 'Outra meta')
            ->set('deadline', today()->subDay()->toDateString())
            ->set('micro_tasks', [['title' => 'Correr 1 km']])
            ->call('save')
            ->assertHasErrors('deadline');
    }

    public function test_goal_failure_is_logged_with_the_uuid_and_shown(): void
    {
        $goal = $this->createGoal(['is_streak_enabled' => true]);
        $this->mock(ExperienceService::class, fn (MockInterface $mock) => $mock->shouldReceive('award')->andThrow(new Exception('Falha de teste.')));
        Log::spy();

        Livewire::actingAs($goal->user)->test(Show::class, ['uuid' => $goal->uuid])
            ->call('confirmStreak')
            ->assertDispatched('toast', message: 'Erro ao registrar ofensiva.', type: 'error');

        Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context): bool => $context['goal_uuid'] === $goal->uuid)->once();
        $this->assertDatabaseCount('streaks', 0);
    }

    public function test_dashboard_marks_and_unmarks_a_task(): void
    {
        $goal = $this->createGoal();
        $task = $goal->microTasks()->create(['title' => 'Correr 1 km']);
        $page = Livewire::actingAs($goal->user)->test(Dashboard::class);

        $page->call('toggleMicroTask', $task->id)->assertDispatched('toast', type: 'success');
        $this->assertTrue($task->fresh()->is_completed);
        $page->call('toggleMicroTask', $task->id);
        $this->assertFalse($task->fresh()->is_completed);
    }

    public function test_goal_screens_show_style_and_progress_from_the_model(): void
    {
        $goal = $this->createGoal(['category' => 'financeiro']);
        $goal->microTasks()->createMany([['title' => 'Uma', 'is_completed' => true], ['title' => 'Duas'], ['title' => 'Três']]);

        Livewire::actingAs($goal->user)->test(Index::class)->assertSee('33%')->assertSeeHtml('text-blue-700');
        Livewire::actingAs($goal->user)->test(Show::class, ['uuid' => $goal->uuid])->assertSee('33%')->assertSeeHtml('text-blue-700');
    }

    #[DataProvider('completions')]
    public function test_goal_is_completed_once_with_the_row_locked(string $component, string $parameter): void
    {
        $goal = $this->createGoal();
        $page = Livewire::actingAs($goal->user)->test($component, $component === Show::class ? ['uuid' => $goal->uuid] : []);
        $arguments = $parameter === '' ? [] : [$goal->{$parameter}];
        DB::enableQueryLog();

        $page->call('completeGoal', ...$arguments)->assertDispatched('toast', type: 'success');

        // O sqlite não tem trava de linha e tira o "for update"; a prova vale no MySQL (telas.yml).
        if (DB::getDriverName() === 'mysql') {
            $locks = array_filter(array_column(DB::getQueryLog(), 'query'), fn (string $query): bool => str_contains($query, 'from `goals`') && str_ends_with($query, 'for update'));
            $this->assertCount(1, $locks);
        }

        $page->call('completeGoal', ...$arguments)->assertDispatched('toast', message: 'Esta meta já foi concluída!', type: 'error');
        $this->assertSame('completed', $goal->fresh()->status);
        $this->assertSame(500, $goal->user->current_xp);
        $this->assertDatabaseCount('social_posts', 1);
        $this->assertSame(1, DB::transactionLevel());
    }

    public static function completions(): array
    {
        return ['painel' => [Dashboard::class, 'id'], 'detalhe' => [Show::class, '']];
    }

    public function test_reminder_ignores_archived_and_completed_goals(): void
    {
        Notification::fake();
        $active = $this->createGoal(['is_streak_enabled' => true]);
        $archived = $this->createGoal(['is_streak_enabled' => true, 'status' => 'archived']);
        $completed = $this->createGoal(['is_streak_enabled' => true, 'status' => 'completed']);
        foreach ([$active, $archived, $completed] as $goal) {
            $goal->streaks()->create(['completed_date' => today()->subDay()->toDateString()]);
        }
        $archivedOfActiveUser = $active->user->goals()->create(['title' => 'Parada', 'category' => 'saude', 'is_streak_enabled' => true, 'status' => 'archived']);
        $archivedOfActiveUser->streaks()->create(['completed_date' => today()->subDay()->toDateString()]);

        $this->assertSame(1, app(NotificationService::class)->sendStreakReminders('morning'));

        Notification::assertSentTo($active->user, StreakReminderNotification::class, fn (StreakReminderNotification $notification): bool => count($notification->goals) === 1);
        Notification::assertNotSentTo([$archived->user, $completed->user], StreakReminderNotification::class);
    }

    public function test_streak_is_recorded_once_a_day_and_counted_by_its_date(): void
    {
        $goal = $this->createGoal(['is_streak_enabled' => true]);
        $service = app(StreakService::class);
        $goal->streaks()->create(['completed_date' => today()->subDay()->toDateString()]);

        $this->assertSame(0, $service->getTodayCompletions($goal->user));
        $this->assertNotNull($service->recordStreak($goal));
        $this->assertNull($service->recordStreak($goal));
        $this->assertSame(1, $service->getTodayCompletions($goal->user));
    }

    public function test_top_bar_streak_is_cached_until_it_changes(): void
    {
        $goal = $this->createGoal(['is_streak_enabled' => true]);
        $user = $goal->user;
        $this->assertSame(0, $user->streak);

        $goal->streaks()->create(['completed_date' => today()->subDay()->toDateString()]);
        $this->assertSame(0, $user->streak);

        Livewire::actingAs($user)->test(Show::class, ['uuid' => $goal->uuid])->call('confirmStreak')->assertDispatched('toast', type: 'success');
        $this->assertSame(2, $user->streak);

        Livewire::actingAs($user)->test(Show::class, ['uuid' => $goal->uuid])->call('deleteGoal');
        $this->assertSame(0, $user->streak);
    }

    private function createGoal(array $attributes = []): Goal
    {
        return User::factory()->create()->goals()->create([
            'title' => 'Correr 5 km',
            'category' => 'saude',
            'status' => 'active',
            ...$attributes,
        ]);
    }
}
