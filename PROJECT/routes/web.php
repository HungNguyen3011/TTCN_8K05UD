<?php

use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminRoleController;
use App\Http\Controllers\AdminTaskController;
use App\Http\Controllers\AppealController;
use App\Http\Controllers\AppealModerationController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ModerationTaskReturnController;
use App\Http\Controllers\MyRecipeController;
use App\Http\Controllers\MyReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecipeImageController;
use App\Http\Controllers\RecipeInteractionController;
use App\Http\Controllers\RecipeModerationController;
use App\Http\Controllers\RecipeReportController;
use App\Http\Controllers\RecipeSubmissionController;
use App\Http\Controllers\RecipeVersionController;
use App\Http\Controllers\RecipeWithdrawalController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ReportModerationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/cong-thuc/tao-moi', [RecipeSubmissionController::class, 'create'])->middleware(['auth', 'account.read-only'])->name('recipes.create');
Route::get('/anh/cong-thuc/{recipe}/{stepId?}', [RecipeImageController::class, 'published'])
    ->whereNumber(['recipe', 'stepId'])->name('recipes.image');
Route::get('/cong-thuc/{recipe}', [RecipeVersionController::class, 'show'])->whereNumber('recipe')->name('recipes.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/dang-nhap', [LoginController::class, 'create'])->name('login');
    Route::post('/dang-nhap', [LoginController::class, 'store'])->name('login.store');
    Route::get('/dang-ky', [RegisterController::class, 'create'])->name('register');
    Route::post('/dang-ky', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/quen-mat-khau', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/quen-mat-khau', [PasswordResetController::class, 'sendLink'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/dat-lai-mat-khau/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset.form');
    Route::post('/dat-lai-mat-khau', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.reset');
});

Route::get('/xac-thuc-email', [EmailVerificationController::class, 'show'])->middleware('account.read-only')->name('verification.notice');
Route::post('/xac-thuc-email', [EmailVerificationController::class, 'verify'])->middleware(['throttle:5,1', 'account.read-only'])->name('verification.verify');
Route::post('/xac-thuc-email/gui-lai', [EmailVerificationController::class, 'resend'])->middleware(['throttle:3,1', 'account.read-only'])->name('verification.resend');

Route::middleware(['auth', 'account.read-only'])->group(function (): void {
    Route::get('/thong-bao', fn () => redirect()->route('home'))->name('notifications.index');
    Route::post('/thong-bao/doc-tat-ca', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/tai-khoan/ho-so', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/tai-khoan/ho-so', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/yeu-thich', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::get('/tai-khoan/anh/cong-thuc/{recipe}/{stepId?}', [RecipeImageController::class, 'owned'])
        ->whereNumber(['recipe', 'stepId'])->name('recipes.owned-image');
    Route::get('/tai-khoan/cong-thuc', [MyRecipeController::class, 'index'])->name('recipes.mine');
    Route::get('/tai-khoan/bao-cao', [MyReportController::class, 'index'])->name('reports.mine');
    Route::get('/khieu-nai/tao/{decisionId}', [AppealController::class, 'create'])->name('appeals.create');
    Route::post('/khieu-nai/{decisionId}', [AppealController::class, 'store'])->name('appeals.store');
    Route::get('/khieu-nai/{appealId}/phan-hoi', [AppealController::class, 'responseForm'])->name('appeals.response');
    Route::post('/khieu-nai/{appealId}/phan-hoi', [AppealController::class, 'respond'])->name('appeals.respond');
    Route::post('/cong-thuc', [RecipeSubmissionController::class, 'store'])->name('recipes.store');
    Route::get('/cong-thuc/{recipe}/chinh-sua', [RecipeVersionController::class, 'edit'])->whereNumber('recipe')->name('recipes.edit');
    Route::put('/cong-thuc/{recipe}', [RecipeVersionController::class, 'update'])->whereNumber('recipe')->name('recipes.update');
    Route::delete('/cong-thuc/{recipe}', [RecipeWithdrawalController::class, 'destroy'])->whereNumber('recipe')->name('recipes.withdraw');
    Route::post('/cong-thuc/{recipe}/yeu-thich', [RecipeInteractionController::class, 'favorite'])->name('recipes.favorite');
    Route::post('/cong-thuc/{recipe}/binh-luan', [RecipeInteractionController::class, 'comment'])->name('recipes.comment');
    Route::post('/cong-thuc/{recipe}/danh-gia', [RecipeInteractionController::class, 'rate'])->name('recipes.rate');
    Route::post('/cong-thuc/{recipe}/bao-cao', [RecipeReportController::class, 'store'])->middleware('throttle:5,1')->name('recipes.report');
    Route::post('/binh-luan/{commentId}/bao-cao', [RecipeReportController::class, 'storeComment'])->whereNumber('commentId')->middleware('throttle:5,1')->name('comments.report');
    Route::get('/kiem-duyet/cong-thuc', [RecipeModerationController::class, 'index'])->name('moderation.recipes');
    Route::get('/kiem-duyet/cong-thuc/{taskId}/anh/{stepId?}', [RecipeModerationController::class, 'image'])
        ->whereNumber(['taskId', 'stepId'])->name('moderation.recipes.image');
    Route::post('/kiem-duyet/cong-thuc/{taskId}/nhan', [RecipeModerationController::class, 'claim'])->name('moderation.recipes.claim');
    Route::post('/kiem-duyet/cong-thuc/{taskId}/quyet-dinh', [RecipeModerationController::class, 'decide'])->name('moderation.recipes.decide');
    Route::get('/kiem-duyet/bao-cao', [ReportModerationController::class, 'index'])->name('moderation.reports');
    Route::post('/kiem-duyet/bao-cao/{taskId}/nhan', [ReportModerationController::class, 'claim'])->name('moderation.reports.claim');
    Route::post('/kiem-duyet/bao-cao/{taskId}/quyet-dinh', [ReportModerationController::class, 'decide'])->name('moderation.reports.decide');
    Route::post('/kiem-duyet/cong-viec/{taskId}/xin-tra', [ModerationTaskReturnController::class, 'requestReturn'])->name('moderation.task-returns.request');
    Route::get('/admin/cong-viec', [AdminTaskController::class, 'index'])->name('admin.tasks.index');
    Route::post('/admin/cong-viec/{taskId}/dieu-phoi', [AdminTaskController::class, 'assign'])->whereNumber('taskId')->name('admin.tasks.assign');
    Route::get('/admin/yeu-cau-tra-viec', [ModerationTaskReturnController::class, 'index'])->name('admin.task-returns');
    Route::post('/admin/yeu-cau-tra-viec/{requestId}', [ModerationTaskReturnController::class, 'decide'])->name('admin.task-returns.decide');
    Route::get('/kiem-duyet/khieu-nai', [AppealModerationController::class, 'index'])->name('moderation.appeals');
    Route::post('/kiem-duyet/khieu-nai/{taskId}/nhan', [AppealModerationController::class, 'claim'])->name('moderation.appeals.claim');
    Route::post('/kiem-duyet/khieu-nai/{taskId}/quyet-dinh', [AppealModerationController::class, 'decide'])->name('moderation.appeals.decide');
    Route::get('/admin/danh-muc', [AdminCategoryController::class, 'index'])->name('admin.categories.index');
    Route::post('/admin/danh-muc', [AdminCategoryController::class, 'store'])->name('admin.categories.store');
    Route::put('/admin/danh-muc/{categoryId}', [AdminCategoryController::class, 'update'])->name('admin.categories.update');
    Route::delete('/admin/danh-muc/{categoryId}', [AdminCategoryController::class, 'destroy'])->name('admin.categories.destroy');
    Route::get('/admin/vai-tro', [AdminRoleController::class, 'index'])->name('admin.roles.index');
    Route::post('/admin/vai-tro/moderator', [AdminRoleController::class, 'assignModerator'])->name('admin.roles.assign-moderator');
    Route::post('/admin/vai-tro/admin', [AdminRoleController::class, 'assignAdmin'])->name('admin.roles.assign-admin');
    Route::delete('/admin/vai-tro/{userId}/moderator', [AdminRoleController::class, 'revokeModerator'])->name('admin.roles.revoke-moderator');
    Route::post('/admin/vai-tro/{userId}/lock', [AdminRoleController::class, 'lockAccount'])->whereNumber('userId')->name('admin.roles.lock-account');
    Route::post('/admin/vai-tro/{userId}/unlock', [AdminRoleController::class, 'unlockAccount'])->whereNumber('userId')->name('admin.roles.unlock-account');
    Route::delete('/admin/vai-tro/{userId}/admin', [AdminRoleController::class, 'revokeAdmin'])->name('admin.roles.revoke-admin');
    Route::post('/dang-xuat', [LoginController::class, 'destroy'])->name('logout');
});
