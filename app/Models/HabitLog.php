<?php

namespace App\Models;

use App\Enums\HabitLogStatus;
use App\Models\Concerns\CastsBusinessDates;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HabitLog extends Model
{
    use CastsBusinessDates;
    use HasFactory;
    use SoftDeletes;

    protected array $businessDateColumns = ['log_date'];

    protected $fillable = ['habit_id', 'log_date', 'status', 'value', 'duration_minutes', 'performed_at', 'note'];

    protected $casts = [
        'status' => HabitLogStatus::class,
        'log_date' => 'date',
        'duration_minutes' => 'integer',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Habit, $this> */
    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }
}
