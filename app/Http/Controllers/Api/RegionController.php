<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\Request;

class RegionController extends Controller
{
    /**
     * Display a listing of active regions, optionally filtered by country.
     */
    public function index(Request $request)
    {
        $query = Region::active()
            ->withCount(['campaigns' => function ($q) {
                $q->where('status', 'active');
            }])
            ->orderBy('name');

        // Filter by country
        if ($request->filled('country_code')) {
            $query->where('country_code', strtoupper($request->country_code));
        }

        $regions = $query->get();

        // Grouped by country when no country filter is provided
        if ($request->boolean('grouped')) {
            $grouped = $regions->groupBy('country_code')
                ->map(function ($items, $countryCode) {
                    return [
                        'country_code' => $countryCode,
                        'country_name' => $items->first()->country_name,
                        'campaigns_count' => $items->sum('campaigns_count'),
                        'regions' => $items->values(),
                    ];
                })
                ->values();

            return response()->json($grouped);
        }

        return response()->json($regions);
    }

    /**
     * Display the distinct list of countries having active regions.
     */
    public function countries()
    {
        $countries = Region::active()
            ->withCount(['campaigns' => function ($q) {
                $q->where('status', 'active');
            }])
            ->orderBy('name')
            ->get()
            ->groupBy('country_code')
            ->map(function ($regions, $countryCode) {
                return [
                    'country_code' => $countryCode,
                    'country_name' => $regions->first()->country_name,
                    'regions_count' => $regions->count(),
                    'campaigns_count' => $regions->sum('campaigns_count'),
                ];
            })
            ->sortBy('country_name')
            ->values();

        return response()->json($countries);
    }
}
