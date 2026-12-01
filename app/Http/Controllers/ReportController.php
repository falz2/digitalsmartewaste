<?php

namespace App\Http\Controllers;

use App\Models\Bin;
use App\Models\Report;
use App\Models\ReportComment;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:pending,in_progress,resolved',
            'type' => 'nullable|in:full_bin,missed_collection,illegal_dumping,damaged_bin',
            'source' => 'nullable|in:web,sms,ussd',
        ]);
        $query = Report::with('user', 'bin')->latest();
        if (! $request->user()->isAdmin()) {
            $query->where('user_id', $request->user()->id);
        }
        if (! empty($filters['q'])) {
            $query->where(fn ($reports) => $reports
                ->where('description', 'like', '%'.$filters['q'].'%')
                ->orWhere('type', 'like', '%'.$filters['q'].'%')
                ->orWhere('reporter_phone', 'like', '%'.$filters['q'].'%'));
        }
        foreach (['status', 'type', 'source'] as $filter) {
            if (! empty($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }

        $reports = $query->paginate(10)->withQueryString();

        return view('reports.index', compact('reports'));
    }

    public function create()
    {
        $bins = Bin::active()->get();

        return view('reports.create', compact('bins'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:full_bin,missed_collection,illegal_dumping,damaged_bin',
            'bin_id' => 'nullable|exists:bins,id',
            'description' => 'nullable|string|max:1000',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $validated['user_id'] = $request->user()->id;
        $validated['status'] = 'pending';

        Report::create($validated);

        return redirect()->route('reports.index')->with('success', 'Report submitted successfully');
    }

    public function show(Report $report, Request $request)
    {
        abort_unless($request->user()->isAdmin() || $report->user_id === $request->user()->id, 403);
        $report->load(['comments.user', 'bin', 'user']);

        return view('reports.show', compact('report'));
    }

    public function comment(Request $request, Report $report)
    {
        abort_unless($request->user()->isAdmin() || $report->user_id === $request->user()->id, 403);
        $validated = $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        ReportComment::create([
            'report_id' => $report->id,
            'user_id' => $request->user()->id,
            'message' => $validated['message'],
        ]);

        return redirect()->back()->with('success', 'Comment added');
    }

    public function updateStatus(Request $request, Report $report)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $request->validate([
            'status' => 'required|in:pending,in_progress,resolved',
        ]);

        $report->update(['status' => $request->status]);

        return redirect()->back()->with('success', 'Report status updated');
    }

    public function destroy(Report $report, Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $report->delete();

        return redirect()->route('reports.index')->with('success', 'Report deleted');
    }
}
