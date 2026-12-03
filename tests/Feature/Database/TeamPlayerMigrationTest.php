<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\CreatesPlayers;
use Tests\CreatesTeamPlayers;
use Tests\CreatesTeams;
use Tests\TestCase;

class TeamPlayerMigrationTest extends TestCase
{
    use CreatesPlayers;
    use CreatesTeamPlayers;
    use CreatesTeams;
    use LazilyRefreshDatabase;

    private const string ROLE_GOALKEEPER = 'goalkeeper';

    private const string ROLE_STRIKER = 'striker';

    #[Test]
    public function a_team_can_have_a_goalkeeper_and_a_different_striker(): void
    {
        $teamId = $this->createTeam('Piros Csapat');
        $goalkeeperId = $this->createPlayer('Kovács Anna');
        $strikerId = $this->createPlayer('Nagy Béla');

        $this->createTeamPlayer($teamId, $goalkeeperId, self::ROLE_GOALKEEPER);
        $this->createTeamPlayer($teamId, $strikerId, self::ROLE_STRIKER);

        $this->assertDatabaseHas('team_player', [
            'team_id' => $teamId, 'player_id' => $goalkeeperId, 'role' => self::ROLE_GOALKEEPER,
        ]);
        $this->assertDatabaseHas('team_player', [
            'team_id' => $teamId, 'player_id' => $strikerId, 'role' => self::ROLE_STRIKER,
        ]);
    }

    #[Test]
    public function a_player_cannot_belong_to_two_teams(): void
    {
        $firstTeamId = $this->createTeam('Piros Csapat');
        $secondTeamId = $this->createTeam('Kék Csapat');
        $playerId = $this->createPlayer('Kovács Anna');
        $this->createTeamPlayer($firstTeamId, $playerId, self::ROLE_GOALKEEPER);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createTeamPlayer($secondTeamId, $playerId, self::ROLE_STRIKER);
    }

    #[Test]
    public function a_player_cannot_fill_both_roles_in_the_same_team(): void
    {
        $teamId = $this->createTeam('Piros Csapat');
        $playerId = $this->createPlayer('Kovács Anna');
        $this->createTeamPlayer($teamId, $playerId, self::ROLE_GOALKEEPER);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createTeamPlayer($teamId, $playerId, self::ROLE_STRIKER);
    }

    #[Test]
    #[DataProvider('roles')]
    public function two_players_cannot_fill_the_same_role_in_a_team(string $role): void
    {
        $teamId = $this->createTeam('Piros Csapat');
        $firstPlayerId = $this->createPlayer('Kovács Anna');
        $secondPlayerId = $this->createPlayer('Nagy Béla');
        $this->createTeamPlayer($teamId, $firstPlayerId, $role);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->createTeamPlayer($teamId, $secondPlayerId, $role);
    }

    /** @return array<string, array{self::ROLE_GOALKEEPER|self::ROLE_STRIKER}> */
    public static function roles(): array
    {
        return [
            self::ROLE_GOALKEEPER => [self::ROLE_GOALKEEPER],
            self::ROLE_STRIKER => [self::ROLE_STRIKER],
        ];
    }

    #[Test]
    #[DataProvider('invalidReferences')]
    public function memberships_require_existing_teams_and_players(string $column, ?int $value): void
    {
        $membership = [
            'team_id' => $this->createTeam('Piros Csapat'),
            'player_id' => $this->createPlayer('Kovács Anna'),
        ];
        $membership[$column] = $value;

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23000');

        $this->createTeamPlayer($membership['team_id'], $membership['player_id'], self::ROLE_GOALKEEPER);
    }

    /** @return array<string, array{'team_id'|'player_id', 0|null}> */
    public static function invalidReferences(): array
    {
        return [
            'nonexistent team' => ['team_id', 0],
            'nonexistent player' => ['player_id', 0],
            'null team' => ['team_id', null],
            'null player' => ['player_id', null],
        ];
    }

    #[Test]
    #[DataProvider('invalidRoles')]
    public function roles_other_than_goalkeeper_or_striker_are_rejected(?string $role): void
    {
        $teamId = $this->createTeam('Piros Csapat');
        $playerId = $this->createPlayer('Kovács Anna');

        $this->expectException(QueryException::class);

        $this->createTeamPlayer($teamId, $playerId, $role);
    }

    /** @return array<string, array{'defender'|''|null}> */
    public static function invalidRoles(): array
    {
        return [
            'unknown role' => ['defender'],
            'empty role' => [''],
            'null role' => [null],
        ];
    }

    #[Test]
    public function deleting_an_unreferenced_team_removes_memberships_but_keeps_players(): void
    {
        $teamId = $this->createTeam('Piros Csapat');
        $goalkeeperId = $this->createPlayer('Kovács Anna');
        $strikerId = $this->createPlayer('Nagy Béla');
        $this->createTeamPlayer($teamId, $goalkeeperId, self::ROLE_GOALKEEPER);
        $this->createTeamPlayer($teamId, $strikerId, self::ROLE_STRIKER);

        DB::table('teams')->where('id', $teamId)->delete();

        $this->assertDatabaseMissing('teams', ['id' => $teamId]);
        $this->assertDatabaseMissing('team_player', ['team_id' => $teamId]);
        $this->assertDatabaseHas('players', ['id' => $goalkeeperId]);
        $this->assertDatabaseHas('players', ['id' => $strikerId]);
    }

    #[Test]
    public function a_player_assigned_to_a_team_cannot_be_deleted(): void
    {
        $teamId = $this->createTeam('Piros Csapat');
        $playerId = $this->createPlayer('Kovács Anna');
        $this->createTeamPlayer($teamId, $playerId, self::ROLE_GOALKEEPER);

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23000');

        DB::table('players')->where('id', $playerId)->delete();
    }
}
