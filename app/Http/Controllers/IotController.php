<?php

namespace App\Http\Controllers;

use App\Models\Bin;
use Illuminate\Http\Request;

class IotController extends Controller
{
    public function update(Request $request)
    {
        $validated = $request->validate([
            'bin_code' => 'required|string|exists:bins,bin_code',
            'fill_level' => 'required|integer|min:0|max:100',
        ]);

        $bin = Bin::where('bin_code', $validated['bin_code'])->firstOrFail();
        $previousFill = (int) $bin->fill_level;
        if ($bin->fill_rate_updated_at && $validated['fill_level'] >= $previousFill) {
            $elapsedHours = max(0.01, $bin->fill_rate_updated_at->diffInMinutes(now()) / 60);
            $bin->fill_rate_per_day = min(100, round(($validated['fill_level'] - $previousFill) / $elapsedHours * 24, 2));
        } elseif ($validated['fill_level'] < $previousFill) {
            $bin->fill_rate_per_day = 0;
        }
        $bin->fill_level = $validated['fill_level'];
        $bin->fill_rate_updated_at = now();
        $bin->simulation_remainder = 0;
        $bin->status = $this->statusFromFill($bin->fill_level);
        $bin->save();

        return response()->json([
            'success' => true,
            'bin_code' => $bin->bin_code,
            'fill_level' => $bin->fill_level,
            'status' => $bin->status,
            'fill_rate_per_day' => $bin->fill_rate_per_day,
            'predicted_fill_level' => $bin->predicted_fill_level,
            'predicted_full' => $bin->is_predicted_full,
            'received_at' => now()->toIso8601String(),
        ]);
    }

    public function simulate()
    {
        $bins = Bin::active()->orderBy('bin_code')->get();

        return view('iot.simulate', compact('bins'));
    }

    public function tick(Request $request)
    {
        $validated = $request->validate([
            'hours' => 'required|numeric|min:0.25|max:72',
            'rates' => 'sometimes|array',
            'rates.*' => 'required|numeric|min:0|max:100',
        ]);
        $hours = (float) $validated['hours'];
        $rates = $validated['rates'] ?? [];
        $changes = [];

        foreach (Bin::active()->get() as $bin) {
            $ratePerDay = round((float) ($rates[$bin->id] ?? $bin->fill_rate_per_day), 2);
            $rawIncrease = $ratePerDay * $hours / 24 + $bin->simulation_remainder;
            $wholeIncrease = (int) floor($rawIncrease);
            $increase = min($wholeIncrease, 100 - (int) $bin->fill_level);
            $bin->simulation_remainder = $bin->fill_level + $increase >= 100
                ? 0
                : round($rawIncrease - $wholeIncrease, 6);
            $bin->fill_level += $increase;
            $bin->fill_rate_per_day = $ratePerDay;
            $bin->fill_rate_updated_at = now();
            $bin->status = $this->statusFromFill($bin->fill_level);
            $bin->save();

            $changes[] = [
                'bin_code' => $bin->bin_code,
                'location' => $bin->location_name,
                'increase' => $increase,
                'fill_rate_per_day' => $ratePerDay,
                'fill_level' => $bin->fill_level,
                'status' => $bin->status,
                'predicted_fill_level' => $bin->predicted_fill_level,
                'predicted_full' => $bin->is_predicted_full,
            ];
        }

        return response()->json([
            'success' => true,
            'hours_advanced' => $hours,
            'changes' => $changes,
        ]);
    }

    public function reset()
    {
        Bin::active()->update([
            'fill_level' => 0,
            'status' => 'empty',
            'fill_rate_updated_at' => now(),
            'simulation_remainder' => 0,
        ]);

        return response()->json(['success' => true]);
    }

    private function statusFromFill(int $fill): string
    {
        if ($fill >= 80) {
            return 'full';
        }

        if ($fill >= 50) {
            return 'partial';
        }

        return 'empty';
    }
}
