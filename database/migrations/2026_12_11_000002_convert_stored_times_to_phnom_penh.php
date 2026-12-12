<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const HOUR_OFFSET = 7;

    public function up(): void
    {
        $this->shiftColumns(self::HOUR_OFFSET);
    }

    public function down(): void
    {
        $this->shiftColumns(-self::HOUR_OFFSET);
    }

    private function shiftColumns(int $hours): void
    {
        $columns = [
            'users' => ['email_verified_at', 'created_at', 'updated_at'],
            'courses' => ['created_at', 'updated_at'],
            'attendance_sessions' => ['starts_at', 'ends_at', 'created_at', 'updated_at'],
            'attendances' => ['checked_at', 'created_at', 'updated_at'],
            'leave_requests' => ['created_at', 'updated_at'],
            'staff_attendances' => ['check_in', 'check_out'],
            'audit_logs' => ['created_at', 'updated_at'],
        ];

        foreach ($columns as $table => $tableColumns) {
            foreach ($tableColumns as $column) {
                $this->shiftColumn($table, $column, $hours);
            }
        }
    }

    private function shiftColumn(string $table, string $column, int $hours): void
    {
        $driver = DB::connection()->getDriverName();
        $quotedColumn = match ($driver) {
            'sqlite' => '"'.$column.'"',
            'mysql', 'mariadb' => '`'.$column.'`',
            'pgsql' => '"'.$column.'"',
            'sqlsrv' => '['.$column.']',
            default => throw new RuntimeException("Unsupported database driver: {$driver}"),
        };

        $expression = match ($driver) {
            'sqlite' => "datetime({$quotedColumn}, '".$this->sqliteModifier($hours)."')",
            'mysql', 'mariadb' => "DATE_ADD({$quotedColumn}, INTERVAL {$hours} HOUR)",
            'pgsql' => "{$quotedColumn} + INTERVAL '{$hours} hours'",
            'sqlsrv' => "DATEADD(hour, {$hours}, {$quotedColumn})",
        };

        DB::table($table)
            ->whereNotNull($column)
            ->update([$column => DB::raw($expression)]);
    }

    private function sqliteModifier(int $hours): string
    {
        return ($hours > 0 ? '+' : '').$hours.' hours';
    }
};
