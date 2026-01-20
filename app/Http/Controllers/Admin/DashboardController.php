<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Contribution;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users' => User::count(),
            'total_campaigns' => Campaign::count(),
            'active_campaigns' => Campaign::where('status', 'active')->count(),
            'pending_campaigns' => Campaign::where('status', 'pending')->count(),
            'total_contributions' => Contribution::count(),
            'total_amount_raised' => Contribution::where('status', 'completed')->sum('amount'),
            'total_transactions' => Transaction::count(),
            'pending_transactions' => Transaction::where('status', 'pending')->count(),
        ];

        // Recent campaigns
        $recentCampaigns = Campaign::with(['user', 'category'])
            ->latest()
            ->take(5)
            ->get();

        // Pending campaigns for approval
        $pendingCampaigns = Campaign::with('user')
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        // Recent contributions
        $recentContributions = Contribution::with(['user', 'campaign'])
            ->latest()
            ->take(10)
            ->get();

        // Top campaigns by amount raised
        $topCampaigns = Campaign::where('status', 'active')
            ->orderBy('current_amount', 'desc')
            ->take(5)
            ->get();

        // Monthly stats for chart
        $monthlyStats = Contribution::where('status', 'completed')
            ->selectRaw('strftime("%Y-%m", created_at) as month, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->take(6)
            ->get()
            ->reverse();

        return view('admin.dashboard', compact(
            'stats',
            'recentCampaigns',
            'pendingCampaigns',
            'recentContributions',
            'topCampaigns',
            'monthlyStats'
        ));
    }
}
