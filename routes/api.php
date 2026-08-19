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
use App\Http\Controllers\Api\RegionController;
use App\Http\Controllers\Api\KPayController;
use App\Http\Controllers\Admin\WithdrawalController as AdminWithdrawalController;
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

// Localités (régions et pays)
Route::get('/regions', [RegionController::class, 'index']);
Route::get('/countries', [RegionController::class, 'countries']);

// Platform settings (public)
Route::get('/platform-settings/wallet', [PlatformSettingController::class, 'getWalletSettings']);

// PayPal payment callbacks (no authentication required for callbacks from PayPal)
Route::get('/payments/paypal/success', [PayPalController::class, 'success']);
Route::get('/payments/paypal/cancel', [PayPalController::class, 'cancel']);

// --------------------------------------------------------------------------
// KPay — contributions publiques (aucune authentification requise)
// Un visiteur peut contribuer sans créer de compte.
// --------------------------------------------------------------------------
Route::post('/contributions/init', [KPayController::class, 'initContribution']);
Route::get('/contributions/payment-status/{id}', [KPayController::class, 'paymentStatus']);

// État opérationnel des opérateurs Mobile Money (mis en cache 60 s)
Route::get('/payments/providers-availability', [KPayController::class, 'providersAvailability']);

// --------------------------------------------------------------------------
// Rappels (webhooks) du prestataire KPay
//
// KPay permet de configurer jusqu'à 4 URLs de callback. Toutes pointent ici :
// le contrôleur aiguille selon le préfixe de l'événement (payment.* / payout.*
// / refund.*), le segment d'URL ne servant que de repli si l'événement est
// absent du corps.
//
// À déclarer sur admin.kpay.site (remplacer le domaine selon l'environnement) :
//   Generic  : https://<domaine>/api/webhooks/kpay
//   Deposits : https://<domaine>/api/webhooks/deposits
//   Payouts  : https://<domaine>/api/webhooks/payouts
//   Refunds  : https://<domaine>/api/webhooks/refunds
// --------------------------------------------------------------------------
Route::post('/webhooks/kpay', [KPayController::class, 'webhook']);
Route::post('/webhooks/deposits', [KPayController::class, 'webhook'])->defaults('channel', 'deposits');
Route::post('/webhooks/payouts', [KPayController::class, 'webhook'])->defaults('channel', 'payouts');
Route::post('/webhooks/refunds', [KPayController::class, 'webhook'])->defaults('channel', 'refunds');

Route::get('/payments/kpay/return', [KPayController::class, 'gatewayReturn']);
Route::post('/payments/kpay/return', [KPayController::class, 'gatewayReturn']);
Route::get('/payments/kpay/cancel', [KPayController::class, 'gatewayCancel']);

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
    Route::get('/wallet/payment-status/{paymentId}', [WalletController::class, 'checkPaymentStatus']);

    // Demandes de retrait — le porteur demande, l'administrateur verse.
    Route::post('/withdrawals', [WalletController::class, 'requestWithdrawal']);
    Route::get('/withdrawals/mine', [WalletController::class, 'myWithdrawals']);

    // Contributions
    Route::get('/contributions', [ContributionController::class, 'index']);
    Route::get('/contributions/{id}', [ContributionController::class, 'show']);
    Route::post('/contributions', [ContributionController::class, 'store']);

    // PayPal order status check
    Route::get('/payments/paypal/status/{orderId}', [PayPalController::class, 'checkStatus']);
});

// --------------------------------------------------------------------------
// Administration — versement des fonds aux porteurs de projet
// --------------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/withdrawals', [AdminWithdrawalController::class, 'index']);
    Route::get('/withdrawals/{id}', [AdminWithdrawalController::class, 'show']);
    Route::post('/withdrawals/{id}/approve', [AdminWithdrawalController::class, 'approve']);
    Route::post('/withdrawals/{id}/reject', [AdminWithdrawalController::class, 'reject']);
});
