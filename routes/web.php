<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\AgencyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\AdminContentController;
use App\Http\Controllers\MessageController;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/logements', [ListingController::class, 'index'])->name('listings.index');
Route::get('/logements/{listing}', [ListingController::class, 'show'])->name('listings.show');
Route::get('/agences', [AgencyController::class, 'index'])->name('agencies.index');
Route::get('/agences/{agency}', [AgencyController::class, 'show'])->name('agencies.show');
Route::get('/services', [PageController::class, 'services'])->name('services');
Route::get('/a-propos', [PageController::class, 'about'])->name('about');
Route::get('/pages/{slug}', [PageController::class, 'show'])->name('pages.show');
Route::view('/contact', 'contact')->name('contact');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/connexion', [AuthController::class, 'login'])->name('login.store');
    Route::get('/inscription', [AuthController::class, 'create'])->name('register');
    Route::post('/inscription', [AuthController::class, 'register'])->name('register.store');
    Route::get('/mot-de-passe-oublie', [AuthController::class, 'forgotForm'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reinitialiser-mot-de-passe/{token}', [AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::post('/deconnexion', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware('auth')->group(function () {
    Route::get('/mon-espace', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{user}', [MessageController::class, 'thread'])->name('messages.thread');
    Route::post('/messages/{recipient}', [MessageController::class, 'store'])->name('messages.store');
    Route::patch('/mon-profil', [DashboardController::class, 'profile'])->name('profile.update');
    Route::patch('/mon-espace/agence', [AgencyController::class, 'update'])->middleware('role:agency')->name('agency.update');
    Route::post('/favoris/{listing}', [DashboardController::class, 'favorite'])->name('favorites.toggle');
    Route::post('/demandes/{booking}/avis', [ReviewController::class, 'store'])->middleware('role:tenant')->name('reviews.store');
    Route::get('/mes-annonces/creer', [ListingController::class, 'create'])->name('listings.create');
    Route::post('/mes-annonces', [ListingController::class, 'store'])->name('listings.store');
    Route::get('/mes-annonces/{listing}/modifier', [ListingController::class, 'edit'])->name('listings.edit');
    Route::patch('/mes-annonces/{listing}', [ListingController::class, 'update'])->name('listings.update');
    Route::delete('/mes-annonces/{listing}', [ListingController::class, 'destroy'])->name('listings.delete');
    Route::post('/logements/{listing}/reserver', [BookingController::class, 'store'])->middleware('role:tenant')->name('bookings.store');
    Route::patch('/demandes/{booking}', [BookingController::class, 'updateStatus'])->name('bookings.status');
    Route::middleware('role:admin')->prefix('administration')->name('admin.')->group(function () {
        Route::patch('/annonces/{listing}', [AdminController::class, 'listing'])->name('listings.update');
        Route::patch('/agences/{agency}', [AdminController::class, 'agency'])->name('agencies.update');
        Route::patch('/avis/{review}', [AdminController::class, 'review'])->name('reviews.update');
        Route::patch('/utilisateurs/{user}', [AdminController::class, 'user'])->name('users.update');
        Route::delete('/utilisateurs/{user}', [AdminController::class, 'deleteUser'])->name('users.delete');
        Route::post('/partenaires', [AdminContentController::class, 'partner'])->name('partners.store');
        Route::patch('/partenaires/{partner}', [AdminContentController::class, 'partner'])->name('partners.update');
        Route::delete('/partenaires/{partner}', [AdminContentController::class, 'deletePartner'])->name('partners.delete');
        Route::post('/pages', [AdminContentController::class, 'page'])->name('pages.store');
        Route::patch('/pages/{page}', [AdminContentController::class, 'page'])->name('pages.update');
        Route::delete('/pages/{page}', [AdminContentController::class, 'deletePage'])->name('pages.delete');
        Route::post('/services', [AdminContentController::class, 'service'])->name('services.store');
        Route::patch('/services/{service}', [AdminContentController::class, 'service'])->name('services.update');
        Route::delete('/services/{service}', [AdminContentController::class, 'deleteService'])->name('services.delete');
    });
});

// Compatibility URLs for the first static preview; the platform now lives at the root.
Route::get('/mon-premier-site/index.html', fn () => redirect()->route('home'));
Route::get('/mon-premier-site/{file}', function (string $file) {
    return match ($file) {
        'services.html' => redirect()->route('services'),
        'contact.html' => redirect()->route('contact'),
        default => abort(404),
    };
});
Route::post('/contact', [ContactMessageController::class, 'store'])->name('contact.store');
