<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CateringOrderSpreadsheet
{
    public function download(Builder $query, string $filename): StreamedResponse
    {
        $totalsByCurrency = (clone $query)->setEagerLoads([])
            ->select('currency')
            ->selectRaw('SUM(total_reference) as amount')
            ->groupBy('currency')->get()->keyBy('currency');

        return response()->streamDownload(function () use ($query, $totalsByCurrency): void {
            $escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            echo '<?xml version="1.0" encoding="UTF-8"?><Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"><Worksheet ss:Name="Précommandes"><Table>';
            $headers = ['Référence', 'Entreprise', 'Stand', 'Commercial', 'Retrait par', 'Téléphone', 'Date repas', 'Produit', 'Composition', 'Choix enregistrés', 'Quantité', 'Prix unitaire', 'Total ligne', 'Devise', 'Base prix', 'Statut', 'Date commande'];
            echo '<Row>'.implode('', array_map(fn ($value) => '<Cell><Data ss:Type="String">'.$escape($value).'</Data></Cell>', $headers)).'</Row>';
            $query->orderBy('id')->chunk(100, function ($orders) use ($escape): void {
                foreach ($orders as $order) {
                    foreach ($order->items as $item) {
                        $values = [$order->reference, $order->exhibitor_company_snapshot, $order->stand_number, $order->commercial_name_snapshot, $order->pickup_name, $order->pickup_phone, $order->consumption_date->format('Y-m-d'), $item->product_name_snapshot, $item->composition_snapshot, json_encode($item->options_snapshot ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $item->quantity, $item->unit_price, $item->line_total, $item->currency, $item->price_basis, $order->status->label(), $order->created_at?->format('Y-m-d H:i:s')];
                        echo '<Row>'.implode('', array_map(function ($value) use ($escape): string {
                            $numeric = is_int($value) || is_float($value) || (is_string($value) && preg_match('/^\d+(?:\.\d+)?$/', $value));
                            return '<Cell><Data ss:Type="'.($numeric ? 'Number' : 'String').'">'.$escape($value).'</Data></Cell>';
                        }, $values)).'</Row>';
                    }
                }
            });
            echo '</Table></Worksheet><Worksheet ss:Name="Totaux par devise"><Table><Row><Cell><Data ss:Type="String">Devise</Data></Cell><Cell><Data ss:Type="String">Montant de référence</Data></Cell></Row>';
            foreach (['MAD', 'EUR'] as $currency) {
                $amount = $totalsByCurrency->get($currency)?->amount;
                echo '<Row><Cell><Data ss:Type="String">'.$escape($currency).'</Data></Cell><Cell><Data ss:Type="Number">'.$escape($amount ?? '0.00').'</Data></Cell></Row>';
            }
            echo '</Table></Worksheet></Workbook>';
        }, $filename, ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    }
}
