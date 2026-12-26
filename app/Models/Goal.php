<?php

namespace App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;
use Carbon\Carbon;

class Goal extends Model implements Auditable
{
    use AuditableTrait;

    protected $fillable = [
        'user_id',
        'uuid',
        'title',
        'category',
        'is_streak_enabled',
        'status',
        'deadline',
        'completed_at',
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->uuid = (string) str()->uuid();
        });
    }

    protected $casts = [
        'is_streak_enabled' => 'boolean',
        'deadline' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected $appends = ['current_streak', 'last_completed_at', 'styles', 'progress'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function microTasks()
    {
        return $this->hasMany(MicroTask::class);
    }

    public function streaks()
    {
        return $this->hasMany(Streak::class);
    }

    public function getLastCompletedAtAttribute()
    {
        // Return Carbon object (as date) or null using the new completed_date column
        if ($this->relationLoaded('streaks')) {
            $latest = $this->streaks->sortByDesc('completed_date')->first();
            return $latest?->completed_date ? Carbon::parse($latest->completed_date) : null;
        }
        $latest = $this->streaks()->orderByDesc('completed_date')->first();
        return $latest?->completed_date ? Carbon::parse($latest->completed_date) : null;
    }

    public function getCurrentStreakAttribute()
    {
        // Get streaks using completed_date for proper timezone handling
        $streaks = $this->relationLoaded('streaks') 
            ? $this->streaks->sortByDesc('completed_date') 
            : $this->streaks()->orderByDesc('completed_date')->get();

        if ($streaks->isEmpty()) {
            return 0;
        }

        // Get unique dates (completed_date is already a DATE, no timezone issues)
        $dates = $streaks->pluck('completed_date')
            ->map(fn($d) => Carbon::parse($d)->startOfDay())
            ->unique()
            ->values();

        $today = Carbon::today(config('app.timezone'))->startOfDay();
        $yesterday = Carbon::yesterday(config('app.timezone'))->startOfDay();
        
        $firstDate = $dates->first();

        // If most recent streak is before yesterday, streak is broken
        if ($firstDate->lt($yesterday)) {
            return 0;
        }

        // Count consecutive days starting from the most recent date
        $streak = 0;
        $expectedDate = $firstDate->copy();

        foreach ($dates as $date) {
            if ($date->eq($expectedDate)) {
                $streak++;
                $expectedDate->subDay();
            } else {
                break; // Gap found, stop counting
            }
        }

        return $streak;
    }

    public function getStylesAttribute(): array
    {
        return [
            'saude' => [
                'label' => 'Saúde',
                'icon' => 'fitness_center',
                'color' => 'text-primary-ink',
                'bg' => 'bg-primary-soft',
                'bar' => 'bg-primary-ink',
            ],
            'financeiro' => [
                'label' => 'Financeiro',
                'icon' => 'payments',
                'color' => 'text-blue-700',
                'bg' => 'bg-blue-50',
                'bar' => 'bg-blue-700',
            ],
            'carreira' => [
                'label' => 'Carreira',
                'icon' => 'rocket_launch',
                'color' => 'text-purple-700',
                'bg' => 'bg-purple-50',
                'bar' => 'bg-purple-700',
            ],
            'pessoal' => [
                'label' => 'Pessoal',
                'icon' => 'psychology',
                'color' => 'text-pink-700',
                'bg' => 'bg-pink-50',
                'bar' => 'bg-pink-700',
            ],
        ][$this->category] ?? [
            'label' => ucfirst((string) $this->category),
            'icon' => 'flag',
            'color' => 'text-primary-ink',
            'bg' => 'bg-primary-soft',
            'bar' => 'bg-primary-ink',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'completed' => 'Concluída',
            'archived' => 'Desativada',
            default => 'Ativa',
        };
    }

    public function getProgressAttribute(): int
    {
        if (!$this->relationLoaded('microTasks')) {
            $this->loadCount(['microTasks', 'microTasks as completed_tasks_count' => function ($query) {
                $query->where('is_completed', true);
            }]);
            $total = $this->micro_tasks_count;
            $completed = $this->completed_tasks_count;
        } else {
            $total = $this->microTasks->count();
            $completed = $this->microTasks->where('is_completed', true)->count();
        }

        return $total > 0 ? (int) round(($completed / $total) * 100) : 0;
    }

    public function getTotalTasksAttribute(): int
    {
        return $this->relationLoaded('microTasks') ? $this->microTasks->count() : $this->microTasks()->count();
    }
}
