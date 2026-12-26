<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('changelog_entries', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            // Empty until the entry is published.
            $table->string('slug')->nullable()->unique();
            $table->longText('content')->nullable();
            $table->string('type');
            $table->string('status');
            $table->string('version')->nullable();
            $table->timestamp('published_at')->nullable();
            // Where an imported entry came from. For the admin only.
            $table->string('repository')->nullable();
            $table->string('tag')->nullable();
            $table->unsignedBigInteger('github_release_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('changelog_entries');
    }
};
