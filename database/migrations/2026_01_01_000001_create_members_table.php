<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('member_code', 50)->nullable()->unique();
            $table->string('full_name')->index();
            $table->string('organization', 10)->index(); // IPNU | IPPNU
            $table->string('gender', 1)->default('L'); // L | P
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('photo_path')->nullable();
            $table->date('joined_at');
            $table->string('status', 20)->default('active')->index(); // active | inactive
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
