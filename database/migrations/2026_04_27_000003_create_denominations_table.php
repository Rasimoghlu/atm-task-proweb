<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('denominations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('currency_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('value');
            $table->timestamps();

            $table->unique(['currency_id', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('denominations');
    }
};
