<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->replaceScoreConstraint('AND (goals1 = 10 OR goals2 = 10)');
    }

    public function down(): void
    {
        $this->replaceScoreConstraint('');
    }

    private function replaceScoreConstraint(string $winningScoreCheck): void
    {
        $connection = DB::connection();
        $dropClause = $connection instanceof MySqlConnection && $connection->isMaria()
            ? 'DROP CONSTRAINT matches_result_check'
            : 'DROP CHECK matches_result_check';

        DB::statement("ALTER TABLE matches
            {$dropClause},
            ADD CONSTRAINT matches_result_check CHECK (
                (goals1 IS NULL AND goals2 IS NULL AND played_at IS NULL)
                OR (goals1 IS NOT NULL AND goals2 IS NOT NULL AND played_at IS NOT NULL
                    AND goals1 BETWEEN 0 AND 10 AND goals2 BETWEEN 0 AND 10
                    AND goals1 <> goals2 {$winningScoreCheck})
            )");
    }
};
