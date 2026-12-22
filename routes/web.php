<?php

use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CspReportController;
use App\Http\Controllers\DataExportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TaskBackupController;
use App\Http\Controllers\User\BudgetController;
use App\Http\Controllers\User\GoalController;
use App\Http\Controllers\User\HabitController;
use App\Http\Controllers\User\LoanController;
use App\Http\Controllers\User\MoneyController;
use App\Http\Controllers\User\ObligationController;
use App\Http\Controllers\User\QuickAddController;
use App\Http\Controllers\User\RecurringTransactionController;
use App\Http\Controllers\User\ReminderController;
use App\Http\Controllers\User\ReportController;
use App\Http\Controllers\User\SearchController;
use App\Http\Controllers\User\StreakController;
use App\Http\Controllers\User\TaskController as UserTaskController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/
Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::view('/kebijakan-privasi', 'public.privacy')->name('public.privacy');
Route::view('/syarat-penggunaan', 'public.terms')->name('public.terms');
Route::view('/bantuan', 'public.help')->name('public.help');
Route::get('/kontak', fn () => view('public.contact', [
    'supportEmail' => config('support.email'),
]))->name('public.contact');

Route::get('/offline', function () {
    return response()->file(public_path('offline.html'), [
        'Cache-Control' => 'no-store',
    ]);
})->name('offline');

Route::get('/up', function () {
    try {
        DB::connection()->select('select 1');
    } catch (\Throwable $exception) {
        Log::warning('Application health check could not reach the database.', [
            'exception' => $exception,
        ]);

        return response()->json(['status' => 'unavailable'], 503);
    }

    return response()->json(['status' => 'ok']);
})->name('health');

$cspReportUri = config('security.csp_report_uri', '/csp-report');
if (! is_string($cspReportUri) || ! preg_match('#\A/(?!/)[A-Za-z0-9/_-]+\z#', $cspReportUri)) {
    throw new \InvalidArgumentException('CSP_REPORT_URI must be a same-origin path.');
}

Route::post(ltrim($cspReportUri, '/'), CspReportController::class)
    ->middleware('throttle:30,1')
    ->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
    ->name('csp.report');

if (app()->environment('local')) {
    Route::view('/styleguide', 'styleguide')->name('styleguide');
}

