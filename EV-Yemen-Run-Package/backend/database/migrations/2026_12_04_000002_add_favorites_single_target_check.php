<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CONSTRAINT = 'chk_favorite_single_target';

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite' || $this->constraintExists()) {
            return;
        }

        DB::statement(<<<'SQL'
            ALTER TABLE favorites
            ADD CONSTRAINT chk_favorite_single_target
            CHECK (
                (car_id IS NOT NULL) +
                (station_id IS NOT NULL) = 1
            )
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite' || ! $this->constraintExists()) {
            return;
        }

        DB::statement('ALTER TABLE favorites DROP CONSTRAINT chk_favorite_single_target');
    }

    private function constraintExists(): bool
    {
        return DB::table('information_schema.check_constraints')
            ->where('constraint_schema', DB::getDatabaseName())
            ->where('table_name', 'favorites')
            ->where('constraint_name', self::CONSTRAINT)
            ->exists();
    }
};
