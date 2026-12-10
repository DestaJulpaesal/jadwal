<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ReminderDelivery;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    public function snooze(Request $request, ReminderDelivery $delivery)
    {
        abort_if($delivery->user_id !== $request->user()->id, 404);
        $minutes = (int) $request->validate([
            'minutes' => ['required', 'integer', 'in:15,60'],
        ])['minutes'];
        $delivery->update([
            'sent_at' => null,
            'snoozed_until' => now()->addMinutes($minutes),
        ]);

        return response()->json(['message' => 'Pengingat ditunda']);
    }
}
