<?php

namespace App\Services;

use App\Enums\EventType;
use App\Enums\ReviewStatus;
use App\Models\AuditEntry;
use App\Models\Event;
use App\Models\EventRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Plan §6 and §10. Enforces the attribution rules: no named purchase without a
 * named buyer and supporting evidence, anonymous buyers stay anonymous, agents
 * and consignors are never treated as owners, contradictions are preserved.
 */
class LedgerService
{
    /**
     * @param  array  $attributes  Event columns.
     * @param  array<int, array{actor_id?: ?int, role: string, anonymous_description?: ?string}>  $participants
     * @param  array<int, array{document_id: int, evidence_kind: string, relation?: string, excerpt?: ?string, is_independent_confirmation?: bool}>  $evidence
     */
    public function record(array $attributes, array $participants, array $evidence, ?User $user = null): Event
    {
        $type = $attributes['event_type'] instanceof EventType
            ? $attributes['event_type'] : EventType::from($attributes['event_type']);

        $this->validate($type, $attributes, $participants, $evidence);

        return DB::transaction(function () use ($type, $attributes, $participants, $evidence, $user) {
            $attributes['event_type'] = $type;
            $attributes['first_seen_at'] ??= now();
            $attributes['review_status'] = ReviewStatus::Pending;
            if ($type === EventType::DocumentedAppearance) {
                $attributes['review_reason'] = trim(($attributes['review_reason'] ?? '').' Check for staging, borrowing and uncertain identification.');
            }
            $event = Event::create($attributes);
            foreach ($participants as $p) {
                $event->participants()->create($p);
            }
            foreach ($evidence as $e) {
                $event->evidence()->create($e + ['relation' => 'supports']);
            }
            AuditEntry::record($user, 'event.recorded', $event, ['type' => $type->value]);

            return $event->load('participants', 'evidence');
        });
    }

    /** An editor accepts an event for publication. Re-checks every rule. */
    public function accept(Event $event, User $editor, ?string $note = null): Event
    {
        $this->assertEditor($editor);
        $event->loadMissing('participants', 'evidence');

        $this->validate(
            $event->event_type,
            $event->getAttributes(),
            $event->participants->map->only(['actor_id', 'role', 'anonymous_description'])->all(),
            $event->evidence->map->only(['document_id', 'evidence_kind', 'relation'])->all(),
        );
        if ($event->supportingEvidence()->isEmpty()) {
            throw new InvalidArgumentException('An event cannot be published without supporting evidence.');
        }

        return $this->transition($event, ReviewStatus::Accepted, $editor, $note ?? 'Accepted for publication');
    }

    public function dispute(Event $event, User $editor, string $reason): Event
    {
        $this->assertEditor($editor);

        return $this->transition($event, ReviewStatus::Disputed, $editor, $reason);
    }

    public function retract(Event $event, User $editor, string $reason): Event
    {
        $this->assertEditor($editor);

        return $this->transition($event, ReviewStatus::Retracted, $editor, $reason);
    }

    /** Correct fields on an event, keeping the earlier version. */
    public function revise(Event $event, array $changes, string $reason, User $editor): Event
    {
        $this->assertEditor($editor);
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A revision needs a reason.');
        }

        return DB::transaction(function () use ($event, $changes, $reason, $editor) {
            $before = array_intersect_key($event->getAttributes(), $changes);
            $event->fill($changes)->save();
            EventRevision::create([
                'event_id' => $event->id,
                'user_id' => $editor->id,
                'before' => $before,
                'after' => array_intersect_key($event->getAttributes(), $changes),
                'reason' => $reason,
                'created_at' => now(),
            ]);
            AuditEntry::record($editor, 'event.revised', $event, ['reason' => $reason]);

            return $event->refresh();
        });
    }

    /** Mark two accounts as contradicting each other. Neither is discarded. */
    public function linkContradiction(Event $a, Event $b, User $editor, string $reason): string
    {
        $this->assertEditor($editor);
        $group = $a->contradiction_group ?? $b->contradiction_group ?? 'cx-'.Str::lower(Str::random(10));
        foreach ([$a, $b] as $e) {
            $e->forceFill(['contradiction_group' => $group])->save();
            AuditEntry::record($editor, 'event.contradiction_linked', $e, ['group' => $group, 'reason' => $reason]);
        }

        return $group;
    }

    private function transition(Event $event, ReviewStatus $to, User $editor, string $reason): Event
    {
        $before = $event->review_status->value;
        $event->forceFill([
            'review_status' => $to,
            'review_reason' => $reason,
            'reviewed_by' => $editor->id,
            'reviewed_at' => now(),
        ])->save();
        EventRevision::create([
            'event_id' => $event->id,
            'user_id' => $editor->id,
            'before' => ['review_status' => $before],
            'after' => ['review_status' => $to->value],
            'reason' => $reason,
            'created_at' => now(),
        ]);
        AuditEntry::record($editor, 'event.'.$to->value, $event, ['reason' => $reason]);

        return $event;
    }

    private function validate(EventType $type, array $attributes, array $participants, array $evidence): void
    {
        $roles = collect($participants);
        $namedBuyers = $roles->where('role', 'buyer')->filter(fn ($p) => ! empty($p['actor_id']));

        if (empty($attributes['artist_id']) && empty($attributes['work_id'])) {
            throw new InvalidArgumentException('An event needs at least an artist.');
        }

        if ($type->isNamedPurchaseType()) {
            if ($namedBuyers->isEmpty()) {
                throw new InvalidArgumentException("{$type->label()} requires a named buyer; use an anonymous reported sale instead.");
            }
            $kinds = collect($evidence)->pluck('evidence_kind');
            if ($type === EventType::SelfReportedPurchase && ! $kinds->contains('self_report')) {
                throw new InvalidArgumentException('A self-reported purchase needs the collector\'s own statement as evidence.');
            }
            if ($type === EventType::DealerReportedSale && ! $kinds->contains('dealer_report')) {
                throw new InvalidArgumentException('A dealer-reported purchase needs the dealer\'s report as evidence.');
            }
        }

        if ($type === EventType::AnonymousReportedSale && $namedBuyers->isNotEmpty()) {
            throw new InvalidArgumentException('An anonymous reported sale cannot name a buyer.');
        }

        if (in_array($type, [EventType::Agency, EventType::Consignment], true)
            && $roles->whereIn('role', ['buyer', 'owner'])->filter(fn ($p) => ! empty($p['actor_id']))->isNotEmpty()
            && ! collect($evidence)->contains(fn ($e) => ($e['evidence_kind'] ?? null) === 'institutional_record' || ($e['is_independent_confirmation'] ?? false))) {
            throw new InvalidArgumentException('Agency or consignment events assign an owner only when a source identifies the owner.');
        }

        if (in_array($type, [EventType::Gift, EventType::Loan], true) && empty($attributes['preserved_wording'])) {
            throw new InvalidArgumentException('Gifts and loans must preserve the institution\'s credit-line wording.');
        }

        if (($attributes['price_basis'] ?? 'undisclosed') === 'reported_range'
            && (empty($attributes['price_low']) || empty($attributes['price_high']))) {
            throw new InvalidArgumentException('A reported range needs both a low and a high figure.');
        }
    }

    private function assertEditor(User $user): void
    {
        if (! $user->isEditor()) {
            throw new InvalidArgumentException('Only editors can change publication status.');
        }
    }
}
