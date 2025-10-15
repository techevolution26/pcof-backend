<?php

use App\Http\Controllers\Api\Admin\AssemblyController;
use App\Http\Controllers\Api\Admin\AssetController;
use App\Http\Controllers\Api\Admin\ChurchController;
use App\Http\Controllers\Api\Admin\ChurchSummaryController;
use App\Http\Controllers\Api\Admin\DesignationController;
use App\Http\Controllers\Api\Admin\EventController;
use App\Http\Controllers\Api\Admin\FinanceController;
use App\Http\Controllers\Api\Admin\MemberController;
use App\Http\Controllers\Api\Admin\MinisterController;
use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\SummaryController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PublicChurchController;
use App\Http\Controllers\Api\PublicEventController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Auth
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::get('churches', [PublicChurchController::class, 'index']);

// Route::get('me', [AuthController::class, 'me']);

// return user as JSON
Route::middleware('auth:sanctum')->get('/me', function (Request $request) {
    return response()->json(['user' => $request->user()]);
});

Route::middleware('auth:sanctum')->post('logout', [AuthController::class, 'logout']);

// Public
Route::get('churches', [PublicChurchController::class, 'index']);
Route::get('churches/{slugOrId}', [PublicChurchController::class, 'show']);
Route::get('events', [PublicEventController::class, 'index']);
Route::get('events/{id}', [PublicEventController::class, 'show']);
Route::post('events/{id}/rsvp', [PublicEventController::class, 'rsvp']);

Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
    Route::apiResource('departments', DepartmentController::class);
    Route::apiResource('designations', DesignationController::class);
    Route::apiResource('ministers', MinisterController::class);

    // Member CSV export:
    Route::get('members/export/csv', [MemberController::class, 'exportCsv'])->name('members.export');

    // Reports (collections/tithes/members)
    Route::get('reports/collections/export', [ReportController::class, 'exportCollections']);
    Route::get('reports/tithes/export', [ReportController::class, 'exportTithes']);
    Route::get('reports/members/export', [ReportController::class, 'exportMembers']);
});

// Protected supa-admin group
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {

    Route::get('users', [UserController::class, 'index']);
    Route::get('users/{id}', [UserController::class, 'show']);
    Route::post('users/{id}/approve', [UserController::class, 'approve']);
    Route::post('users/{id}/revoke', [UserController::class, 'revoke']);
    Route::post('users/{id}/roles', [UserController::class, 'assignRole']);
    Route::delete('users/{id}/roles/{role}', [UserController::class, 'removeRole']);

    // roles CRUD
    Route::get('roles', [RoleController::class, 'index']);
    Route::post('roles', [RoleController::class, 'store']);
    Route::put('roles/{id}', [RoleController::class, 'update']);
    Route::delete('roles/{id}', [RoleController::class, 'destroy']);
    Route::get('me', [AuthController::class, 'me']);

    // summary/dashboard
    Route::get('summarized', [SummaryController::class, 'index']);
    Route::get('finance/summary', [FinanceController::class, 'adminSummary']);

    // churches
    Route::get('churches', [ChurchController::class, 'index']);
    Route::post('churches', [ChurchController::class, 'store']);
    Route::get('churches/{id}', [ChurchController::class, 'show']);
    Route::put('churches/{id}', [ChurchController::class, 'update']);
    Route::delete('churches/{id}', [ChurchController::class, 'destroy']);

    // members
    Route::get('members', [MemberController::class, 'index']);
    Route::post('members', [MemberController::class, 'store']);
    Route::get('members/{id}', [MemberController::class, 'show']);
    Route::put('members/{id}', [MemberController::class, 'update']);
    Route::delete('members/{id}', [MemberController::class, 'destroy']);
    Route::post('members/{id}/deactivate', [MemberController::class, 'deactivate']);
    Route::post('members/{id}/activate', [MemberController::class, 'activate']);

    // Events
    Route::get('events', [EventController::class, 'index']);
    Route::post('events', [EventController::class, 'store']);
    Route::get('events/{id}', [EventController::class, 'show']);
    Route::put('events/{id}', [EventController::class, 'update']);
    Route::delete('events/{id}', [EventController::class, 'destroy']);

    // Assemblies
    Route::get('assemblies', [AssemblyController::class, 'index']);
    Route::post('assemblies', [AssemblyController::class, 'store']);
    Route::get('assemblies/{id}', [AssemblyController::class, 'show']);
    Route::put('assemblies/{id}', [AssemblyController::class, 'update']);
    Route::delete('assemblies/{id}', [AssemblyController::class, 'destroy']);

    // finance
    Route::get('finance/payments', [FinanceController::class, 'payments']);
    Route::post('finance/payments', [FinanceController::class, 'storePayment']);
    Route::get('finance/tithes', [FinanceController::class, 'tithes']);
    Route::post('finance/tithes', [FinanceController::class, 'storeTithe']);
    // Aggregates (admin-facing)
    Route::get('finance/summary', [FinanceController::class, 'summary']);
    Route::get('admin-summary', [FinanceController::class, 'adminSummary']);

    // Assemblies
    Route::get('assemblies', [AssemblyController::class, 'index']);
    Route::post('assemblies', [AssemblyController::class, 'store']);
    Route::get('assemblies/{id}', [AssemblyController::class, 'show']);
    Route::put('assemblies/{id}', [AssemblyController::class, 'update']);
    Route::delete('assemblies/{id}', [AssemblyController::class, 'destroy']);

    // designations
    Route::get('designations', [DesignationController::class, 'index']);
    Route::post('designations', [DesignationController::class, 'store']);
    Route::get('designations/{id}', [DesignationController::class, 'show']);
    Route::put('designations/{id}', [DesignationController::class, 'update']);
    Route::delete('designations/{id}', [DesignationController::class, 'destroy']);

    // ministers
    Route::get('ministers', [MinisterController::class, 'index']);
    Route::post('ministers', [MinisterController::class, 'store']);
    Route::get('ministers/{id}', [MinisterController::class, 'show']);
    Route::put('ministers/{id}', [MinisterController::class, 'update']);

    // assets
    Route::get('assets', [AssetController::class, 'index']);
    Route::post('assets', [AssetController::class, 'store']);
    Route::get('assets/{id}', [AssetController::class, 'show']);
    Route::put('assets/{id}', [AssetController::class, 'update']);
    Route::delete('assets/{id}', [AssetController::class, 'destroy']);

    // finances
    Route::get('finances', [FinanceController::class, 'index']);
    //  return apiGet(`/api/admin/finance/payments?church_id=${churchId}`);
    Route::get('payments', [FinanceController::class, 'payments']);
    Route::post('finances', [FinanceController::class, 'store']);
    Route::get('finances/{id}', [FinanceController::class, 'show']);
    Route::put('finances/{id}', [FinanceController::class, 'update']);
    Route::delete('finances/{id}', [FinanceController::class, 'destroy']);

});

