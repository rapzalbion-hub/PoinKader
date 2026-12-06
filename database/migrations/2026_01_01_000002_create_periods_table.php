<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('upcoming')->index(); // upcoming | active | archived
            $table->boolean('is_active')->default(false)->index();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX uq_periods_single_active ON periods (is_active) WHERE is_active = true');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('periods');
    }
};
