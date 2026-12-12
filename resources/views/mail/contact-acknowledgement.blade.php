{{--
    Accusé de réception envoyé au visiteur après sa demande de contact.
    Variables : $contact (name, company, email, phone, service, message). Même présentation que mail/document-request.
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nous avons bien reçu votre demande</title>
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
                                Accusé de réception
                            </p>
                            <p style="margin:8px 0 0; font-size:20px; font-weight:700; color:#ffffff;">Nous avons bien reçu votre demande</p>
                        </td>
                    </tr>

                    {{-- Message --}}
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 16px; font-size:16px; font-weight:600; color:#0f172a;">
                                Bonjour {{ $contact['name'] }},
                            </p>
                            <p style="margin:0 0 24px; font-size:14px; line-height:22px;">
                                Merci de nous avoir contactés. Votre demande a bien été transmise à notre équipe,
                                qui vous répond sous 24 heures ouvrées, du lundi au vendredi de 8h30 à 18h00.
                            </p>

                            {{-- Rappel de la demande --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:12px;">
                                <tr>
                                    <td style="padding:20px 24px;">
                                        <p style="margin:0; font-size:12px; color:#64748b;">Domaine concerné</p>
                                        <p style="margin:4px 0 0; font-size:15px; font-weight:600; color:#0f172a;">{{ $contact['service'] }}</p>

                                        <p style="margin:16px 0 0; font-size:12px; color:#64748b;">Votre message</p>
                                        <p style="margin:4px 0 0; font-size:14px; line-height:22px; color:#0f172a; white-space:pre-line;">{{ $contact['message'] }}</p>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:24px 0 0; font-size:13px; line-height:20px; color:#64748b;">
                                Pour une demande urgente, appelez-nous au (+225) 07 57 00 00 43.
                            </p>
                        </td>
                    </tr>

                    {{-- Pied --}}
                    <tr>
                        <td style="padding:20px 32px; border-top:1px solid #f1f5f9;">
                            <p style="margin:0; font-size:12px; line-height:18px; color:#94a3b8;">
                                © {{ date('Y') }} {{ config('app.name') }} · Cocody Angré les Oscars — Abidjan, Côte d'Ivoire
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
