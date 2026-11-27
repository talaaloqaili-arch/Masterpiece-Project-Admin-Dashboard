<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\CreditRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExchangeController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RoadmapController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserSkillController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
*/
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/how-it-works', [PageController::class, 'how'])->name('how');
Route::get('/assistant', [PageController::class, 'assistant'])->name('assistant');
Route::get('/explore', [ExploreController::class, 'skills'])->name('explore.skills');
Route::get('/listings', [ExploreController::class, 'listings'])->name('listings.browse');
Route::get('/listings/{listing}', [ExploreController::class, 'show'])->whereNumber('listing')->name('listings.show');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('throttle:10,1')->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:10,1')->name('auth.google.callback');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Shared signed-in routes (students and admins)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/settings', [AccountController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/email', [AccountController::class, 'updateEmail'])->name('settings.email');
    Route::put('/settings/password', [AccountController::class, 'updatePassword'])->name('settings.password');
    Route::delete('/settings', [AccountController::class, 'destroy'])->name('settings.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::get('/exchanges/{exchange}', [ExchangeController::class, 'show'])->whereNumber('exchange')->name('exchanges.show');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:10,1')->name('reports.store');
});

/*
|--------------------------------------------------------------------------
| Student dashboard
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:student'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/my-skills', [UserSkillController::class, 'index'])->name('my-skills.index');
    Route::get('/my-skills/learning', [UserSkillController::class, 'learning'])->name('my-skills.learning');
    Route::post('/my-skills', [UserSkillController::class, 'store'])->name('my-skills.store');
    Route::put('/my-skills/{userSkill}', [UserSkillController::class, 'update'])->name('my-skills.update');
    Route::delete('/my-skills/{userSkill}', [UserSkillController::class, 'destroy'])->name('my-skills.destroy');

    Route::get('/availability', [AvailabilityController::class, 'index'])->name('availability.index');

    Route::get('/my-listings', [ListingController::class, 'index'])->name('listings.mine');
    Route::get('/my-listings/create', [ListingController::class, 'create'])->name('listings.create');
    Route::post('/my-listings', [ListingController::class, 'store'])->name('listings.store');
    Route::get('/my-listings/{listing}/edit', [ListingController::class, 'edit'])->name('listings.edit');
    Route::put('/my-listings/{listing}', [ListingController::class, 'update'])->name('listings.update');
    Route::patch('/my-listings/{listing}/toggle', [ListingController::class, 'toggle'])->name('listings.toggle');
    Route::delete('/my-listings/{listing}', [ListingController::class, 'destroy'])->name('listings.destroy');

    Route::get('/students', [StudentController::class, 'index'])->name('students.index');
    Route::get('/students/{user}', [StudentController::class, 'show'])->name('students.show');

    Route::post('/listings/{listing}/exchanges', [ExchangeController::class, 'store'])->middleware('throttle:20,1')->name('exchanges.store');
    Route::get('/exchanges/requests', [ExchangeController::class, 'requests'])->name('exchanges.requests');
    Route::get('/exchanges/active', [ExchangeController::class, 'active'])->name('exchanges.active');
    Route::patch('/exchanges/{exchange}/accept', [ExchangeController::class, 'accept'])->name('exchanges.accept');
    Route::patch('/exchanges/{exchange}/reject', [ExchangeController::class, 'reject'])->name('exchanges.reject');
    Route::patch('/exchanges/{exchange}/complete', [ExchangeController::class, 'complete'])->name('exchanges.complete');
    Route::patch('/exchanges/{exchange}/cancel', [ExchangeController::class, 'cancel'])->name('exchanges.cancel');

    Route::get('/sessions', [SessionController::class, 'index'])->name('sessions.index');
    Route::post('/sessions/{session}/credits', [CreditRequestController::class, 'store'])->name('sessions.credits.store');
    Route::post('/exchanges/{exchange}/sessions', [SessionController::class, 'store'])->name('sessions.store');
    Route::put('/sessions/{session}', [SessionController::class, 'update'])->name('sessions.update');
    Route::patch('/sessions/{session}/cancel', [SessionController::class, 'cancel'])->name('sessions.cancel');
    Route::patch('/sessions/{session}/complete', [SessionController::class, 'complete'])->name('sessions.complete');

    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/exchanges/{exchange}/messages', [MessageController::class, 'store'])->middleware('throttle:30,1')->name('messages.store');

    Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::post('/exchanges/{exchange}/reviews', [ReviewController::class, 'store'])->name('reviews.store');

    Route::get('/roadmaps', [RoadmapController::class, 'index'])->name('roadmaps.index');
    Route::post('/roadmaps', [RoadmapController::class, 'store'])->middleware('throttle:10,1')->name('roadmaps.store');
    Route::get('/roadmaps/{roadmap}', [RoadmapController::class, 'show'])->name('roadmaps.show');
    Route::delete('/roadmaps/{roadmap}', [RoadmapController::class, 'destroy'])->name('roadmaps.destroy');
});

/*
|--------------------------------------------------------------------------
| Admin dashboard
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');

    Route::resource('categories', Admin\CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('skills', Admin\SkillController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/listings', [Admin\ListingController::class, 'index'])->name('listings.index');
    Route::patch('/listings/{listing}/toggle', [Admin\ListingController::class, 'toggle'])->name('listings.toggle');
    Route::delete('/listings/{listing}', [Admin\ListingController::class, 'destroy'])->name('listings.destroy');

    Route::get('/exchanges', [Admin\ExchangeController::class, 'index'])->name('exchanges.index');
    Route::get('/exchanges/{exchange}', [Admin\ExchangeController::class, 'show'])->name('exchanges.show');
    Route::put('/exchanges/{exchange}', [Admin\ExchangeController::class, 'update'])->name('exchanges.update');

    Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::put('/reports/{report}', [Admin\ReportController::class, 'update'])->name('reports.update');

    Route::get('/credits', [Admin\CreditRequestController::class, 'index'])->name('credits.index');
    Route::patch('/credits/{creditRequest}', [Admin\CreditRequestController::class, 'update'])->name('credits.update');

    Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
});
