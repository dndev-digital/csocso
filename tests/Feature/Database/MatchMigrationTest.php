<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\CreatesChampionships;
use Tests\CreatesChampionshipTeams;
use Tests\CreatesMatches;
use Tests\CreatesTeams;
use Tests\TestCase;

class MatchMigrationTest extends TestCase
{
    use CreatesChampionships;
    use CreatesChampionshipTeams;
    use CreatesMatches;
    use CreatesTeams;
    use LazilyRefreshDatabase;

    private const string PLAYED_AT = '2026-12-03';

    private const string SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION = '23000';

    #[Test]
    public function pending_matches_are_stored_without_a_date_or_scores(): void
    {
        [$championshipId, $team1Id, $team2Id] = $this->createParticipants();

        $matchId = $this->createMatch($championshipId, $team1Id, $team2Id);

        $this->assertGreaterThan(0, $matchId);
        $this->assertDatabaseHas('matches', [
            'id' => $matchId,
            'championship_id' => $championshipId,
            'team1_id' => $team1Id,
            'team2_id' => $team2Id,
            'goals1' => null,
            'goals2' => null,
            'played_at' => null,
        ]);
    }

    #[Test]
    #[DataProvider('validScores')]
    public function completed_matches_require_a_winner_with_exactly_ten_goals(int $goals1, int $goals2): void
    {
        [$championshipId, $team1Id, $team2Id] = $this->createParticipants();

        $matchId = $this->createMatch($championshipId, $team1Id, $team2Id, $goals1, $goals2, self::PLAYED_AT);

        $this->assertDatabaseHas('matches', [
            'id' => $matchId,
            'goals1' => $goals1,
            'goals2' => $goals2,
            'played_at' => self::PLAYED_AT,
        ]);
    }

    /** @return array<string, array{int<0, 10>, int<0, 10>}> */
    public static function validScores(): array
    {
        return [
            'first team wins with a shutout' => [10, 0],
            'second team wins with a shutout' => [0, 10],
            'first team wins a close match' => [10, 9],
            'second team wins a close match' => [9, 10],
        ];
    }

    #[Test]
    public function a_pending_match_can_be_updated_with_a_complete_result(): void
    {
        [$championshipId, $team1Id, $team2Id] = $this->createParticipants();
        $matchId = $this->createMatch($championshipId, $team1Id, $team2Id);

        DB::table('matches')->where('id', $matchId)->update([
            'goals1' => 10, 'goals2' => 2, 'played_at' => self::PLAYED_AT,
        ]);

        $this->assertDatabaseHas('matches', [
            'id' => $matchId, 'goals1' => 10, 'goals2' => 2, 'played_at' => self::PLAYED_AT,
        ]);
        $this->assertDatabaseCount('matches', 1);
    }

    #[Test]
    #[DataProvider('invalidResults')]
    public function invalid_results_are_rejected(?int $goals1, ?int $goals2, ?string $playedAt, string $sqlState): void
    {
        [$championshipId, $team1Id, $team2Id] = $this->createParticipants();

        $this->expectException(QueryException::class);
        if ($sqlState === self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION) {
            $this->expectExceptionMessage('matches_result_check');
        } else {
            $this->expectExceptionCode($sqlState);
        }

        $this->createMatch($championshipId, $team1Id, $team2Id, $goals1, $goals2, $playedAt);
    }

