<?php

namespace Tests\Feature;

use App\Support\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupRestoreTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    private BackupService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = storage_path('framework/testing-backups-'.uniqid());
        File::ensureDirectoryExists($this->directory);

        $databasePath = $this->directory.'/test.sqlite';
        $pdo = new \PDO('sqlite:'.$databasePath);
        $pdo->exec('CREATE TABLE widgets (id INTEGER PRIMARY KEY, name TEXT, active INTEGER, score REAL, note TEXT)');
        $pdo->exec("INSERT INTO widgets (id, name, active, score, note) VALUES (1, 'first', 1, 1.5, NULL)");
        $pdo = null;

        config([
            'database.connections.backuptest' => [
                'driver' => 'sqlite',
                'database' => $databasePath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('backuptest');

        $this->service = new BackupService($this->directory.'/backups', 'backuptest');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_backup_and_restore_roundtrip_on_sqlite(): void
    {
        $path = $this->service->create();

        $this->assertFileExists($path);

        $connection = DB::connection('backuptest');
        $connection->table('widgets')->delete();
        $connection->table('widgets')->insert(['id' => 2, 'name' => 'other', 'active' => 0, 'score' => 2.5, 'note' => 'x']);

        $this->service->restore($path);

        $rows = $connection->table('widgets')->orderBy('id')->get();

        $this->assertCount(1, $rows);
        $this->assertSame('first', $rows[0]->name);
        $this->assertNull($rows[0]->note);
    }

    public function test_list_and_delete_backup(): void
    {
        $path = $this->service->create();

        $listed = $this->service->list();

        $this->assertCount(1, $listed);
        $this->assertSame(basename($path), $listed[0]['name']);
        $this->assertGreaterThan(0, $listed[0]['size']);

        $this->assertTrue($this->service->delete(basename($path)));
        $this->assertFileDoesNotExist($path);
    }

    public function test_prune_removes_old_backups_only(): void
    {
        $old = $this->service->create();
        $new = $this->service->create();
        touch($old, now()->subDays(40)->timestamp);

        $deleted = $this->service->pruneOlderThan(30);

        $this->assertSame(1, $deleted);
        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($new);
    }
}
