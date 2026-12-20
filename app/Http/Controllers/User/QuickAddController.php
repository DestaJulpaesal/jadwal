<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Support\QuickAdd;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;

class QuickAddController extends Controller
{
    public function index()
    {
        return view('user.quick-add.index');
    }

    public function parse(Request $request)
    {
        $data = $request->validate([
            'sentence' => ['required', 'string', 'max:500'],
        ]);
        $user = $request->user();
        $parsed = QuickAdd::parse(
            $data['sentence'],
            new DateTimeImmutable('now', new DateTimeZone($user->timezone))
        );

        $request->session()->put('quick_add.pending', [
            'user_id' => $user->id,
            'sentence' => $data['sentence'],
            'result' => $parsed,
        ]);

        return view('user.quick-add.confirm', [
            'sentence' => $data['sentence'],
            'parsed' => $parsed,
        ]);
    }

    public function continue(Request $request)
    {
        $pending = $request->session()->pull('quick_add.pending');
        abort_unless(
            is_array($pending)
                && ($pending['user_id'] ?? null) === $request->user()->id
                && is_array($pending['result'] ?? null)
                && in_array($pending['result']['kind'] ?? null, ['task', 'habit', 'calendar', 'transaction', 'obligation'], true),
            409,
            'Hasil Quick-add sudah tidak tersedia. Silakan masukkan kalimat lagi.'
        );

        $parsed = [...$pending['result'], 'user_id' => $request->user()->id];
        $kind = $request->validate([
            'kind' => ['required', 'string', 'in:task,habit,calendar,transaction,obligation'],
        ])['kind'];
        $parsed['kind'] = $kind;
        if ($parsed['kind'] === 'task' && $parsed['amount'] !== null) {
            $parsed['description'] = 'Nominal: Rp '.number_format($parsed['amount'], 0, ',', '.');
        }
        $request->session()->flash('quick_add.prefill', $parsed);

        return match ($parsed['kind']) {
            'task' => redirect()->route('user.tasks.create'),
            'calendar' => redirect()->route('user.tasks.create'),
            'habit' => redirect()->route('user.habits.create'),
            'transaction' => redirect()->route('user.money.index', [
                'section' => 'transactions',
                'create' => 'transaction',
            ]),
            'obligation' => redirect()->route('user.obligations.index', ['create' => 'obligation']),
        };
    }
}
