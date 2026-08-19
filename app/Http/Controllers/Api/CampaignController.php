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
        $query = Campaign::with(['user', 'category', 'region'])
            ->where('campaigns.status', 'active');

        // Filter by category
        if ($request->has('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        // Filter by region (slug)
        if ($request->filled('region')) {
            $query->whereHas('region', function ($q) use ($request) {
                $q->where('slug', $request->region);
            });
        }

        // Filter by country (ISO 3166-1 alpha-3)
        if ($request->filled('country')) {
            $query->where('campaigns.country_code', strtoupper($request->country));
        }

        // Filter by city
        if ($request->filled('city')) {
            $query->where('campaigns.city', 'like', "%{$request->city}%");
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('campaigns.title', 'like', "%{$search}%")
                    ->orWhere('campaigns.description', 'like', "%{$search}%");
            });
        }

        // Sort
        $sortBy = $request->get('sort', 'latest');
        switch ($sortBy) {
            case 'popular':
                $query->orderBy('campaigns.contributors_count', 'desc');
                break;
            case 'ending_soon':
                $query->orderBy('campaigns.end_date', 'asc');
                break;
            case 'highest_funded':
                $query->orderBy('campaigns.current_amount', 'desc');
                break;
            case 'region':
                $query->select('campaigns.*')
                    ->leftJoin('regions', 'campaigns.region_id', '=', 'regions.id')
                    ->orderBy('regions.name', 'asc')
                    ->orderBy('campaigns.city', 'asc');
                break;
            default:
                $query->latest('campaigns.created_at');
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
            ->with(['user', 'category', 'region', 'contributions' => function ($query) {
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
            'region_id' => 'nullable|exists:regions,id',
            'country_code' => 'nullable|string|size:3',
            'city' => 'nullable|string|max:120',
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
            'region_id' => $request->region_id,
            'country_code' => $request->country_code ? strtoupper($request->country_code) : null,
            'city' => $request->city,
            'status' => 'pending', // Needs admin approval
            'start_date' => now(),
            'end_date' => $request->end_date,
        ]);

        return response()->json([
            'message' => 'Campagne créée avec succès. En attente de validation.',
            'campaign' => $campaign->load(['user', 'category', 'region']),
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
            'region_id' => 'nullable|exists:regions,id',
            'country_code' => 'nullable|string|size:3',
            'city' => 'nullable|string|max:120',
        ]);

        $updateData = $request->only([
            'title',
            'description',
            'category_id',
            'goal_amount',
            'end_date',
            'image',
            'latitude',
            'longitude',
            'region_id',
            'country_code',
            'city',
        ]);

        if (isset($updateData['title'])) {
            $updateData['slug'] = Str::slug($updateData['title']) . '-' . Str::random(6);
        }

        if (! empty($updateData['country_code'])) {
            $updateData['country_code'] = strtoupper($updateData['country_code']);
        }

        $campaign->update($updateData);

        return response()->json([
            'message' => 'Campagne mise à jour avec succès',
            'campaign' => $campaign->load(['user', 'category', 'region']),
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
            ->with(['user', 'category', 'region'])
            ->get();

        return response()->json($campaigns);
    }
}
