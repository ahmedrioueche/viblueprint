<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('status')->default('active')->after('user_id');
            $table->text('description')->nullable()->change();
            $table->string('frontend_stack')->nullable()->change();
            $table->string('backend_stack')->nullable()->change();
            $table->string('database_stack')->nullable()->change();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'status']);
            $table->dropColumn('status');
            $table->text('description')->nullable(false)->change();
            $table->string('frontend_stack')->nullable(false)->change();
            $table->string('backend_stack')->nullable(false)->change();
            $table->string('database_stack')->nullable(false)->change();
        });
    }
};
