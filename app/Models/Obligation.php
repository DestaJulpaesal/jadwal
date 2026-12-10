<?php

namespace App\Models;

use App\Enums\ObligationKind;
use App\Models\Concerns\CastsBusinessDates;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Obligation extends Model
{
    use CastsBusinessDates;
    use HasFactory;
    use SoftDeletes;

    protected array $businessDateColumns = ['starts_on'];

    protected $fillable = [
        'kind', 'title', 'amount', 'wallet_id', 'money_category_id', 'due_day', 'starts_on',
        'installments_total', 'remind_days_before', 'note', 'archived_at',
        'reminder_enabled', 'reminder_time',
    ];

    protected $casts = [
        'kind' => ObligationKind::class,
        'amount' => 'integer',
        'starts_on' => 'date',
        'archived_at' => 'datetime',
        'reminder_enabled' => 'boolean',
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

    /** @return BelongsTo<MoneyCategory, $this> */
    public function moneyCategory(): BelongsTo
    {
        return $this->belongsTo(MoneyCategory::class);
    }

    /** @return HasMany<ObligationPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(ObligationPayment::class);
    }
}
