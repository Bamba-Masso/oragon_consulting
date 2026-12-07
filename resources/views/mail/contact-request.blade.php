{{--
    Demande envoyée depuis le formulaire « Échangeons sur vos projets », adressée au cabinet.
    Variables : $contact (name, company, email, phone, service, message). Même présentation que mail/document-request.
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle demande de contact</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Segoe UI', Helvetica, Arial, sans-serif; color:#334155;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background-color:#ffffff; border-radius:16px; overflow:hidden;">

                    {{-- En-tête --}}
                    <tr>
                        <td style="background-color:#0f172a; padding:28px 32px;">
                            <p style="margin:0; font-size:11px; font-weight:600; letter-spacing:2px; text-transform:uppercase; color:#f59e0b;">
                                Formulaire de contact · {{ $contact['service'] }}
                            </p>
                            <p style="margin:8px 0 0; font-size:20px; font-weight:700; color:#ffffff;">Nouvelle demande de {{ $contact['name'] }}</p>
                        </td>
                    </tr>

                    {{-- Coordonnées --}}
                    <tr>
                        <td style="padding:32px 32px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:12px;">
                                <tr>
                                    <td style="padding:20px 24px;">
                                        @foreach ([
                                            'Nom complet' => $contact['name'],
                                            'Entreprise' => $contact['company'] ?: '—',
                                            'E-mail' => $contact['email'],
                                            'Téléphone' => $contact['phone'],
                                            'Domaine concerné' => $contact['service'],
                                        ] as $label => $value)
                                            <p style="margin:{{ $loop->first ? '0' : '14px' }} 0 0; font-size:12px; color:#64748b;">{{ $label }}</p>
                                            <p style="margin:4px 0 0; font-size:15px; font-weight:600; color:#0f172a;">{{ $value }}</p>
                                        @endforeach
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Message --}}
                    <tr>
                        <td style="padding:24px 32px 32px;">
                            <p style="margin:0; font-size:12px; color:#64748b;">Besoin exprimé</p>
                            <p style="margin:6px 0 0; font-size:14px; line-height:22px; color:#0f172a; white-space:pre-line;">{{ $contact['message'] }}</p>

                            <p style="margin:24px 0 0; font-size:13px; line-height:20px; color:#64748b;">
                                Répondez directement à cet e-mail pour écrire à {{ $contact['name'] }}.
                            </p>
                        </td>
                    </tr>

                    {{-- Pied --}}
                    <tr>
                        <td style="padding:20px 32px; border-top:1px solid #f1f5f9;">
                            <p style="margin:0; font-size:12px; line-height:18px; color:#94a3b8;">
                                Message envoyé depuis la page d'accueil de {{ config('app.name') }}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
