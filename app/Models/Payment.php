<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Payment extends Model
{
    use HasFactory;
    protected $fillable = ['order_id', 'method', 'amount_cents', 'reference', 'received_at'];
    protected $dates = ['received_at'];
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
