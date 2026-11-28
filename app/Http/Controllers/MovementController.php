<?php

namespace App\Http\Controllers;

use App\Models\AuditEntry;
use App\Models\Movement;
use App\Services\MovementDetector;
use Illuminate\Http\Request;

class MovementController extends Controller
{
    public function index(Request $request, MovementDetector $detector)
    {
        $window = in_array((int) $request->query('window'), [90, 180, 365], true) ? (int) $request->query('window') : 180;
        $movements = Movement::withCount(['claims', 'artists'])->orderByRaw("case status when 'published' then 0 when 'in_review' then 1 when 'candidate' then 2 else 3 end")->orderBy('name')->get();
        $candidates = $detector->candidates(now()->subDays($window), now());

        return view('movements.index', compact('movements', 'candidates', 'window'));
    }

    public function show(Movement $movement)
    {
        $movement->load(['terms', 'artists',
            'claims' => fn ($q) => $q->with(['writer', 'document.source', 'artists'])]);
        $claims = $movement->claims->sortBy(fn ($c) => $c->document->published_on)->values();
        $supporting = $claims->reject(fn ($c) => $c->pivot->is_counterexample);
        $counter = $claims->filter(fn ($c) => $c->pivot->is_counterexample);
        $byVoice = $claims->groupBy('speaker_role');
        $places = $claims->flatMap(fn ($c) => $c->places ?? [])->countBy()->sortDesc();
        $comparisons = $claims->flatMap(fn ($c) => $c->historical_comparisons ?? [])->countBy()->sortDesc();

        return view('movements.show', compact('movement', 'claims', 'supporting', 'counter', 'byVoice', 'places', 'comparisons'));
    }

    public function open(Request $request, MovementDetector $detector)
    {
        abort_unless($request->user()->isEditor(), 403);
        $key = $request->validate(['key' => 'required|string'])['key'];
        $candidate = $detector->candidates(now()->subYears(50), now())->firstWhere('key', $key);
        abort_unless($candidate, 404);
        $movement = $detector->openCandidate($candidate, ! $candidate['meets_threshold']);

        return redirect()->route('movements.show', $movement)->with('status', 'Candidate opened for editorial review.');
    }

    public function update(Request $request, Movement $movement)
    {
        abort_unless($request->user()->isEditor(), 403);
        $data = $request->validate([
            'status' => 'required|in:candidate,in_review,published,rejected',
            'label_kind' => 'required|in:'.implode(',', array_keys(Movement::LABEL_KINDS)),
            'working_definition' => 'nullable|string',
            'counterarguments' => 'nullable|string',
            'geographic_context' => 'nullable|string',
        ]);
        if ($data['status'] === 'published' && (empty($data['working_definition']) || empty($data['counterarguments']))) {
            return back()->withErrors(['status' => 'A published dossier needs a working definition and its counterarguments.']);
        }
        $movement->fill($data + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();
        AuditEntry::record($request->user(), 'movement.updated', $movement, ['status' => $data['status']]);

        return back()->with('status', 'Dossier updated.');
    }
}
