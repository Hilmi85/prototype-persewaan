<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('recommendation_rules')) {
            return;
        }

        $this->normalizeLegacyData();
        $this->repairOrphanRules();

        /*
         * Project menggunakan MySQL/MariaDB.
         *
         * Migration create terbaru sudah benar untuk instalasi baru.
         * Bagian di bawah memperbaiki database lama yang pernah menjalankan
         * migration saat bundle_id masih nullable dan ON DELETE SET NULL.
         */
        if (!$this->isMySqlFamily()) {
            return;
        }

        $this->dropBundleForeignKeys();

        DB::statement(
            'ALTER TABLE `recommendation_rules`
             MODIFY `rule_name` VARCHAR(255) NOT NULL,
             MODIFY `bundle_id` BIGINT UNSIGNED NOT NULL,
             MODIFY `priority` INT UNSIGNED NOT NULL DEFAULT 1'
        );

        DB::statement(
            'ALTER TABLE `recommendation_rules`
             ADD CONSTRAINT `recommendation_rules_bundle_id_foreign`
             FOREIGN KEY (`bundle_id`)
             REFERENCES `bundles` (`id`)
             ON DELETE RESTRICT'
        );

        $this->addIndexIfMissing(
            'rr_active_priority_idx',
            [
                'is_active',
                'priority',
            ]
        );

        $this->addIndexIfMissing(
            'rr_jenis_acara_idx',
            [
                'jenis_acara',
            ]
        );

        $this->addIndexIfMissing(
            'rr_kategori_adat_idx',
            [
                'kategori_adat',
            ]
        );

        $this->addIndexIfMissing(
            'rr_gender_idx',
            [
                'gender',
            ]
        );

        $this->addIndexIfMissing(
            'rr_butuh_rias_idx',
            [
                'butuh_rias',
            ]
        );

        $this->addIndexIfMissing(
            'rr_budget_idx',
            [
                'budget',
            ]
        );
    }

    public function down(): void
    {
        if (
            !Schema::hasTable('recommendation_rules')
            || !$this->isMySqlFamily()
        ) {
            return;
        }

        $this->dropBundleForeignKeys();

        DB::statement(
            'ALTER TABLE `recommendation_rules`
             MODIFY `bundle_id` BIGINT UNSIGNED NULL'
        );

        DB::statement(
            'ALTER TABLE `recommendation_rules`
             ADD CONSTRAINT `recommendation_rules_bundle_id_foreign`
             FOREIGN KEY (`bundle_id`)
             REFERENCES `bundles` (`id`)
             ON DELETE SET NULL'
        );

        /*
         * Index pencarian, rule_name NOT NULL, dan priority positif
         * sengaja dipertahankan karena tidak merusak data.
         */
    }

    /**
     * Membersihkan data lama sebelum constraint diperketat.
     */
    private function normalizeLegacyData(): void
    {
        foreach ([
            'rule_code',
            'jenis_acara',
            'kategori_adat',
            'gender',
            'budget',
        ] as $column) {
            if (
                !Schema::hasColumn(
                    'recommendation_rules',
                    $column
                )
            ) {
                continue;
            }

            DB::table('recommendation_rules')
                ->whereNotNull($column)
                ->whereRaw(
                    "TRIM(`{$column}`) = ''"
                )
                ->update([
                    $column => null,
                ]);
        }

        /*
         * Migration lama mengizinkan rule_name null.
         * Nama kosong diperbaiki tanpa menghapus record.
         */
        if (
            Schema::hasColumn(
                'recommendation_rules',
                'rule_name'
            )
        ) {
            $rulesWithoutName = DB::table(
                'recommendation_rules'
            )
                ->where(function ($query): void {
                    $query
                        ->whereNull('rule_name')
                        ->orWhereRaw(
                            "TRIM(`rule_name`) = ''"
                        );
                })
                ->get([
                    'id',
                ]);

            foreach ($rulesWithoutName as $rule) {
                DB::table('recommendation_rules')
                    ->where('id', $rule->id)
                    ->update([
                        'rule_name' =>
                            'Rule Legacy #' . $rule->id,

                        'updated_at' => now(),
                    ]);
            }
        }

        /*
         * Priority harus positif.
         */
        if (
            Schema::hasColumn(
                'recommendation_rules',
                'priority'
            )
        ) {
            DB::table('recommendation_rules')
                ->where(function ($query): void {
                    $query
                        ->whereNull('priority')
                        ->orWhere('priority', '<', 1);
                })
                ->update([
                    'priority' => 1,
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Memperbaiki rule lama yang bundle_id-nya sudah menjadi null
     * atau menunjuk bundle yang sudah tidak tersedia.
     *
     * Rule dipindahkan ke Paket Custom lalu dinonaktifkan agar
     * tidak ikut dieksekusi sebelum diperiksa admin.
     */
    private function repairOrphanRules(): void
    {
        if (
            !Schema::hasTable('bundles')
            || !Schema::hasColumn(
                'recommendation_rules',
                'bundle_id'
            )
        ) {
            return;
        }

        $orphanRules = DB::table(
            'recommendation_rules as rules'
        )
            ->leftJoin(
                'bundles',
                'bundles.id',
                '=',
                'rules.bundle_id'
            )
            ->whereNull('bundles.id')
            ->get([
                'rules.id',
                'rules.notes',
            ]);

        if ($orphanRules->isEmpty()) {
            return;
        }

        /*
         * Prioritaskan Paket Custom aktif.
         * Jika tidak ada yang aktif, gunakan Paket Custom nonaktif
         * agar record rule tetap memiliki referensi valid.
         */
        $customBundleId = DB::table('bundles')
            ->where('is_custom', true)
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->value('id');

        if (!$customBundleId) {
            throw new RuntimeException(
                'Batch 2 tidak dapat dilanjutkan karena ditemukan '
                . 'recommendation rule tanpa bundle, sementara Paket Custom '
                . 'belum tersedia. Buat satu bundle dengan is_custom = 1, '
                . 'kemudian jalankan php artisan migrate kembali.'
            );
        }

        $repairMessage =
            '[Migrasi Batch 2] Referensi bundle lama tidak ditemukan. '
            . 'Rule dipindahkan ke Paket Custom dan dinonaktifkan '
            . 'untuk diperiksa admin.';

        foreach ($orphanRules as $rule) {
            $oldNotes = trim(
                (string) ($rule->notes ?? '')
            );

            DB::table('recommendation_rules')
                ->where('id', $rule->id)
                ->update([
                    'bundle_id' => $customBundleId,
                    'is_active' => false,

                    'notes' => $oldNotes === ''
                        ? $repairMessage
                        : $oldNotes
                            . PHP_EOL
                            . $repairMessage,

                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Menghapus seluruh foreign key bundle_id lama.
     */
    private function dropBundleForeignKeys(): void
    {
        foreach (
            $this->bundleForeignKeyNames()
            as $foreignKeyName
        ) {
            $safeName = str_replace(
                '`',
                '``',
                $foreignKeyName
            );

            DB::statement(
                'ALTER TABLE `recommendation_rules` '
                . "DROP FOREIGN KEY `{$safeName}`"
            );
        }
    }

    /**
     * Mengambil nama foreign key bundle_id dari MySQL.
     */
    private function bundleForeignKeyNames(): array
    {
        if (!$this->isMySqlFamily()) {
            return [];
        }

        return collect(
            DB::select(
                'SELECT CONSTRAINT_NAME
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = ?
                   AND TABLE_NAME = ?
                   AND COLUMN_NAME = ?
                   AND REFERENCED_TABLE_NAME IS NOT NULL',
                [
                    DB::getDatabaseName(),
                    'recommendation_rules',
                    'bundle_id',
                ]
            )
        )
            ->pluck('CONSTRAINT_NAME')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Menambahkan index jika belum tersedia.
     */
    private function addIndexIfMissing(
        string $indexName,
        array $columns
    ): void {
        if ($this->indexExists($indexName)) {
            return;
        }

        $columnSql = collect($columns)
            ->map(
                fn (string $column): string =>
                    "`{$column}`"
            )
            ->implode(', ');

        DB::statement(
            "CREATE INDEX `{$indexName}`
             ON `recommendation_rules` ({$columnSql})"
        );
    }

    private function indexExists(
        string $indexName
    ): bool {
        return DB::table(
            'information_schema.STATISTICS'
        )
            ->where(
                'TABLE_SCHEMA',
                DB::getDatabaseName()
            )
            ->where(
                'TABLE_NAME',
                'recommendation_rules'
            )
            ->where(
                'INDEX_NAME',
                $indexName
            )
            ->exists();
    }

    private function isMySqlFamily(): bool
    {
        return in_array(
            DB::connection()->getDriverName(),
            [
                'mysql',
                'mariadb',
            ],
            true
        );
    }
};