Route::middleware(['auth', 'auth.session', 'active', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
    Route::get('/users', [AdminController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [AdminController::class, 'show'])->name('users.show');
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->middleware('throttle:60,1')->name('categories.store');
    Route::patch('/categories/{category}', [AdminCategoryController::class, 'update'])->middleware('throttle:60,1')->name('categories.update');
    Route::post('/categories/{category}/restore', [AdminCategoryController::class, 'restore'])->middleware('throttle:60,1')->name('categories.restore');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->middleware('throttle:60,1')->name('categories.destroy');
    Route::patch('/users/{user}/status', [AdminController::class, 'toggleStatus'])
        ->middleware(['password.confirm', 'throttle:60,1'])
        ->name('users.status');
    Route::patch('/users/{user}/role', [AdminController::class, 'updateRole'])
        ->middleware(['password.confirm', 'throttle:60,1'])
        ->name('users.role');
    Route::post('/users/{user}/password-reset', [AdminController::class, 'sendPasswordResetLink'])
        ->middleware(['password.confirm', 'throttle:5,1'])
        ->name('users.password-reset');
    Route::delete('/users/{user}', [AdminController::class, 'destroy'])
        ->middleware(['password.confirm', 'throttle:5,1'])
        ->name('users.destroy');
});

$dashboardMiddleware = ['auth', 'auth.session', 'active'];

if (config('auth.email_verification')) {
    $dashboardMiddleware[] = 'verified';
}

Route::middleware($dashboardMiddleware)->group(function () {
    Route::prefix('dashboard')->name('user.')->group(function () {
        Route::post('/onboarding/dismiss', [UserController::class, 'dismissOnboarding'])->middleware('throttle:60,1')->name('onboarding.dismiss');
        Route::post('/onboarding/restart', [UserController::class, 'restartOnboarding'])->middleware('throttle:60,1')->name('onboarding.restart');
        Route::get('/', [UserController::class, 'index'])->name('dashboard');
        Route::get('/calendar', [UserController::class, 'calendar'])->name('calendar');
        Route::get('/streak', StreakController::class)->name('streak');
        Route::view('/application', 'user.application')->name('application');
        Route::get('/more', fn () => redirect()->route('profile.edit'))->name('more');
        Route::get('/sync/token', fn (Illuminate\Http\Request $request) => response()->json([
            'token' => csrf_token(),
            'user_id' => $request->user()->id,
        ])
            ->header('Cache-Control', 'no-store, private'))->name('sync.token');
        Route::get('/search', SearchController::class)->name('search');
        Route::get('/quick-add', [QuickAddController::class, 'index'])->name('quick-add.index');
        Route::get('/reminders/{delivery}/snooze', [ReminderController::class, 'snooze'])
            ->middleware(['signed', 'throttle:30,1'])
            ->name('reminders.snooze');
        Route::post('/quick-add/parse', [QuickAddController::class, 'parse'])->middleware('throttle:30,1')->name('quick-add.parse');
        Route::post('/quick-add/continue', [QuickAddController::class, 'continue'])->middleware('throttle:30,1')->name('quick-add.continue');
        Route::patch('tasks/{task}/complete', [UserTaskController::class, 'complete'])->middleware('throttle:60,1')->name('tasks.complete');
        Route::patch('tasks/{task}/undo-complete', [UserTaskController::class, 'undoComplete'])->middleware('signed')->name('tasks.undo-complete');
        Route::patch('tasks/bulk', [UserTaskController::class, 'bulk'])->middleware('throttle:60,1')->name('tasks.bulk');
        Route::patch('tasks/{task}/move', [UserTaskController::class, 'move'])->middleware('throttle:120,1')->name('tasks.move');
        Route::post('tasks/restore', [UserTaskController::class, 'restoreMany'])->middleware('throttle:60,1')->name('tasks.restore-many');
        Route::post('tasks/{task}/restore', [UserTaskController::class, 'restore'])->middleware('throttle:60,1')->name('tasks.restore');
        Route::delete('tasks/{task}/series', [UserTaskController::class, 'destroySeries'])->middleware('throttle:60,1')->name('tasks.destroy-series');
        Route::get('tasks/trash', [UserTaskController::class, 'trash'])->name('tasks.trash');
        Route::get('tasks', [UserTaskController::class, 'index'])->name('tasks.index');
        Route::get('tasks/create', [UserTaskController::class, 'create'])->name('tasks.create');
        Route::get('tasks/conflicts/check', [UserTaskController::class, 'conflictCheck'])->name('tasks.conflicts.check');
        Route::get('tasks/{task}/edit', [UserTaskController::class, 'edit'])->name('tasks.edit');
        Route::post('tasks', [UserTaskController::class, 'store'])->middleware('throttle:60,1')->name('tasks.store');
        Route::match(['put', 'patch'], 'tasks/{task}', [UserTaskController::class, 'update'])->middleware('throttle:60,1')->name('tasks.update');
        Route::delete('tasks/{task}', [UserTaskController::class, 'destroy'])->middleware('throttle:60,1')->name('tasks.destroy');
        Route::post('habits/{habit}/check-in', [HabitController::class, 'checkIn'])->middleware('throttle:60,1')->name('habits.check-in');
        Route::delete('habits/{habit}/check-in', [HabitController::class, 'cancelCheckIn'])->middleware('throttle:60,1')->name('habits.check-in.cancel');
        Route::post('habits/{habit}/logs/{log}/restore', [HabitController::class, 'restoreCheckIn'])->name('habits.logs.restore');
        Route::patch('habits/{habit}/archive', [HabitController::class, 'archive'])->middleware('throttle:60,1')->name('habits.archive');
        Route::match(['post', 'patch'], 'habits/{habit}/restore', [HabitController::class, 'restore'])->middleware('throttle:60,1')->name('habits.restore');
        Route::delete('habits/{habit}', [HabitController::class, 'destroy'])->middleware('throttle:60,1')->name('habits.destroy');
        Route::get('habits', [HabitController::class, 'index'])->name('habits.index');
        Route::get('habits/create', [HabitController::class, 'create'])->name('habits.create');
        Route::get('habits/{habit}/edit', [HabitController::class, 'edit'])->name('habits.edit');
        Route::post('habits', [HabitController::class, 'store'])->middleware('throttle:60,1')->name('habits.store');
        Route::match(['put', 'patch'], 'habits/{habit}', [HabitController::class, 'update'])->middleware('throttle:60,1')->name('habits.update');
        Route::get('/money', [MoneyController::class, 'index'])->name('money.index');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::post('/budgets/copy-previous', [BudgetController::class, 'copyPrevious'])->middleware('throttle:30,1')->name('budgets.copy-previous');
        Route::post('/budgets', [BudgetController::class, 'store'])->middleware('throttle:60,1')->name('budgets.store');
        Route::post('/budgets/{budget}/restore', [BudgetController::class, 'restore'])->middleware('throttle:60,1')->name('budgets.restore');
        Route::patch('/budgets/{budget}', [BudgetController::class, 'update'])->middleware('throttle:60,1')->name('budgets.update');
        Route::delete('/budgets/{budget}', [BudgetController::class, 'destroy'])->middleware('throttle:60,1')->name('budgets.destroy');
        Route::post('/money/wallets', [MoneyController::class, 'storeWallet'])->middleware('throttle:60,1')->name('money.wallets.store');
        Route::patch('/money/wallets/{wallet}', [MoneyController::class, 'updateWallet'])->middleware('throttle:60,1')->name('money.wallets.update');
        Route::post('/money/wallets/{wallet}/adjustments', [MoneyController::class, 'adjustWalletBalance'])->middleware('throttle:60,1')->name('money.wallets.adjustments.store');
        Route::patch('/money/wallets/{wallet}/archive', [MoneyController::class, 'archiveWallet'])->middleware('throttle:60,1')->name('money.wallets.archive');
        Route::match(['post', 'patch'], '/money/wallets/{wallet}/restore', [MoneyController::class, 'restoreWallet'])->middleware('throttle:60,1')->name('money.wallets.restore');
        Route::delete('/money/wallets/{wallet}', [MoneyController::class, 'destroyWallet'])->middleware('throttle:60,1')->name('money.wallets.destroy');
        Route::post('/money/transactions', [MoneyController::class, 'storeTransaction'])->middleware('throttle:60,1')->name('money.transactions.store');
        Route::get('/money/transactions/{transaction}/edit', [MoneyController::class, 'editTransaction'])->name('money.transactions.edit');
        Route::post('/money/transactions/{transaction}/restore', [MoneyController::class, 'restoreTransaction'])->middleware('throttle:60,1')->name('money.transactions.restore');
        Route::patch('/money/transactions/{transaction}', [MoneyController::class, 'updateTransaction'])->middleware('throttle:60,1')->name('money.transactions.update');
        Route::delete('/money/transactions/{transaction}', [MoneyController::class, 'destroyTransaction'])->middleware('throttle:60,1')->name('money.transactions.destroy');
        Route::post('/money/recurring', [RecurringTransactionController::class, 'store'])->middleware('throttle:60,1')->name('money.recurring.store');
        Route::patch('/money/recurring/{recurring}', [RecurringTransactionController::class, 'update'])->middleware('throttle:60,1')->name('money.recurring.update');
        Route::patch('/money/recurring/{recurring}/archive', [RecurringTransactionController::class, 'archive'])->middleware('throttle:60,1')->name('money.recurring.archive');
        Route::post('/money/recurring/{recurring}/restore', [RecurringTransactionController::class, 'restore'])->middleware('throttle:60,1')->name('money.recurring.restore');
        Route::delete('/money/recurring/{recurring}', [RecurringTransactionController::class, 'destroy'])->middleware('throttle:60,1')->name('money.recurring.destroy');
        Route::post('/money/categories', [MoneyController::class, 'storeCategory'])->middleware('throttle:60,1')->name('money.categories.store');
        Route::patch('/money/categories/{moneyCategory}', [MoneyController::class, 'updateCategory'])->middleware('throttle:60,1')->name('money.categories.update');
        Route::patch('/money/categories/{moneyCategory}/archive', [MoneyController::class, 'archiveCategory'])->middleware('throttle:60,1')->name('money.categories.archive');
        Route::match(['post', 'patch'], '/money/categories/{moneyCategory}/restore', [MoneyController::class, 'restoreCategory'])->middleware('throttle:60,1')->name('money.categories.restore');
        Route::delete('/money/categories/{moneyCategory}', [MoneyController::class, 'destroyCategory'])->middleware('throttle:60,1')->name('money.categories.destroy');
        Route::get('/obligations', [ObligationController::class, 'index'])->name('obligations.index');
        Route::post('/obligations', [ObligationController::class, 'store'])->middleware('throttle:60,1')->name('obligations.store');
        Route::patch('/obligations/{obligation}/archive', [ObligationController::class, 'archive'])->middleware('throttle:60,1')->name('obligations.archive');
        Route::match(['post', 'patch'], '/obligations/{obligation}/restore', [ObligationController::class, 'restore'])->middleware('throttle:60,1')->name('obligations.restore');
        Route::delete('/obligations/{obligation}', [ObligationController::class, 'destroy'])->middleware('throttle:60,1')->name('obligations.destroy');
        Route::get('/obligations/{obligation}/edit', [ObligationController::class, 'edit'])->name('obligations.edit');
        Route::patch('/obligations/{obligation}', [ObligationController::class, 'update'])->middleware('throttle:60,1')->name('obligations.update');
        Route::post('/obligations/{obligation}/payments', [ObligationController::class, 'pay'])->middleware('throttle:60,1')->name('obligations.pay');
        Route::delete('/obligations/{obligation}/payments/{payment}', [ObligationController::class, 'cancelPayment'])->middleware('throttle:60,1')->name('obligations.payments.cancel');
        Route::post('/obligations/{obligation}/payments/{payment}/restore', [ObligationController::class, 'restorePayment'])->middleware('throttle:60,1')->name('obligations.payments.restore');
        Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
        Route::post('/loans', [LoanController::class, 'store'])->middleware('throttle:60,1')->name('loans.store');
        Route::patch('/loans/{loan}/archive', [LoanController::class, 'archive'])->middleware('throttle:60,1')->name('loans.archive');
        Route::match(['post', 'patch'], '/loans/{loan}/restore', [LoanController::class, 'restore'])->middleware('throttle:60,1')->name('loans.restore');
        Route::delete('/loans/{loan}', [LoanController::class, 'destroy'])->middleware('throttle:60,1')->name('loans.destroy');
        Route::get('/loans/{loan}/edit', [LoanController::class, 'edit'])->name('loans.edit');
        Route::patch('/loans/{loan}', [LoanController::class, 'update'])->middleware('throttle:60,1')->name('loans.update');
        Route::post('/loans/{loan}/repayments', [LoanController::class, 'repay'])->middleware('throttle:60,1')->name('loans.repay');
        Route::delete('/loans/{loan}/repayments/{repayment}', [LoanController::class, 'cancelRepayment'])->middleware('throttle:60,1')->name('loans.repayments.cancel');
        Route::post('/loans/{loan}/repayments/{repayment}/restore', [LoanController::class, 'restoreRepayment'])->middleware('throttle:60,1')->name('loans.repayments.restore');
        Route::get('/goals', [GoalController::class, 'index'])->name('goals.index');
        Route::get('/goals/create', [GoalController::class, 'create'])->name('goals.create');
        Route::get('/goals/{goal}/edit', [GoalController::class, 'edit'])->name('goals.edit');
        Route::post('/goals', [GoalController::class, 'store'])->middleware('throttle:60,1')->name('goals.store');
        Route::put('/goals/{goal}', [GoalController::class, 'update'])->middleware('throttle:60,1')->name('goals.update');
        Route::post('/goals/{goal}/updates', [GoalController::class, 'updateProgress'])->middleware('throttle:60,1')->name('goals.updates.store');
        Route::delete('/goals/{goal}/updates/{goalUpdate}', [GoalController::class, 'destroyUpdate'])->middleware('throttle:60,1')->name('goals.updates.destroy');
        Route::post('/goals/{goal}/updates/{goalUpdate}/restore', [GoalController::class, 'restoreUpdate'])->middleware(['signed', 'throttle:60,1'])->name('goals.updates.restore');
        Route::patch('/goals/{goal}/archive', [GoalController::class, 'archive'])->middleware('throttle:60,1')->name('goals.archive');
        Route::match(['post', 'patch'], '/goals/{goal}/restore', [GoalController::class, 'restore'])->middleware('throttle:60,1')->name('goals.restore');
        Route::delete('/goals/{goal}', [GoalController::class, 'destroy'])->middleware('throttle:60,1')->name('goals.destroy');
        Route::patch('/goals/{goal}/achieve', [GoalController::class, 'markAchieved'])->middleware('throttle:60,1')->name('goals.achieve');
    });
});

Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings', [SettingsController::class, 'update'])->middleware('throttle:60,1')->name('settings.update');
    Route::post('/settings/push-subscriptions', [PushSubscriptionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('settings.push-subscriptions.store');
    Route::delete('/settings/push-subscriptions', [PushSubscriptionController::class, 'destroy'])
        ->middleware('throttle:10,1')
        ->name('settings.push-subscriptions.destroy');
    Route::get('/settings/exports/{type}', [DataExportController::class, 'export'])
        ->whereIn('type', ['transactions', 'tasks', 'habits', 'habit-logs'])
        ->middleware('throttle:5,1')
        ->name('settings.exports');
    Route::get('/settings/backups/tasks', [TaskBackupController::class, 'download'])
        ->middleware('throttle:5,1')
        ->name('settings.backups.tasks.download');
    Route::post('/settings/backups/tasks/restore', [TaskBackupController::class, 'restore'])
        ->middleware('throttle:5,1')
        ->name('settings.backups.tasks.restore');
    Route::get('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('throttle:60,1')->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:5,1')->name('profile.destroy');
});

require __DIR__.'/auth.php';
