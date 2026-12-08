<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('research_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('title')->nullable();
            $table->string('subject');
            $table->string('department')->nullable();
            $table->string('theme')->nullable();
            $table->text('objectives')->nullable();
            $table->string('phase')->default('proposal')->index();
            $table->dateTime('proposal_date')->nullable();
            $table->dateTime('defense_date')->nullable();
            $table->string('paper_format')->nullable();
            $table->string('citation_style')->default('APA');
            $table->string('invite_code', 16)->unique();
            $table->boolean('is_open_for_inclusion')->default(true);
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('group_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('research_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role'); // leader, member, adviser
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamp('last_seen_at')->nullable();
            $table->unsignedBigInteger('active_chapter_id')->nullable();
            $table->timestamps();

            $table->unique(['group_id', 'user_id']);
            $table->index(['user_id', 'role']);
        });

        Schema::create('inclusion_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('research_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('requested_role')->default('member'); // member, adviser
            $table->text('message')->nullable();
            $table->string('status')->default('pending')->index(); // pending, approved, rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('title_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('research_groups')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('abstract');
            $table->json('presentation_outline')->nullable();
            $table->text('gist')->nullable();
            $table->string('status')->default('draft')->index(); // draft, approved, approved_with_revisions, rejected
            $table->text('panel_feedback')->nullable();
            $table->boolean('is_ai_generated')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('title_proposals');
        Schema::dropIfExists('inclusion_requests');
        Schema::dropIfExists('group_memberships');
        Schema::dropIfExists('research_groups');
    }
};
