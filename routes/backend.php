<?php

use App\Http\Controllers\Web\backend\admin\FAQController;
use App\Http\Controllers\Web\backend\CmsController;
use App\Http\Controllers\Web\backend\DashboardController;
use App\Http\Controllers\Web\backend\GovernanceController;
use App\Http\Controllers\Web\backend\InterestCategoryController;
use App\Http\Controllers\Web\backend\InterestController;
use App\Http\Controllers\Web\backend\PremissionController;
use App\Http\Controllers\Web\backend\ProductCategoryController;
use App\Http\Controllers\Web\backend\ProductController;
use App\Http\Controllers\Web\backend\RelationCategoryController;
use App\Http\Controllers\Web\backend\RelationController;
use App\Http\Controllers\Web\backend\RoleController;
use App\Http\Controllers\Web\backend\SettingController;
use App\Http\Controllers\Web\backend\settings\DynamicPagesController;
use App\Http\Controllers\Web\backend\settings\ProfileSettingController;
use App\Http\Controllers\Web\backend\UserController;
use Illuminate\Support\Facades\Route;


//Dashboard Routes
Route::controller(DashboardController::class)->group(function () {
    Route::get('/dashboard', 'index')->name('dashboard');
});

// Super Admin Governance Routes (Migrated from Frontend)
Route::prefix('governance')->name('governance.')->controller(GovernanceController::class)->group(function () {
    // Faculty Verification Queue
    Route::get('/verification', 'facultyVerification')->name('verification');
    Route::post('/verification/{id}/approve', 'approveFaculty')->name('verification.approve');
    Route::delete('/verification/{id}/reject', 'rejectFaculty')->name('verification.reject');
    Route::post('/verification/bulk-delete', 'bulkRejectFaculty')->name('verification.bulk-delete');

    // User Directory & Role Governance
    Route::get('/users', 'usersDirectory')->name('users');
    Route::post('/users', 'storeGovernanceUser')->name('users.store');
    Route::patch('/users/{id}/role', 'updateUserRole')->name('users.role');
    Route::post('/users/{id}/toggle-status', 'toggleUserStatus')->name('users.status');
    Route::post('/users/{id}/toggle-verification', 'toggleUserVerification')->name('users.verification');
    Route::put('/users/{id}', 'updateGovernanceUser')->name('users.update');
    Route::delete('/users/{id}', 'deleteGovernanceUser')->name('users.destroy');
    Route::post('/users/bulk-delete', 'bulkDestroyUsers')->name('users.bulk-delete');

    // Manage All Academic Materials
    Route::get('/resources', 'resourcesIndex')->name('resources');
    Route::post('/resources/{id}/toggle-visibility', 'toggleResourceVisibility')->name('resources.visibility');
    Route::put('/resources/{id}', 'updateResource')->name('resources.update');
    Route::delete('/resources/{id}', 'destroyResource')->name('resources.destroy');
    Route::post('/resources/bulk-delete', 'bulkDestroyResources')->name('resources.bulk-delete');

    // Departments & Academic Course Catalog
    Route::get('/catalog', 'catalogIndex')->name('catalog');
    Route::post('/departments', 'storeDepartment')->name('departments.store');
    Route::put('/departments/{id}', 'updateDepartment')->name('departments.update');
    Route::delete('/departments/{id}', 'destroyDepartment')->name('departments.destroy');
    Route::post('/departments/bulk-delete', 'bulkDestroyDepartments')->name('departments.bulk-delete');
    Route::post('/courses', 'storeCourse')->name('courses.store');
    Route::put('/courses/{id}', 'updateCourse')->name('courses.update');
    Route::delete('/courses/{id}', 'destroyCourse')->name('courses.destroy');
    Route::post('/courses/bulk-delete', 'bulkDestroyCourses')->name('courses.bulk-delete');

    // Reported Materials & Moderation Queue
    Route::get('/reports', 'reportsIndex')->name('reports');
    Route::post('/reports/{id}/resolve', 'resolveReport')->name('reports.resolve');
    Route::post('/reports/bulk-delete', 'bulkDestroyReports')->name('reports.bulk-delete');

    // Immutable Activity Audit Logs
    Route::get('/audit-logs', 'auditLogsIndex')->name('audit-logs');
    Route::post('/audit-logs/bulk-delete', 'bulkDestroyAuditLogs')->name('audit-logs.bulk-delete');
});

