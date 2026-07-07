<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('generated_prompts', function (Blueprint $table) {
            $table->string('implementation_path')->default('mvp')->after('stack_context');
        });
    }

    public function down(): void
    {
        Schema::table('generated_prompts', function (Blueprint $table) {
            $table->dropColumn('implementation_path');
        });
    }
};
