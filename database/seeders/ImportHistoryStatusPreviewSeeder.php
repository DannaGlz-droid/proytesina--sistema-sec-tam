<?php

namespace Database\Seeders;

use App\Models\ImportDifference;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ImportHistoryStatusPreviewSeeder extends Seeder
{
    private const FILE_PREFIX = 'DEMO HISTORIAL - ';

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->removePreviousPreview();

            $user = User::query()->firstOrFail();

            $pendingImport = $this->createImport($user->id, 'pendientes por atender.xlsx', [
                'rows_total' => 10,
                'rows_imported' => 3,
                'rows_failed' => 2,
                'rows_skipped_duplicates' => 1,
                'rows_changed_existing' => 4,
                'created_at' => now()->subMinutes(4),
            ]);
            $this->createFailedRecords($pendingImport, ['pending', 'pending']);
            $this->createDifferences($pendingImport, ['pending', 'pending', 'pending', 'pending'], $user->id);

            $mixedImport = $this->createImport($user->id, 'seguimiento mixto.xlsx', [
                'rows_total' => 13,
                'rows_imported' => 6,
                'rows_failed' => 2,
                'rows_skipped_duplicates' => 1,
                'rows_changed_existing' => 3,
                'created_at' => now()->subMinutes(3),
            ]);
            $this->createFailedRecords($mixedImport, ['pending', 'corrected', 'imported', 'imported', 'discarded']);
            $this->createDifferences($mixedImport, ['pending', 'applied', 'kept'], $user->id);

            $completedImport = $this->createImport($user->id, 'todo atendido.xlsx', [
                'rows_total' => 10,
                'rows_imported' => 6,
                'rows_failed' => 0,
                'rows_skipped_duplicates' => 1,
                'rows_changed_existing' => 2,
                'created_at' => now()->subMinutes(2),
            ]);
            $this->createFailedRecords($completedImport, ['imported', 'imported', 'imported', 'discarded']);
            $this->createDifferences($completedImport, ['applied', 'kept'], $user->id);

            $this->createImport($user->id, 'solo agregados.xlsx', [
                'rows_total' => 8,
                'rows_imported' => 8,
                'rows_failed' => 0,
                'rows_skipped_duplicates' => 0,
                'rows_changed_existing' => 0,
                'created_at' => now()->subMinute(),
            ]);

            $this->command?->info('Se crearon 4 importaciones de demostración para el historial.');
        });
    }

    private function createImport(int $userId, string $name, array $attributes): int
    {
        $createdAt = $attributes['created_at'] ?? now();

        return DB::table('imports')->insertGetId([
            'user_id' => $userId,
            'original_name' => self::FILE_PREFIX . $name,
            'status' => 'completed',
            'rows_total' => $attributes['rows_total'],
            'rows_imported' => $attributes['rows_imported'],
            'rows_failed' => $attributes['rows_failed'],
            'rows_skipped_duplicates' => $attributes['rows_skipped_duplicates'],
            'rows_changed_existing' => $attributes['rows_changed_existing'],
            'record_trace_complete' => false,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    private function createFailedRecords(int $importId, array $statuses): void
    {
        foreach ($statuses as $index => $status) {
            $row = [
                'folio' => 'DEMO-F-' . $importId . '-' . ($index + 1),
                'nombre' => 'Registro',
                'primer_apellido' => 'Demostración',
            ];

            DB::table('failed_import_records')->insert([
                'import_id' => $importId,
                'original_row_data' => json_encode($row, JSON_UNESCAPED_UNICODE),
                'error_message' => 'Folio: formato inválido.',
                'error_details' => json_encode(['Folio: formato inválido.'], JSON_UNESCAPED_UNICODE),
                'corrected_data' => in_array($status, ['corrected', 'imported'], true)
                    ? json_encode(array_replace($row, ['folio' => 'DEMO-C-' . $importId . '-' . ($index + 1)]), JSON_UNESCAPED_UNICODE)
                    : null,
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function createDifferences(int $importId, array $statuses, int $userId): void
    {
        foreach ($statuses as $index => $status) {
            $resolved = $status !== 'pending';
            $previous = ['name' => 'Persona Demo', 'cie_cause_code' => 'X599'];
            $proposed = ['name' => 'Persona Demo', 'cie_cause_code' => 'W100'];

            ImportDifference::create([
                'import_id' => $importId,
                'death_id' => null,
                'source_import_id' => null,
                'gov_folio' => 'DEMO-D-' . $importId . '-' . ($index + 1),
                'previous_values' => $previous,
                'proposed_values' => $proposed,
                'changed_fields' => ['cie_cause_code'],
                'status' => $status,
                'field_decisions' => $resolved ? ['cie_cause_code' => $status === 'kept' ? 'keep' : 'apply'] : null,
                'resolved_by_user_id' => $resolved ? $userId : null,
                'resolved_at' => $resolved ? now() : null,
            ]);
        }
    }

    private function removePreviousPreview(): void
    {
        DB::table('imports')
            ->where('original_name', 'like', self::FILE_PREFIX . '%')
            ->delete();
    }
}
