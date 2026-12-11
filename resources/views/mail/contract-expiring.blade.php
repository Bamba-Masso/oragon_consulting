{{--
    Alerte de fin de contrat (CDD ou consultance) envoyée à l'adresse de l'entreprise.
    Variables : $contract, $organization, $contactAddress. Même présentation que mail/document-request.
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Votre contrat arrive à échéance</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Segoe UI', Helvetica, Arial, sans-serif; color:#334155;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background-color:#ffffff; border-radius:16px; overflow:hidden;">

                    {{-- Logo du cabinet, intégré à l'e-mail --}}
                    @if (file_exists(public_path('logo.png')))
                        <tr>
                            <td align="center" style="padding:24px 32px; background-color:#ffffff;">
                                <img src="{{ $message->embed(public_path('logo.png')) }}" alt="{{ config('app.name') }}" height="48" style="display:block; height:48px; width:auto; border:0;">
                            </td>
                        </tr>
                    @endif

                    {{-- En-tête --}}
                    <tr>
                        <td style="background-color:#0f172a; padding:28px 32px;">
                            <p style="margin:0; font-size:11px; font-weight:600; letter-spacing:2px; text-transform:uppercase; color:#f59e0b;">
                                Contrat · {{ $contract->number }}
                            </p>
                            <p style="margin:8px 0 0; font-size:20px; font-weight:700; color:#ffffff;">Votre contrat arrive à échéance</p>
                        </td>
                    </tr>

                    {{-- Message --}}
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 16px; font-size:16px; font-weight:600; color:#0f172a;">
                                Bonjour,
                            </p>
                            <p style="margin:0 0 24px; font-size:14px; line-height:22px;">
                                Le contrat à durée déterminée de <strong>{{ $organization->name }}</strong> avec le cabinet
                                prend fin le <strong>{{ $contract->ends_on->format('d/m/Y') }}</strong>.
                                À partir du lendemain, l'espace client ne sera plus accessible.
                                Pour poursuivre notre collaboration, contactez le cabinet afin de renouveler votre contrat.
                            </p>

                            {{-- Détail du contrat --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:12px;">
                                <tr>
                                    <td style="padding:20px 24px;">
                                        @foreach ([
                                            'Code contrat' => $contract->number,
                                            'Type' => $contract->typeLabel(),
                                            'Début' => $contract->starts_on->format('d/m/Y'),
                                            'Fin' => $contract->ends_on->format('d/m/Y'),
                                        ] as $label => $value)
                                            <p style="margin:{{ $loop->first ? '0' : '14px' }} 0 0; font-size:12px; color:#64748b;">{{ $label }}</p>
                                            <p style="margin:4px 0 0; font-size:15px; font-weight:600; color:#0f172a;">{{ $value }}</p>
                                        @endforeach
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:24px 0 0; font-size:13px; line-height:20px; color:#64748b;">
                                Pour nous joindre : {{ $contactAddress }} · (+225) 07 57 00 00 43
                            </p>
                        </td>
                    </tr>

                    {{-- Pied --}}
                    <tr>
                        <td style="padding:20px 32px; border-top:1px solid #f1f5f9;">
                            <p style="margin:0; font-size:12px; line-height:18px; color:#94a3b8;">
                                © {{ date('Y') }} {{ config('app.name') }}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