// Landing Page CMS Routes
Route::prefix('cms')->name('cms.')->controller(CmsController::class)->group(function () {
    Route::get('/hero', 'hero')->name('hero');
    Route::post('/hero', 'updateHero')->name('hero.update');

    Route::get('/carousel', 'carousel')->name('carousel');
    Route::post('/carousel', 'storeCarousel')->name('carousel.store');
    Route::put('/carousel/{id}', 'updateCarousel')->name('carousel.update');
    Route::post('/carousel/{id}/toggle', 'toggleCarousel')->name('carousel.toggle');
    Route::delete('/carousel/{id}', 'destroyCarousel')->name('carousel.destroy');
    Route::post('/carousel/bulk-delete', 'bulkDestroyCarousel')->name('carousel.bulk-delete');

    Route::get('/how-it-works', 'howItWorks')->name('how-it-works');
    Route::post('/how-it-works/header', 'updateHowItWorksHeader')->name('how-it-works.header');
    Route::post('/how-it-works/features', 'storeFeature')->name('features.store');
    Route::put('/how-it-works/features/{id}', 'updateFeature')->name('features.update');
    Route::post('/how-it-works/features/{id}/toggle', 'toggleFeature')->name('features.toggle');
    Route::delete('/how-it-works/features/{id}', 'destroyFeature')->name('features.destroy');
    Route::post('/how-it-works/features/bulk-delete', 'bulkDestroyFeatures')->name('features.bulk-delete');

    Route::get('/sections', 'sections')->name('sections');
    Route::post('/sections', 'updateSections')->name('sections.update');

    Route::get('/faq', 'faq')->name('faq');
    Route::post('/faq/header', 'updateFaqHeader')->name('faq.header');
    Route::post('/faq', 'storeFaq')->name('faq.store');
    Route::put('/faq/{id}', 'updateFaq')->name('faq.update');
    Route::post('/faq/{id}/toggle', 'toggleFaq')->name('faq.toggle');
    Route::delete('/faq/{id}', 'destroyFaq')->name('faq.destroy');
    Route::post('/faq/bulk-delete', 'bulkDestroyFaq')->name('faq.bulk-delete');
});
// Settings Route
Route::controller(SettingController::class)->group(function () {
    Route::get('/general/setting', 'create')->name('general.setting');
    Route::post('/system/update', 'update')->name('system.update');
    Route::get('/system/setting', 'systemSetting')->name('system.setting');
    Route::post('/system/setting/update', 'systemSettingUpdate')->name('system.settingupdate');
    Route::get('/setting', 'adminSetting')->name('admin.setting');
    Route::get('/stripe', 'stripe')->name('admin.setting.stripe');
    Route::post('/stripe', 'stripestore')->name('admin.setting.stripestore');
    Route::get('/paypal', 'paypal')->name('admin.setting.paypal');
    Route::post('/paypal', 'paypalstore')->name('admin.setting.paypalstore');
    Route::get('/mail', 'mail')->name('admin.setting.mail');
    Route::post('/mail', 'mailstore')->name('admin.setting.mailstore');
    Route::post('/setting/update', 'adminSettingUpdate')->name('admin.settingupdate');
});

// Profile Settings Controller
Route::controller(ProfileSettingController::class)->group(function () {
    Route::get('/profile', 'index')->name('profile');
    Route::post('/profile/update', 'updateProfile')->name('profile.update');
    Route::post('/profile/update/password', 'updatePassword')->name('profile.update.password');
    Route::post('/profile/update/profile-picture', 'updateProfilePicture')->name('profile.update.profile.picture');
    Route::get('/checkusername', 'checkusername')->name('checkusername');
});

// FAQ Route
Route::controller(FAQController::class)->group(function () {
    Route::get('/faq', 'index')->name('faq.index');
    Route::get('/faq/get', 'get')->name('faq.get');
    Route::post('/faq/priorities', 'priority')->name('faq.priority');
    Route::get('/faq/status', 'status')->name('faq.status');
    Route::post('/faq/store', 'store')->name('faq.store');
    Route::post('/faq/update', 'update')->name('faq.update');
    Route::get('/faq/destroy/{id}', 'destroy')->name('faq.destroy');
});

// User Route
Route::controller(UserController::class)->group(function () {
    Route::get('/users/create', 'create')->name('user.create');
    Route::post('/users/store', 'store')->name('user.store');
    Route::get('/edit/users/{id}', 'edit')->name('user.edit');
    Route::post('/update/user', 'update')->name('user.update');
    Route::get('/users/list', 'index')->name('user.list');
    Route::get('/view/users/{id}', 'show')->name('show.user');
    Route::get('/status/users/{id}', 'status')->name('user.status');
    Route::post('/users/delete', 'destroy')->name('user.user.destroy');
});


//Dynamic Pages Route
Route::controller(DynamicPagesController::class)->group(function () {
    Route::get('/dynamicpages', 'index')->name('dynamicpages.index');
    Route::get('/dynamicpages/create', 'create')->name('dynamicpages.create');
    Route::get('/dynamicpages/edit/{id}', 'edit')->name('dynamicpages.edit');
    Route::post('/dynamicpages/store', 'store')->name('dynamicpages.store');
    Route::post('/dynamicpages/update/{id}', 'update')->name('dynamicpages.update');
    Route::delete('/dynamicpages/destroy/{id}', 'destroy')->name('dynamicpages.destroy');
    Route::post('/dynamicpages/status/{id}', 'changeStatus')->name('dynamicpages.status');
    Route::post('/dynamicpages/bulk-delete', 'bulkDelete')->name('dynamicpages.bulk-delete');
});

Route::prefix('permissions')->controller(PremissionController::class)->group(function () {
    Route::get('/list', 'index')->name('admin.permissions.list');
    Route::get('/create', 'create')->name('admin.permissions.create');
    Route::post('/store', 'store')->name('admin.permissions.store');
    Route::put('/update/{id}', 'update')->name('admin.permissions.update');
    Route::delete('/destroy/{id}', 'destroy')->name('admin.permissions.destroy');
    Route::post('/bulk-delete', 'bulkDestroy')->name('admin.permissions.bulk-delete');
});

Route::prefix('role')->controller(RoleController::class)->group(function () {
    Route::get('/list', 'index')->name('admin.role.list');
    Route::get('/create', 'create')->name('admin.role.create');
    Route::post('/store', 'store')->name('admin.role.store');
    Route::get('/edit/{id}', 'edit')->name('admin.role.edit');
    Route::match(['post', 'put'], '/update/{id}', 'update')->name('admin.role.update');
    Route::delete('/destroy/{id}', 'destroy')->name('admin.role.destroy');
    Route::post('/bulk-delete', 'bulkDestroy')->name('admin.role.bulk-delete');
});
