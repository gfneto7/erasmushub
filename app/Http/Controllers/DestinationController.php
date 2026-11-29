<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Country;
use App\Models\Guide;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DestinationController extends Controller
{
    // Erasmus destination explorer with weather forecast and local guides
    public function index(Request $request, WeatherService $weatherService): View
    {
        $countries = Country::with(['cities'])->orderBy('name')->get();
        $allCities = City::with('country')->orderBy('name')->get();

        // Selected city or fallback to default (Lisbon)
        $selectedCitySlug = $request->query('city', 'lisboa');
        $currentCity = City::with('country')
            ->where('slug', $selectedCitySlug)
            ->orWhere('name', 'like', "%{$selectedCitySlug}%")
            ->first() ?? $allCities->first();

        $weather = null;
        $cityGuides = collect();

        if ($currentCity) {
            $weather = $weatherService->getWeatherForCity($currentCity->name);

            // Published guides for this city (by id or city name)
            $cityGuides = Guide::query()
                ->published()
                ->with(['category', 'author', 'image'])
                ->where(function ($q) use ($currentCity) {
                    $q->where('city_id', $currentCity->id)
                      ->orWhere('city', 'like', "%{$currentCity->name}%");
                })
                ->latest('published_at')
                ->take(6)
                ->get();
        }

        return view('destinations.index', compact(
            'countries',
            'allCities',
            'currentCity',
            'weather',
            'cityGuides'
        ));
    }
}
