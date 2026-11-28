<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan §3: the source directory. A subscription or RSS feed is not a licence,
 * so every processing right is its own explicit flag that defaults to "no".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            // criticism | trade | architecture | general_press | regional | institutional | sales
            $table->string('family');
            $table->string('territory')->nullable();
            $table->string('language', 12)->default('en');
            // daily | weekly | monthly | quarterly | irregular | continuous
            $table->string('frequency')->default('irregular');
            $table->date('archive_from')->nullable();
            // full_text | abstract | metadata | none
            $table->string('access_depth')->default('none');
            // target | negotiating | licensed | declined | paused
            $table->string('rights_status')->default('target');
            $table->boolean('may_process_text')->default(false);
            $table->boolean('may_archive')->default(false);
            $table->boolean('may_display_excerpt')->default(false);
            $table->boolean('may_use_images')->default(false);
            $table->boolean('may_republish')->default(false);
            $table->text('rights_notes')->nullable();
            // push | feed | issue_import | licensed_import | manual
            $table->string('ingest_method')->default('manual');
            $table->unsignedInteger('check_interval_minutes')->nullable();
            $table->unsignedInteger('expected_lag_hours')->nullable();
            $table->boolean('has_known_toc')->default(false);
            $table->timestamp('last_successful_check_at')->nullable();
            $table->string('homepage_url')->nullable();
            $table->string('nominated_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // A print issue or a reporting period of a continuous outlet.
        Schema::create('source_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->date('period_start');
            $table->date('period_end');
            // complete | quiet | missed | limited_access | pending
            $table->string('coverage_status')->default('pending');
            $table->unsignedInteger('expected_item_count')->nullable();
            $table->text('coverage_notes')->nullable();
            $table->timestamps();
            $table->unique(['source_id', 'label']);
        });

        Schema::create('source_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->timestamp('checked_at');
            $table->boolean('succeeded');
            $table->unsignedInteger('items_found')->default(0);
            $table->text('message')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('source_checks');
        Schema::dropIfExists('source_issues');
        Schema::dropIfExists('sources');
    }
};
