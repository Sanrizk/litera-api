<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookController;
use App\Http\Controllers\Api\V1\ContributorController;
use App\Http\Controllers\Api\V1\ReadingTrackerController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\VotingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Litera E-Book Reader Backend
|--------------------------------------------------------------------------
| Prefix: /api/v1
*/

Route::prefix('v1')->group(function () {

    // 1. Auth Module (Public)
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);

        // Auth Module (Protected)
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
        });
    });

    Route::middleware('auth:sanctum')->put('/profile', [AuthController::class, 'updateProfile']);

    // 2. Books & Catalog Module (Public catalog, Secure download protected)
    Route::prefix('books')->group(function () {
        Route::get('/', [BookController::class, 'index']);
        Route::get('/categories', [BookController::class, 'getCategories']);
        Route::get('/{id}', [BookController::class, 'show'])->whereNumber('id');

        // Secure file download/stream & EPUB chapters endpoints
        Route::middleware(['auth:sanctum', 'book.secure'])->group(function () {
            Route::get('/{id}/download', [BookController::class, 'download'])->whereNumber('id');
            Route::get('/{id}/chapters', [BookController::class, 'chapters'])->whereNumber('id');
        });

        // Reviews listing (Public or authenticated)
        Route::get('/{id}/reviews', [ReviewController::class, 'index'])->whereNumber('id');

        // Reviews store/update (Protected - User)
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/{id}/reviews', [ReviewController::class, 'store'])->whereNumber('id');
        });
    });

    // 3. Reading Tracker Module (Protected - User)
    Route::middleware('auth:sanctum')->prefix('progress')->group(function () {
        Route::get('/', [ReadingTrackerController::class, 'index']);
        Route::post('/', [ReadingTrackerController::class, 'sync']);
    });

    // 3b. Voting Module (Protected - User)
    Route::middleware('auth:sanctum')->prefix('voting-sessions')->group(function () {
        Route::get('/', [VotingController::class, 'index']);
        Route::post('/{id}/vote', [VotingController::class, 'vote'])->whereNumber('id');
    });

    // 4. Contributor Module (Protected - Contributor & Admin)
    Route::middleware(['auth:sanctum', 'role:contributor,admin'])->prefix('contributor')->group(function () {
        Route::get('/books', [ContributorController::class, 'index']);
        Route::post('/books', [ContributorController::class, 'store']);
        Route::put('/books/{id}', [ContributorController::class, 'updateBook'])->whereNumber('id');
        Route::delete('/books/{id}', [ContributorController::class, 'destroyBook'])->whereNumber('id');
    });

    // 5. Admin Module (Protected - Admin Role)
    Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
        Route::get('/books/pending', [AdminController::class, 'pendingBooks']);
        Route::put('/books/{id}/moderate', [AdminController::class, 'moderateBook'])->whereNumber('id');

        Route::get('/eligible-candidates', [AdminController::class, 'getEligibleCandidates']);
        Route::post('/voting-sessions', [AdminController::class, 'createVotingSession']);
        Route::get('/voting-sessions', [AdminController::class, 'votingSessions']);

        Route::delete('/reviews/{id}', [AdminController::class, 'deleteReview'])->whereNumber('id');
        Route::get('/users', [AdminController::class, 'getMembers']);
        Route::put('/users/{id}/ban', [AdminController::class, 'banUser'])->whereNumber('id');
    });

});
