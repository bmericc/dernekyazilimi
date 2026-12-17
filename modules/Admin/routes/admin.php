<?php

use Illuminate\Support\Facades\Route;
use Modules\Admin\Http\Controllers\AffiliationTypeController;
use Modules\Admin\Http\Controllers\AgreementAdminController;
use Modules\Admin\Http\Controllers\MailTemplateController;
use Modules\Admin\Http\Controllers\ContactAffiliationController;
use Modules\Admin\Http\Controllers\ContactConsentController;
use Modules\Admin\Http\Controllers\ContactController;
use Modules\Admin\Http\Controllers\ContactDetailsController;
use Modules\Admin\Http\Controllers\CustomFieldController;
use Modules\Admin\Http\Controllers\TagController;
use Modules\Admin\Http\Controllers\TrashController;
use Modules\Admin\Http\Controllers\BankAccountController;
use Modules\Admin\Http\Controllers\BulkMessageController;
use Modules\Admin\Http\Controllers\PaymentAdminController;
use Modules\Admin\Http\Controllers\PaymentGatewayController;
use Modules\Admin\Http\Controllers\DashboardController;
use Modules\Admin\Http\Controllers\DataDeletionAdminController;
use Modules\Admin\Http\Controllers\ModuleController;
use Modules\Admin\Http\Controllers\OrganizationSettingsController;
use Modules\Admin\Http\Controllers\PhotoReviewController;
use Modules\Admin\Http\Controllers\ProcessLogController;
use Modules\Admin\Http\Controllers\ProfileAdminController;
use Modules\Admin\Http\Controllers\RoleController;
use Modules\Admin\Http\Controllers\UserAdminController;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::middleware('permission:contacts.manage')->group(function () {
    Route::get('/contacts/create', [ContactController::class, 'create'])->name('contacts.create');
    Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');
    Route::get('/contacts/{contact}/edit', [ContactController::class, 'edit'])->name('contacts.edit');
    Route::put('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
    Route::post('/contacts/{contact}/activation', [ContactDetailsController::class, 'sendActivation'])->middleware('throttle:10,1')->name('contacts.activation');
    Route::put('/contacts/{contact}/tags', [ContactDetailsController::class, 'tags'])->name('contacts.tags.update');
    Route::put('/contacts/{contact}/fields', [ContactDetailsController::class, 'fields'])->name('contacts.fields.update');
    Route::put('/contacts/{contact}/consents', [ContactConsentController::class, 'update'])->name('contacts.consents.update');
    Route::post('/contacts/{contact}/affiliations', [ContactAffiliationController::class, 'store'])->name('contacts.affiliations.store');
    Route::patch('/contacts/{contact}/affiliations/{affiliation}/end', [ContactAffiliationController::class, 'end'])->name('contacts.affiliations.end');
    Route::delete('/contacts/{contact}/affiliations/{affiliation}', [ContactAffiliationController::class, 'destroy'])->name('contacts.affiliations.destroy');
});

Route::middleware('permission:contacts.view')->group(function () {
    Route::get('/contacts', [ContactController::class, 'index'])->name('contacts');
    Route::get('/contacts/{contact}', [ContactController::class, 'show'])->name('contacts.show');
});

Route::middleware('permission:bulk-messages.send')->group(function () {
    Route::get('/bulk-messages', [BulkMessageController::class, 'index'])->name('bulk-messages');
    Route::get('/bulk-messages/create', [BulkMessageController::class, 'create'])->name('bulk-messages.create');
    Route::post('/bulk-messages', [BulkMessageController::class, 'store'])->name('bulk-messages.store');
    Route::get('/bulk-messages/{bulkMessage}', [BulkMessageController::class, 'show'])->name('bulk-messages.show');
    Route::get('/bulk-messages/{bulkMessage}/edit', [BulkMessageController::class, 'edit'])->name('bulk-messages.edit');
    Route::put('/bulk-messages/{bulkMessage}', [BulkMessageController::class, 'update'])->name('bulk-messages.update');
    Route::delete('/bulk-messages/{bulkMessage}', [BulkMessageController::class, 'destroy'])->name('bulk-messages.destroy');
    Route::post('/bulk-messages/{bulkMessage}/test', [BulkMessageController::class, 'test'])->middleware('throttle:10,1')->name('bulk-messages.test');
    Route::post('/bulk-messages/{bulkMessage}/start', [BulkMessageController::class, 'start'])->name('bulk-messages.start');
    Route::post('/bulk-messages/{bulkMessage}/cancel', [BulkMessageController::class, 'cancel'])->name('bulk-messages.cancel');
    Route::post('/bulk-messages/{bulkMessage}/resume', [BulkMessageController::class, 'resume'])->name('bulk-messages.resume');
});

Route::middleware('permission:settings.manage')->group(function () {
    Route::get('/settings/organization', [OrganizationSettingsController::class, 'edit'])->name('settings.organization');
    Route::put('/settings/organization', [OrganizationSettingsController::class, 'update'])->name('settings.organization.update');
    Route::post('/settings/organization/site-api-key', [OrganizationSettingsController::class, 'generateSiteApiKey'])->name('settings.organization.site-api-key');
    Route::delete('/settings/organization/site-api-key', [OrganizationSettingsController::class, 'revokeSiteApiKey'])->name('settings.organization.site-api-key.revoke');
    Route::post('/settings/organization/images', [OrganizationSettingsController::class, 'uploadImage'])->middleware('throttle:30,1')->name('settings.organization.images');
});

Route::middleware('permission:fields.manage')->group(function () {
    Route::get('/tags', [TagController::class, 'index'])->name('tags');
    Route::post('/tags', [TagController::class, 'store'])->name('tags.store');
    Route::put('/tags/{tag}', [TagController::class, 'update'])->name('tags.update');
    Route::delete('/tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');
    Route::get('/custom-fields', [CustomFieldController::class, 'index'])->name('custom-fields');
    Route::get('/custom-fields/create', [CustomFieldController::class, 'create'])->name('custom-fields.create');
    Route::post('/custom-fields', [CustomFieldController::class, 'store'])->name('custom-fields.store');
    Route::get('/custom-fields/{customField}/edit', [CustomFieldController::class, 'edit'])->name('custom-fields.edit');
    Route::put('/custom-fields/{customField}', [CustomFieldController::class, 'update'])->name('custom-fields.update');
    Route::delete('/custom-fields/{customField}', [CustomFieldController::class, 'destroy'])->name('custom-fields.destroy');
});

Route::middleware('permission:agreements.manage')->group(function () {
    Route::get('/agreements', [AgreementAdminController::class, 'index'])->name('agreements');
    Route::get('/agreements/create', [AgreementAdminController::class, 'create'])->name('agreements.create');
    Route::post('/agreements', [AgreementAdminController::class, 'store'])->name('agreements.store');
    Route::get('/agreements/{agreement}', [AgreementAdminController::class, 'show'])->name('agreements.show');
    Route::get('/agreements/{agreement}/edit', [AgreementAdminController::class, 'edit'])->name('agreements.edit');
    Route::put('/agreements/{agreement}', [AgreementAdminController::class, 'update'])->name('agreements.update');
    Route::delete('/agreements/{agreement}/draft', [AgreementAdminController::class, 'discardDraft'])->name('agreements.draft.destroy');
});

Route::middleware('permission:mail-templates.manage')->group(function () {
    Route::get('/mail-templates', [MailTemplateController::class, 'index'])->name('mail-templates');
    Route::get('/mail-templates/{key}', [MailTemplateController::class, 'edit'])->where('key', '[a-z0-9.-]+')->name('mail-templates.edit');
    Route::put('/mail-templates/{key}', [MailTemplateController::class, 'update'])->where('key', '[a-z0-9.-]+')->name('mail-templates.update');
    Route::delete('/mail-templates/{key}', [MailTemplateController::class, 'reset'])->where('key', '[a-z0-9.-]+')->name('mail-templates.reset');
    Route::post('/mail-templates/{key}/test', [MailTemplateController::class, 'test'])->where('key', '[a-z0-9.-]+')->middleware('throttle:10,1')->name('mail-templates.test');
});

Route::middleware('permission:data-deletion.manage')->group(function () {
    Route::get('/data-deletions', [DataDeletionAdminController::class, 'index'])->name('data-deletions');
    Route::patch('/data-deletions/{deletion}/approve', [DataDeletionAdminController::class, 'approve'])->name('data-deletions.approve');
    Route::patch('/data-deletions/{deletion}/reject', [DataDeletionAdminController::class, 'reject'])->name('data-deletions.reject');
});

Route::middleware('permission:photos.review')->group(function () {
    Route::get('/photos', [PhotoReviewController::class, 'index'])->name('photos');
    Route::patch('/photos/{photo}/approve', [PhotoReviewController::class, 'approve'])->name('photos.approve');
    Route::patch('/photos/{photo}/reject', [PhotoReviewController::class, 'reject'])->name('photos.reject');
});

Route::middleware('permission:affiliations.manage')->group(function () {
    Route::get('/affiliation-types', [AffiliationTypeController::class, 'index'])->name('affiliation-types');
    Route::get('/affiliation-types/create', [AffiliationTypeController::class, 'create'])->name('affiliation-types.create');
    Route::post('/affiliation-types', [AffiliationTypeController::class, 'store'])->name('affiliation-types.store');
    Route::get('/affiliation-types/{affiliationType}/edit', [AffiliationTypeController::class, 'edit'])->name('affiliation-types.edit');
    Route::put('/affiliation-types/{affiliationType}', [AffiliationTypeController::class, 'update'])->name('affiliation-types.update');
    Route::delete('/affiliation-types/{affiliationType}', [AffiliationTypeController::class, 'destroy'])->name('affiliation-types.destroy');
});

Route::middleware('permission:roles.manage')->group(function () {
    Route::get('/roles', [RoleController::class, 'index'])->name('roles');
    Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
});

Route::get('/users', [UserAdminController::class, 'users'])->name('users');
Route::get('/users/{user_id}', [ProfileAdminController::class, 'show'])->name('users.show');
Route::post('/users/{user_id}', [ProfileAdminController::class, 'update']);

Route::middleware('role:1')->group(function () {
    Route::get('/settings/modules', [ModuleController::class, 'index'])->name('settings.modules');
    Route::put('/settings/modules', [ModuleController::class, 'update'])->name('settings.modules.update');

    Route::delete('/users/{user_id}', [UserAdminController::class, 'removeUser'])->name('users.destroy');
    Route::patch('/users/{user_id}/owner-role', [UserAdminController::class, 'setOwnerRole'])->name('users.owner-role');
    Route::patch('/users/{user_id}/manager-role', [UserAdminController::class, 'setManagerRole'])->name('users.manager-role');
    Route::patch('/users/{user_id}/user-role', [UserAdminController::class, 'setUserRole'])->name('users.user-role');
    Route::post('/users/{user_id}/tc-kimlik', [UserAdminController::class, 'tcKimlikDogrula'])->name('users.tc-kimlik');

    Route::get('/process-logs', [ProcessLogController::class, 'getList'])->name('process-logs');
});

Route::middleware('permission:trash.restore')->group(function () {
    Route::get('/trash', [TrashController::class, 'index'])->name('trash');
    Route::patch('/trash/{type}/{id}', [TrashController::class, 'restore'])->whereNumber('id')->name('trash.restore');
});

Route::middleware('permission:payments.view')->group(function () {
    Route::get('/payments', [PaymentAdminController::class, 'index'])->name('payments');
    Route::get('/payments/{payment}', [PaymentAdminController::class, 'show'])->whereNumber('payment')->name('payments.show');
});

Route::middleware('permission:payments.manage')->group(function () {
    Route::patch('/payments/{payment}/confirm', [PaymentAdminController::class, 'confirm'])->name('payments.confirm');
    Route::patch('/payments/{payment}/cancel', [PaymentAdminController::class, 'cancel'])->name('payments.cancel');
    Route::patch('/payments/{payment}/refund', [PaymentAdminController::class, 'refund'])->name('payments.refund');
});

Route::middleware('permission:payments.settings')->group(function () {
    Route::get('/bank-accounts', [BankAccountController::class, 'index'])->name('bank-accounts');
    Route::post('/bank-accounts', [BankAccountController::class, 'store'])->name('bank-accounts.store');
    Route::put('/bank-accounts/{account}', [BankAccountController::class, 'update'])->name('bank-accounts.update');
    Route::delete('/bank-accounts/{account}', [BankAccountController::class, 'destroy'])->name('bank-accounts.destroy');
    Route::get('/payment-gateways', [PaymentGatewayController::class, 'index'])->name('payment-gateways');
    Route::post('/payment-gateways', [PaymentGatewayController::class, 'store'])->name('payment-gateways.store');
    Route::put('/payment-gateways/{gateway}', [PaymentGatewayController::class, 'update'])->name('payment-gateways.update');
    Route::delete('/payment-gateways/{gateway}', [PaymentGatewayController::class, 'destroy'])->name('payment-gateways.destroy');
});
