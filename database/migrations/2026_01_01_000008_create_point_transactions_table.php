<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->foreignId('activity_id')->nullable()->constrained('activities')->restrictOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained('attendances')->restrictOnDelete();
            $table->foreignId('point_rule_id')->nullable()->constrained('point_rules')->nullOnDelete();
            $table->foreignId('reversed_transaction_id')->nullable()->constrained('point_transactions')->restrictOnDelete();
            $table->string('transaction_type', 20)->index(); // EARN | ADJUSTMENT | REVERSAL
            $table->integer('points');
            $table->text('reason');
            $table->timestamp('transacted_at')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['member_id', 'period_id', 'transacted_at'], 'idx_point_tx_member_period_time');
            $table->index(['period_id', 'transacted_at'], 'idx_point_tx_period_time');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "CREATE UNIQUE INDEX uq_point_tx_attendance_earn ON point_transactions (attendance_id) WHERE attendance_id IS NOT NULL AND transaction_type = 'EARN'"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('point_transactions');
    }
};
