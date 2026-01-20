<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;

class PlatformSettingController extends Controller
{
    /**
     * Get wallet settings (public endpoint)
     */
    public function getWalletSettings()
    {
        try {
            $settings = [
                'deposit_commission_percentage' => PlatformSetting::getDepositCommission(),
                'withdrawal_commission_percentage' => PlatformSetting::getWithdrawalCommission(),
                'minimum_deposit_amount' => PlatformSetting::getMinimumDeposit(),
                'minimum_withdrawal_amount' => PlatformSetting::getMinimumWithdrawal(),
            ];

            return response()->json([
                'success' => true,
                'data' => $settings,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch settings',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
