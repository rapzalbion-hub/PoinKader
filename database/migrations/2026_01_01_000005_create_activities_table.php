<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('activity_categories')->restrictOnDelete();
            $table->foreignId('point_rule_id')->nullable()->constrained('point_rules')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('poster_path')->nullable();
            $table->date('activity_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->string('location');
            $table->string('organizer', 150);
            $table->string('target_organization', 20)->default('GABUNGAN')->index(); // IPNU | IPPNU | GABUNGAN
            $table->unsignedInteger('capacity')->nullable();
            $table->string('status', 20)->default('draft')->index(); // draft | published | ongoing | completed | cancelled
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();

            $table->index(['period_id', 'status']);
            $table->index(['target_organization', 'status', 'activity_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
