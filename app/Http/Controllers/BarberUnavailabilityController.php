<?php

namespace App\Http\Controllers;

use App\Models\BarberUnavailability;
use App\Models\Scheduling;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BarberUnavailabilityController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'all_day' => ['sometimes', 'boolean'],
            'time' => ['nullable', 'required_unless:all_day,1', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $allDay = $request->boolean('all_day');
        $time = $allDay ? null : $validated['time'];

        $overlap = BarberUnavailability::where('user_id', $request->user()->id)
            ->whereDate('date', $validated['date'])
            ->where(function ($query) use ($allDay, $time) {
                if ($allDay) {
                    $query->whereNotNull('time')->orWhereNull('time');
                } else {
                    $query->whereNull('time')->orWhere('time', $time);
                }
            })
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'date' => 'Já existe um bloqueio que cobre esse período.',
            ]);
        }

        $appointmentConflict = Scheduling::where('date', $validated['date'])
            ->where(function ($query) use ($request) {
                $query->where('barber', $request->user()->name)
                    ->orWhere('barber', 'Sem preferência');
            })
            ->when($time !== null, fn ($query) => $query->where('time', $time))
            ->exists();

        BarberUnavailability::create([
            'user_id' => $request->user()->id,
            'date' => $validated['date'],
            'time' => $time,
            'reason' => $validated['reason'] ?? null,
        ]);

        $message = $appointmentConflict
            ? 'Indisponibilidade registrada. Há clientes já agendados nesse período; entre em contato com eles.'
            : 'Indisponibilidade registrada; esse período não poderá ser reservado.';

        return back()->with('success', $message);
    }

    public function destroy(Request $request, BarberUnavailability $unavailability)
    {
        abort_unless($unavailability->user_id === $request->user()->id, 404);

        $unavailability->delete();

        return back()->with('success', 'Bloqueio removido. O horário voltou a ficar disponível.');
    }
}
