<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_breakdowns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('denomination_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('count');
            $table->timestamps();

            $table->unique(['transaction_id', 'denomination_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_breakdowns');
    }
};
