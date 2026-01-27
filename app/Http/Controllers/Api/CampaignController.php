<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CampaignController extends Controller
{
    /**
     * Display a listing of campaigns.
     */
    public function index(Request $request)
    {
        $query = Campaign::with(['user', 'category'])
            ->where('status', 'active');

        // Filter by category
        if ($request->has('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Sort
        $sortBy = $request->get('sort', 'latest');
        switch ($sortBy) {
            case 'popular':
                $query->orderBy('contributors_count', 'desc');
                break;
            case 'ending_soon':
                $query->orderBy('end_date', 'asc');
                break;
            case 'highest_funded':
                $query->orderBy('current_amount', 'desc');
                break;
            default:
                $query->latest();
        }

        $campaigns = $query->paginate(12);

        return response()->json($campaigns);
    }

    /**
     * Display the specified campaign.
     */
    public function show($slug)
    {
        $campaign = Campaign::where('slug', $slug)
            ->with(['user', 'category', 'contributions' => function ($query) {
                $query->where('status', 'completed')
                    ->where('is_anonymous', false)
                    ->with('user')
                    ->latest()
                    ->limit(10);
            }])
            ->firstOrFail();

        return response()->json($campaign);
    }

    /**
     * Store a newly created campaign.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'goal_amount' => 'required|numeric|min:1000',
            'end_date' => 'required|date|after:today',
            'image' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $campaign = Campaign::create([
            'user_id' => auth()->id(),
            'category_id' => $request->category_id,
            'title' => $request->title,
            'slug' => Str::slug($request->title) . '-' . Str::random(6),
            'description' => $request->description,
            'goal_amount' => $request->goal_amount,
            'current_amount' => 0,
            'contributors_count' => 0,
            'image' => $request->image,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'status' => 'pending', // Needs admin approval
            'start_date' => now(),
            'end_date' => $request->end_date,
        ]);

        return response()->json([
            'message' => 'Campagne créée avec succès. En attente de validation.',
            'campaign' => $campaign->load(['user', 'category']),
        ], 201);
    }

    /**
     * Update the specified campaign.
     */
    public function update(Request $request, $id)
    {
        $campaign = Campaign::findOrFail($id);

        // Check if user owns the campaign
        if ($campaign->user_id !== auth()->id()) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        // Cannot update if campaign has contributions
        if ($campaign->contributors_count > 0) {
            return response()->json([
                'message' => 'Impossible de modifier une campagne qui a déjà des contributions'
            ], 422);
        }

        $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'category_id' => 'sometimes|exists:categories,id',
            'goal_amount' => 'sometimes|numeric|min:1000',
            'end_date' => 'sometimes|date|after:today',
            'image' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $updateData = $request->only(['title', 'description', 'category_id', 'goal_amount', 'end_date', 'image', 'latitude', 'longitude']);

        if (isset($updateData['title'])) {
            $updateData['slug'] = Str::slug($updateData['title']) . '-' . Str::random(6);
        }

        $campaign->update($updateData);

        return response()->json([
            'message' => 'Campagne mise à jour avec succès',
            'campaign' => $campaign->load(['user', 'category']),
        ]);
    }

    /**
     * Remove the specified campaign.
     */
    public function destroy($id)
    {
        $campaign = Campaign::findOrFail($id);

        // Check if user owns the campaign
        if ($campaign->user_id !== auth()->id()) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        // Cannot delete if campaign has contributions
        if ($campaign->contributors_count > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer une campagne qui a des contributions'
            ], 422);
        }

        $campaign->delete();

        return response()->json(['message' => 'Campagne supprimée avec succès']);
    }

    /**
     * Get user's own campaigns.
     */
    public function myCampaigns()
    {
        $campaigns = Campaign::where('user_id', auth()->id())
            ->with(['category'])
            ->latest()
            ->paginate(10);

        return response()->json($campaigns);
    }

    /**
     * Get all active campaigns with location data for map display.
     */
    public function mapCampaigns()
    {
        $campaigns = Campaign::where('status', 'active')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->with(['user', 'category'])
            ->get();

        return response()->json($campaigns);
    }
}
