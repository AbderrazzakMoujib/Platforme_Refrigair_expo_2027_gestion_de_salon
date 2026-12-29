<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Demande de facture {{ $invoice->order->order_number }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; color: #17233b; font-size: 10px; line-height: 1.45; }
        h1, h2, p { margin: 0; }
        .brand { color: #0f2347; font-size: 11px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
        .banner { background: #0f2347; color: #fff; padding: 18px 20px; margin: 12px 0 16px; border-radius: 8px; }
        .banner h1 { font-size: 20px; margin-bottom: 5px; }
        .muted { color: #64748b; }
        .notice { background: #eff6ff; border-left: 3px solid #2563eb; padding: 9px 11px; margin: 12px 0 16px; }
        .section-title { color: #0f2347; font-size: 12px; margin: 15px 0 7px; }
        table { width: 100%; border-collapse: collapse; }
        .details td { width: 50%; padding: 5px 7px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .label { display: block; color: #64748b; font-size: 8px; font-weight: bold; text-transform: uppercase; margin-bottom: 2px; }
        .items th { background: #eef2f7; color: #334155; font-size: 8px; text-align: left; text-transform: uppercase; padding: 8px 6px; }
        .items td { padding: 8px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .right { text-align: right; white-space: nowrap; }
        .total td { padding: 9px 6px; border-top: 1px solid #94a3b8; font-weight: bold; }
        .footer { margin-top: 18px; padding-top: 8px; border-top: 1px solid #cbd5e1; color: #64748b; font-size: 8px; }
    </style>
</head>
<body>
    <p class="brand">Refrigair Expo 2027 · Département Finance</p>
    <header class="banner">
        <h1>Fiche de demande de facture</h1>
        <p>Référence {{ $invoice->order->order_number }} · Établie le {{ now()->format('d/m/Y à H:i') }}</p>
    </header>
    <div class="notice"><strong>Document préparatoire uniquement.</strong> Cette fiche n’est pas une facture officielle. Les prix affichés sont des références de demande ; aucune base HT/TTC ni taxe n’est déduite automatiquement.</div>

    <h2 class="section-title">Informations de l’Exposant</h2>
    <table class="details">
        <tr>
            <td><span class="label">Société</span>{{ $invoice->order->exhibitor->company_name ?: 'Non renseignée' }}</td>
            <td><span class="label">Numéro RC (capturé à la demande)</span>{{ $invoice->order->exhibitor_rc_snapshot ?: 'Non renseigné à la demande' }}</td>
        </tr>
        <tr>
            <td><span class="label">Contact</span>{{ $invoice->order->exhibitor->contact_name ?: 'Non renseigné' }}</td>
            <td><span class="label">Email</span>{{ $invoice->order->exhibitor->email ?: 'Non renseigné' }}</td>
        </tr>
        <tr>
            <td><span class="label">Téléphone</span>{{ $invoice->order->exhibitor->phone ?: 'Non renseigné' }}</td>
            <td><span class="label">Pays</span>{{ $countryName }}</td>
        </tr>
        <tr>
            <td><span class="label">Commercial responsable</span>{{ $invoice->order->exhibitor->commercial?->name ?: 'Non attribué' }}</td>
            <td><span class="label">Date de la demande</span>{{ $invoice->created_at?->format('d/m/Y à H:i') ?: 'Non disponible' }}</td>
        </tr>
        <tr>
            <td><span class="label">Type de demande</span>Facture</td>
            <td><span class="label">Statut</span>{{ ['requested' => 'À examiner', 'approved' => 'Prête à transmettre', 'issued' => 'Envoyée à l’Exposant', 'refused' => 'Refusée'][$invoice->status->value] ?? $invoice->status->value }}</td>
        </tr>
    </table>

    <h2 class="section-title">Prestations demandées</h2>
    <table class="items">
        <thead><tr><th>Produit / service et description</th><th class="right">Qté</th><th class="right">Prix unitaire de référence</th><th class="right">Total de référence</th></tr></thead>
        <tbody>
        @php
            $referenceCents = 0;
            $pricedCount = 0;
        @endphp
        @forelse ($invoice->order->items as $item)
            @php
                $snapshot = $item->source_snapshot ?? [];
                $unit = $snapshot['source_unit_amount'] ?? null;
                $lineCents = is_numeric($unit) && (float) $unit > 0 ? (int) round((float) $unit * 100) * $item->quantity : null;
                if ($lineCents !== null) { $referenceCents += $lineCents; $pricedCount++; }
            @endphp
            <tr>
                <td><strong>{{ $item->description }}</strong>
                    @if ($item->slot)<br><span class="muted">{{ $item->slot->space?->name }} · {{ $item->slot->code }} · {{ $item->slot->date?->format('d/m/Y') }} · {{ substr($item->slot->start_time, 0, 5) }}–{{ substr($item->slot->end_time, 0, 5) }}</span>
                    @elseif ($item->equipmentRequestItem)<br><span class="muted">Demande d’équipement #{{ $snapshot['equipment_request_id'] ?? $item->equipmentRequestItem->equipment_request_id }}</span>
                    @elseif ($item->cateringOrderItem)<br><span class="muted">Commande Catering {{ $snapshot['catering_order_reference'] ?? '' }}</span>@if (! empty($snapshot['options']))<br><span class="muted">@foreach ($snapshot['options'] as $choice => $value){{ str($choice)->replace('_', ' ')->ucfirst() }} : {{ $value }}@if (! $loop->last) · @endif @endforeach</span>@endif
                    @elseif ($item->visibilityOption)<br><span class="muted">Option de visibilité · tarif HT de référence</span>@endif
                </td>
                <td class="right">{{ $item->quantity }}</td>
                <td class="right">@if (is_numeric($unit) && (float) $unit > 0){{ number_format((float) $unit, 2, ',', ' ') }} {{ $item->currency }}<br><span class="muted">{{ filled($snapshot['source_price_basis'] ?? null) ? strtoupper($snapshot['source_price_basis']) : 'Base fiscale à confirmer' }}</span>@else Tarif à confirmer @endif</td>
                <td class="right">@if ($lineCents !== null){{ number_format($lineCents / 100, 2, ',', ' ') }} {{ $item->currency }}@else Non disponible @endif</td>
            </tr>
        @empty
            <tr><td colspan="4">Aucune prestation détaillée enregistrée.</td></tr>
        @endforelse
        </tbody>
        <tfoot><tr class="total"><td colspan="3" class="right">Total de référence disponible{{ $pricedCount < $invoice->order->items->count() ? ' (partiel)' : '' }}</td><td class="right">{{ $pricedCount ? number_format($referenceCents / 100, 2, ',', ' ').' '.$invoice->currency : 'Non disponible' }}</td></tr></tfoot>
    </table>
    <p class="footer">Document interne de préparation destiné au Département Finance. Les prix de référence ne constituent pas des montants fiscaux confirmés et ne doivent pas être assimilés à du HT ou TTC sans vérification sur la facture externe.</p>
</body>
</html>
