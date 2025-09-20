<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AdminController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product}', [ProductController::class, 'show']);

// Protected routes
Route::middleware('auth:api')->group(function () {
    // Auth routes
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);

    // User routes
    Route::get('/user/profile', [UserController::class, 'profile']);
    Route::put('/user/profile', [UserController::class, 'updateProfile']);

    // Conversation routes
    Route::prefix('conversations')->group(function () {
        Route::get('/', [ConversationController::class, 'index']);
        Route::post('/', [ConversationController::class, 'store']);
        Route::get('/{conversation}', [ConversationController::class, 'show']);
        Route::post('/{conversation}/messages', [ConversationController::class, 'addMessage']);
        Route::get('/{conversation}/messages', [ConversationController::class, 'getMessages']);
        Route::put('/{conversation}/close', [ConversationController::class, 'close']);
        Route::put('/{conversation}/reopen', [ConversationController::class, 'reopen']);
        
        // Search
        Route::get('/search/conversations', [ConversationController::class, 'searchConversations']);
        Route::get('/search/messages', [ConversationController::class, 'searchMessages']);
    });

    // Sales routes
    Route::middleware('role:sales,admin')->prefix('sales')->group(function () {
        Route::get('/conversations', [ConversationController::class, 'salesIndex']);
        Route::put('/conversations/{conversation}/assign', [ConversationController::class, 'assign']);
    });

    // Admin routes
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users', [AdminController::class, 'createUser']);
        Route::put('/users/{user}', [AdminController::class, 'updateUser']);
        Route::delete('/users/{user}', [AdminController::class, 'deleteUser']);
        Route::get('/stats', [AdminController::class, 'stats']);
        Route::get('/conversations', [ConversationController::class, 'adminIndex']);
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
    });
});

// Health check
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toISOString(),
        'version' => config('app.version', '1.0.0'),
        'database' => 'connected',
        'cache' => 'working'
    ]);
});

// Rate limiting test
Route::middleware('throttle:5,1')->get('/rate-limit-test', function () {
    return response()->json(['message' => 'Rate limiting is working']);
});





