<?php


namespace App\Models\Habits;

use App\Enums\CadenceType;
use App\Models\User;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['uuid', 'name', 'user_id', 'habit_template_id', 'description', 'icon', 'is_active', 'cadence_type', 'cadence_config'])]
class Habit extends Model
{
    use HasUuid, HasFactory;

    protected function casts(): array
    {
        return [
            'cadence_type' => CadenceType::class,
            'cadence_config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected function scheduledToday(): Attribute 
    {
        return Attribute::get(fn () => $this->isScheduledOn(today()));
    }
    
    public function isScheduledOn(CarbonInterface $date): bool{
        //custom e daily retornam true de antemão, pois custom se refere a  
        //por exemplo(pelo menos x vezes na semana )
        if($this->cadence_type !== CadenceType::WEEKLY){
            return true;
        }

        // compara o dia da semana da data de hoje com o dia definido no habito
        //dayOfWeek retorna um dia de 0 a 6 baseado no dia que a data está
        return in_array($date->dayOfWeek, $this->cadence_config['days_of_week'] ?? []);

    }
    public function habitTemplate(){
        return $this->belongsTo(HabitTemplate::class, 'habit_template_id', 'id');
    }

    public function checkIns(){
        return $this->hasMany(HabitCheckIn::class);
    }

    public function user(){
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
