<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atm_cassettes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('atm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('denomination_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('count')->default(0);
            $table->timestamps();

            $table->unique(['atm_id', 'denomination_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atm_cassettes');
    }
};
