<?php

namespace App\Http\Controllers;

use App\Models\Source;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SourceController extends Controller
{
    public function index(Request $request)
    {
        $sources = Source::withCount('documents')->orderBy('family')->orderBy('name')->get();
        $byStatus = $sources->countBy('rights_status');

        return view('sources.index', ['sources' => $sources->groupBy('family'), 'byStatus' => $byStatus]);
    }

    /** Any reader may nominate an overlooked publication; it enters as a target with no rights. */
    public function nominate(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'family' => 'required|in:'.implode(',', array_keys(Source::FAMILIES)),
            'territory' => 'nullable|string|max:100',
            'language' => 'nullable|string|max:12',
            'homepage_url' => 'nullable|url',
            'notes' => 'nullable|string|max:2000',
        ]);
        Source::create($data + [
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
            'rights_status' => 'target',
            'nominated_by' => $request->user()->name,
            'language' => $data['language'] ?? 'en',
        ]);

        return back()->with('status', 'Thanks — the publication is listed as a target until terms are agreed.');
    }
}
