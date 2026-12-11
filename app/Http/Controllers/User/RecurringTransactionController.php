<?php

namespace App\Http\Controllers\User;

use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\RecurringTransaction;
use App\Support\Feedback;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecurringTransactionController extends Controller
{
    public function store(Request $request)
    {
        $request->merge(['amount' => Rupiah::normalize($request->input('amount'))]);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(array_column(TransactionType::cases(), 'value'))],
            'amount' => ['required', 'integer', 'between:1,'.Rupiah::MAX_AMOUNT],
            'wallet_id' => ['required', 'integer', Rule::exists('wallets', 'id')->where('user_id', $request->user()->id)->whereNull('archived_at')->whereNull('deleted_at')],
            'to_wallet_id' => ['nullable', 'integer', Rule::exists('wallets', 'id')->where('user_id', $request->user()->id)->whereNull('archived_at')->whereNull('deleted_at')],
            'money_category_id' => ['nullable', 'integer', Rule::exists('money_categories', 'id')->where('user_id', $request->user()->id)->whereNull('archived_at')->whereNull('deleted_at')],
            'frequency' => ['required', Rule::in(['daily', 'weekly', 'monthly'])],
            'interval' => ['required', 'integer', 'between:1,12'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        if ($data['type'] === TransactionType::Transfer->value) {
            $request->validate(['to_wallet_id' => ['required', 'different:wallet_id']]);
            $data['money_category_id'] = null;
        } else {
            $data['to_wallet_id'] = null;
            if (! empty($data['money_category_id'])) {
                $category = $request->user()->moneyCategories()->findOrFail($data['money_category_id']);
                abort_unless($category->type->value === $data['type'], 422, __('ui.feedback.money_category_type_mismatch'));
            }
        }
        $data['next_occurrence'] = $data['starts_on'];
        $request->user()->recurringTransactions()->create($data);

        return Feedback::success(back(), 'Transaksi berulang berhasil ditambahkan.');
    }

    public function update(Request $request, RecurringTransaction $recurring)
    {
        abort_if($recurring->user_id !== $request->user()->id, 404);
        $request->merge(['amount' => Rupiah::normalize($request->input('amount'))]);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(array_column(TransactionType::cases(), 'value'))],
            'amount' => ['required', 'integer', 'between:1,'.Rupiah::MAX_AMOUNT],
            'wallet_id' => ['required', 'integer', Rule::exists('wallets', 'id')->where('user_id', $request->user()->id)->whereNull('archived_at')->whereNull('deleted_at')],
            'to_wallet_id' => ['nullable', 'integer', Rule::exists('wallets', 'id')->where('user_id', $request->user()->id)->whereNull('archived_at')->whereNull('deleted_at')],
            'money_category_id' => ['nullable', 'integer', Rule::exists('money_categories', 'id')->where('user_id', $request->user()->id)->whereNull('archived_at')->whereNull('deleted_at')],
            'frequency' => ['required', Rule::in(['daily', 'weekly', 'monthly'])],
            'interval' => ['required', 'integer', 'between:1,12'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        if ($data['type'] === TransactionType::Transfer->value) {
            $request->validate(['to_wallet_id' => ['required', 'different:wallet_id']]);
            $data['money_category_id'] = null;
        } else {
            $data['to_wallet_id'] = null;
            if (! empty($data['money_category_id'])) {
                $category = $request->user()->moneyCategories()->findOrFail($data['money_category_id']);
                abort_unless($category->type->value === $data['type'], 422, __('ui.feedback.money_category_type_mismatch'));
            }
        }
        if ($recurring->last_generated_on === null) {
            $data['next_occurrence'] = $data['starts_on'];
        }
        $recurring->update($data);

        return Feedback::success(back(), 'Transaksi berulang berhasil diperbarui.');
    }

    public function archive(Request $request, RecurringTransaction $recurring)
    {
        abort_if($recurring->user_id !== $request->user()->id || $recurring->archived_at, 404);
        $recurring->update(['archived_at' => now()]);

        return Feedback::success(back(), 'Transaksi berulang dinonaktifkan.');
    }

    public function restore(Request $request, RecurringTransaction $recurring)
    {
        abort_if($recurring->user_id !== $request->user()->id, 404);
        $recurring->update(['archived_at' => null]);

        return Feedback::success(back(), 'Transaksi berulang diaktifkan kembali.');
    }

    public function destroy(Request $request, RecurringTransaction $recurring)
    {
        abort_if($recurring->user_id !== $request->user()->id || ! $recurring->archived_at, 404);
        $recurring->delete();

        return Feedback::success(back(), 'Transaksi berulang dihapus.');
    }
}
