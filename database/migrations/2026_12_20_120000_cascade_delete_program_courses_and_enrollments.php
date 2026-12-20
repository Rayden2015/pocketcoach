<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Align FKs with coach UI: deleting a program removes nested courses;
     * deleting a program/course removes enrollments that granted access to them.
     *
     * Fresh installs already get cascade from updated earlier migrations; this
     * repairs databases that still have nullOnDelete from the optional-program change.
     */
    public function up(): void
    {
        $this->repointForeignKey('courses', 'program_id', 'programs', cascade: true);
        $this->repointForeignKey('enrollments', 'program_id', 'programs', cascade: true);
        $this->repointForeignKey('enrollments', 'course_id', 'courses', cascade: true);
    }

    public function down(): void
    {
        $this->repointForeignKey('courses', 'program_id', 'programs', cascade: false);
        $this->repointForeignKey('enrollments', 'program_id', 'programs', cascade: false);
        $this->repointForeignKey('enrollments', 'course_id', 'courses', cascade: false);
    }

    private function repointForeignKey(string $table, string $column, string $references, bool $cascade): void
    {
        $driver = Schema::getConnection()->getDriverName();

        // SQLite rebuilds FKs via the earlier migrations on RefreshDatabase; skip
        // in-place ALTER which SQLite does not support reliably here.
        if ($driver === 'sqlite') {
            return;
        }

        $this->dropForeignKeyIfExists($table, $column);

        Schema::table($table, function (Blueprint $blueprint) use ($column, $references, $cascade): void {
            $foreign = $blueprint->foreign($column)->references('id')->on($references);
            if ($cascade) {
                $foreign->cascadeOnDelete();
            } else {
                $foreign->nullOnDelete();
            }
        });
    }

    private function dropForeignKeyIfExists(string $table, string $column): void
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $database = $connection->getDatabaseName();
            $row = DB::selectOne(
                'SELECT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?
                 AND REFERENCED_TABLE_NAME IS NOT NULL
                 LIMIT 1',
                [$database, $table, $column]
            );

            if ($row !== null && isset($row->name) && $row->name !== '') {
                DB::statement('ALTER TABLE `'.$table.'` DROP FOREIGN KEY `'.$row->name.'`');
            }

            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column): void {
            $blueprint->dropForeign([$column]);
        });
    }
};
