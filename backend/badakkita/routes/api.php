<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AdoptionController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ContentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/species', [ContentController::class, 'species']);
    Route::get('/articles', [ContentController::class, 'articles']);
    Route::get('/articles/{slug}', [ContentController::class, 'article']);
    Route::get('/programs', [ContentController::class, 'programs']);
    Route::get('/rhinos', [ContentController::class, 'rhinos']);
    Route::get('/adoption-packages', [ContentController::class, 'packages']);
    Route::get('/transparency', [ContentController::class, 'transparency']);
    Route::get('/certificates/{number}', [AdoptionController::class, 'verify']);
    Route::get('/auth/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware(['signed', 'throttle:10,1'])->name('verification.verify');
    Route::post('/payments/webhook', [AdoptionController::class, 'webhook'])->middleware('throttle:60,1');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/auth/email/verification-notification', [AuthController::class, 'sendVerification'])->middleware('throttle:6,1');
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'profile']);
        Route::patch('/auth/me', [AuthController::class, 'updateProfile']);
        Route::post('/adoptions', [AdoptionController::class, 'checkout'])->middleware('verified');
        Route::get('/adoptions/mine', [AdoptionController::class, 'mine']);
        Route::post('/payments/sandbox/{code}', [AdoptionController::class, 'sandboxPay']);

        Route::prefix('admin')->group(function (): void {
            Route::middleware('can:manage-content')->group(function (): void {
                Route::get('/dashboard', [AdminController::class, 'dashboard']);
                Route::post('/{resource}', [AdminController::class, 'upsert'])->whereIn('resource', ['species', 'articles', 'rhinos', 'packages', 'programs', 'stages', 'field-notes']);
                Route::put('/{resource}/{id}', [AdminController::class, 'upsert'])->whereIn('resource', ['species', 'articles', 'rhinos', 'packages', 'programs', 'stages', 'field-notes'])->whereNumber('id');
                Route::get('/{resource}', [AdminController::class, 'index'])->whereIn('resource', ['species', 'articles', 'rhinos', 'packages', 'programs', 'stages', 'field-notes']);
                Route::get('/{resource}/{id}', [AdminController::class, 'show'])->whereIn('resource', ['species', 'articles', 'rhinos', 'packages', 'programs', 'stages', 'field-notes'])->whereNumber('id');
                Route::delete('/{resource}/{id}', [AdminController::class, 'destroy'])->whereIn('resource', ['species', 'articles', 'rhinos', 'packages', 'programs', 'stages', 'field-notes'])->whereNumber('id');
            });
            Route::middleware('can:manage-finance')->group(function (): void {
                Route::get('/transactions', [AdminController::class, 'transactions']);
                Route::patch('/transactions/{transaction}', [AdminController::class, 'verifyTransaction']);
            });
            Route::middleware('can:manage-users')->group(function (): void {
                Route::get('/users', [AdminController::class, 'users']);
                Route::patch('/users/{user}/role', [AdminController::class, 'updateRole']);
            });
        });
    });
});
