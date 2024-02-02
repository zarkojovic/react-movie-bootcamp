<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BitrixController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DealController;
use App\Http\Controllers\FieldCategoryController;
use App\Http\Controllers\FieldController;
use App\Http\Controllers\IntakeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserAdminController;
use App\Http\Controllers\UserController;
use App\Models\FieldCategory;
use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
*/
//  404 ROUTE
Route::fallback(function() {
    return Inertia::render('404');
});

//FOR AUTHENTICATED USERS - testinggggzzz
Route::middleware('auth')->group(function() {
    //FOR VERIFIED USERS
    Route::middleware('verified')->group(function() {
        //DYNAMIC ROUTES
        $routeNames = Page::all();
        foreach ($routeNames as $route) {
            // CHECK IF ROLE IS SET FOR THE ROUTE
            if (!empty($route->role->role_name)) {
                switch ($route->role->role_name) {
                    // CHECK IF THE ROLE IS ADMIN
                    case 'admin':
                        Route::middleware(["admin"])->group(function() use (
                            $route
                        ) {
                            //ADMIN ROUTES
                            Route::get($route->route,
                                function() use ($route) {
                                    return Inertia::render('Dashboard');
                                });
                        });
                        break;
                    // CHECK IF THE ROLE IS STUDENT
                    case 'student':
                        Route::middleware(['package', 'student'])
                            ->group(function() use (
                                $route
                            ) {
                                Route::get($route->route,
                                    function() use ($route) {
                                        $categoriesWithFields = FieldCategory::getAllCategoriesWithFields($route->route);

                                        return Inertia::render('Dashboard', [
                                            'categoriesWithFields' => $categoriesWithFields,
                                            'title' => $route->title,
                                        ]);
                                    });
                            });
                        break;
                    // CHECK IF THE ROLE IS AGENT
                    case 'agent':
                        Route::middleware(["agent"])->group(function() use (
                            $route
                        ) {
                            Route::get($route->route, function() use ($route) {
                                $categoriesWithFields = FieldCategory::getAllCategoriesWithFields($route->route);

                                return Inertia::render('Dashboard', [
                                    'categoriesWithFields' => $categoriesWithFields,
                                    'title' => $route->title,
                                ]);
                            });
                        });
                        break;
                    default :
                        // Dynamic routes
                        Route::get($route->route, function() use ($route) {
                            $categoriesWithFields = FieldCategory::getAllCategoriesWithFields($route->route);
                            return Inertia::render('Dashboard', [
                                'categoriesWithFields' => $categoriesWithFields,
                                'title' => $route->title,
                            ]);
                        });
                        break;
                }
            }
        }

        Route::get('/settings', [UserController::class, 'showSettings'])
            ->name("settings");
        Route::match('post', '/settings/edit',
            [UserController::class, 'updateSettings'])
            ->name("user.settings.update");

        Route::get('/change-password',
            [UserController::class, 'showChangePassword'])
            ->name("changePassword");
        Route::match('post', '/password/edit',
            [UserController::class, 'changePassword'])
            ->name("user.change.password");

        // Middleware for package
        Route::get('/', [UserController::class, 'show'])->name("home");
        Route::middleware(['package', 'student'])->group(function() {
            Route::get('/profile', [UserController::class, 'show'])
                ->name('profile');

            Route::get('/applications',
                [DealController::class, 'showUserDeals'])
                ->name('applications');
        });

        Route::post('/user/sync-deal-fields',
            [UserController::class, 'syncFields'])->name('syncFields');

        //NOTIFICATIONS
        Route::get('/notifications',
            [
                NotificationController::class,
                'showNotifications',
            ])
            ->name('notifications');
        Route::post('/notifications/markAsRead',
            [
                NotificationController::class,
                'markAsRead',
            ])
            ->name('markAsRead');

        // DEAL/APPLICATION ROUTES
        Route::get('/applications/view/{id}',
            [DealController::class, 'showUserDeal'])
            ->name('application.view');
        Route::post('/applications/addNew',
            [DealController::class, 'apply'])
            ->name('newApplication');
        Route::post('/applications/removeDeal',
            [DealController::class, 'deleteDeal'])
            ->name('removeApplication');

        Route::post('/userFieldsUpdate',
            [UserController::class, 'updateUserInfo']);

        //EDIT IMAGE
        Route::match('post', '/image/edit',
            [UserController::class, 'updateImage'])
            ->name("user.image.update");

        //ADMIN
        Route::middleware('admin')->prefix('admin')->group(function() {
            //DASHBOARD
            Route::get('/dashboard', [AdminController::class, 'showLogsPage'])
                ->name('adminDashboard');
            //FIELDS
            Route::get('/fields', [AdminController::class, "home"])
                ->name("admin_home");
            Route::get("/fields-fetch",
                [AdminController::class, "fetchFields"]);
            Route::post("/fields-add",
                [AdminController::class, "setFieldCategory"]);
            //            Route::post("/fields-modify",
            //                [FieldController::class, "setFieldCategory"]);
            Route::post('/update-fields',
                [FieldController::class, 'updateFields'])
                ->name('updateFields');
            Route::post('/fields-modify',
                [FieldController::class, 'setFieldCategory'])
                ->name('setFieldCategory');
            Route::post('/updateCustomTitle',
                [FieldController::class, 'updateCustomTitle'])
                ->name('updateCustomTitle');

            //PAGES ROUTES
            Route::get('/pages',
                [PageController::class, 'showPageListView'])->name('showPage');
            Route::get('/pages/new', [PageController::class, 'createNewPage'])
                ->name('createNewPage');
            Route::post('/pages/insertNew',
                [PageController::class, 'createPage'])
                ->name('addNewPage');
            Route::post('/pages/deletePage',
                [PageController::class, 'deletePage']);
            Route::get('/pages/edit/{id}', [PageController::class, 'editPage'])
                ->name('editPage');
            Route::post('/pages/update', [PageController::class, 'updatePage'])
                ->name('updatePage');
            Route::get('/pages/reorder',
                [PageController::class, 'reorderPages'])
                ->name('reorderPages');
            Route::post('/pages/change-order',
                [PageController::class, 'changeOrder']);

            //CATEGORIES ROUTES
            Route::get('/categories',
                [FieldCategoryController::class, 'showCategory'])
                ->name('showCategory');
            Route::get('/categories/new',
                [FieldCategoryController::class, 'createNewCategory'])
                ->name('createNewCategory');
            Route::post('/categories/insertNew',
                [FieldCategoryController::class, 'insertCategories'])
                ->name('insertCategories');
            Route::post('/categories/deleteCategory', [
                FieldCategoryController::class,
                'deleteCategory',
            ]);

            //APPLICATION ROUTES
            Route::get('/applications',
                [DealController::class, 'showApplication'])
                ->name('showApplication');
            Route::get('/applications/edit/{id}',
                [DealController::class, 'editApplication'])
                ->name('editApplication');
            Route::post('/applications/change-deal-stage', [
                DealController::class,
                'changeDealStage',
            ])->name('changeDealStage');

            //USER ROUTES
            Route::get('/users',
                [UserAdminController::class, 'showUser'])
                ->name('showUser');
            Route::get('/users/edit/{id}',
                [UserAdminController::class, 'editUser'])
                ->name('editUser');
            Route::post('/users/change-user-package', [
                UserAdminController::class,
                'changeUserPackage',
            ])->name('changeUserPackage');
            Route::post('/users/change-user-role', [
                UserAdminController::class,
                'changeUserRole',
            ])->name('changeUserRole');
            Route::post('/users/verify-user', [
                UserAdminController::class,
                'verifyUser',
            ])->name('verifyUser');
            Route::post('/users/detach-user', [
                UserAdminController::class,
                'detachUser',
            ])->name('detachUser');

            //PACKAGE ROUTES
            Route::get('/packages',
                [PackageController::class, 'showPage'])
                ->name('showPackage');
            Route::post('/set-package-pages',
                [PackageController::class, 'setPackagePages'])
                ->name('setPackagePages');

            //INTAKES ROUTES
            Route::get('/intakes',
                [IntakeController::class, 'showIntake'])
                ->name('showIntake');
            Route::post('/intakes/change-active-intake',
                [IntakeController::class, 'changeActiveIntake'])
                ->name('changeActiveIntake');

            //COMPANY ROUTES
            Route::get('/companies',
                [CompanyController::class, 'showCompanies'])
                ->name('showCompanies');
            Route::get('/companies/new',
                [CompanyController::class, 'createNewCompany'])
                ->name('createNewCompany');
            Route::post('/companies/insertNew',
                [CompanyController::class, 'insertCompany'])
                ->name('insertCompany');
            Route::get('/companies/edit/{id}',
                [CompanyController::class, 'editCompany'])
                ->name('editCompany');
            Route::post('/companies/deleteCompany', [
                CompanyController::class,
                'deleteCompany',
            ]);
            Route::post('/companies/updateCompany', [
                CompanyController::class,
                'updateCompany',
            ]);
        });

        //AGENTS
        Route::middleware('company')->prefix('company')->group(function() {
            //DASHBOARD
            Route::get('/profile', [
                CompanyController::class,
                'CompanyDashboard',
            ])->name('companyDashboard');
            Route::get('/students', [
                CompanyController::class,
                'CompanyStudents',
            ])->name('CompanyStudents');
            Route::get('/student/{id}', [
                CompanyController::class,
                'companyStudentProfile',
            ])->name('companyStudentProfile');
            Route::post('/addNewStudentToCompany', [
                CompanyController::class,
                'addNewStudentToCompany',
            ])->name('addNewStudentToCompany');
            Route::post('/syncFields', [
                CompanyController::class,
                'syncFields',
            ])->name('addNewStudentToCompany');
            Route::get('/student/{id}/applications', [
                DealController::class,
                'showUserDeals',
            ])->name('companyStudentApplications');
            Route::get('/student/{id}/settings',
                [UserController::class, 'showSettings'])
                ->name('companyStudentSettings');
        });
    });

    //LARAVEL STARTER KIT DEFAULT ROUTES
    Route::get('/profile-edit', [ProfileController::class, 'edit'])
        ->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    Route::get('/test', function() {
        $user = User::find(3);
        if (!isset($user->agent)) {
            dd('null');
        }
        else {
            dd('not null');
        }
        //        dd($user->agent->contact_id);
    });
});

Route::post('/bitrix-outbound', [BitrixController::class, 'receiveOutbound']);

require __DIR__.'/auth.php';
