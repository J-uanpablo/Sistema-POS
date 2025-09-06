<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'sku',
        'price_pesos',
        'tax_percent',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Accesor: $product->price
     * Devuelve el precio en PESOS (entero).
     */
    public function getPriceAttribute()
    {
        return (int) $this->price_pesos; // ⬅️ SIN /100
    }

    /**
     * $product->price_formatted → "$20.000"
     */
    public function getPriceFormattedAttribute()
    {
        return '$' . number_format((int)$this->price_pesos, 0, ',', '.');
    }

    // (Opcional) Scope para activos
    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
