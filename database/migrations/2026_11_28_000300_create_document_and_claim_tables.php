<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plan §5 and §8: source documents, passage-level claims, and movements are
 * separate records. Syndicated copies point at their originating document so
 * twelve reprints count as one account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained();
            $table->foreignId('source_issue_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('writer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('url')->nullable();
            // review | interview | feature | profile | news | criticism | essay | market_report
            // | fair_report | press_release | listing | sponsored | opinion | catalogue | accession_record
            $table->string('article_type');
            $table->boolean('is_cover')->default(false);
            $table->boolean('is_sponsored')->default(false);
            $table->boolean('is_contributor_opinion')->default(false);
            $table->string('language', 12)->default('en');
            $table->date('published_on')->nullable();
            $table->timestamp('first_seen_at');
            $table->text('central_argument')->nullable();
            $table->text('summary')->nullable();
            // full_text | abstract | metadata
            $table->string('access_level')->default('metadata');
            $table->foreignId('origin_document_id')->nullable()->constrained('documents')->nullOnDelete();
            // Gallery or PR campaign behind the item, when known (plan §4).
            $table->foreignId('campaign_actor_id')->nullable()->constrained('actors')->nullOnDelete();
            $table->string('content_hash', 64)->nullable()->index();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('retracted')->default(false);
            $table->timestamps();
            $table->index(['source_id', 'published_on']);
            $table->index('first_seen_at');
        });

        Schema::create('document_mentions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_id')->nullable()->constrained()->nullOnDelete();
            // cover | substantial | interview_subject | passing
            $table->string('prominence')->default('passing');
            // auto | confirmed | ambiguous | rejected
            $table->string('match_status')->default('auto');
            $table->decimal('match_confidence', 4, 3)->nullable();
            $table->timestamps();
            $table->unique(['document_id', 'artist_id', 'work_id']);
        });

        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('writer_id')->nullable()->constrained()->nullOnDelete();
            // critic | artist | curator | dealer | collector | journalist | press_office
            $table->string('speaker_role')->default('critic');
            $table->text('claim_text');
            // Only stored when the source permits excerpt display.
            $table->text('excerpt')->nullable();
            $table->string('original_language', 12)->default('en');
            $table->text('original_text')->nullable();
            $table->text('translation')->nullable();
            // embraces | disputes | quotes | rejects | proposes | neutral
            $table->string('stance')->default('neutral');
            $table->string('label_term')->nullable()->index();
            $table->json('places')->nullable();
            $table->json('historical_comparisons')->nullable();
            // human | model
            $table->string('extracted_by')->default('human');
            $table->string('extractor_version')->nullable();
            $table->unsignedInteger('input_document_version')->default(1);
            // draft | in_review | accepted | retracted
            $table->string('status')->default('draft');
            $table->timestamps();
        });

        Schema::create('artist_claim', function (Blueprint $table) {
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('claim_id')->constrained()->cascadeOnDelete();
            $table->primary(['artist_id', 'claim_id']);
        });

        Schema::create('movements', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            // algorithmic_theme | critic_proposed | artist_self_description | historically_established
            $table->string('label_kind');
            // candidate | in_review | published | rejected
            $table->string('status')->default('candidate');
            $table->text('working_definition')->nullable();
            $table->text('geographic_context')->nullable();
            $table->text('counterarguments')->nullable();
            $table->boolean('editor_nominated')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('movement_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movement_id')->constrained()->cascadeOnDelete();
            $table->string('term');
            $table->string('language', 12)->default('en');
            $table->unique(['movement_id', 'term']);
        });

        Schema::create('claim_movement', function (Blueprint $table) {
            $table->foreignId('claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('movement_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_counterexample')->default(false);
            $table->primary(['claim_id', 'movement_id']);
        });

        Schema::create('artist_movement', function (Blueprint $table) {
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('movement_id')->constrained()->cascadeOnDelete();
            $table->boolean('artist_rejects_grouping')->default(false);
            $table->foreignId('rejection_claim_id')->nullable()->constrained('claims')->nullOnDelete();
            $table->primary(['artist_id', 'movement_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("CREATE INDEX documents_fts ON documents USING gin (to_tsvector('simple', coalesce(title,'') || ' ' || coalesce(central_argument,'') || ' ' || coalesce(summary,'')))");
            DB::statement("CREATE INDEX claims_fts ON claims USING gin (to_tsvector('simple', coalesce(claim_text,'') || ' ' || coalesce(label_term,'')))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('artist_movement');
        Schema::dropIfExists('claim_movement');
        Schema::dropIfExists('movement_terms');
        Schema::dropIfExists('movements');
        Schema::dropIfExists('artist_claim');
        Schema::dropIfExists('claims');
        Schema::dropIfExists('document_mentions');
        Schema::dropIfExists('documents');
    }
};
