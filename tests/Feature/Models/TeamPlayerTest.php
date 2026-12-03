<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use App\Models\Player;
use App\Models\Team;
use App\Models\TeamPlayer;
use App\PlayerRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TeamPlayerTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    #[DataProvider('roles')]
    public function membership_roles_are_saved_as_strings_and_loaded_as_enums(PlayerRole $role): void
    {
        $team = Team::factory()->create();
        $player = Player::factory()->create();

        $team->players()->attach($player, ['role' => $role]);

        $membership = $team->players()->sole()->getRelation('pivot');
        $inverseMembership = $player->teams()->sole()->getRelation('pivot');
        $this->assertInstanceOf(TeamPlayer::class, $membership);
        $this->assertInstanceOf(TeamPlayer::class, $inverseMembership);
        $this->assertSame($role, $membership->role);
        $this->assertSame($role, $inverseMembership->role);
        $this->assertDatabaseHas('team_player', [
            'team_id' => $team->id,
            'player_id' => $player->id,
            'role' => $role->value,
        ]);
        $this->assertSame($role->value, $membership->toArray()['role']);
    }

    /** @return array<string, array{PlayerRole}> */
    public static function roles(): array
    {
        return [
            'goalkeeper' => [PlayerRole::Goalkeeper],
            'striker' => [PlayerRole::Striker],
        ];
    }
}
