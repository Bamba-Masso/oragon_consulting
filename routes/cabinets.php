<?php

use App\Http\Controllers\Cabinet\AnnouncementController;
use App\Http\Controllers\Cabinet\AuditLogController;
use App\Http\Controllers\Cabinet\ClientUserController;
use App\Http\Controllers\Cabinet\ContractController;
use App\Http\Controllers\Cabinet\ContractRenewalController;
use App\Http\Controllers\Cabinet\ContractServiceController;
use App\Http\Controllers\Cabinet\DashboardController;
use App\Http\Controllers\Cabinet\DocumentController;
use App\Http\Controllers\Cabinet\FolderController;
use App\Http\Controllers\Cabinet\FolderMemberController;
use App\Http\Controllers\Cabinet\FolderStatusController;
use App\Http\Controllers\Cabinet\FolderTaskController;
use App\Http\Controllers\Cabinet\OrganizationController;
use App\Http\Controllers\Cabinet\ProfileController;
use App\Http\Controllers\Cabinet\RequestController;
use App\Http\Controllers\Cabinet\RoleController;
use App\Http\Controllers\Cabinet\ServiceController;
use App\Http\Controllers\Cabinet\TaskChecklistController;
use App\Http\Controllers\Cabinet\TaskCommentController;
use App\Http\Controllers\Cabinet\TaskController;
use App\Http\Controllers\Cabinet\TaskStatusController;
use App\Http\Controllers\Cabinet\UserController;
use App\Http\Controllers\DocumentRequestMessageController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', DashboardController::class)->name('cabinet.dashboard');

Route::patch('notifications/read', [NotificationController::class, 'markAllAsRead'])->name('cabinet.notifications.read');
Route::get('notifications/{notification}', [NotificationController::class, 'open'])->name('cabinet.notifications.open');

Route::controller(ProfileController::class)->prefix('profile')->name('cabinet.profile')->group(function () {
    Route::get('/', 'show');
    Route::put('/', 'update')->name('.update');
    Route::put('password', 'updatePassword')->name('.password');
    Route::get('signature', 'signature')->name('.signature');
    Route::put('signature', 'updateSignature')->name('.signature.update');
    Route::delete('signature', 'destroySignature')->name('.signature.destroy');
});

Route::patch('organizations/{organization}/activation', [OrganizationController::class, 'toggleActivation'])
    ->name('cabinet.organizations.activation');
Route::get('organizations/{organization}/stamp', [OrganizationController::class, 'stamp'])
    ->name('cabinet.organizations.stamp');
Route::patch('contracts/{contract}/terminate', [ContractController::class, 'terminate'])
    ->name('cabinet.contracts.terminate');
