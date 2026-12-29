<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>Confirme seu e-mail | Alameda Barbearia</title>
</head>
<body style="margin:0;padding:0;background-color:#121212;font-family:Arial,Helvetica,sans-serif;color:#c5beb4;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">
        Confirme seu endereço de e-mail para concluir o cadastro na Alameda Barbearia.
    </div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#121212;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;background-color:#1c1c1c;border:1px solid #34312e;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td align="center" style="padding:30px 24px 24px;border-bottom:1px solid #34312e;">
                            <div style="font-size:13px;letter-spacing:3px;font-weight:bold;color:#c1904f;text-transform:uppercase;">Alameda Barbearia</div>
                            <div style="margin-top:8px;font-size:12px;letter-spacing:1px;color:#a39c92;text-transform:uppercase;">Cuidado nos detalhes</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:36px 32px 18px;">
                            <div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#c1904f;font-weight:bold;">Ativação da conta</div>
                            <h1 style="margin:12px 0 18px;font-size:28px;line-height:1.25;color:#f1ede7;">Confirme seu e-mail</h1>
                            <p style="margin:0 0 14px;font-size:16px;line-height:1.6;color:#c5beb4;">Olá, {{ $user->name }}.</p>
                            <p style="margin:0 0 24px;font-size:15px;line-height:1.7;color:#c5beb4;">Que bom ter você com a gente. Para concluir seu cadastro e acessar sua conta, confirme que este endereço de e-mail pertence a você.</p>
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto 24px;">
                                <tr>
                                    <td align="center" bgcolor="#c1904f" style="border-radius:6px;">
                                        <a href="{{ $verificationUrl }}" style="display:inline-block;padding:15px 26px;border:1px solid #c1904f;border-radius:6px;background-color:#c1904f;color:#17130e;font-size:13px;font-weight:bold;letter-spacing:1px;text-decoration:none;text-transform:uppercase;">Confirmar meu e-mail</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#a39c92;">Este link expira em {{ $expiration }} minutos.</p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#a39c92;">Se você não criou uma conta na Alameda Barbearia, pode ignorar esta mensagem.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 32px 28px;border-top:1px solid #34312e;">
                            <p style="margin:0 0 8px;font-size:12px;line-height:1.6;color:#a39c92;">Se o botão não funcionar, copie este endereço e abra no navegador:</p>
                            <a href="{{ $verificationUrl }}" style="font-size:12px;line-height:1.6;color:#c1904f;word-break:break-all;">{{ $verificationUrl }}</a>
                            <p style="margin:20px 0 0;font-size:12px;line-height:1.6;color:#a39c92;">Alameda Barbearia · E-mail automático de confirmação de cadastro.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
