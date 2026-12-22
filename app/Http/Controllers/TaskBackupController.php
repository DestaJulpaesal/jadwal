<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportTaskBackupRequest;
use App\Models\Task;
use App\Services\TaskBackupService;
use App\Support\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskBackupController extends Controller
{
    public function download(Request $request, TaskBackupService $backup): StreamedResponse
    {
        $this->authorize('viewAny', Task::class);

        return $backup->download($request->user());
    }

    public function restore(ImportTaskBackupRequest $request, TaskBackupService $backup): RedirectResponse
    {
        $count = $backup->restore($request->user(), $request->file('backup'));

        return Feedback::success(
            redirect()->route('settings.edit'),
            __('ui.export.backup_restored', ['count' => $count])
        );
    }
}
