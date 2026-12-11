<?php

use App\Mail\ContractExpiring;
use App\Models\Contract;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Foundation\Inspiring;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Nettoyage de la cloche : les notifications lues depuis plus de 7 jours sont supprimées.
 * Les notifications non lues sont toujours conservées.
 */
Artisan::command('notifications:prune {--days=7 : Ancienneté minimale de la lecture, en jours}', function () {
    $deleted = DatabaseNotification::query()
        ->whereNotNull('read_at')
        ->where('read_at', '<', now()->subDays((int) $this->option('days')))
        ->delete();

    $this->info("{$deleted} notification(s) lue(s) supprimée(s).");
})->purpose('Supprime les notifications lues depuis plus de 7 jours');

Schedule::command('notifications:prune')->daily();

/*
 * Alertes de fin de contrat (CDD ou consultance), à 30 jours, 7 jours et le dernier jour (Contract::EXPIRY_ALERT_DAYS).
 * Tous les collaborateurs actifs sont prévenus dans la cloche. À la première alerte seulement,
 * les utilisateurs de l'entreprise le sont aussi, et un e-mail part à l'adresse de l'entreprise.
 * Chaque alerte ne part qu'une fois : un jour manqué est rattrapé le lendemain.
 */
Artisan::command('contracts:expiry-alerts', function () {
    $cabinetMembers = User::query()->where('is_active', true)->get();
    $sentCount = 0;

    Contract::query()
        ->with('organization.clientUsers')
        ->whereHas('organization')
        ->whereIn('type', Contract::TYPES_WITH_END_DATE)
        ->whereNull('terminated_on')
        ->whereBetween('ends_on', [today(), today()->addDays(max(Contract::EXPIRY_ALERT_DAYS))])
        ->each(function (Contract $contract) use ($cabinetMembers, &$sentCount): void {
            $daysLeft = $contract->daysUntilEnd();
            $alertDays = collect(Contract::EXPIRY_ALERT_DAYS)->filter(fn (int $days): bool => $daysLeft <= $days)->min();

            if ($alertDays === null || ($contract->expiry_alert_days !== null && $contract->expiry_alert_days <= $alertDays)) {
                return;
            }

            $isFirstAlert = $contract->expiry_alert_days === null;
            $organization = $contract->organization;
            $endsOn = $contract->ends_on->format('d/m/Y');

            ActivityNotification::sendTo(
                $cabinetMembers,
                $daysLeft === 0
                    ? "Le contrat {$contract->number} ({$contract->shortTypeLabel()}) de {$organization->name} prend fin aujourd'hui : l'espace client sera fermé demain."
                    : "Le contrat {$contract->number} ({$contract->shortTypeLabel()}) de {$organization->name} prend fin le {$endsOn}, dans {$daysLeft} jour(s).",
                route('cabinet.organizations.show', $organization),
            );

            if ($isFirstAlert) {
                ActivityNotification::sendTo(
                    $organization->clientUsers,
                    "Le contrat de votre entreprise avec le cabinet prend fin le {$endsOn}. Contactez le cabinet pour le renouveler.",
                    route('client.organization'),
                );

                if (filled($organization->email)) {
                    try {
                        Mail::to($organization->email, $organization->name)->send(new ContractExpiring($contract));
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            }

            $contract->expiry_alert_days = $alertDays;
            $contract->save();
            $sentCount++;
        });

    $this->info("{$sentCount} alerte(s) de fin de contrat envoyée(s).");
})->purpose('Prévient le cabinet et l\'entreprise de la fin prochaine des CDD et consultances');

Schedule::command('contracts:expiry-alerts')->dailyAt('08:00');

// Journal d'audit : suppression des entrées plus anciennes que activitylog.delete_records_older_than_days (60 jours).
Schedule::command('activitylog:clean', ['--force'])->dailyAt('02:00');
