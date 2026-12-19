<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\SplitController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\RecurringBillController;
use App\Http\Controllers\SavingsGoalController;
use App\Http\Controllers\EngagementController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    if (auth()->check()) {
        if (!auth()->user()->plan) {
            return redirect()->route('plans.show');
        }
        return redirect()->route('dashboard');
    }
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| LEGAL & PUBLIC SUPPORT ROUTES
|--------------------------------------------------------------------------
*/
Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::get('/contact', function () {
    return view('legal.contact');
})->name('contact');

Route::post('/contact', function (\Illuminate\Http\Request $request) {
    $request->validate([
        'name' => 'required|string|max:100',
        'email' => 'required|email|max:150',
        'subject' => 'nullable|string|max:150',
        'message' => 'required|string|max:2000',
    ]);

    \App\Models\ContactMessage::create([
        'user_id' => auth()->id(),
        'name' => $request->input('name'),
        'email' => $request->input('email'),
        'subject' => $request->input('subject'),
        'message' => $request->input('message'),
        'status' => 'new',
    ]);

    return back()->with('success', 'Thank you! Your message has been saved and our team will reply to ' . $request->input('email') . ' shortly.');
})->name('contact.send');



Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | PLAN SELECTION & BUDGET
    |--------------------------------------------------------------------------
    */

    Route::get('/choose-plan', [PlanController::class, 'show'])->name('plans.show');
    Route::post('/choose-plan', [PlanController::class, 'store'])->name('plans.store');
    Route::post('/budget/update', [PlanController::class, 'updateBudget'])->name('budget.update');


    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', function () {

        if (!auth()->user()->plan) {
            return redirect('/choose-plan');
        }

        return view('dashboard');

    })->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | CATEGORIES
    |--------------------------------------------------------------------------
    */

    Route::get('/categories', function () {

        if (!auth()->user()->plan) {
            return redirect('/choose-plan');
        }

        return app(CategoryController::class)->index();

    })->name('categories.index');

    Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{id}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy');


    /*
    |--------------------------------------------------------------------------
    | EXPENSES
    |--------------------------------------------------------------------------
    */

    Route::get('/expenses', function (\Illuminate\Http\Request $request) {

        if (!auth()->user()->plan) {
            return redirect('/choose-plan');
        }

        return app(ExpenseController::class)->index($request);

    })->name('expenses.index');

    Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/expenses/{id}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
    Route::put('/expenses/{id}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    Route::get('/expenses/pdf', [ExpenseController::class, 'downloadPDF'])->name('expenses.pdf');
    Route::get('/expenses/export-csv', [ExpenseController::class, 'exportCsv'])->name('expenses.export-csv');

    /*
    |--------------------------------------------------------------------------
    | INCOMES & EARNINGS (CASH FLOW INFLOW)
    |--------------------------------------------------------------------------
    */
    Route::get('/incomes', [IncomeController::class, 'index'])->name('incomes.index');
    Route::get('/incomes/create', [IncomeController::class, 'create'])->name('incomes.create');
    Route::post('/incomes', [IncomeController::class, 'store'])->name('incomes.store');
    Route::get('/incomes/{id}/edit', [IncomeController::class, 'edit'])->name('incomes.edit');
    Route::put('/incomes/{id}', [IncomeController::class, 'update'])->name('incomes.update');
    Route::delete('/incomes/{id}', [IncomeController::class, 'destroy'])->name('incomes.destroy');

    /*
    |--------------------------------------------------------------------------
    | SPLITWISE / SHARED GROUP EXPENSES
    |--------------------------------------------------------------------------
    */
    Route::get('/splits', [SplitController::class, 'index'])->name('splits.index');
    Route::get('/splits/groups/create', [SplitController::class, 'createGroup'])->name('splits.groups.create');
    Route::post('/splits/groups', [SplitController::class, 'storeGroup'])->name('splits.groups.store');
    Route::get('/splits/join/{code}', [SplitController::class, 'joinByCode'])->name('splits.join');
    Route::post('/splits/join', [SplitController::class, 'joinGroup'])->name('splits.join.store');
    Route::get('/splits/groups/{id}', [SplitController::class, 'show'])->name('splits.show');
    Route::post('/splits/groups/{id}/members', [SplitController::class, 'addMember'])->name('splits.groups.members.store');
    Route::post('/splits/groups/{id}/expenses', [SplitController::class, 'storeExpense'])->name('splits.expenses.store');
    Route::delete('/splits/groups/{id}/expenses/{expenseId}', [SplitController::class, 'destroyExpense'])->name('splits.expenses.destroy');
    Route::post('/splits/groups/{id}/settlements', [SplitController::class, 'storeSettlement'])->name('splits.settlements.store');
    Route::delete('/splits/groups/{id}/settlements/{settlementId}', [SplitController::class, 'destroySettlement'])->name('splits.settlements.destroy');
    Route::get('/splits/groups/{id}/whatsapp', [SplitController::class, 'shareWhatsApp'])->name('splits.groups.whatsapp');
    Route::delete('/splits/groups/{id}', [SplitController::class, 'destroyGroup'])->name('splits.groups.destroy');

    /*
    |--------------------------------------------------------------------------
    | FAMPAY UPI SUBSCRIPTIONS, TRIALS & REDEEM CODES (ZERO GATEWAY)
    |--------------------------------------------------------------------------
    */
    Route::post('/plans/trial', [SubscriptionController::class, 'startTrial'])->name('plans.trial');
    Route::post('/plans/redeem', [SubscriptionController::class, 'redeem'])->name('plans.redeem');
    Route::post('/checkout', [SubscriptionController::class, 'createCheckout'])->name('checkout.create');
    Route::get('/checkout/{orderCode}', [SubscriptionController::class, 'showCheckout'])->name('checkout.show');
    Route::post('/checkout/{orderCode}/proof', [SubscriptionController::class, 'submitProof'])->name('checkout.proof');

    /*
    |--------------------------------------------------------------------------
    | RECURRING BILLS, SAVINGS GOALS, CATEGORY BUDGETS & ENGAGEMENT
    |--------------------------------------------------------------------------
    */
    Route::get('/bills', [RecurringBillController::class, 'index'])->name('bills.index');
    Route::post('/bills', [RecurringBillController::class, 'store'])->name('bills.store');
    Route::post('/bills/{id}/paid', [RecurringBillController::class, 'markPaid'])->name('bills.paid');
    Route::delete('/bills/{id}', [RecurringBillController::class, 'destroy'])->name('bills.destroy');

    Route::get('/goals', [SavingsGoalController::class, 'index'])->name('goals.index');
    Route::post('/goals', [SavingsGoalController::class, 'store'])->name('goals.store');
    Route::post('/goals/{id}/amount', [SavingsGoalController::class, 'updateAmount'])->name('goals.amount');
    Route::delete('/goals/{id}', [SavingsGoalController::class, 'destroy'])->name('goals.destroy');

    Route::get('/categories/budgets', [EngagementController::class, 'categoryBudgets'])->name('categories.budgets');
    Route::post('/categories/budgets', [EngagementController::class, 'saveCategoryBudget'])->name('categories.budgets.save');

    Route::post('/expenses/quick-add', [EngagementController::class, 'quickAdd'])->name('expenses.quick-add');
    Route::post('/engagement/no-spend', [EngagementController::class, 'noSpendDay'])->name('engagement.no-spend');
    Route::get('/notifications', [EngagementController::class, 'notifications'])->name('notifications.index');
    Route::get('/wrapped', [EngagementController::class, 'wrapped'])->name('wrapped.index');
    Route::get('/referrals', [EngagementController::class, 'referrals'])->name('referrals.index');

    /*
    |--------------------------------------------------------------------------
    | PROFILE
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [ProfileController::class,'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class,'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

});

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminAnalyticsController;
use App\Http\Controllers\Admin\AdminSystemController;
use App\Http\Controllers\Admin\AdminPaymentController;
use App\Http\Controllers\Admin\AdminCodeController;
use App\Http\Controllers\Admin\AdminOpsController;

/*
|--------------------------------------------------------------------------
| ADMIN CONTROL PANEL 2.0
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    
    // Payment Verification Queue (FamPay UPI)
    Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments/{id}/approve', [AdminPaymentController::class, 'approve'])->name('payments.approve');
    Route::post('/payments/{id}/reject', [AdminPaymentController::class, 'reject'])->name('payments.reject');

    // Coupons & Redeem Codes
    Route::get('/codes', [AdminCodeController::class, 'index'])->name('codes.index');
    Route::post('/coupons', [AdminCodeController::class, 'storeCoupon'])->name('coupons.store');
    Route::post('/coupons/{id}/toggle', [AdminCodeController::class, 'toggleCoupon'])->name('coupons.toggle');
    Route::delete('/coupons/{id}', [AdminCodeController::class, 'destroyCoupon'])->name('coupons.destroy');
    Route::post('/redeem-codes/generate', [AdminCodeController::class, 'generateRedeemCodes'])->name('redeem-codes.generate');
    Route::delete('/redeem-codes/{id}', [AdminCodeController::class, 'destroyRedeemCode'])->name('redeem-codes.destroy');

    // App & FamPay UPI Settings, Announcements, Support Inbox & Audit Logs
    Route::get('/settings', [AdminOpsController::class, 'settings'])->name('settings');
    Route::post('/settings', [AdminOpsController::class, 'saveSettings'])->name('settings.save');
    Route::get('/announcements', [AdminOpsController::class, 'announcements'])->name('announcements.index');
    Route::post('/announcements', [AdminOpsController::class, 'storeAnnouncement'])->name('announcements.store');
    Route::post('/announcements/{id}/toggle', [AdminOpsController::class, 'toggleAnnouncement'])->name('announcements.toggle');
    Route::delete('/announcements/{id}', [AdminOpsController::class, 'destroyAnnouncement'])->name('announcements.destroy');
    Route::get('/messages', [AdminOpsController::class, 'messages'])->name('messages.index');
    Route::post('/messages/{id}/status', [AdminOpsController::class, 'updateMessageStatus'])->name('messages.status');
    Route::delete('/messages/{id}', [AdminOpsController::class, 'destroyMessage'])->name('messages.destroy');
    Route::get('/audit-logs', [AdminOpsController::class, 'auditLogs'])->name('audit-logs');

    // User Management
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::get('/users/{id}', [AdminUserController::class, 'show'])->name('users.show');
    Route::post('/users/{id}/plan', [AdminUserController::class, 'updatePlan'])->name('users.update-plan');
    Route::post('/users/{id}/extend', [AdminUserController::class, 'extendPlan'])->name('users.extend');
    Route::post('/users/{id}/toggle-ban', [AdminUserController::class, 'toggleBan'])->name('users.toggle-ban');
    Route::post('/users/{id}/toggle-admin', [AdminUserController::class, 'toggleAdmin'])->name('users.toggle-admin');
    Route::delete('/users/{id}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    // Analytics & Telemetry
    Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics');

    // System Status & Maintenance
    Route::get('/system', [AdminSystemController::class, 'index'])->name('system');
    Route::post('/system/clear-cache', [AdminSystemController::class, 'clearCache'])->name('system.clear-cache');
});

require __DIR__.'/auth.php';