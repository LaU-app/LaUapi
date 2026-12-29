<?php

namespace App\Services;

use App\Models\StudyInterval;
use App\Models\StudySession;
use App\Models\User;
use Carbon\CarbonImmutable;

class StudyStatistics
{
    public function summary(User $user): array
    {
        $today = CarbonImmutable::now(config('study.timezone'))->startOfDay();
        $week = $today->startOfWeek();
        $month = $today->startOfMonth();
        $daily = StudyInterval::query()->whereHas('session', fn ($q) => $q->where('user_id', $user->id));
        $sum = fn ($from) => (int) (clone $daily)->whereBetween('studied_on', [$from->toDateString(), $today->toDateString()])->sum('duration_seconds');
        $days = (clone $daily)->whereBetween('studied_on', [$week->toDateString(), $week->addDays(6)->toDateString()])
            ->selectRaw('studied_on, SUM(duration_seconds) as seconds')->groupBy('studied_on')->pluck('seconds', 'studied_on');
        $qualifying = (clone $daily)->selectRaw('studied_on, SUM(duration_seconds) as seconds')->groupBy('studied_on')
            ->havingRaw('SUM(duration_seconds) >= ?', [config('study.streak_minimum_seconds')])->orderBy('studied_on')->pluck('studied_on');
        $best = $run = 0;
        $previous = null;
        foreach ($qualifying as $day) {
            $date = CarbonImmutable::parse($day, config('study.timezone'));
            $run = $previous && $previous->addDay()->isSameDay($date) ? $run + 1 : 1;
            $best = max($best, $run);
            $previous = $date;
        }
        $current = $previous && $previous->greaterThanOrEqualTo($today->subDay()) ? $run : 0;
        $completed = $user->studySessions()->where('status', 'completed');
        $weekSeconds = $sum($week);

        return [
            'timezone' => config('study.timezone'), 'today_seconds' => $sum($today),
            'week_seconds' => $weekSeconds, 'month_seconds' => $sum($month),
            'sessions_completed' => $user->studySessions()->whereIn('status', ['completed', 'finished'])->where('duration_seconds', '>', 0)->count(),
            'pomodoros_completed' => (clone $completed)->count(),
            'pomodoros_today' => (clone $completed)->where('ended_at', '>=', $today->utc())->count(),
            'pomodoros_this_week' => (clone $completed)->where('ended_at', '>=', $week->utc())->count(),
            'current_streak' => $current, 'best_streak' => $best,
            'streak_minimum_seconds' => config('study.streak_minimum_seconds'),
            'daily_average_seconds' => (int) round($weekSeconds / ($today->dayOfWeekIso)),
            'weekly' => collect(range(0, 6))->map(fn ($n) => [
                'date' => $week->addDays($n)->toDateString(),
                'seconds' => (int) ($days[$week->addDays($n)->toDateString()] ?? 0),
            ])->all(),
        ];
    }

    /** @return array{from: string, to: string, days: array<string, int>, top: array} */
    public function calendar(User $user, int $weeks): array
    {
        $today = CarbonImmutable::now(config('study.timezone'))->startOfDay();
        $from = $today->startOfWeek()->subWeeks($weeks - 1);

        return [
            'from' => $from->toDateString(), 'to' => $today->toDateString(),
            'days' => StudyInterval::query()->whereHas('session', fn ($q) => $q->where('user_id', $user->id))
                ->whereBetween('studied_on', [$from->toDateString(), $today->toDateString()])
                ->selectRaw('studied_on, SUM(duration_seconds) as seconds')->groupBy('studied_on')->orderBy('studied_on')
                ->pluck('seconds', 'studied_on')->map(fn ($s) => (int) $s)->all(),
            // Una tarea renombrada sigue siendo la misma; lo que se estudió sin tarea va junto
            'top' => $user->studySessions()->with('task:id,title')->where('duration_seconds', '>', 0)
                ->where('started_at', '>=', $today->subDays(29)->utc())
                ->selectRaw('task_id, SUM(duration_seconds) as seconds, COUNT(*) as sessions')
                ->groupBy('task_id')->orderByDesc('seconds')->limit(5)->get()
                ->map(fn ($s) => ['task_id' => $s->task_id, 'title' => $s->task?->title, 'seconds' => (int) $s->seconds, 'sessions' => (int) $s->sessions])->all(),
        ];
    }

    /**
     * Personas distintas con un bloque en marcha, sin contarte. Un bloque que quedó abierto (se cerró la app) deja de contar
     * diez minutos después de cuando debía terminar.
     */
    public function focusingNow(User $user): int
    {
        $running = fn () => StudySession::query()->where('status', 'running')->where('user_id', '!=', $user->id);
        $targets = $running()->where('started_at', '>=', now()->subMinutes(130))->distinct()->pluck('target_seconds');
        if ($targets->isEmpty()) {
            return 0;
        }

        return $running()->where(function ($q) use ($targets) {
            foreach ($targets as $target) {
                $q->orWhere(fn ($w) => $w->where('target_seconds', $target)->where('started_at', '>=', now()->subSeconds($target + 600)));
            }
        })->distinct()->count('user_id');
    }
}
