<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApiClient extends Model
{
    protected $fillable = ['shop_id', 'name', 'key_hash', 'last_used_at'];

    public function shop(): BelongsTo { return $this->belongsTo(Shop::class); }

    public static function issue(Shop $shop, string $name): string   // statička metoda (pitanje 17)
    {
        $plain = 'sk_' . Str::random(40);

        static::create([
            'shop_id'  => $shop->id,
            'name'     => $name,
            'key_hash' => hash('sha256', $plain),
        ]);

        return $plain;                                   // pokažeš jednom, u bazi ostaje samo hash
    }
}
