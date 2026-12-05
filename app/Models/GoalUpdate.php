<?php

namespace App\Models;

use App\Models\Concerns\CastsBusinessDates;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class GoalUpdate extends Model
{
    use CastsBusinessDates;
    use HasFactory;
    use SoftDeletes;

    protected array $businessDateColumns = ['recorded_on'];

    protected $fillable = ['goal_id', 'amount', 'recorded_on', 'note'];

    protected $casts = [
        'amount' => 'integer',
        'recorded_on' => 'date',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Goal, $this> */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }
}
