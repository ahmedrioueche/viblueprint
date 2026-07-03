<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blueprints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('status');
            $table->text('status_message')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'version']);
            $table->index('project_id');
        });

        Schema::create('systems', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blueprint_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            $table->string('name');
            $table->string('category');
            $table->float('position_x')->default(0);
            $table->float('position_y')->default(0);
            $table->text('what');
            $table->text('why');
            $table->text('when');
            $table->text('connections');
            $table->text('implementation');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['blueprint_id', 'slug']);
            $table->index('blueprint_id');
        });

        Schema::create('system_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blueprint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_system_id')->constrained('systems')->cascadeOnDelete();
            $table->foreignId('target_system_id')->constrained('systems')->cascadeOnDelete();
            $table->string('relationship_type');
            $table->timestamps();

            $table->unique(['source_system_id', 'target_system_id', 'relationship_type'], 'system_deps_unique');
            $table->index('blueprint_id');
        });

        Schema::create('system_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('system_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->text('notes')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique('system_id');
        });

        Schema::create('generated_prompts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('system_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('content');
            $table->json('stack_context');
            $table->timestamp('created_at')->nullable();

            $table->index('system_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_prompts');
        Schema::dropIfExists('system_progress');
        Schema::dropIfExists('system_dependencies');
        Schema::dropIfExists('systems');
        Schema::dropIfExists('blueprints');
    }
};
