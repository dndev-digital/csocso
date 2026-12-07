<?php

namespace Tests\Feature;

use App\Models\Championship;
use App\Models\Team;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ConcurrentResultsTest extends TestCase
{
    use DatabaseMigrations;

    #[Test]
    public function simultaneous_result_submissions_save_once_and_return_a_validation_error(): void
    {
        Team::factory()->withPlayers()->count(2)->create();
        $id = $this->postJson('/api/championships', ['name' => 'Párhuzamos'])->assertCreated()->json('data.id');
        $championship = Championship::findOrFail($id);
        $game = $championship->matches()->firstOrFail();
        $payload = ['championship_id' => $championship->id, 'team1_id' => $game->team1_id, 'team2_id' => $game->team2_id, 'played_at' => '2026-12-07', 'score' => '10:0'];
        $config = config('database.connections.mysql');
        $script = <<<'CODE'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
config(['database.default' => 'mysql', 'database.connections.mysql' => json_decode($argv[1], true), 'cache.default' => 'array', 'session.driver' => 'array']);
echo "ready\n";
flush();
fgets(STDIN);
$request = Illuminate\Http\Request::create('/api/results', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], $argv[2]);
$response = $kernel->handle($request);
echo $response->getStatusCode();
$kernel->terminate($request, $response);
CODE;
        $processes = [];
        $channels = [];
        DB::beginTransaction();
        Championship::whereKey($id)->lockForUpdate()->firstOrFail();
        try {
            for ($index = 0; $index < 2; $index++) {
                $process = proc_open([PHP_BINARY, '-r', $script, json_encode($config, JSON_THROW_ON_ERROR), json_encode($payload, JSON_THROW_ON_ERROR)], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, base_path());
                $this->assertIsResource($process);
                stream_set_timeout($pipes[1], 10);
                $processes[] = $process;
                $channels[] = $pipes;
                $this->assertSame("ready\n", fgets($pipes[1]));
            }
            foreach ($channels as $pipes) {
                fwrite($pipes[0], "start\n");
                fclose($pipes[0]);
            }
            usleep(150000);
        } finally {
            DB::commit();
        }
        $statuses = [];
        foreach ($processes as $index => $process) {
            $pipes = $channels[$index];
            $statuses[] = (int) stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $this->assertSame(0, proc_close($process), $stderr);
        }
        sort($statuses);
        $this->assertSame([200, 422], $statuses);
        $this->assertDatabaseCount('matches', 1);
        $this->assertDatabaseHas('matches', ['id' => $game->id, 'goals1' => 10, 'goals2' => 0]);
    }
}
