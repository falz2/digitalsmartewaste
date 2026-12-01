<?php

namespace App\Http\Controllers;

use App\Models\Bin;
use Illuminate\Http\Request;

class BinController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:empty,partial,full,collected',
            'active' => 'nullable|in:0,1',
        ]);
        $query = Bin::query()->latest();

        if (! empty($filters['q'])) {
            $query->where(fn ($bins) => $bins
                ->where('bin_code', 'like', '%'.$filters['q'].'%')
                ->orWhere('location_name', 'like', '%'.$filters['q'].'%'));
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['active'])) {
            $query->where('is_active', (bool) $filters['active']);
        }

        $bins = $query->paginate(10)->withQueryString();

        return view('bins.index', compact('bins'));
    }

    public function create()
    {
        return view('bins.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bin_code' => 'required|unique:bins',
            'location_name' => 'required',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        Bin::create($validated);

        return redirect()->route('bins.index')->with('success', 'Bin created successfully');
    }

    public function show(Bin $bin)
    {
        $bin->load([
            'reports' => fn ($query) => $query->latest(),
            'collections' => fn ($query) => $query->with('truck')->latest(),
        ]);

        return view('bins.show', compact('bin'));
    }

    public function edit(Bin $bin)
    {
        return view('bins.edit', compact('bin'));
    }

    public function update(Request $request, Bin $bin)
    {
        $validated = $request->validate([
            'bin_code' => 'required|unique:bins,bin_code,'.$bin->id,
            'location_name' => 'required',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'fill_level' => 'required|integer|min:0|max:100',
            'status' => 'required|in:empty,partial,full,collected',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $bin->update($validated);

        return redirect()->route('bins.index')->with('success', 'Bin updated successfully');
    }

    public function destroy(Bin $bin)
    {
        $bin->delete();

        return redirect()->route('bins.index')->with('success', 'Bin deleted successfully');
    }
}
