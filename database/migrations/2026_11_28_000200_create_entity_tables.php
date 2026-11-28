<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan §6 and §8: artists, works, and actors (people, galleries, foundations,
 * museums, auction houses). An individual, their foundation, a dealer's
 * personal collection and the gallery business are separate actors.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artists', function (Blueprint $table) {
            $table->id();
            $table->ulid('local_id')->unique();
            $table->string('display_name');
            $table->string('sort_name');
            $table->string('ulan_id')->nullable()->unique();
            $table->boolean('is_collective')->default(false);
            $table->smallInteger('birth_year')->nullable();
            $table->smallInteger('death_year')->nullable();
            $table->string('based_in')->nullable();
            $table->string('region')->nullable();
            // emerging | mid_career | established | late_career | historical
            $table->string('career_stage')->nullable();
            $table->json('mediums')->nullable();
            $table->text('introduction')->nullable();
            $table->timestamps();
        });

        Schema::create('artist_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->string('alias');
            // alias | transliteration | former_name | misspelling
            $table->string('kind')->default('alias');
            $table->string('language', 12)->nullable();
            $table->string('script')->nullable();
            $table->timestamps();
            $table->index('alias');
        });

        Schema::create('collective_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collective_id')->constrained('artists')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('artists')->cascadeOnDelete();
            $table->smallInteger('from_year')->nullable();
            $table->smallInteger('to_year')->nullable();
            $table->unique(['collective_id', 'member_id']);
        });

        Schema::create('works', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained();
            $table->string('title');
            $table->string('creation_date_text')->nullable();
            $table->smallInteger('year_start')->nullable();
            $table->smallInteger('year_end')->nullable();
            $table->string('medium')->nullable();
            // painting | sculpture | photography | works_on_paper | installation | video | textile | print | other
            $table->string('medium_category')->nullable();
            $table->decimal('height_cm', 8, 2)->nullable();
            $table->decimal('width_cm', 8, 2)->nullable();
            $table->decimal('depth_cm', 8, 2)->nullable();
            // unique | edition | impression
            $table->string('edition_type')->default('unique');
            $table->string('edition_number')->nullable();
            $table->unsignedInteger('edition_size')->nullable();
            // Groups impressions of one edition without merging them.
            $table->foreignId('edition_parent_id')->nullable()->constrained('works')->nullOnDelete();
            $table->text('condition_notes')->nullable();
            $table->foreignId('merged_into_id')->nullable()->constrained('works')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('actors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // individual | foundation | family_collection | dealer_collection | gallery
            // | museum | auction_house | fair | nonprofit | corporate_collection | publisher
            $table->string('kind');
            // Links a foundation to its founder, a gallery to its principal, etc.
            $table->foreignId('related_actor_id')->nullable()->constrained('actors')->nullOnDelete();
            $table->string('relationship_to_related')->nullable();
            $table->string('based_in')->nullable();
            $table->string('region')->nullable();
            $table->boolean('in_cohort')->default(false);
            $table->text('followed_because')->nullable();
            // e.g. "ARTnews Top 200 (discovery list)", "user nomination", "museum donor"
            $table->string('cohort_source')->nullable();
            $table->text('bio')->nullable();
            $table->timestamps();
            $table->index(['kind', 'in_cohort']);
        });

        Schema::create('writers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // critic | curator | artist | journalist | scholar | dealer
            $table->string('primary_role')->default('critic');
            $table->foreignId('artist_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('based_in')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('writers');
        Schema::dropIfExists('actors');
        Schema::dropIfExists('works');
        Schema::dropIfExists('collective_memberships');
        Schema::dropIfExists('artist_aliases');
        Schema::dropIfExists('artists');
    }
};
