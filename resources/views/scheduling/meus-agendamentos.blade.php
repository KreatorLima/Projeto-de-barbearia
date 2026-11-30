<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script>try { const t=localStorage.getItem('alameda-theme'); if(t==='light'||t==='dark') document.documentElement.classList.toggle('dark',t==='dark'); } catch(e) {}</script>
  <title>Meus agendamentos — Alameda Barbearia</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=IBM+Plex+Mono:wght@400;500&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config={darkMode:'class',theme:{extend:{colors:{surface:{DEFAULT:'#FFFFFF',dark:'#121212'},card:{DEFAULT:'#FBFAF8',dark:'#1C1C1C'},ink:{DEFAULT:'#1C1815',dark:'#EAE6DF'},'ink-dim':{DEFAULT:'#6E675D',dark:'#A39C92'},brass:{DEFAULT:'#A06E2E',dark:'#C1904F'},line:{DEFAULT:'#E7E2D9',dark:'#2C2C2A'}},fontFamily:{display:['Anton','sans-serif'],mono:['"IBM Plex Mono"','monospace'],sans:['"Work Sans"','sans-serif']}}}}</script>
</head>
<body class="min-h-screen bg-surface dark:bg-surface-dark text-ink dark:text-ink-dark font-sans antialiased">
  <header class="border-b border-line dark:border-line-dark">
    <nav class="max-w-6xl mx-auto px-4 sm:px-6 h-[76px] flex items-center justify-between">
      <a href="{{ route('client.dashboard') }}" aria-label="Voltar ao painel"><img src="/img/logo.png" alt="Alameda Barbearia" class="h-14 w-14 invert dark:invert-0"></a>
      <div class="flex items-center gap-3"><a href="{{ route('scheduling.index') }}" class="rounded bg-brass dark:bg-brass-dark px-4 py-2.5 text-sm text-white">Novo agendamento</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded border border-line dark:border-line-dark px-4 py-2.5 text-sm">Sair</button></form>
      </div>
    </nav>
  </header>
  <main class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
    <div class="mb-8"><p class="font-mono text-xs uppercase tracking-[0.14em] text-brass dark:text-brass-dark">Sua agenda</p><h1 class="font-display uppercase text-4xl sm:text-5xl mt-2">Meus agendamentos</h1><p class="text-ink-dim dark:text-ink-dim-dark mt-3">Consulte seus horários e atualize ou cancele seus agendamentos.</p></div>

    @if(session('success'))<div role="status" class="mb-6 rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-300">{{ session('success') }}</div>@endif
    @if($errors->any())<div role="alert" class="mb-6 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-300">{{ $errors->first() }}</div>@endif

    <div class="overflow-x-auto rounded-xl border border-line dark:border-line-dark bg-card dark:bg-card-dark">
      <table class="w-full min-w-[760px] text-left text-sm">
        <thead class="bg-black/[.03] dark:bg-white/[.03] text-ink-dim dark:text-ink-dim-dark"><tr>
          <th class="px-5 py-4 font-medium">Data e horário</th><th class="px-5 py-4 font-medium">Serviço</th><th class="px-5 py-4 font-medium">Barbeiro</th><th class="px-5 py-4 font-medium">Valor</th><th class="px-5 py-4 font-medium">Status</th><th class="px-5 py-4 font-medium">Ações</th>
        </tr></thead>
        <tbody class="divide-y divide-line dark:divide-line-dark">
          @forelse($agendamentos as $agendamento)
            <tr>
              <td class="px-5 py-4 whitespace-nowrap"><span class="font-medium">{{ \Illuminate\Support\Carbon::parse($agendamento->date)->format('d/m/Y') }}</span><span class="block font-mono text-xs text-ink-dim dark:text-ink-dim-dark mt-1">{{ substr($agendamento->time, 0, 5) }}</span></td>
              <td class="px-5 py-4">{{ $agendamento->service }}</td><td class="px-5 py-4">{{ $agendamento->barber }}</td>
              <td class="px-5 py-4 whitespace-nowrap">R$ {{ number_format((float)$agendamento->price, 2, ',', '.') }}</td>
              <td class="px-5 py-4">{{ ucfirst($agendamento->status ?? 'Pendente') }}</td>
              <td class="px-5 py-4"><div class="flex items-center gap-3"><a href="#editar-{{ $agendamento->id }}" class="text-brass dark:text-brass-dark hover:underline">Editar</a>
                <form method="POST" action="{{ route('client.schedulings.destroy', $agendamento) }}" onsubmit="return confirm('Excluir este agendamento?')">@csrf @method('DELETE')<button class="text-red-600 dark:text-red-400 hover:underline">Excluir</button></form>
              </div></td>
            </tr>
            <tr><td colspan="6" class="px-5 pb-5">
              <details id="editar-{{ $agendamento->id }}" class="rounded-lg border border-line dark:border-line-dark p-4"><summary class="cursor-pointer text-sm font-medium">Editar este agendamento</summary>
                <form method="POST" action="{{ route('client.schedulings.update', $agendamento) }}" class="mt-4 grid sm:grid-cols-2 lg:grid-cols-3 gap-4">@csrf @method('PUT')
                  <label class="text-xs text-ink-dim dark:text-ink-dim-dark">Serviço<select name="service" required class="mt-1 block w-full rounded border border-line dark:border-line-dark bg-surface dark:bg-surface-dark px-3 py-2 text-sm text-ink dark:text-ink-dark">
                    @foreach(['Corte tradicional','Corte + Barba','Pigmentação de barba','Relaxamento','Barba desenhada','Sobrancelha','Corte infantil','Platinado'] as $servico)<option value="{{ $servico }}" @selected($agendamento->service === $servico)>{{ $servico }}</option>@endforeach
                  </select></label>
                  <label class="text-xs text-ink-dim dark:text-ink-dim-dark">Barbeiro<select name="barber" required class="mt-1 block w-full rounded border border-line dark:border-line-dark bg-surface dark:bg-surface-dark px-3 py-2 text-sm text-ink dark:text-ink-dark">@foreach($barbeiros as $barbeiro)<option value="{{ $barbeiro }}" @selected($agendamento->barber === $barbeiro)>{{ $barbeiro }}</option>@endforeach</select></label>
                  <label class="text-xs text-ink-dim dark:text-ink-dim-dark">Data<input type="date" name="date" required min="{{ now()->toDateString() }}" value="{{ $agendamento->date }}" class="mt-1 block w-full rounded border border-line dark:border-line-dark bg-surface dark:bg-surface-dark px-3 py-2 text-sm text-ink dark:text-ink-dark"></label>
                  <label class="text-xs text-ink-dim dark:text-ink-dim-dark">Horário<input type="time" name="time" required value="{{ substr($agendamento->time, 0, 5) }}" class="mt-1 block w-full rounded border border-line dark:border-line-dark bg-surface dark:bg-surface-dark px-3 py-2 text-sm text-ink dark:text-ink-dark"></label>
                  <label class="text-xs text-ink-dim dark:text-ink-dim-dark">WhatsApp<input type="tel" name="phone" required value="{{ $agendamento->phone }}" class="mt-1 block w-full rounded border border-line dark:border-line-dark bg-surface dark:bg-surface-dark px-3 py-2 text-sm text-ink dark:text-ink-dark"></label>
                  <label class="text-xs text-ink-dim dark:text-ink-dim-dark sm:col-span-2 lg:col-span-1">Observações<textarea name="notes" rows="1" class="mt-1 block w-full rounded border border-line dark:border-line-dark bg-surface dark:bg-surface-dark px-3 py-2 text-sm text-ink dark:text-ink-dark">{{ $agendamento->notes }}</textarea></label>
                  <div class="sm:col-span-2 lg:col-span-3"><button class="rounded bg-brass dark:bg-brass-dark px-4 py-2.5 text-sm text-white">Salvar alterações</button></div>
                </form>
              </details>
            </td></tr>
          @empty
            <tr><td colspan="6" class="px-5 py-14 text-center"><p class="font-medium">Você ainda não tem agendamentos.</p><a href="{{ route('scheduling.index') }}" class="inline-block mt-3 text-brass dark:text-brass-dark hover:underline">Escolher um horário</a></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>