Route::resource('contracts', ContractController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->names('cabinet.contracts');
Route::get('audit', [AuditLogController::class, 'index'])->name('cabinet.audit.index');
Route::post('organizations/{organization}/contract/renewals', [ContractRenewalController::class, 'store'])
    ->name('cabinet.organizations.contract.renewals.store');
Route::post('organizations/{organization}/contract-services', [ContractServiceController::class, 'store'])
    ->name('cabinet.organizations.contract-services.store');
Route::patch('organizations/{organization}/contract-services/{contractService}/end', [ContractServiceController::class, 'end'])
    ->name('cabinet.organizations.contract-services.end');
Route::resource('organizations', OrganizationController::class)
    ->except(['create'])
    ->names('cabinet.organizations');

Route::patch('client-users/{client_user}/activation', [ClientUserController::class, 'toggleActivation'])
    ->name('cabinet.client-users.activation');
Route::post('client-users/{client_user}/credentials', [ClientUserController::class, 'resendCredentials'])
    ->middleware('throttle:10,1')
    ->name('cabinet.client-users.credentials');
Route::resource('client-users', ClientUserController::class)
    ->only(['index', 'store', 'show', 'update', 'destroy'])
    ->names('cabinet.client-users');

Route::patch('users/{user}/activation', [UserController::class, 'toggleActivation'])
    ->name('cabinet.users.activation');
Route::post('users/{user}/credentials', [UserController::class, 'resendCredentials'])
    ->middleware('throttle:10,1')
    ->name('cabinet.users.credentials');
Route::resource('users', UserController::class)
    ->only(['index', 'store', 'show', 'update'])
    ->names('cabinet.users');

Route::patch('announcements/{announcement}/activation', [AnnouncementController::class, 'toggleActivation'])
    ->name('cabinet.announcements.activation');
Route::resource('announcements', AnnouncementController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->names('cabinet.announcements');

Route::resource('services', ServiceController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->names('cabinet.services');

Route::patch('roles/{role}/name', [RoleController::class, 'rename'])
    ->name('cabinet.roles.rename');
Route::resource('roles', RoleController::class)
    ->only(['index', 'store', 'show', 'update', 'destroy'])
    ->names('cabinet.roles');

Route::get('folders/all-folder', [FolderController::class, 'allFolder'])->name('cabinet.folders.all-folder');
Route::resource('folders', FolderController::class)
    ->only(['index', 'store', 'show', 'update', 'destroy'])
    ->names('cabinet.folders');

Route::patch('folders/{folder}/start', [FolderStatusController::class, 'start'])->name('cabinet.folders.start');
Route::patch('folders/{folder}/suspension', [FolderStatusController::class, 'suspend'])->name('cabinet.folders.suspend');
Route::patch('folders/{folder}/resumption', [FolderStatusController::class, 'resume'])->name('cabinet.folders.resume');
Route::patch('folders/{folder}/closure', [FolderStatusController::class, 'close'])->name('cabinet.folders.close');

Route::post('folders/{folder}/tasks', [FolderTaskController::class, 'store'])
    ->name('cabinet.folders.tasks.store');
Route::scopeBindings()->group(function () {
    Route::put('folders/{folder}/tasks/{task}', [FolderTaskController::class, 'update'])
        ->name('cabinet.folders.tasks.update');
    Route::delete('folders/{folder}/tasks/{task}', [FolderTaskController::class, 'destroy'])
        ->name('cabinet.folders.tasks.destroy');
});
Route::get('my_tasks', [TaskController::class, 'index'])->name('folder.tasks');
Route::get('taches', [TaskController::class, 'allTasks'])->name('tasks');
Route::patch('tasks/{task}/reasign', [TaskController::class, 'reasign'])->name('cabinet.tasks.reasign');
Route::get('task/{task}', [TaskController::class, 'show'])->name('folder.tasks.show');

Route::patch('tasks/{task}/start', [TaskStatusController::class, 'start'])->name('cabinet.tasks.start');
Route::patch('tasks/{task}/completion', [TaskStatusController::class, 'complete'])->name('cabinet.tasks.complete');
Route::patch('tasks/{task}/cancellation', [TaskStatusController::class, 'cancel'])->name('cabinet.tasks.cancel');

Route::post('tasks/{task}/checklist-items', [TaskChecklistController::class, 'store'])
    ->name('cabinet.tasks.checklist-items.store');
Route::scopeBindings()->group(function () {
    Route::patch('tasks/{task}/checklist-items/{checklistItem}/completion', [TaskChecklistController::class, 'toggleCompletion'])
        ->name('cabinet.tasks.checklist-items.completion');
    Route::delete('tasks/{task}/checklist-items/{checklistItem}', [TaskChecklistController::class, 'destroy'])
        ->name('cabinet.tasks.checklist-items.destroy');
});

Route::post('tasks/{task}/comments', [TaskCommentController::class, 'store'])
    ->name('cabinet.tasks.comments.store');
Route::scopeBindings()->group(function () {
    Route::put('tasks/{task}/comments/{comment}', [TaskCommentController::class, 'update'])
        ->name('cabinet.tasks.comments.update');
    Route::delete('tasks/{task}/comments/{comment}', [TaskCommentController::class, 'destroy'])
        ->name('cabinet.tasks.comments.destroy');
});

Route::post('folders/{folder}/members', [FolderMemberController::class, 'store'])
    ->name('cabinet.folders.members.store');
Route::delete('folders/{folder}/members/{user}', [FolderMemberController::class, 'destroy'])
    ->name('cabinet.folders.members.destroy');

Route::get('document-requests', [RequestController::class, 'index'])->name('cabinet.document-requests.index');
Route::post('folders/{folder}/document-requests', [RequestController::class, 'store'])
    ->name('cabinet.folders.document-requests.store');
Route::get('document-requests/{documentRequest}', [RequestController::class, 'show'])->name('cabinet.document-requests.show');
Route::post('document-requests/{documentRequest}/reminders', [RequestController::class, 'remind'])
    ->name('cabinet.document-requests.remind');
Route::patch('document-requests/{documentRequest}/closure', [RequestController::class, 'close'])
    ->name('cabinet.document-requests.close');
Route::post('document-requests/{documentRequest}/messages', [DocumentRequestMessageController::class, 'store'])
    ->name('cabinet.document-requests.messages.store');
Route::get('document-requests/{documentRequest}/attachments/{attachment}', [DocumentRequestMessageController::class, 'download'])
    ->scopeBindings()
    ->name('cabinet.document-requests.attachments.download');

Route::get('documents', [DocumentController::class, 'index'])->name('cabinet.documents.index');
Route::post('folders/{folder}/documents', [DocumentController::class, 'store'])->name('cabinet.folders.documents.store');
Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('cabinet.documents.download');
Route::patch('documents/{document}/publication', [DocumentController::class, 'publish'])->name('cabinet.documents.publish');
Route::delete('documents/{document}/publication', [DocumentController::class, 'unpublish'])->name('cabinet.documents.unpublish');
Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('cabinet.documents.destroy');