// Protected church_admin
Route::middleware(['auth:sanctum', 'scope_church_admin'])->prefix('admin')->group(function () {
    // Auth
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('churches/{id}/summary', [ChurchSummaryController::class, 'summary']);
    Route::get('churches/{id}/finance-summary', [ChurchSummaryController::class, 'financeSummary']);

    Route::get('/finance/summary', [ChurchSummaryController::class, 'financesummary']);
    Route::get('churches', [ChurchController::class, 'index']);
    Route::get('churches/{id}', [ChurchController::class, 'show']);
    // church-scoped endpoints
    Route::get('church/{id}/members', [MemberController::class, 'index']);
    Route::get('church/{id}/assets', [AssetController::class, 'index']);
    Route::get('church/{id}/finance/summary', [FinanceController::class, 'summary']);

    // departments
    Route::get('/departments', [DepartmentController::class, 'index']);
    Route::post('/departments', [DepartmentController::class, 'store']);
    Route::get('/departments/{id}', [DepartmentController::class, 'show']);
    Route::put('/departments/{id}', [DepartmentController::class, 'update']);
    Route::delete('/departments/{id}', [DepartmentController::class, 'destroy']);

    // designations
    Route::get('/designations', [DesignationController::class, 'index']);
    Route::post('/designations', [DesignationController::class, 'store']);
    Route::get('/designations/{id}', [DesignationController::class, 'show']);
    Route::put('/designations/{id}', [DesignationController::class, 'update']);

    Route::apiResource('ministers', App\Http\Controllers\Api\Admin\MinisterController::class);
    // finance
    Route::get('finance/payments', [App\Http\Controllers\Api\Admin\FinanceController::class, 'payments']);
    Route::post('finance/payments', [App\Http\Controllers\Api\Admin\FinanceController::class, 'storePayment']);
    Route::post('finance/payments/{id}/approve', [App\Http\Controllers\Api\Admin\FinanceController::class, 'approvePayment']);
    Route::get('finance/payments/{id}', [App\Http\Controllers\Api\Admin\FinanceController::class, 'show'] ?? function () {
        abort(404);
    });
    Route::post('finance/payments/{id}/reject', [App\Http\Controllers\Api\Admin\FinanceController::class, 'rejectPayment'] ?? function () {
        abort(404);
    });

    Route::get('finance/payments/export', [App\Http\Controllers\Api\Admin\FinanceController::class, 'exportPaymentsCsv']);
    Route::get('finance/ledger', [App\Http\Controllers\Api\Admin\FinanceController::class, 'ledger']);
    Route::get('finance/summary', [App\Http\Controllers\Api\Admin\FinanceController::class, 'summary']);
    Route::get('finance/admin-summary', [App\Http\Controllers\Api\Admin\FinanceController::class, 'adminSummary']);

    // tithes
    Route::get('finance/tithes', [App\Http\Controllers\Api\Admin\FinanceController::class, 'tithes']);
    Route::post('finance/tithes', [App\Http\Controllers\Api\Admin\FinanceController::class, 'storeTithe']);

    // reconciliations
    Route::get('finance/reconciliations', [\App\Http\Controllers\Api\Admin\ReconciliationController::class, 'index']);
    Route::post('finance/reconciliations', [\App\Http\Controllers\Api\Admin\ReconciliationController::class, 'store']);
    Route::get('finance/reconciliations/{id}', [\App\Http\Controllers\Api\Admin\ReconciliationController::class, 'show']);
    Route::put('finance/reconciliations/{id}', [\App\Http\Controllers\Api\Admin\ReconciliationController::class, 'update']);
    Route::delete('finance/reconciliations/{id}', [\App\Http\Controllers\Api\Admin\ReconciliationController::class, 'destroy']);

    Route::get('/events', [EventController::class, 'index']);
    Route::post('/events', [EventController::class, 'store']);
    Route::get('/events/{id}', [EventController::class, 'show']);
    Route::post('/events/{id}', [EventController::class, 'update']);
    Route::delete('/events/{id}', [EventController::class, 'destroy']);

    // RSVP endpoints
    Route::get('/events/{id}/rsvps', [\App\Http\Controllers\Api\Admin\EventRsvpController::class, 'index']);
    Route::post('/event-rsvps', [\App\Http\Controllers\Api\Admin\EventRsvpController::class, 'store']);
    Route::delete('/event-rsvps/{id}', [\App\Http\Controllers\Api\Admin\EventRsvpController::class, 'destroy']);

});
