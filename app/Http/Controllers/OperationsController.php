<?php

namespace App\Http\Controllers;

use App\Models\Bin;
use App\Models\Collection;
use App\Models\Report;
use App\Models\WastePicker;
use App\Models\WeatherAlert;
use App\Services\ContractorScorecardService;
use Illuminate\Http\Request;

class OperationsController extends Controller
{
    public function scorecards(ContractorScorecardService $scorecardService)
    {
        return response()->json(['data' => $scorecardService->scores()]);
    }

    public function offlineReport(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:30',
            'type' => 'required|string',
            'description' => 'nullable|string|max:1000',
            'bin_code' => 'nullable|string|exists:bins,bin_code',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'channel' => 'required|in:sms,ussd',
        ]);
        $type = [
            '1' => 'full_bin',
            '2' => 'missed_collection',
            '3' => 'illegal_dumping',
            '4' => 'damaged_bin',
        ][$validated['type']] ?? $validated['type'];
        abort_unless(in_array($type, ['full_bin', 'missed_collection', 'illegal_dumping', 'damaged_bin'], true), 422, 'Invalid report type.');

        $bin = isset($validated['bin_code'])
            ? Bin::where('bin_code', $validated['bin_code'])->firstOrFail()
            : null;
        $report = Report::create([
            'user_id' => null,
            'bin_id' => $bin?->id,
            'type' => $type,
            'description' => $validated['description'] ?? null,
            'latitude' => $validated['latitude'] ?? $bin?->latitude,
            'longitude' => $validated['longitude'] ?? $bin?->longitude,
            'reporter_phone' => $validated['phone'],
            'source' => $validated['channel'],
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'report_id' => $report->id,
            'status' => $report->status,
        ], 201);
    }

    public function storeWeatherAlert(Request $request)
    {
        $configuredToken = (string) config('services.weather.ingest_token');
        abort_if($configuredToken === '', 503, 'Weather alert ingestion is not configured.');
        abort_unless(hash_equals($configuredToken, (string) $request->bearerToken()), 401);

        $validated = $request->validate([
            'area_name' => 'required|string|max:120',
            'severity' => 'required|in:info,watch,warning,severe',
            'rainfall_mm' => 'required|numeric|min:0|max:1000',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_km' => 'sometimes|numeric|min:0.1|max:100',
            'valid_until' => 'required|date|after:now',
            'source' => 'sometimes|string|max:80',
        ]);

        $alert = WeatherAlert::create($validated + ['radius_km' => 5]);
        Bin::query()->update(['flood_risk_score' => 0, 'flood_risk_expires_at' => null]);
        $bins = Bin::query()->get();

        foreach (WeatherAlert::active()->get() as $activeAlert) {
            $risk = $this->floodRiskFor($activeAlert);
            if ($risk === 0) {
                continue;
            }

            foreach ($bins as $bin) {
                if ($this->distanceKm(
                    (float) $activeAlert->latitude,
                    (float) $activeAlert->longitude,
                    (float) $bin->latitude,
                    (float) $bin->longitude,
                ) <= (float) $activeAlert->radius_km) {
                    if ($risk > (int) $bin->flood_risk_score
                        || ($risk === (int) $bin->flood_risk_score
                            && (! $bin->flood_risk_expires_at || $activeAlert->valid_until->gt($bin->flood_risk_expires_at)))) {
                        $bin->flood_risk_score = $risk;
                        $bin->flood_risk_expires_at = $activeAlert->valid_until;
                    }
                }
            }
        }

        foreach ($bins->where('flood_risk_score', '>', 0) as $bin) {
            $bin->save();
        }

        return response()->json([
            'success' => true,
            'alert_id' => $alert->id,
            'flood_risk_bins' => Bin::where('flood_risk_score', '>', 0)->count(),
        ], 201);
    }

    public function transparency()
    {
        return view('public.transparency', $this->transparencyData());
    }

    public function transparencyApi()
    {
        return response()->json($this->transparencyData());
    }

    public function illegalDumpingHeatmap()
    {
        abort_unless(request()->user()?->isAdmin(), 403);

        return response()->json(
            Report::where('type', 'illegal_dumping')
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->latest()
                ->get(['id', 'latitude', 'longitude', 'status', 'created_at'])
        );
    }

    public function registerPicker()
    {
        return view('public.picker-registration');
    }

    public function pickerIndex()
    {
        return view('pickers.index', [
            'pickers' => WastePicker::latest()->paginate(12),
        ]);
    }

    public function storePicker(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:30|unique:waste_pickers,phone',
            'service_area' => 'required|string|max:120',
            'materials' => 'nullable|string|max:255',
        ]);

        WastePicker::create($validated);

        return redirect()->route('pickers.register')
            ->with('success', __('features.picker_registered'));
    }

    public function updatePickerStatus(Request $request, WastePicker $wastePicker)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,suspended',
        ]);
        $wastePicker->update($validated);

        return redirect()->route('pickers.index')->with('success', 'Picker registration updated.');
    }

    private function transparencyData(): array
    {
        $dumpingByArea = Report::query()
            ->leftJoin('bins', 'reports.bin_id', '=', 'bins.id')
            ->where('reports.type', 'illegal_dumping')
            ->selectRaw("COALESCE(bins.location_name, 'Community reports') as area, COUNT(*) as report_count")
            ->groupBy('area')
            ->orderByDesc('report_count')
            ->limit(10)
            ->get();

        return [
            'stats' => [
                'active_bins' => Bin::active()->count(),
                'completed_collections' => Collection::where('status', 'completed')->count(),
                'resolved_reports' => Report::where('status', 'resolved')->count(),
                'registered_pickers' => WastePicker::where('status', 'approved')->count(),
            ],
            'dumpingByArea' => $dumpingByArea,
            'weatherAlerts' => WeatherAlert::active()->latest()->limit(5)->get(),
            'recentCollections' => Collection::with('bin:id,location_name')
                ->where('status', 'completed')
                ->latest('collected_at')
                ->limit(10)
                ->get(['id', 'bin_id', 'status', 'collected_at', 'updated_at']),
        ];
    }

    private function floodRiskFor(WeatherAlert $alert): int
    {
        if ($alert->severity === 'info' && $alert->rainfall_mm < 20) {
            return 0;
        }

        $severityScore = [
            'info' => 10,
            'watch' => 25,
            'warning' => 60,
            'severe' => 85,
        ][$alert->severity];

        return min(100, max($severityScore, (int) round($alert->rainfall_mm * 1.25)));
    }

    private function distanceKm(float $latitudeA, float $longitudeA, float $latitudeB, float $longitudeB): float
    {
        $latitudeDelta = deg2rad($latitudeB - $latitudeA);
        $longitudeDelta = deg2rad($longitudeB - $longitudeA);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitudeA)) * cos(deg2rad($latitudeB)) * sin($longitudeDelta / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
