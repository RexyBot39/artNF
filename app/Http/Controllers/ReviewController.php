<?php

namespace App\Http\Controllers;

use App\Models\AuditEntry;
use App\Models\Claim;
use App\Models\DocumentMention;
use App\Models\Event;
use App\Models\Movement;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ReviewController extends Controller
{
    public function index()
    {
        $events = Event::with(['artist', 'work', 'participants.actor', 'evidence.document.source'])
            ->whereIn('review_status', ['pending', 'disputed'])->orderBy('first_seen_at')->get();
        $mentions = DocumentMention::with(['document.source', 'artist'])->where('match_status', 'ambiguous')->get();
        $claims = Claim::with(['document.source', 'writer', 'artists'])->where('status', 'in_review')->orderBy('created_at')->limit(50)->get();
        $movements = Movement::whereIn('status', ['candidate', 'in_review'])->withCount('claims')->get();
        $contradictions = Event::whereNotNull('contradiction_group')->with('artist')->get()->groupBy('contradiction_group');
        $audit = AuditEntry::with('subject')->latest('created_at')->limit(20)->get();

        return view('review.index', compact('events', 'mentions', 'claims', 'movements', 'contradictions', 'audit'));
    }

    public function decideEvent(Request $request, Event $event, LedgerService $ledger)
    {
        $data = $request->validate(['decision' => 'required|in:accept,dispute,retract', 'reason' => 'nullable|string|max:2000']);
        try {
            match ($data['decision']) {
                'accept' => $ledger->accept($event, $request->user(), $data['reason'] ?? null),
                'dispute' => $ledger->dispute($event, $request->user(), $data['reason'] ?: 'Disputed by editor'),
                'retract' => $ledger->retract($event, $request->user(), $data['reason'] ?: 'Retracted by editor'),
            };
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }

        return back()->with('status', 'Event '.$data['decision'].'ed.');
    }

    public function decideMention(Request $request, DocumentMention $mention)
    {
        abort_unless($request->user()->isEditor(), 403);
        $data = $request->validate(['decision' => 'required|in:confirm,reject']);
        $mention->update(['match_status' => $data['decision'] === 'confirm' ? 'confirmed' : 'rejected']);
        AuditEntry::record($request->user(), 'mention.'.$data['decision'], $mention);

        return back()->with('status', 'Match '.$data['decision'].'ed.');
    }

    public function decideClaim(Request $request, Claim $claim)
    {
        abort_unless($request->user()->isEditor(), 403);
        $data = $request->validate(['decision' => 'required|in:accept,retract']);
        $claim->update(['status' => $data['decision'] === 'accept' ? 'accepted' : 'retracted']);
        AuditEntry::record($request->user(), 'claim.'.$data['decision'], $claim);

        return back()->with('status', 'Claim updated.');
    }
}
