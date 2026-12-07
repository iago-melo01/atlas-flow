<?php

namespace Tests\Feature\Habit;

use App\Models\Habits\Habit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListHabitTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/habit/list';
    public function test_lista_apenas_os_usuarios_logados(): void {
        $user = User::factory()->create();
        $outro = User::factory()->create();

        $meu = Habit::factory()->for($user)->create();
        Habit::factory()->for($outro)->create();

        $this->actingAs($user)->getJson(self::URL)
            ->assertOk()
            ->assertJsonCount(1, 'habits')
            ->assertJsonPath('habits.0.uuid', $meu->uuid);
    }

    public function test_retorna_lista_vazia_quando_usuario_nao_tem_habitos(): void {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson(self::URL)
            ->assertOk()
            ->assertJsonCount(0, 'habits');
    }

    public function test_se_usuario_nao_autenticado_recebe_401(): void {
        $this->getJson(self::URL)->assertUnauthorized();
    }

    public function test_check_in_today_indica_se_foi_marcado_hoje(): void {
        $user = User::factory()->create();

        $marcado = Habit::factory()->for($user)->create(['name' => 'A']);

        Habit::factory()->for($user)->create(['name' => 'B']);

        $marcado->checkIns()->create([
            'user_id' => $user->id,
            'check_in_date' => today()->toDateString(),
            'completed_at' => now(),
        ]);

        $this->actingAs($user)->getJson(self::URL)
            ->assertOK()
            ->assertJsonPath('habits.0.check_in_today', true)
            ->assertJsonPath('habits.1.check_in_today', false);
    }

    public function test_scheduled_today_true_em_dia_agendado(): void {
        $user = User::factory()->create();
        Habit::factory()->for($user)->weekly([1, 3, 5])->create();
        $this->travelTo(now()->next(Carbon::MONDAY));

        $this->actingAs($user)->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('habits.0.scheduled_today', true);
    }

    public function test_scheduled_today_false_em_dia_nao_agendado(): void {
        $user = User::factory()->create();
        Habit::factory()->for($user)->weekly([1, 3, 5])->create();
        $this->travelTo(now()->next(Carbon::TUESDAY));

        $this->actingAs($user)->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('habits.0.scheduled_today', false);
    }
}