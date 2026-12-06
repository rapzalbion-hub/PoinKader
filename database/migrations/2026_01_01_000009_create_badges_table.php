<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('icon', 80)->default('bi-award-fill');
            $table->string('color', 30)->default('emerald');
            $table->string('rule_type', 40)->default('manual'); // manual | min_points | min_attendances | category_attendances
            $table->unsignedInteger('rule_threshold')->nullable();
            $table->foreignId('rule_category_id')->nullable()->constrained('activity_categories')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badges');
    }
};
