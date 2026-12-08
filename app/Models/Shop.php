<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Shop extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'platform', 'domain', 'api_key', 'api_secret', 'webhook_secret',
                           'external_site_id', 'vat_number', 'last_synced_at'];

    protected function casts(): array
    {
        return [
            'api_key'        => 'encrypted',
            'api_secret'     => 'encrypted',
            'webhook_secret' => 'encrypted',
            'last_synced_at' => 'datetime',
        ];
    }

    public function orders(): HasMany   { return $this->hasMany(Order::class); }
    public function products(): HasMany { return $this->hasMany(Product::class); }
}
