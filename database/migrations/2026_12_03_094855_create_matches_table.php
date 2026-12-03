<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('championship_id');
            $table->foreignId('team1_id');
            $table->foreignId('team2_id');

            $table->date('played_at')->nullable();

            $table->unsignedTinyInteger('goals1')->nullable();
            $table->unsignedTinyInteger('goals2')->nullable();

            $table->timestamps();

            $table->foreign(['championship_id', 'team1_id'])
                ->references(['championship_id', 'team_id'])
                ->on('championship_team');

            $table->foreign(['championship_id', 'team2_id'])
                ->references(['championship_id', 'team_id'])
                ->on('championship_team');

            $table->unique([
                'championship_id',
                'team1_id',
                'team2_id',
            ], 'matches_unique_pair');

            $table->index([
                'championship_id',
                'played_at',
            ]);
        });

        DB::statement('
            ALTER TABLE matches
            ADD CONSTRAINT matches_team_order_check
            CHECK (team1_id < team2_id)
        ');

        DB::statement('
            ALTER TABLE matches
            ADD CONSTRAINT matches_result_check
            CHECK (
                (
                    goals1 IS NULL
                    AND goals2 IS NULL
                    AND played_at IS NULL
                )
                OR
                (
                    goals1 IS NOT NULL
                    AND goals2 IS NOT NULL
                    AND played_at IS NOT NULL
                    AND goals1 BETWEEN 0 AND 10
                    AND goals2 BETWEEN 0 AND 10
                    AND goals1 <> goals2
                )
            )
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('matches');
    }
};
