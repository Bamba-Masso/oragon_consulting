<?php

namespace App\Http\Controllers\Cabinet;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Renouvellement du contrat d'une organisation : prolongation d'un CDD ou d'une consultance, changement de type ou passage en CDI.
 * Le code contrat ne change pas ; chaque renouvellement est gardé dans l'historique du contrat.
 */
class ContractRenewalController extends Controller
{
    public function store(Request $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $contract = $organization->contract;
        abort_if($contract === null, 404);

        if (! $contract->canBeRenewed()) {
            return to_route('cabinet.organizations.show', $organization)
                ->with('error', 'Seul un CDD ou une consultance non résilié peut être renouvelé.');
        }

        // La nouvelle échéance doit dépasser à la fois l'échéance actuelle et la date du jour.
        $minimumEndsOn = $contract->ends_on !== null && $contract->ends_on->isAfter(today()) ? $contract->ends_on : today();

        $validated = $request->validateWithBag('renewContract', [
            'type' => ['required', 'string', Rule::in(array_keys(Contract::TYPES))],
            'ends_on' => [
                'exclude_unless:type,'.implode(',', Contract::TYPES_WITH_END_DATE),
                'required_if:type,'.implode(',', Contract::TYPES_REQUIRING_END_DATE),
                'nullable',
                'date',
                'after:'.$minimumEndsOn->toDateString(),
            ],
        ], [
            'type.required' => 'Choisissez le type du contrat renouvelé.',
            'type.in' => 'Choisissez un type de contrat dans la liste.',
            'ends_on.required_if' => 'Saisissez la nouvelle date de fin du CDD.',
            'ends_on.date' => 'Saisissez une date valide.',
            'ends_on.after' => 'La nouvelle date de fin doit être après le '.$minimumEndsOn->format('d/m/Y').'.',
        ]);

        DB::transaction(function () use ($request, $contract, $validated): void {
            $renewal = $contract->renewals()->make([
                'previous_type' => $contract->type,
                'previous_ends_on' => $contract->ends_on,
                'new_type' => $validated['type'],
                'new_ends_on' => $validated['ends_on'] ?? null,
            ]);
            $renewal->renewed_by = $request->user()->id;
            $renewal->save();

            $contract->type = $validated['type'];
            $contract->ends_on = $validated['ends_on'] ?? null;
            $contract->updated_by = $request->user()->id;
            $contract->save();
        });

        return to_route('cabinet.organizations.show', $organization)
            ->with('status', match (true) {
                $contract->ends_on !== null => "Le contrat {$contract->number} a été prolongé jusqu'au {$contract->ends_on->format('d/m/Y')}.",
                $contract->hasEndDate() => "Le contrat {$contract->number} est passé en consultance sans date de fin.",
                default => "Le contrat {$contract->number} est passé en CDI.",
            });
    }
}
