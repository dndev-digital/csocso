<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('championship_team', function (Blueprint $table) {
            $table->foreignId('championship_id')
                ->constrained('championships')
                ->restrictOnDelete();

            $table->foreignId('team_id')
                ->constrained('teams')
                ->restrictOnDelete();

            $table->primary([
                'championship_id',
                'team_id',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('championship_team');
    }
};
