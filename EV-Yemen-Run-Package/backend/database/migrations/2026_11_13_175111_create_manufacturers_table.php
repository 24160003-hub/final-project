<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('manufacturers')) {
            Schema::create('manufacturers', function (Blueprint $table) {
                $table->id('manufacturer_id');
                $table->string('manufacturer_name');
            });
        }


        // These constraints are added here because this migration runs after
        // both cars and models, so all referenced tables now exist on fresh installs.
        if (! $this->foreignKeyExists('models', 'manufacturer_id', 'manufacturers')) {
            Schema::table('models', function (Blueprint $table) {
                $table->foreign('manufacturer_id', 'models_manufacturer_id_foreign')
                    ->references('manufacturer_id')
                    ->on('manufacturers')
                    ->cascadeOnDelete();
            });
        }

        if (! $this->foreignKeyExists('cars', 'model_id', 'models')) {
            Schema::table('cars', function (Blueprint $table) {
                $table->foreign('model_id', 'cars_model_id_foreign')
                    ->references('model_id')
                    ->on('models')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Discover actual constraint names so rollback also handles databases
        // where a foreign key was previously created with a custom name.
        $this->dropForeignKeyIfPresent('cars', 'model_id', 'models');
        $this->dropForeignKeyIfPresent('models', 'manufacturer_id', 'manufacturers');

        Schema::dropIfExists('manufacturers');
    }

    private function foreignKeyExists(
        string $tableName,
        string $columnName,
        string $referencedTable
    ): bool {
        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            if (($foreignKey['foreign_table'] ?? null) === $referencedTable
                && in_array($columnName, $foreignKey['columns'] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    private function dropForeignKeyIfPresent(
        string $tableName,
        string $columnName,
        string $referencedTable
    ): void {
        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            $referencesExpectedTable = ($foreignKey['foreign_table'] ?? null) === $referencedTable;
            $containsExpectedColumn = in_array($columnName, $foreignKey['columns'] ?? [], true);

            if ($referencesExpectedTable && $containsExpectedColumn) {
                $constraintName = $foreignKey['name'];

                Schema::table($tableName, function (Blueprint $table) use ($constraintName) {
                    $table->dropForeign($constraintName);
                });
            }
        }
    }
};
