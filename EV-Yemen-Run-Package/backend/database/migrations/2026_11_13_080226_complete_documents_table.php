
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('documents')) {
            return;
        }

        if (Schema::hasColumn('documents', 'id') && ! Schema::hasColumn('documents', 'document_id')) {
            Schema::table('documents', function (Blueprint $table) {
                $table->renameColumn('id', 'document_id');
            });
        }

        Schema::table('documents', function (Blueprint $table) {
            if (! Schema::hasColumn('documents', 'document_type')) {
                $table->string('document_type', 100);
            }

            if (! Schema::hasColumn('documents', 'document_link')) {
                $table->text('document_link');
            }

            if (! Schema::hasColumn('documents', 'submission_date')) {
                $table->date('submission_date');
            }

            if (! Schema::hasColumn('documents', 'user_id')) {
                $table->unsignedBigInteger('user_id');
            }

            $hasUserForeignKey = collect(Schema::getForeignKeys('documents'))
                ->contains(fn (array $foreignKey) =>
                    in_array('user_id', $foreignKey['columns'] ?? [], true)
                    && ($foreignKey['foreign_table'] ?? null) === 'verified_users'
                );

            if (! $hasUserForeignKey && Schema::hasColumn('documents', 'user_id')) {
                $table->foreign('user_id')
                    ->references('user_id')
                    ->on('verified_users')
                    ->cascadeOnDelete();
            }

            $timestamps = array_filter(
                ['created_at', 'updated_at'],
                fn (string $column) => Schema::hasColumn('documents', $column)
            );

            if ($timestamps !== []) {
                $table->dropColumn($timestamps);
            }
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn([
                'document_type',
                'document_link',
                'submission_date',
                'user_id',
            ]);
            $table->timestamps();
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->renameColumn('document_id', 'id');
        });
    }
};
