<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('badge_id')->constrained('badges')->restrictOnDelete();
            $table->foreignId('period_id')->nullable()->constrained('periods')->nullOnDelete();
            $table->foreignId('awarded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('award_reason')->nullable();
            $table->timestamp('awarded_at');
            $table->timestamps();

            $table->unique(['member_id', 'badge_id'], 'uq_member_badges_member_badge');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_badges');
    }
};
