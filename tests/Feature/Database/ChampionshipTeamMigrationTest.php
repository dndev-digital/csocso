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
use Tests\CreatesTeams;
use Tests\TestCase;

class ChampionshipTeamMigrationTest extends TestCase
{
    use CreatesChampionships;
    use CreatesChampionshipTeams;
    use CreatesTeams;
    use LazilyRefreshDatabase;

    #[Test]
    public function a_team_can_be_linked_to_a_championship(): void
    {
        $championshipId = $this->createChampionship('Őszi bajnokság');
        $teamId = $this->createTeam('Piros Csapat');

        $this->createChampionshipTeam($championshipId, $teamId);

        $this->assertDatabaseHas('championship_team', [
            'championship_id' => $championshipId, 'team_id' => $teamId,
        ]);
    }

    #[Test]
    public function a_championship_can_have_multiple_teams(): void
    {
        $championshipId = $this->createChampionship('Őszi bajnokság');
        $firstTeamId = $this->createTeam('Piros Csapat');
        $secondTeamId = $this->createTeam('Kék Csapat');
        $this->createChampionshipTeam($championshipId, $firstTeamId);

        $this->createChampionshipTeam($championshipId, $secondTeamId);

        $this->assertDatabaseHas('championship_team', [
            'championship_id' => $championshipId, 'team_id' => $firstTeamId,
        ]);
        $this->assertDatabaseHas('championship_team', [
            'championship_id' => $championshipId, 'team_id' => $secondTeamId,
        ]);
    }

    #[Test]
    public function a_team_can_participate_in_multiple_championships(): void
    {
        $firstChampionshipId = $this->createChampionship('Őszi bajnokság');
        $secondChampionshipId = $this->createChampionship('Téli bajnokság');
        $teamId = $this->createTeam('Piros Csapat');
        $this->createChampionshipTeam($firstChampionshipId, $teamId);

        $this->createChampionshipTeam($secondChampionshipId, $teamId);

        $this->assertDatabaseHas('championship_team', [
            'championship_id' => $firstChampionshipId, 'team_id' => $teamId,
        ]);
        $this->assertDatabaseHas('championship_team', [
            'championship_id' => $secondChampionshipId, 'team_id' => $teamId,
        ]);
    }

    #[Test]
    public function a_team_cannot_be_linked_to_the_same_championship_twice(): void
    {
        $championshipId = $this->createChampionship('Őszi bajnokság');
        $teamId = $this->createTeam('Piros Csapat');
        $this->createChampionshipTeam($championshipId, $teamId);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createChampionshipTeam($championshipId, $teamId);
    }

    #[Test]
    #[DataProvider('invalidReferences')]
    public function participation_requires_existing_championships_and_teams(string $column, ?int $value): void
    {
        $participation = [
            'championship_id' => $this->createChampionship('Őszi bajnokság'),
            'team_id' => $this->createTeam('Piros Csapat'),
        ];
        $participation[$column] = $value;

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23000');

        $this->createChampionshipTeam($participation['championship_id'], $participation['team_id']);
    }

    /** @return array<string, array{'championship_id'|'team_id', 0|null}> */
    public static function invalidReferences(): array
    {
        return [
            'nonexistent championship' => ['championship_id', 0],
            'nonexistent team' => ['team_id', 0],
            'null championship' => ['championship_id', null],
            'null team' => ['team_id', null],
        ];
    }

    #[Test]
    public function a_championship_with_participating_teams_cannot_be_deleted(): void
    {
        $championshipId = $this->createChampionship('Őszi bajnokság');
        $teamId = $this->createTeam('Piros Csapat');
        $this->createChampionshipTeam($championshipId, $teamId);

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23000');

        DB::table('championships')->where('id', $championshipId)->delete();
    }

    #[Test]
    public function a_team_participating_in_a_championship_cannot_be_deleted(): void
    {
        $championshipId = $this->createChampionship('Őszi bajnokság');
        $teamId = $this->createTeam('Piros Csapat');
        $this->createChampionshipTeam($championshipId, $teamId);

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23000');

        DB::table('teams')->where('id', $teamId)->delete();
    }

    #[Test]
    public function removing_a_participation_without_matches_keeps_the_championship_and_team(): void
    {
        $championshipId = $this->createChampionship('Őszi bajnokság');
        $teamId = $this->createTeam('Piros Csapat');
        $this->createChampionshipTeam($championshipId, $teamId);

        DB::table('championship_team')->where([
            'championship_id' => $championshipId, 'team_id' => $teamId,
        ])->delete();

        $this->assertDatabaseMissing('championship_team', [
            'championship_id' => $championshipId, 'team_id' => $teamId,
        ]);
        $this->assertDatabaseHas('championships', ['id' => $championshipId]);
        $this->assertDatabaseHas('teams', ['id' => $teamId]);
    }
}
