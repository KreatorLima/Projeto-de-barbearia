<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Scheduling;
use App\Models\BarberUnavailability;
use App\Models\User;
use App\Models\Setting;
use App\Models\Barber;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash; 
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function landing()
    {
        return view('dashboards.client', ['barbeiros' => collect()]);
    }

    // Rota centralizada para onde o login aponta junto com a atualização do last_activity
    public function redirect(Request $request)
    {
        $request->user()->update([
            'last_activity' => now()
        ]);

        $role = $request->user()->role;

        return match ($role) {
            'admin' => redirect()->route('admin.dashboard'),
            'manager' => redirect()->route('manager.dashboard'),
            'client' => redirect()->route('client.dashboard'),
            default => redirect()->route('client.dashboard'),
        };
    }

    public function clientIndex() {
        $barbeiros = Barber::with('user')
            ->where('ativo', true)
            ->whereHas('user', fn ($query) => $query->where('role', 'manager'))
            ->get();

        return view('dashboards.client', compact('barbeiros'));
    }

    public function managerIndex()
    {
        $user = auth()->user();
        $agendamentos = Scheduling::where('barber', auth()->user()->name)
            ->whereDate('date', today())
            ->orderBy('time')
            ->get();

        $indisponibilidades = BarberUnavailability::where('user_id', $user->id)
            ->whereDate('date', '>=', today())
            ->orderBy('date')->orderBy('time')
            ->get();

        return view('dashboards.manager', compact('agendamentos', 'indisponibilidades'));
    }

    public function adminIndex()
    {
        // Aceita os formatos usados por versões antigas e atuais do status.
        $statusConcluido = ['Concluído', 'concluído', 'Concluido', 'concluido'];

        $agendamentos = Scheduling::whereDate('date', today())->get();
        $agendamentosConcluidos = Scheduling::whereDate('date', today())
            ->whereIn('status', $statusConcluido)
            ->get();
        $semana = Scheduling::whereBetween('date', [now()->startOfWeek(), now()->endOfWeek()])
            ->whereIn('status', $statusConcluido)
            ->get();
        $agendamentosMensais = Scheduling::whereMonth('date', now()->month)->get();
        $metaMensal = Setting::query()->value('monthly_goal') ?? 100;

        $agendamentosSemana = Scheduling::whereBetween('date', [
            now()->startOfWeek(\Carbon\Carbon::MONDAY),
            now()->startOfWeek(\Carbon\Carbon::MONDAY)->copy()->addDays(5)
        ])
        ->whereIn('status', $statusConcluido)
        ->selectRaw('DATE(date) as dia, COUNT(*) as total')
        ->groupBy('dia')
        ->get();

        $faturamentoSemana = Scheduling::whereBetween('date', [
            now()->startOfWeek(\Carbon\Carbon::MONDAY),
            now()->startOfWeek(\Carbon\Carbon::MONDAY)->copy()->addDays(5)
        ])
        ->whereIn('status', $statusConcluido)
        ->selectRaw('DATE(date) as dia, SUM(price) as total')
        ->groupBy('dia')
        ->get();

        $diasSemana = collect();

        for ($i = 0; $i < 6; $i++) {
            $data = now()->startOfWeek(\Carbon\Carbon::MONDAY)->copy()->addDays($i);

            $diasSemana->push([
                'dia' => $data,

                // quantidade de agendamentos
                'total' => $agendamentosSemana
                    ->firstWhere('dia', $data->format('Y-m-d'))
                    ->total ?? 0,

                // valor arrecadado no dia
                'faturamento' => $faturamentoSemana
                    ->firstWhere('dia', $data->format('Y-m-d'))
                    ->total ?? 0,
            ]);
        }

        $barbeirosAtivos = User::where('role', 'manager')
            ->where('last_activity', '>=', now()->subMinutes(5))
            ->count();

        $barbeirosTotal = User::where('role', 'manager')->count();
        $equipe = Barber::with('user')
            ->whereHas('user', fn ($query) => $query->where('role', 'manager'))
            ->get();
        $agendamentosPorBarbeiro = $semana->groupBy('barber');
        $rankingBarbeiros = $equipe
            ->map(function (Barber $barbeiro) use ($agendamentosPorBarbeiro) {
                $agendamentosDoBarbeiro = $agendamentosPorBarbeiro->get($barbeiro->user->name, collect());

                return [
                    'nome' => $barbeiro->user->name,
                    'cortes' => $agendamentosDoBarbeiro->count(),
                    'faturamento' => $agendamentosDoBarbeiro->sum(fn ($agendamento) => (float) $agendamento->price),
                ];
            })
            ->sortByDesc('cortes')
            ->values();
        $maxCortesRanking = max(1, (int) $rankingBarbeiros->max('cortes'));

        $especialidades = Barber::select('especialidades')->distinct()->get();

        $cargo = Barber::select('cargo')->distinct()->get();

        return view('dashboards.admin', compact(
            'agendamentos',
            'agendamentosMensais',
            'agendamentosConcluidos',
            'semana',
            'barbeirosAtivos',
            'barbeirosTotal',
            'equipe',
            'rankingBarbeiros',
            'maxCortesRanking',
            'metaMensal',
            'agendamentosSemana',
            'diasSemana',
            'faturamentoSemana'
        ));
    }

    public function updateMeta(Request $request)
    {
        $request->validate([
            'meta_mensal' => 'required|integer|min:1'
        ]);

        $setting = Setting::query()->first() ?? new Setting();
        $setting->monthly_goal = $request->integer('meta_mensal');
        $setting->save();

        return back()->with('success', 'Meta atualizada!');
    }

    public function store(Request $request)
    {
        // 1. Validação dos dados
        $request->validate([
            'nome' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'senha' => 'required|min:8|confirmed',
            'cargo' => 'nullable|string',
            'whatsapp' => 'nullable|string',
            'especialidades' => 'nullable|string',
        ]);

        // 2. Usar Transaction para garantir integridade
        $user = DB::transaction(function () use ($request) {

            // Cadastra o usuário no sistema como 'manager' (Barbeiro)
            $user = User::create([
                'name' => $request->nome,
                'email' => $request->email,
                'password' => Hash::make($request->senha),
                'role' => 'manager', // Mantido no padrão 'manager' conforme seu projeto
            ]);

            // Cadastra os detalhes complementares na tabela barbers
            $user->barber()->create([
                'cargo' => $request->cargo,
                'whatsapp' => $request->whatsapp,
                'especialidades' => $request->especialidades,
                'ativo' => $request->has('ativo'),
            ]);

            return $user;
        });

        event(new Registered($user));

        $webhookUrl = config('services.n8n.barber_welcome_webhook_url');
        if ($webhookUrl) {
            try {
                $response = Http::timeout(5)->post($webhookUrl, [
                    'name' => $user->name,
                    'email' => $user->email,
                    'position' => $request->cargo,
                    'whatsapp' => $request->whatsapp,
                    'specialties' => $request->especialidades,
                    'login_url' => route('login'),
                ]);

                if (!$response->successful()) {
                    Log::warning('n8n barber welcome webhook returned an unsuccessful response.', [
                        'status' => $response->status(),
                    ]);
                }
            } catch (\Throwable $exception) {
                Log::warning('Could not notify the n8n barber welcome webhook.', [
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return redirect()->back()->with('success', 'Barbeiro cadastrado com sucesso!');
    }

    public function updateBarber(Request $request, Barber $barber)
    {
        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($barber->user_id)],
            'cargo' => 'nullable|string|max:255',
            'whatsapp' => 'nullable|string|max:30',
            'especialidades' => 'nullable|string',
            'senha' => 'nullable|string|min:8|confirmed',
        ]);

        DB::transaction(function () use ($request, $barber, $validated) {
            $user = $barber->user;
            $oldName = $user->name;
            $user->name = $validated['nome'];
            $user->email = $validated['email'];

            if (!empty($validated['senha'])) {
                $user->password = Hash::make($validated['senha']);
            }

            $user->save();

            if ($oldName !== $user->name) {
                Scheduling::where('barber', $oldName)->update(['barber' => $user->name]);
            }

            $barber->update([
                'cargo' => $validated['cargo'] ?? null,
                'whatsapp' => $validated['whatsapp'] ?? null,
                'especialidades' => $validated['especialidades'] ?? null,
                'ativo' => $request->boolean('ativo'),
            ]);
        });

        return redirect()->route('admin.dashboard')->with('success', 'Dados do barbeiro atualizados com sucesso.');
    }

    public function destroyBarber(Barber $barber)
    {
        DB::transaction(function () use ($barber) {
            $barber->user->delete();
        });

        return redirect()->route('admin.dashboard')->with('success', 'Barbeiro removido da equipe.');
    }
}
