<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Scheduling;
use App\Models\Barber;
use App\Models\BarberUnavailability;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class SchedulingController extends Controller
{
    // Exibe a página com a tabela de horários de agendamento (Cliente)
    public function index()
    {
        // Busca todos os agendamentos do banco para marcar como "Ocupado" na tabela
        $agendamentos = Scheduling::orderBy('date', 'asc')->get();
        $reservas = $agendamentos->map(fn (Scheduling $agendamento) => [
            'date' => (string) $agendamento->date,
            'time' => substr((string) $agendamento->time, 0, 5),
            'barber' => $agendamento->barber,
            'all_day' => false,
            'blocked' => false,
        ])->values();
        $bloqueios = BarberUnavailability::with('user:id,name')
            ->whereBetween('date', [today()->toDateString(), today()->addDays(5)->toDateString()])
            ->get()
            ->map(fn (BarberUnavailability $bloqueio) => [
                'date' => (string) $bloqueio->date,
                'time' => $bloqueio->time ? substr((string) $bloqueio->time, 0, 5) : null,
                'barber' => $bloqueio->user->name,
                'all_day' => $bloqueio->time === null,
                'blocked' => true,
            ]);
        $reservas = $reservas->concat($bloqueios)->values();
        $barbeiros = Barber::with('user')
            ->where('ativo', true)
            ->whereHas('user', fn ($query) => $query->where('role', 'manager'))
            ->get();
        
        // Retorna a view injetando a variável $agendamentos
        return view('scheduling.agendamento', compact('agendamentos', 'barbeiros', 'reservas'));
    }

    public function myAppointments(Request $request)
    {
        $agendamentos = Scheduling::where('user_id', $request->user()->id)
            ->orderBy('date')->orderBy('time')->get();
        $barbeiros = $this->barberNames();

        return view('scheduling.meus-agendamentos', compact('agendamentos', 'barbeiros'));
    }

    // Salva o agendamento no Banco de Dados
    public function store(Request $request)
    {
        $barbeirosDisponiveis = $this->barberNames();

        // 1. Validação dos campos
        $request->validate([
            'service' => ['required', 'string', Rule::in($this->services())],
            'barber'  => ['required', 'string', Rule::in($barbeirosDisponiveis)],
            'date'    => 'required|date|after_or_equal:today',
            'time'    => 'required|date_format:H:i',
            'name'    => 'required|string|max:255',
            'phone'   => 'required|string',
            'notes'   => 'nullable|string',
        ]);

        $conflito = Scheduling::where('date', $request->date)
            ->where('time', $request->time)
            ->when($request->barber !== 'Sem preferência', function ($query) use ($request) {
                $query->where(function ($query) use ($request) {
                    $query->where('barber', $request->barber)
                        ->orWhere('barber', 'Sem preferência');
                });
            })
            ->exists();

        if ($conflito) {
            return back()
                ->withErrors(['time' => 'Esse horário já está ocupado para o barbeiro selecionado.'])
                ->withInput();
        }

        if ($this->isUnavailable($request->date, $request->time, $request->barber)) {
            return back()
                ->withErrors(['time' => 'O barbeiro selecionado não está disponível nesse dia e horário.'])
                ->withInput();
        }

        $precos = [
            'Corte tradicional'    => 45.00,
            'Corte + Barba'        => 75.00,
            'Pigmentação de barba' => 60.00,
            'Relaxamento'          => 90.00,
            'Barba desenhada'      => 40.00,
            'Sobrancelha'          => 20.00,
            'Corte infantil'       => 35.00,
            'Platinado'            => 120.00,
            
        ];

        $precoFinal = $precos[$request->service] ?? 50.00;

        $agendamento = Scheduling::create([
            'user_id' => $request->user()->id,
            'service' => $request->service,
            'barber'  => $request->barber,
            'date'    => $request->date,
            'time'    => $request->time,
            'name'    => $request->user()->name,
            'phone'   => $request->phone,
            'notes'   => $request->notes,
            'price'   => $precoFinal,
        ]);

        $webhookUrl = config('services.n8n.booking_webhook_url');
        if ($webhookUrl) {
            try {
                $barbeiroSelecionado = null;
                if ($agendamento->barber !== 'Sem preferência') {
                    $barbeiroSelecionado = Barber::with('user:id,name,email')
                        ->where('ativo', true)
                        ->whereHas('user', fn ($query) => $query
                            ->where('name', $agendamento->barber)
                            ->where('role', 'manager'))
                        ->first();
                }

                $response = Http::timeout(5)->post($webhookUrl, [
                    'appointment_id' => $agendamento->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'phone' => $agendamento->phone,
                    'service' => $agendamento->service,
                    'barber' => $agendamento->barber,
                    'barber_email' => $barbeiroSelecionado?->user?->email,
                    'confirmation_url' => $barbeiroSelecionado
                        ? URL::temporarySignedRoute(
                            'scheduling.confirm',
                            now()->addDay(),
                            ['scheduling' => $agendamento->id]
                        )
                        : null,
                    'date' => (string) $agendamento->date,
                    'time' => substr((string) $agendamento->time, 0, 5),
                ]);

                if (!$response->successful()) {
                    Log::warning('n8n booking webhook returned an unsuccessful response.', [
                        'status' => $response->status(),
                    ]);
                }
            } catch (\Throwable $exception) {
                Log::warning('Could not notify the n8n booking webhook.', [
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return redirect()->back()->with('success', 'Agendamento realizado com sucesso!');
    }

    public function confirmByBarber(Request $request, Scheduling $scheduling)
    {
        if ($request->isMethod('get')) {
            return view('scheduling.confirmar-agendamento', [
                'scheduling' => $scheduling,
                'state' => 'review',
            ]);
        }

        if ($scheduling->status === 'Confirmado') {
            return view('scheduling.confirmar-agendamento', [
                'scheduling' => $scheduling,
                'state' => 'already_confirmed',
            ]);
        }

        if ($scheduling->status !== 'pending') {
            return view('scheduling.confirmar-agendamento', [
                'scheduling' => $scheduling,
                'state' => 'unavailable',
            ]);
        }

        $webhookUrl = config('services.n8n.confirmation_webhook_url');
        if (!$webhookUrl) {
            return view('scheduling.confirmar-agendamento', [
                'scheduling' => $scheduling,
                'state' => 'webhook_not_configured',
            ]);
        }

        try {
            $response = Http::timeout(5)->post($webhookUrl, [
                'appointment_id' => $scheduling->id,
                'name' => $scheduling->name,
                'email' => $scheduling->user?->email,
                'phone' => $scheduling->phone,
                'service' => $scheduling->service,
                'barber' => $scheduling->barber,
                'date' => (string) $scheduling->date,
                'time' => substr((string) $scheduling->time, 0, 5),
            ]);

            if (!$response->successful()) {
                Log::warning('n8n confirmation webhook returned an unsuccessful response.', [
                    'status' => $response->status(),
                ]);

                return view('scheduling.confirmar-agendamento', [
                    'scheduling' => $scheduling,
                    'state' => 'notification_failed',
                ]);
            }
        } catch (\Throwable $exception) {
            Log::warning('Could not notify the n8n confirmation webhook.', [
                'error' => $exception->getMessage(),
            ]);

            return view('scheduling.confirmar-agendamento', [
                'scheduling' => $scheduling,
                'state' => 'notification_failed',
            ]);
        }

        $scheduling->status = 'Confirmado';
        $scheduling->save();

        return view('scheduling.confirmar-agendamento', [
            'scheduling' => $scheduling,
            'state' => 'confirmed',
        ]);
    }

    public function update(Request $request, Scheduling $scheduling)
    {
        abort_unless($scheduling->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'service' => ['required', 'string', Rule::in($this->services())],
            'barber' => ['required', 'string', Rule::in($this->barberNames())],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $conflito = Scheduling::where('id', '!=', $scheduling->id)
            ->where('date', $validated['date'])
            ->where('time', $validated['time'])
            ->where(function ($query) use ($validated) {
                if ($validated['barber'] === 'Sem preferência') {
                    $query->whereNotNull('barber');
                } else {
                    $query->where('barber', $validated['barber'])->orWhere('barber', 'Sem preferência');
                }
            })->exists();

        if ($conflito) {
            throw ValidationException::withMessages(['time' => 'Esse horário já está ocupado para o barbeiro selecionado.']);
        }

        if ($this->isUnavailable($validated['date'], $validated['time'], $validated['barber'])) {
            throw ValidationException::withMessages(['time' => 'O barbeiro selecionado não está disponível nesse dia e horário.']);
        }

        $prices = ['Corte tradicional' => 45, 'Corte + Barba' => 75, 'Pigmentação de barba' => 60,
            'Relaxamento' => 90, 'Barba desenhada' => 40, 'Sobrancelha' => 20, 'Corte infantil' => 35, 'Platinado' => 120];

        $reminderRelevantChange = (string) $scheduling->date !== $validated['date']
            || substr((string) $scheduling->time, 0, 5) !== $validated['time']
            || $scheduling->barber !== $validated['barber'];

        $scheduling->update($validated + [
            'name' => $request->user()->name,
            'price' => $prices[$validated['service']],
            'reminder_sent_at' => $reminderRelevantChange ? null : $scheduling->reminder_sent_at,
            'barber_reminder_sent_at' => $reminderRelevantChange ? null : $scheduling->barber_reminder_sent_at,
        ]);

        return back()->with('success', 'Agendamento atualizado com sucesso.');
    }

    public function destroy(Request $request, Scheduling $scheduling)
    {
        abort_unless($scheduling->user_id === $request->user()->id, 404);

        $clienteEmail = $request->user()->email;
        $barbeiro = null;
        if ($scheduling->barber !== 'Sem preferência') {
            $barbeiro = Barber::with('user:id,name,email')
                ->whereHas('user', fn ($query) => $query
                    ->where('name', $scheduling->barber)
                    ->where('role', 'manager'))
                ->first();
        }

        $dadosCancelamento = [
            'appointment_id' => $scheduling->id,
            'name' => $scheduling->name,
            'email' => $clienteEmail,
            'phone' => $scheduling->phone,
            'service' => $scheduling->service,
            'barber' => $scheduling->barber,
            'barber_email' => $barbeiro?->user?->email,
            'date' => (string) $scheduling->date,
            'time' => substr((string) $scheduling->time, 0, 5),
        ];

        $scheduling->delete();

        $webhookUrl = config('services.n8n.cancellation_webhook_url');
        if ($webhookUrl && $barbeiro?->user?->email) {
            try {
                $response = Http::timeout(5)->post($webhookUrl, $dadosCancelamento);

                if (!$response->successful()) {
                    Log::warning('n8n cancellation webhook returned an unsuccessful response.', [
                        'status' => $response->status(),
                    ]);
                }
            } catch (\Throwable $exception) {
                Log::warning('Could not notify the n8n cancellation webhook.', [
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return back()->with('success', 'Agendamento excluído com sucesso.');
    }

    private function barberNames(): array
    {
        return Barber::query()->where('ativo', true)
            ->whereHas('user', fn ($query) => $query->where('role', 'manager'))
            ->with('user:id,name')->get()->pluck('user.name')->push('Sem preferência')->all();
    }

    private function services(): array
    {
        return ['Corte tradicional', 'Corte + Barba', 'Pigmentação de barba', 'Relaxamento', 'Barba desenhada', 'Sobrancelha', 'Corte infantil', 'Platinado'];
    }

    private function isUnavailable(string $date, string $time, string $barber): bool
    {
        $query = BarberUnavailability::whereDate('date', $date)
            ->where(fn ($query) => $query->whereNull('time')->orWhere('time', $time));

        if ($barber !== 'Sem preferência') {
            $query->whereHas('user', fn ($userQuery) => $userQuery
                ->where('name', $barber)
                ->where('role', 'manager'));
        }

        return $query->exists();
    }

    // Painel do Barbeiro (Manager)
    public function manager()
    {
        // 1. Busca todos os agendamentos cadastrados para o dia de hoje
        $agendamentos = Scheduling::whereDate('date', today())
            ->orderBy('time', 'asc')
            ->get();

        // 2. Retorna a view dentro de 'dashboards/manager.blade.php' passando os agendamentos
        return view('dashboards.manager', compact('agendamentos'));
    }

    public function updateStatus(Request $request, $id)
    {
        $agendamento = Scheduling::findOrFail($id);
        
        // Atualiza o status para 'Concluído'
        $agendamento->status = $request->input('status', 'Concluído');
        $agendamento->save();

        return redirect()->back()->with('success', 'Atendimento finalizado com sucesso!');
    }
}
