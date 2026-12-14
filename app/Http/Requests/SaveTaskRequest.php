<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task
            ? $this->user()->can('update', $task)
            : $this->user()->can('create', Task::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(
                    fn ($query) => $query->whereNull('deleted_at')->where(function ($query) {
                        $query->whereNull('user_id')->orWhere('user_id', $this->user()->id);
                    })
                ),
            ],
            'task_status_id' => ['nullable', 'integer', 'exists:task_statuses,id'],
            'priority' => ['sometimes', 'required', Rule::enum(TaskPriority::class)],
            'due_date' => ['nullable', 'date'],
            'starts_at' => ['nullable', 'date', 'required_with:ends_at'],
            'ends_at' => ['nullable', 'date', 'required_with:starts_at', 'after_or_equal:starts_at'],
            'reminder_minutes_before' => ['nullable', 'integer', 'in:0,15,30,60,1440,10080'],
            'recurrence' => ['sometimes', 'required', Rule::in(['none', 'daily', 'weekly', 'monthly'])],
            'recurrence_days' => ['nullable', 'array', 'required_if:recurrence,weekly', 'min:1', 'max:7'],
            'recurrence_days.*' => ['required', 'integer', 'distinct', 'between:1,7'],
            'recurrence_until' => ['nullable', 'date'],
            'base_updated_at' => ['nullable', 'date'],
            'client_uuid' => ['nullable', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return __('validation.catalog.task');
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul tugas',
            'description' => 'deskripsi',
            'category_id' => 'kategori',
            'task_status_id' => 'status',
            'priority' => 'prioritas',
            'due_date' => 'tanggal jatuh tempo',
            'starts_at' => 'waktu mulai',
            'ends_at' => 'waktu selesai',
            'reminder_minutes_before' => 'pengingat',
            'recurrence' => 'pengulangan',
            'recurrence_days' => 'hari pengulangan',
            'recurrence_until' => 'batas pengulangan',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $recurrence = $this->input('recurrence', 'none');
            $until = $this->input('recurrence_until');
            if ($recurrence === 'none' || ! $until) {
                return;
            }

            $scheduleValues = array_filter([
                $this->input('starts_at'),
                $this->input('due_date'),
            ]);
            if ($scheduleValues === []) {
                return;
            }

            $untilDate = \Illuminate\Support\Carbon::parse($until)->startOfDay();
            $scheduleDates = array_map(
                static fn (string $value): \Illuminate\Support\Carbon => \Illuminate\Support\Carbon::parse($value)->startOfDay(),
                $scheduleValues
            );
            $scheduleDate = collect($scheduleDates)->min();

            if ($scheduleDate && $untilDate->lt($scheduleDate)) {
                $validator->errors()->add(
                    'recurrence_until',
                    'Batas pengulangan tidak boleh mendahului tanggal mulai atau jatuh tempo tugas.'
                );
            }
        });
    }
}
