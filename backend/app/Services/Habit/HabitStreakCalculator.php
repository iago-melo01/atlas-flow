<?php

namespace App\Services\Habit;

use App\Enums\CadenceType;
use App\Models\Habits\Habit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;


  //Calcula o streak atual de um hábito a partir das datas de check-in.
 
class HabitStreakCalculator
{
    // A semana do custom vai de domingo a sábado, igual ao seletor de dias do front.
    private const WEEK_START = CarbonInterface::SUNDAY;

    /**
     * @param iterable<CarbonInterface|string> $checkInDates datas dos check-ins do hábito
     * @param CarbonInterface $today  "hoje", recebido de fora para o teste controlar
     * @param CarbonInterface $since  início da janela: o loop nunca volta antes disso
     */
    public function calculate(
        Habit $habit,
        iterable $checkInDates,
        CarbonInterface $today,
        CarbonInterface $since,
    ): int {
        // set de 'Y-m-d' => true: o isset() responde na hora, sem percorrer uma lista
        $dates = [];
        foreach ($checkInDates as $date) {
            $dates[CarbonImmutable::parse($date)->toDateString()] = true;
        }

        $today = CarbonImmutable::parse($today)->startOfDay();
        $since = CarbonImmutable::parse($since)->startOfDay();

        // sem default: uma cadência nova no enum lança UnhandledMatchError em vez de contar errado
        return match ($habit->cadence_type) {
            CadenceType::DAILY, CadenceType::WEEKLY => $this->dayStreak($habit, $dates, $today, $since),
            CadenceType::CUSTOM => $this->weekStreak($habit, $dates, $today, $since),
        };
    }

    /**
     * Daily e weekly: anda dia a dia para trás a partir de hoje.
     */
    private function dayStreak(Habit $habit, array $dates, CarbonImmutable $today, CarbonImmutable $since): int
    {
        $streak = 0;

        for ($day = $today; $day->gte($since); $day = $day->subDay()) {
            if (! $habit->isScheduledOn($day)) {
                continue; // folga do weekly: não conta e não quebra
            }

            if (isset($dates[$day->toDateString()])) {
                $streak++;
                continue;
            }

            if ($day->equalTo($today)) {
                continue; // hoje ainda não acabou
            }

            break; // dia obrigatório passado sem check-in
        }

        return $streak;
    }

    /**
     * Custom (N vezes por semana): anda semana a semana para trás a partir da atual.
     */
    private function weekStreak(Habit $habit, array $dates, CarbonImmutable $today, CarbonImmutable $since): int
    {
        // a validação (create e update) garante um inteiro entre 1 e 7 para o custom
        $target = (int) $habit->cadence_config['times_per_week'];

        // 'domingo da semana' => quantidade de check-ins naquela semana
        $perWeek = [];
        foreach (array_keys($dates) as $date) {
            $week = CarbonImmutable::parse($date)->startOfWeek(self::WEEK_START)->toDateString();
            $perWeek[$week] = ($perWeek[$week] ?? 0) + 1;
        }

        $currentWeek = $today->startOfWeek(self::WEEK_START);
        $firstWeek = $since->startOfWeek(self::WEEK_START);
        $streak = 0;

        for ($week = $currentWeek; $week->gte($firstWeek); $week = $week->subWeek()) {
            if (($perWeek[$week->toDateString()] ?? 0) >= $target) {
                $streak++;
                continue;
            }

            if ($week->equalTo($currentWeek)) {
                continue; // semana atual ainda em andamento
            }

            break; // semana passada abaixo da meta
        }

        return $streak;
    }
}
