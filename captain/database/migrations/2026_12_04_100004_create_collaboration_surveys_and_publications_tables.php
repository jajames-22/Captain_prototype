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
        Schema::create('surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('research_groups')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('slug', 32)->unique();
            $table->string('type')->default('mixed'); // quantitative, qualitative, mixed
            $table->boolean('is_active')->default(true);
            $table->json('schema_json');
            $table->text('testing_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('survey_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained('surveys')->cascadeOnDelete();
            $table->string('respondent_name')->nullable();
            $table->string('respondent_role')->nullable();
            $table->json('answers_json');
            $table->json('thematic_tags')->nullable();
            $table->timestamps();
        });

        Schema::create('testing_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('research_groups')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('test_code', 32);
            $table->string('feature_module');
            $table->text('test_description');
            $table->text('expected_result');
            $table->text('actual_result')->nullable();
            $table->decimal('metric_score', 6, 2)->nullable();
            $table->string('status')->default('passed'); // passed, failed, needs_retest
            $table->timestamps();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('research_groups')->cascadeOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained('paper_chapters')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('assigned_to')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->cascadeOnDelete();
            $table->string('approval_status')->default('approved')->index(); // approved, pending_leader, rejected
            $table->string('status')->default('todo')->index(); // todo, in_progress, done
            $table->dateTime('due_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('chat_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('research_groups')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('description')->nullable();
            $table->timestamps();

            $table->unique(['group_id', 'slug']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained('chat_channels')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('content');
            $table->json('attachments_json')->nullable();
            $table->timestamps();

            $table->index(['channel_id', 'id']);
        });

        Schema::create('public_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->unique()->constrained('research_groups')->cascadeOnDelete();
            $table->string('published_title');
            $table->text('abstract');
            $table->json('keywords')->nullable();
            $table->json('authors_snapshot_json');
            $table->foreignId('adviser_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('adviser_confirmed_at')->nullable();
            $table->text('adviser_remarks')->nullable();
            $table->string('defense_grade', 32)->nullable();
            $table->boolean('is_verified')->default(false)->index();
            $table->foreignId('verified_by_admin')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->json('external_links_json')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamps();
        });

        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('research_groups')->cascadeOnDelete();
            $table->string('type')->default('system');
            $table->string('title');
            $table->text('body');
            $table->string('action_url')->nullable();
            $table->boolean('is_read')->default(false)->index();
            $table->timestamps();

            $table->index(['user_id', 'is_read', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('public_publications');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_channels');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('testing_logs');
        Schema::dropIfExists('survey_responses');
        Schema::dropIfExists('surveys');
    }
};
