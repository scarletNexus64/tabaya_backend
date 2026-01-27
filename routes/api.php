<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\ProfessionalMessageController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\ContributionController;
use App\Http\Controllers\Api\PlatformSettingController;
use App\Http\Controllers\Api\PayPalController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Serve storage files (public access for images)
Route::get('/storage/{path}', [MediaController::class, 'serveFile'])->where('path', '.*');

// Public auth routes (no authentication required)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public routes
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{slug}', [CategoryController::class, 'show']);
Route::get('/campaigns', [CampaignController::class, 'index']);
Route::get('/campaigns/{slug}', [CampaignController::class, 'show']);
Route::get('/campaigns-map', [CampaignController::class, 'mapCampaigns']);

// Platform settings (public)
Route::get('/platform-settings/wallet', [PlatformSettingController::class, 'getWalletSettings']);

// PayPal payment callbacks (no authentication required for callbacks from PayPal)
Route::get('/payments/paypal/success', [PayPalController::class, 'success']);
Route::get('/payments/paypal/cancel', [PayPalController::class, 'cancel']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // User profile and role management
    Route::get('/profile', [UserController::class, 'profile']);
    Route::put('/profile', [UserController::class, 'updateProfile']);
    Route::post('/become-project-owner', [UserController::class, 'becomeProjectOwner']);

    // Media uploads
    Route::post('/upload-image', [MediaController::class, 'uploadImage']);
    Route::delete('/delete-image', [MediaController::class, 'deleteImage']);

    // Campaigns management
    Route::get('/my-campaigns', [CampaignController::class, 'myCampaigns']);
    Route::post('/campaigns', [CampaignController::class, 'store']);
    Route::put('/campaigns/{id}', [CampaignController::class, 'update']);
    Route::delete('/campaigns/{id}', [CampaignController::class, 'destroy']);

    // Professional Messages
    Route::get('/professional-messages/templates', [ProfessionalMessageController::class, 'templates']);
    Route::get('/professional-messages/stats', [ProfessionalMessageController::class, 'stats']);
    Route::get('/professional-messages', [ProfessionalMessageController::class, 'index']);
    Route::get('/professional-messages/{id}', [ProfessionalMessageController::class, 'show']);
    Route::post('/professional-messages', [ProfessionalMessageController::class, 'store']);
    Route::delete('/professional-messages/{id}', [ProfessionalMessageController::class, 'destroy']);

    // User Notifications
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::get('/notifications/counts', [NotificationController::class, 'counts']);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
    Route::delete('/notifications/delete-all-read', [NotificationController::class, 'deleteAllRead']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/{id}', [NotificationController::class, 'show']);
    Route::patch('/notifications/{id}/mark-read', [NotificationController::class, 'markAsRead']);
    Route::patch('/notifications/{id}/mark-unread', [NotificationController::class, 'markAsUnread']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);

    // Wallet Management
    Route::get('/wallet', [WalletController::class, 'index']);
    Route::get('/wallet/transactions', [WalletController::class, 'transactions']);
    Route::post('/wallet/deposit', [WalletController::class, 'deposit']);
    Route::post('/wallet/withdraw', [WalletController::class, 'withdraw']);
    Route::get('/wallet/payment-status/{paymentId}', [WalletController::class, 'checkPaymentStatus']);

    // Contributions
    Route::get('/contributions', [ContributionController::class, 'index']);
    Route::get('/contributions/{id}', [ContributionController::class, 'show']);
    Route::post('/contributions', [ContributionController::class, 'store']);

    // PayPal order status check
    Route::get('/payments/paypal/status/{orderId}', [PayPalController::class, 'checkStatus']);
});
