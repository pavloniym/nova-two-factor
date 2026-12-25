<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use CreateNovaTwoFaTable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\Commons\TestCase;
use UpdateConstraintsCascadeOnDeleteOnTwoFa;

require_once __DIR__.'/../../../database/migrations/2018_12_31_095425_create_nova_twofa_table.php';
require_once __DIR__.'/../../../database/migrations/2023_03_01_093631_update_constraints_cascade_on_delete_on_two_fa.php';

#[CoversClass(CreateNovaTwoFaTable::class)]
#[CoversClass(UpdateConstraintsCascadeOnDeleteOnTwoFa::class)]
final class MigrationsTest extends TestCase
{
    #[Test]
    public function the_initial_migration_creates_and_removes_the_factor_table(): void
    {
        // Arrange
        $migration = new CreateNovaTwoFaTable;

        // Act
        $columns = Schema::getColumnListing('nova_twofa');
        $keys = Schema::getForeignKeys('nova_twofa');
        $migration->down();

        // Assert
        $this->assertContains('recovery', $columns);
        $this->assertContains('google2fa_secret', $columns);
        $this->assertSame('users', $keys[0]['foreign_table']);
        $this->assertFalse(Schema::hasTable('nova_twofa'));
    }

    #[Test]
    public function the_mysql_constraint_migration_adds_and_removes_cascade_delete(): void
    {
        // Arrange
        // SQLite cannot drop a foreign key by name. Compile the actual MySQL statements without connecting.
        DB::setDefaultConnection('mysql');
        $migration = new UpdateConstraintsCascadeOnDeleteOnTwoFa;

        // Act
        $up = DB::pretend(fn () => $migration->up());
        $down = DB::pretend(fn () => $migration->down());

        // Assert
        $this->assertStringContainsString('drop foreign key `nova_twofa_user_id_foreign`', $up[0]['query']);
        $this->assertStringContainsString('references `users` (`id`) on delete cascade', $up[1]['query']);
        $this->assertSame($up[0]['query'], $down[0]['query']);
        $this->assertStringContainsString('references `users` (`id`)', $down[1]['query']);
        $this->assertStringNotContainsString('cascade', $down[1]['query']);
    }
}
