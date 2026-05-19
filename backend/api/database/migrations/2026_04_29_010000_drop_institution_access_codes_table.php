<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('institution_access_codes');
    }

    public function down(): void
    {
        Schema::create('institution_access_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->string('code_hash');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_rotated_at')->nullable();
            $table->timestamps();
        });
    }
};
