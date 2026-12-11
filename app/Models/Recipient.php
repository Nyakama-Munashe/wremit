<?php

namespace App\Models;

use Database\Factories\RecipientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipient extends Model
{
    /** @use HasFactory<RecipientFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['customer_id', 'name', 'payout_method', 'account_details'];

    protected $hidden = ['account_details'];

    protected function casts(): array
    {
        return [
            'account_details' => 'encrypted:array',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(Transfer::class);
    }
}
