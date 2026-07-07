<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_repositories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('github_repo_id');
            $table->string('owner');
            $table->string('name');
            $table->string('full_name');
            $table->string('default_branch')->default('main');
            $table->string('html_url');
            $table->string('sync_status');
            $table->text('sync_message')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->json('analysis')->nullable();
            $table->timestamps();

            $table->unique('project_id');
            $table->index(['owner', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_repositories');
    }
};
