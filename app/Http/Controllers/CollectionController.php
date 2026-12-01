<?php

namespace App\Http\Controllers;

use App\Models\Bin;
use App\Models\Collection;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CollectionController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:assigned,in_progress,completed',
        ]);
        $query = Collection::with('bin', 'truck', 'collector')->latest();
        if ($request->user()->isCollector()) {
            $query->where('collector_id', $request->user()->id);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['q'])) {
            $query->where(fn ($collections) => $collections
                ->whereHas('bin', fn ($bins) => $bins->where('bin_code', 'like', '%'.$filters['q'].'%')
                    ->orWhere('location_name', 'like', '%'.$filters['q'].'%'))
                ->orWhereHas('truck', fn ($trucks) => $trucks->where('plate_number', 'like', '%'.$filters['q'].'%')));
        }

        $collections = $query->paginate(10)->withQueryString();

        return view('collections.index', compact('collections'));
    }

    public function create()
    {
        $fullBins = Bin::active()->full()->get();
        $trucks = Truck::where('status', 'available')->get();
        $collectors = User::where('role', 'collector')->get();

        return view('collections.create', compact('fullBins', 'trucks', 'collectors'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bin_id' => 'required|exists:bins,id',
            'truck_id' => 'required|exists:trucks,id',
            'collector_id' => 'nullable|exists:users,id',
            'scheduled_at' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $validated['status'] = 'assigned';
        $validated['proof_token'] = Str::random(48);
        Collection::create($validated);

        Truck::find($request->truck_id)->update(['status' => 'on_route']);

        return redirect()->route('collections.index')->with('success', 'Collection assigned');
    }

    public function show(Collection $collection, Request $request)
    {
        $this->ensureCanAccess($collection, $request);
        $collection->load('bin', 'truck', 'collector');

        return view('collections.show', compact('collection'));
    }

    public function complete(Collection $collection, Request $request)
    {
        $this->ensureCanAccess($collection, $request);

        $collection->update([
            'status' => 'completed',
            'collected_at' => now(),
        ]);

        $collection->bin->update([
            'fill_level' => 0,
            'status' => 'empty',
            'simulation_remainder' => 0,
        ]);

        $activeCollections = Collection::where('truck_id', $collection->truck_id)
            ->where('status', '!=', 'completed')
            ->count();

        if ($activeCollections === 0) {
            $collection->truck->update(['status' => 'available']);
        }

        return redirect()->back()->with('success', 'Collection marked as complete');
    }

    public function proof(string $token)
    {
        $collection = Collection::with('bin', 'truck')
            ->where('proof_token', $token)
            ->firstOrFail();

        return view('collections.proof', compact('collection'));
    }

    public function verifyProof(string $token)
    {
        $collection = Collection::where('proof_token', $token)->firstOrFail();

        DB::transaction(function () use ($collection): void {
            $collection = Collection::whereKey($collection->id)->lockForUpdate()->firstOrFail();
            if ($collection->proof_verified_at) {
                return;
            }

            $collection->proof_verified_at = now();
            if ($collection->status !== 'completed') {
                $collection->status = 'completed';
                $collection->collected_at = now();
            }
            $collection->save();

            if ($collection->status === 'completed') {
                $collection->bin()->update([
                    'fill_level' => 0,
                    'status' => 'empty',
                    'simulation_remainder' => 0,
                ]);
                $hasActiveCollections = Collection::where('truck_id', $collection->truck_id)
                    ->where('status', '!=', 'completed')
                    ->exists();
                if (! $hasActiveCollections) {
                    $collection->truck()->update(['status' => 'available']);
                }
            }
        });

        return redirect()->route('collections.proof', $token)
            ->with('success', __('features.proof_verified'));
    }

    public function destroy(Collection $collection)
    {
        $collection->delete();

        return redirect()->route('collections.index')->with('success', 'Collection deleted');
    }

    private function ensureCanAccess(Collection $collection, Request $request): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || ($user->isCollector() && $collection->collector_id === $user->id), 403);
    }
}
