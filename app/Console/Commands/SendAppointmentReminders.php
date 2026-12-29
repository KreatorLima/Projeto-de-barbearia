<?php

namespace App\Console\Commands;

use App\Models\Barber;
use App\Models\Scheduling;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Send customer reminders and barber agenda summaries for tomorrow.';

    public function handle(): int
    {
        $clientWebhookUrl = config('services.n8n.reminder_webhook_url');
        $barberWebhookUrl = config('services.n8n.barber_digest_webhook_url');

        if (!$clientWebhookUrl || !$barberWebhookUrl) {
            $this->error('Both n8n reminder webhook URLs must be configured.');
            Log::warning('Appointment reminders were skipped because an n8n webhook URL is missing.');

            return self::FAILURE;
        }

        $reminderDate = now('America/Sao_Paulo')->addDay()->toDateString();
        $appointments = Scheduling::with('user:id,email')
            ->whereDate('date', $reminderDate)
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhereIn('status', ['pending', 'Pendente', 'Confirmado']);
            })
            ->orderBy('time')
            ->get();

        if ($appointments->isEmpty()) {
            $this->info("No appointments found for {$reminderDate}.");

            return self::SUCCESS;
        }

        $barberEmails = [];
        foreach ($appointments as $appointment) {
            $barber = null;
            if ($appointment->barber !== 'Sem preferência') {
                $barber = Barber::with('user:id,name,email')
                    ->whereHas('user', fn ($query) => $query
                        ->where('name', $appointment->barber)
                        ->where('role', 'manager'))
                    ->first();
            }

            $barberEmails[$appointment->id] = $barber?->user?->email;
        }

        $failed = 0;
        foreach ($appointments as $appointment) {
            if ($appointment->reminder_sent_at !== null) {
                continue;
            }

            if (!$appointment->user?->email) {
                $failed++;
                Log::warning('Appointment reminder skipped because the customer has no email.', [
                    'appointment_id' => $appointment->id,
                ]);
                continue;
            }

            try {
                $response = Http::timeout(30)->post($clientWebhookUrl, [
                    'appointment_id' => $appointment->id,
                    'name' => $appointment->name,
                    'email' => $appointment->user->email,
                    'service' => $appointment->service,
                    'barber' => $appointment->barber,
                    'date' => (string) $appointment->date,
                    'time' => substr((string) $appointment->time, 0, 5),
                ]);

                if (!$response->successful()) {
                    $failed++;
                    Log::warning('n8n customer reminder webhook returned an unsuccessful response.', [
                        'appointment_id' => $appointment->id,
                        'status' => $response->status(),
                    ]);
                    continue;
                }

                $appointment->forceFill(['reminder_sent_at' => now()])->save();
                $this->line("Customer reminder sent for appointment {$appointment->id}.");
            } catch (\Throwable $exception) {
                $failed++;
                Log::warning('Could not notify the n8n customer reminder webhook.', [
                    'appointment_id' => $appointment->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $barberGroups = $appointments
            ->filter(fn (Scheduling $appointment) => $appointment->barber !== 'Sem preferência'
                && !empty($barberEmails[$appointment->id]))
            ->groupBy(fn (Scheduling $appointment) => $barberEmails[$appointment->id]);

        foreach ($barberGroups as $barberEmail => $barberAppointments) {
            if ($barberAppointments->every(fn (Scheduling $appointment) => $appointment->barber_reminder_sent_at !== null)) {
                continue;
            }

            try {
                $response = Http::timeout(30)->post($barberWebhookUrl, [
                    'barber_email' => $barberEmail,
                    'barber_name' => $barberAppointments->first()->barber,
                    'date' => $reminderDate,
                    'appointments' => $barberAppointments->map(fn (Scheduling $appointment) => [
                        'client_name' => $appointment->name,
                        'phone' => $appointment->phone,
                        'service' => $appointment->service,
                        'time' => substr((string) $appointment->time, 0, 5),
                    ])->values()->all(),
                ]);

                if (!$response->successful()) {
                    $failed++;
                    Log::warning('n8n barber agenda webhook returned an unsuccessful response.', [
                        'barber_email' => $barberEmail,
                        'status' => $response->status(),
                    ]);
                    continue;
                }

                Scheduling::whereIn('id', $barberAppointments->pluck('id'))
                    ->update(['barber_reminder_sent_at' => now()]);
                $this->line("Barber agenda sent to {$barberEmail}.");
            } catch (\Throwable $exception) {
                $failed++;
                Log::warning('Could not notify the n8n barber agenda webhook.', [
                    'barber_email' => $barberEmail,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
