<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    protected $fillable = ['shop_id', 'external_id', 'status', 'customer_name', 'country',
                           'carrier', 'tracking_number', 'shipped_at'];

    protected function casts(): array
    {
        return ['shipped_at' => 'datetime'];
    }

    public function shop(): BelongsTo { return $this->belongsTo(Shop::class); }
    public function items(): HasMany  { return $this->hasMany(OrderItem::class); }

    public function scopeOpen(Builder $query): void          // Order::open()->...
    {
        $query->whereIn('status', ['new', 'picking', 'packed']);
    }

    public function weightGrams(): int
    {
        return (int) $this->items()
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->sum(DB::raw('products.weight_grams * order_items.quantity'));
    }
}