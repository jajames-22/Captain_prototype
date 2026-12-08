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
        Schema::create('paper_chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('research_groups')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('paper_chapters')->cascadeOnDelete();
            $table->string('title');
            $table->integer('order_index')->default(0);
            $table->longText('content_html')->nullable();
            $table->json('content_json')->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->foreignId('last_edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['group_id', 'parent_id', 'order_index']);
        });

        Schema::create('chapter_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chapter_id')->constrained('paper_chapters')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type')->default('comment'); // comment, suggestion, adviser_review
            $table->text('excerpt')->nullable();
            $table->text('body');
            $table->boolean('is_resolved')->default(false);
            $table->timestamps();
        });

        Schema::create('paper_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('research_groups')->cascadeOnDelete();
            $table->string('version_label', 50);
            $table->string('commit_message');
            $table->json('snapshot_json');
            $table->foreignId('saved_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('version_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('research_groups')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->text('note')->nullable();
            $table->string('status')->default('pending')->index(); // pending, approved, dismissed
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('research_groups')->cascadeOnDelete();
            $table->string('type')->index(); // figure, image, media, rrl_pdf
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('title');
            $table->text('caption')->nullable();
            $table->string('figure_number', 32)->nullable();
            $table->json('citation_metadata_json')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('version_requests');
        Schema::dropIfExists('paper_versions');
        Schema::dropIfExists('chapter_comments');
        Schema::dropIfExists('paper_chapters');
    }
};
