<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;

class OrderReceiptController extends Controller
{
    public function pdf(Order $order)
    {
        $order->load(['items', 'payments', 'table', 'user']);
        $pdf = Pdf::loadView('orders.receipt', compact('order'))
            ->setPaper([0, 0, 226.77, 600], 'portrait'); // ~80mm
        return $pdf->stream('recibo_' . $order->id . '.pdf');
    }

    // NUEVO: ticket de cocina (sin precios)
    public function kitchen(Order $order)
    {
        $order->load(['items', 'table', 'user']);
        $pdf = Pdf::loadView('orders.kitchen_ticket', compact('order'))
            ->setPaper([0, 0, 226.77, 600], 'portrait'); // ~80mm
        return $pdf->stream('cocina_' . $order->id . '.pdf');
    }
}
