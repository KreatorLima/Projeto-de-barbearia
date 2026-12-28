<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmar agendamento — {{ config('app.name') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; box-sizing: border-box; background: #121212; color: #eae6df; font-family: Arial, sans-serif; }
        main { width: min(100%, 520px); padding: 32px; box-sizing: border-box; border: 1px solid #34312d; border-radius: 16px; background: #1c1c1c; }
        h1 { margin: 0 0 12px; font-size: 24px; }
        p { color: #c8c1b7; line-height: 1.55; }
        dl { margin: 24px 0; }
        dl div { display: flex; justify-content: space-between; gap: 16px; padding: 10px 0; border-bottom: 1px solid #34312d; }
        dt { color: #a39c92; } dd { margin: 0; text-align: right; }
        button { width: 100%; border: 0; border-radius: 8px; padding: 14px 18px; background: #c1904f; color: #17130e; font-weight: 700; font-size: 15px; cursor: pointer; }
        .notice { padding: 14px; border-radius: 8px; background: #29251f; }
    </style>
</head>
<body>
<main>
    @if ($state === 'review')
        <h1>Confirmar agendamento</h1>
        <p>Confira os dados abaixo. Ao confirmar, o cliente receberá um e-mail informando que o horário está confirmado.</p>
        <dl>
            <div><dt>Cliente</dt><dd>{{ $scheduling->name }}</dd></div>
            <div><dt>Serviço</dt><dd>{{ $scheduling->service }}</dd></div>
            <div><dt>Data</dt><dd>{{ \Carbon\Carbon::parse($scheduling->date)->format('d/m/Y') }}</dd></div>
            <div><dt>Horário</dt><dd>{{ substr((string) $scheduling->time, 0, 5) }}</dd></div>
        </dl>
        <form method="POST" action="{{ request()->fullUrl() }}">
            @csrf
            <button type="submit">Confirmar e enviar e-mail</button>
        </form>
    @elseif ($state === 'confirmed')
        <h1>Agendamento confirmado</h1>
        <p class="notice">O cliente foi avisado por e-mail.</p>
    @elseif ($state === 'already_confirmed')
        <h1>Este horário já foi confirmado</h1>
        <p class="notice">O cliente já recebeu a confirmação.</p>
    @elseif ($state === 'webhook_not_configured')
        <h1>Confirmação ainda não configurada</h1>
        <p class="notice">O envio do e-mail de confirmação ainda não está conectado ao n8n. O agendamento continua pendente.</p>
    @elseif ($state === 'notification_failed')
        <h1>Não foi possível enviar o e-mail</h1>
        <p class="notice">O agendamento continua pendente. Avise o responsável pelo sistema para verificar o n8n e tente novamente.</p>
    @else
        <h1>Este agendamento não pode ser confirmado</h1>
        <p class="notice">O status do agendamento já foi alterado.</p>
    @endif
</main>
</body>
</html>
