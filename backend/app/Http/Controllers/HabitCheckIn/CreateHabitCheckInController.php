<?php

namespace App\Http\Controllers\HabitCheckIn;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use App\Http\Requests\HabitCheckIn\CreateHabitCheckInRequest;
use App\Models\Habits\Habit;
use App\Models\Habits\HabitCheckIn;
use App\Services\Habit\HabitService;

class CreateHabitCheckInController extends Controller
{
    public function __construct(protected HabitService $habitService) {}

    public function store(CreateHabitCheckInRequest $request, Habit $habit)
    {
        $userId = Auth::id();

        $checkIn = $this->habitService->checkIn($habit, $userId);

        return response()->json([
            'message' => 'Check-In feito com sucesso',
            'check_in'=> $checkIn,
        ], 201);
    }
}
