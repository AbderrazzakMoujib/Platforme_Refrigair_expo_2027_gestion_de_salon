<p>Bonjour {{ $invoice->order->exhibitor->contact_name ?: $invoice->order->exhibitor->company_name }},</p>

<p>Le Département Finance a émis la facture {{ $invoice->invoice_number }} relative à votre demande.</p>

<p>Montant : {{ number_format((float) $invoice->amount_ttc, 2, ',', ' ') }} {{ $invoice->currency }} TTC</p>

<p><a href="{{ $downloadUrl }}">Consulter et télécharger la facture PDF</a></p>

<p>Ce document est également disponible dans votre espace REFRIGAIR EXPO 2027.</p>
