<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><title>Votre devis REFRIGAIR EXPO 2027</title></head>
<body style="margin:0;background:#f5f7fb;font-family:Arial,sans-serif;color:#1e293b">
    <div style="max-width:620px;margin:32px auto;background:#fff;border-radius:16px;padding:32px">
        <p style="margin:0 0 8px;color:#2563eb;font-weight:bold">REFRIGAIR EXPO 2027</p>
        <h1 style="font-size:22px;color:#0f2347">Votre devis est disponible</h1>
        <p>Bonjour {{ $quote->order->exhibitor->user->name }},</p>
        <p>L’Administrateur vous a transmis le devis {{ $quote->order->order_number }}. Connectez-vous à votre espace Exposant pour le consulter ou le télécharger.</p>
        <p style="margin:28px 0"><a href="{{ $downloadUrl }}" style="display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:13px 20px;border-radius:10px;font-weight:bold">Consulter mon devis PDF</a></p>
        <p style="font-size:13px;color:#64748b">Si le bouton ne fonctionne pas, connectez-vous à la plateforme REFRIGAIR EXPO 2027 puis ouvrez « Mes devis ».</p>
    </div>
</body>
</html>
