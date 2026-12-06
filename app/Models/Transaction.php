<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Models\Concerns\CastsBusinessDates;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use CastsBusinessDates;
    use HasFactory;
    use SoftDeletes;

    protected array $businessDateColumns = ['occurred_on'];

    protected $fillable = [
        'wallet_id', 'to_wallet_id', 'type', 'amount', 'money_category_id',
        'occurred_on', 'note', 'source_type', 'source_id',
        'client_uuid',
    ];

    protected $casts = [
        'type' => TransactionType::class,
        'amount' => 'integer',
        'occurred_on' => 'date',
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
