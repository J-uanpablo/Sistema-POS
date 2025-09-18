<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;

class OrderReceiptController extends Controller
{
    public function pdf(Order $order)
    {
        $order->load(['items', 'payments', 'table', 'user']);

        // Cálculo a prueba de todo, en PESOS
        $subtotal = $order->items->sum('line_total_pesos');
        $discount = (int) ($order->discount_pesos ?? 0);
        $tax = $order->items->sum(function ($it) {
            return (int) round($it->line_total_pesos * ((int)$it->tax_percent / 100));
        });
        $total = $subtotal - $discount + $tax;

        // Si el order no trae totales, usa los calculados
        $computed = [
            'subtotal' => $order->subtotal_pesos ?: $subtotal,
            'discount' => $order->discount_pesos ?: $discount,
            'tax'      => $order->tax_pesos      ?: $tax,
            'total'    => $order->total_pesos    ?: $total,
        ];

        $pdf = Pdf::loadView('orders.receipt', compact('order', 'computed'))
            ->setPaper([0, 0, 226.77, 600], 'portrait'); // ~80mm

        return $pdf->stream('recibo_' . $order->id . '.pdf');
    }
}
