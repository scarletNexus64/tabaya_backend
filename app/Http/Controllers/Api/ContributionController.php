<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Contribution;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Exception;

class ContributionController extends Controller
{
    protected $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    /**
     * Create a contribution from wallet
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'campaign_id' => 'required|exists:campaigns,id',
            'amount' => 'required|numeric|min:100',
            'message' => 'nullable|string|max:500',
            'is_anonymous' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = $request->user();

            // Get campaign
            $campaign = Campaign::findOrFail($request->campaign_id);

            // Check if campaign is active
            if ($campaign->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'This campaign is not accepting contributions',
                ], 400);
            }

            // Check if campaign has ended
            if ($campaign->end_date && now()->gt($campaign->end_date)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This campaign has ended',
                ], 400);
            }

            // Check wallet balance
            $walletBalance = $this->walletService->getBalance($user);
            if ($walletBalance < $request->amount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient wallet balance',
                    'data' => [
                        'required' => $request->amount,
                        'available' => $walletBalance,
                    ],
                ], 400);
            }

            // Process contribution in transaction
            $result = DB::transaction(function () use ($user, $campaign, $request) {
                // Create contribution
                $contribution = Contribution::create([
                    'user_id' => $user->id,
                    'campaign_id' => $campaign->id,
                    'amount' => $request->amount,
                    'status' => 'completed',
                    'payment_method' => 'wallet',
                    'message' => $request->message,
                    'is_anonymous' => $request->is_anonymous ?? false,
                ]);

                // Deduct from wallet
                $walletTransaction = $this->walletService->processContribution(
                    $user,
                    $contribution,
                    $request->amount
                );

                // Update campaign
                $campaign->increment('current_amount', $request->amount);

                // Update contributors count if it's the user's first contribution to this campaign
                if (!Contribution::where('campaign_id', $campaign->id)
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $contribution->id)
                    ->exists()) {
                    $campaign->increment('contributors_count');
                }

                return [
                    'contribution' => $contribution->fresh(),
                    'wallet_transaction' => $walletTransaction,
                    'campaign' => $campaign->fresh(),
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Contribution successful',
                'data' => [
                    'contribution' => $result['contribution'],
                    'wallet_transaction' => $result['wallet_transaction'],
                    'campaign' => $result['campaign'],
                    'wallet' => $this->walletService->getWalletStats($user),
                ],
            ], 201);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Contribution failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get user's contribution history
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();

            $contributions = Contribution::where('user_id', $user->id)
                ->with(['campaign:id,title,slug,image,goal_amount,current_amount'])
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return response()->json([
                'success' => true,
                'data' => $contributions,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch contributions',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get a specific contribution
     */
    public function show(Request $request, $id)
    {
        try {
            $user = $request->user();

            $contribution = Contribution::where('user_id', $user->id)
                ->where('id', $id)
                ->with(['campaign', 'user'])
                ->firstOrFail();

            return response()->json([
                'success' => true,
                'data' => $contribution,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Contribution not found',
                'error' => $e->getMessage(),
            ], 404);
        }
    }
}
