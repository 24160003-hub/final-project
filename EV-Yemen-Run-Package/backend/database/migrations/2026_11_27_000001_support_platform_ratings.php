<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $existingCheck = $this->ratingConstraintDefinition();
        if ($existingCheck !== null && ! str_contains(strtolower($existingCheck), 'rating_type')) {
            DB::statement('ALTER TABLE ratings DROP CONSTRAINT chk_rating_single_target');
            $existingCheck = null;
        }

        if ($existingCheck !== null) {
            return;
        }

        DB::statement(<<<'SQL'
            ALTER TABLE ratings
            ADD CONSTRAINT chk_rating_single_target
            CHECK (
                (
                    LOWER(TRIM(rating_type)) IN ('platform', 'منصة')
                    AND car_id IS NULL
                    AND service_provider_id IS NULL
                    AND station_id IS NULL
                )
                OR
                (
                    LOWER(TRIM(rating_type)) NOT IN ('platform', 'منصة')
                    AND
                    (car_id IS NOT NULL) +
                    (service_provider_id IS NOT NULL) +
                    (station_id IS NOT NULL) = 1
                )
            )
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $existingCheck = $this->ratingConstraintDefinition();
        if ($existingCheck !== null && str_contains(strtolower($existingCheck), 'rating_type')) {
            DB::statement('ALTER TABLE ratings DROP CONSTRAINT chk_rating_single_target');
            $existingCheck = null;
        }

        if ($existingCheck !== null) {
            return;
        }

        DB::statement(<<<'SQL'
            ALTER TABLE ratings
            ADD CONSTRAINT chk_rating_single_target
            CHECK (
                (car_id IS NOT NULL) +
                (service_provider_id IS NOT NULL) +
                (station_id IS NOT NULL) = 1
            )
        SQL);
    }

    private function ratingConstraintDefinition(): ?string
    {
        $definition = DB::table('information_schema.check_constraints')
            ->where('constraint_schema', DB::getDatabaseName())
            ->where('table_name', 'ratings')
            ->where('constraint_name', 'chk_rating_single_target')
            ->value('check_clause');

        return $definition === null ? null : (string) $definition;
    }
};
