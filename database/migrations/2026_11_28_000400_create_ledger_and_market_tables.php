<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan §6 and §7: the purchase ledger (accepted events backed by evidence)
 * and the auction archive. Evidence, events and revisions are separate so a
 * contradiction is preserved instead of silently resolved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            // See App\Enums\EventType.
            $table->string('event_type');
            $table->foreignId('artist_id')->nullable()->constrained();
            $table->foreignId('work_id')->nullable()->constrained()->nullOnDelete();
            // exact | probable | artist_known_work_unspecified | uncertain
            $table->string('identification_level')->default('exact');
            $table->date('event_date_start')->nullable();
            $table->date('event_date_end')->nullable();
            // day | month | year | range | unknown
            $table->string('date_precision')->default('unknown');
            $table->date('announced_on')->nullable();
            $table->timestamp('first_seen_at');
            $table->string('venue')->nullable();
            $table->decimal('price_amount', 16, 2)->nullable();
            $table->decimal('price_low', 16, 2)->nullable();
            $table->decimal('price_high', 16, 2)->nullable();
            $table->string('currency', 3)->nullable();
            // hammer | premium | asking | reported_range | reported_exact | undisclosed
            $table->string('price_basis')->default('undisclosed');
            // Verbatim credit line, e.g. "Gift of the X Foundation, 2019".
            $table->text('preserved_wording')->nullable();
            // pending | accepted | disputed | retracted
            $table->string('review_status')->default('pending');
            $table->text('review_reason')->nullable();
            // Events describing the same thing with conflicting details share a group.
            $table->string('contradiction_group')->nullable()->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['event_type', 'review_status']);
        });

        Schema::create('event_actors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained()->nullOnDelete();
            // buyer | seller | donor | lender | recipient | agent | consignor | owner
            // | gallery | institution | anonymous_buyer
            $table->string('role');
            // "a European collection" — kept verbatim for anonymous parties.
            $table->string('anonymous_description')->nullable();
            $table->timestamps();
        });

        Schema::create('event_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            // supports | contradicts | context
            $table->string('relation')->default('supports');
            // self_report | dealer_report | institutional_record | catalogue | press | licensed_data
            $table->string('evidence_kind');
            $table->text('excerpt')->nullable();
            $table->boolean('is_independent_confirmation')->default(false);
            $table->timestamps();
            $table->unique(['event_id', 'document_id']);
        });

        Schema::create('event_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('before');
            $table->json('after');
            $table->text('reason');
            $table->timestamp('created_at');
        });

        Schema::create('auction_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('house_actor_id')->constrained('actors');
            $table->string('title');
            $table->string('sale_code')->nullable();
            $table->date('sale_date');
            $table->string('location')->nullable();
            // licensed provider or primary record
            $table->foreignId('data_source_id')->nullable()->constrained('sources')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auction_sale_id')->constrained()->cascadeOnDelete();
            $table->string('lot_number');
            $table->foreignId('artist_id')->constrained();
            $table->foreignId('work_id')->nullable()->constrained()->nullOnDelete();
            // As catalogued: "Attributed to", "Circle of", etc.
            $table->string('attribution_text')->nullable();
            $table->string('catalogued_title');
            $table->decimal('estimate_low', 16, 2)->nullable();
            $table->decimal('estimate_high', 16, 2)->nullable();
            $table->decimal('hammer_price', 16, 2)->nullable();
            $table->decimal('price_with_premium', 16, 2)->nullable();
            $table->string('currency', 3);
            // Sale-day rate: 1 unit of currency = fx_to_usd USD.
            $table->decimal('fx_to_usd', 14, 6)->nullable();
            // sold | bought_in | withdrawn | unknown | upcoming
            $table->string('status');
            $table->string('lot_url')->nullable();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            $table->text('correction_note')->nullable();
            $table->timestamps();
            $table->unique(['auction_sale_id', 'lot_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lots');
        Schema::dropIfExists('auction_sales');
        Schema::dropIfExists('event_revisions');
        Schema::dropIfExists('event_evidence');
        Schema::dropIfExists('event_actors');
        Schema::dropIfExists('events');
    }
};
