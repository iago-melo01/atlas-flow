<?php

namespace App\Http\Requests\HabitCheckIn;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CreateHabitCheckInRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        //$this->route pega o habito da rota 
        return $this->user()->can('checkin', $this->route('habit'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
        ];
    }

    public function after(): array {
        return [
            function(Validator $validator){
                if(!$this->route('habit')->isScheduledOn(today())){
                    $validator->errors()->add('check_in_date', 'Este hábito não deve ser marcado hoje');
                }
            }
        ];
    }
}