    /** @return array<string, array{int|null, int|null, self::PLAYED_AT|null, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION|'22003'}> */
    public static function invalidResults(): array
    {
        return [
            'first team below winning score' => [9, 8, self::PLAYED_AT, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'second team below winning score' => [0, 1, self::PLAYED_AT, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'zero draw' => [0, 0, self::PLAYED_AT, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'draw within range' => [5, 5, self::PLAYED_AT, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'maximum draw' => [10, 10, self::PLAYED_AT, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'first score above maximum' => [11, 10, self::PLAYED_AT, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'second score above maximum' => [10, 11, self::PLAYED_AT, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'first score at storage maximum' => [255, 0, self::PLAYED_AT, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'second score at storage maximum' => [0, 255, self::PLAYED_AT, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'negative first score' => [-1, 10, self::PLAYED_AT, '22003'],
            'negative second score' => [10, -1, self::PLAYED_AT, '22003'],
            'date without scores' => [null, null, self::PLAYED_AT, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'first score only' => [10, null, null, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'second score only' => [null, 0, null, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'scores without date' => [10, 0, null, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'date and first score only' => [10, null, self::PLAYED_AT, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
            'date and second score only' => [null, 0, self::PLAYED_AT, self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION],
        ];
    }

    #[Test]
    public function a_match_cannot_be_recorded_twice_in_the_same_championship(): void
    {
        [$championshipId, $team1Id, $team2Id] = $this->createParticipants();
        $this->createMatch($championshipId, $team1Id, $team2Id);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createMatch($championshipId, $team1Id, $team2Id);
    }

    #[Test]
    public function reversed_team_order_is_rejected(): void
    {
        [$championshipId, $team1Id, $team2Id] = $this->createParticipants();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('matches_team_order_check');

        $this->createMatch($championshipId, $team2Id, $team1Id);
    }

    #[Test]
    public function a_team_cannot_play_itself(): void
    {
        [$championshipId, $team1Id] = $this->createParticipants();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('matches_team_order_check');

        $this->createMatch($championshipId, $team1Id, $team1Id);
    }

    #[Test]
    public function the_same_pair_can_play_in_different_championships(): void
    {
        [$firstChampionshipId, $team1Id, $team2Id] = $this->createParticipants();
        $secondChampionshipId = $this->createChampionship('Téli bajnokság');
        $this->createChampionshipTeam($secondChampionshipId, $team1Id);
        $this->createChampionshipTeam($secondChampionshipId, $team2Id);
        $firstMatchId = $this->createMatch($firstChampionshipId, $team1Id, $team2Id);

        $secondMatchId = $this->createMatch($secondChampionshipId, $team1Id, $team2Id);

        $this->assertGreaterThan($firstMatchId, $secondMatchId);
        $this->assertDatabaseHas('matches', ['id' => $firstMatchId, 'championship_id' => $firstChampionshipId]);
        $this->assertDatabaseHas('matches', ['id' => $secondMatchId, 'championship_id' => $secondChampionshipId]);
    }

    #[Test]
    #[DataProvider('invalidReferences')]
    public function matches_require_existing_championships_and_teams(string $column, ?int $value): void
    {
        [$championshipId, $team1Id, $team2Id] = $this->createParticipants();
        $references = ['championship_id' => $championshipId, 'team1_id' => $team1Id, 'team2_id' => $team2Id];
        $references[$column] = $value;

        $this->expectException(QueryException::class);
        $this->expectExceptionCode(self::SQLSTATE_INTEGRITY_CONSTRAINT_VIOLATION);

        $this->createMatch($references['championship_id'], $references['team1_id'], $references['team2_id']);
    }

    /** @return array<string, array{'championship_id'|'team1_id'|'team2_id', 0|PHP_INT_MAX|null}> */
    public static function invalidReferences(): array
    {
        return [
            'nonexistent championship' => ['championship_id', 0],
            'null championship' => ['championship_id', null],
            'nonexistent first team' => ['team1_id', 0],
            'null first team' => ['team1_id', null],
            'nonexistent second team' => ['team2_id', PHP_INT_MAX],
            'null second team' => ['team2_id', null],
        ];
    }

    #[Test]
    #[DataProvider('teamPositions')]
    public function both_teams_must_participate_in_the_selected_championship(int $position): void
    {
        [$championshipId, $team1Id, $team2Id] = $this->createParticipants();
        $teams = [1 => $team1Id, 2 => $team2Id];
        DB::table('championship_team')->where([
            'championship_id' => $championshipId, 'team_id' => $teams[$position],
        ])->delete();
        $otherChampionshipId = $this->createChampionship('Téli bajnokság');
        $this->createChampionshipTeam($otherChampionshipId, $teams[$position]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage("matches_championship_id_team{$position}_id_foreign");

        $this->createMatch($championshipId, $team1Id, $team2Id);
    }

    #[Test]
    #[DataProvider('teamPositions')]
    public function a_participation_referenced_by_a_match_cannot_be_removed(int $position): void
    {
        [$championshipId, $team1Id, $team2Id] = $this->createParticipants();
        $teams = [1 => $team1Id, 2 => $team2Id];
        $this->createMatch($championshipId, $team1Id, $team2Id);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage("matches_championship_id_team{$position}_id_foreign");

        DB::table('championship_team')->where([
            'championship_id' => $championshipId, 'team_id' => $teams[$position],
        ])->delete();
    }

    /** @return array<string, array{1|2}> */
    public static function teamPositions(): array
    {
        return [
            'first team' => [1],
            'second team' => [2],
        ];
    }

    /** @return array{int, int, int} */
    private function createParticipants(): array
    {
        $championshipId = $this->createChampionship('Őszi bajnokság');
        $team1Id = $this->createTeam('Piros Csapat');
        $team2Id = $this->createTeam('Kék Csapat');
        $this->createChampionshipTeam($championshipId, $team1Id);
        $this->createChampionshipTeam($championshipId, $team2Id);

        return [$championshipId, $team1Id, $team2Id];
    }
}
