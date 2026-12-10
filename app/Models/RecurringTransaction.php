<?php

namespace App\Models;

use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'type',
        'amount',
        'wallet_id',
        'to_wallet_id',
        'money_category_id',
        'frequency',
        'interval',
        'starts_on',
        'ends_on',
        'next_occurrence',
        'last_generated_on',
        'note',
        'archived_at',
    ];

    protected $casts = [
        'type' => TransactionType::class,
        'amount' => 'integer',
        'interval' => 'integer',
        'starts_on' => 'date',
        'ends_on' => 'date',
        'next_occurrence' => 'date',
        'last_generated_on' => 'date',
        'archived_at' => 'datetime',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Wallet, $this> */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /** @return BelongsTo<Wallet, $this> */
    public function destinationWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'to_wallet_id');
    }

    /** @return BelongsTo<MoneyCategory, $this> */
    public function moneyCategory(): BelongsTo
    {
        return $this->belongsTo(MoneyCategory::class);
    }
}
