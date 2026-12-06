<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->restrictOnDelete();
            $table->foreignId('qr_session_id')->constrained('qr_attendance_sessions')->restrictOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->string('participation_role', 30)->default('peserta'); // peserta | panitia | pemateri
            $table->string('check_in_method', 20)->default('qr_scan'); // qr_scan | manual_code
            $table->timestamp('checked_in_at')->index();
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['qr_session_id', 'member_id'], 'uq_attendances_session_member');
            $table->index(['activity_id', 'status']);
            $table->index(['member_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
