<x-guest-layout>
    <main class="min-h-screen flex items-center justify-center bg-[#121212] px-4 py-10">
        <section class="w-full max-w-xl overflow-hidden rounded-2xl border border-[#c5a373]/20 bg-[#1a1a1e] shadow-2xl">
            <div class="h-1.5 bg-gradient-to-r from-[#8f6b3d] via-[#c5a373] to-[#8f6b3d]"></div>

            <div class="px-6 py-10 text-center sm:px-12 sm:py-12">
                <a href="{{ url('/') }}" class="mb-7 inline-flex justify-center" aria-label="Página inicial da Alameda Barbearia">
                    <img src="{{ asset('img/logo.png') }}" alt="Alameda Barbearia" class="h-auto w-44 sm:w-52">
                </a>

                <div class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-full border border-[#c5a373]/30 bg-[#c5a373]/10 text-[#c5a373]" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75A2.25 2.25 0 0 1 6 4.5h12a2.25 2.25 0 0 1 2.25 2.25v10.5A2.25 2.25 0 0 1 18 19.5H6a2.25 2.25 0 0 1-2.25-2.25V6.75Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 6 7.5 6 7.5-6" />
                    </svg>
                </div>

                <p class="mb-2 text-xs font-semibold uppercase tracking-[0.28em] text-[#c5a373]">Confirmação de cadastro</p>
                <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">Confirme seu e-mail</h1>
                <p class="mx-auto mt-4 max-w-md text-sm leading-6 text-gray-300 sm:text-base">
                    Enviamos um link para confirmar seu endereço de e-mail. Abra a mensagem e clique no link para continuar.
                </p>

                @if (session('status') == 'verification-link-sent')
                    <div role="status" class="mt-6 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-left text-sm leading-6 text-emerald-200">
                        Um novo link foi enviado. Confira também as pastas de spam e promoções.
                    </div>
                @elseif (session('status') == 'verification-link-failed')
                    <div role="alert" class="mt-6 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-left text-sm leading-6 text-red-200">
                        Não conseguimos enviar o e-mail agora. Tente novamente mais tarde ou peça ao responsável pelo sistema para conferir as configurações SMTP do Laravel.
                    </div>
                @endif

                <form method="POST" action="{{ route('verification.send') }}" class="mt-8">
                    @csrf
                    <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-md bg-[#c5a373] px-6 py-3 text-sm font-bold uppercase tracking-[0.12em] text-[#17130e] transition hover:bg-[#d4b486] focus:outline-none focus:ring-2 focus:ring-[#c5a373] focus:ring-offset-2 focus:ring-offset-[#1a1a1e] sm:w-auto">
                        Reenviar e-mail de verificação
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="mt-5">
                    @csrf
                    <button type="submit" class="text-sm text-gray-400 underline decoration-gray-600 underline-offset-4 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-[#c5a373]">
                        Sair da conta
                    </button>
                </form>
            </div>
        </section>
    </main>
</x-guest-layout>
