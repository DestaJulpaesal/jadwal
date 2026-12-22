<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class ImportTaskBackupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Task::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'backup' => ['required', 'file', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return [
            'backup' => 'file cadangan',
        ];
    }
}
