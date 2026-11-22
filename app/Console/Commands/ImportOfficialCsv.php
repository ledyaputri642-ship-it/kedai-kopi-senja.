<?php

namespace App\Console\Commands;

use App\Http\Controllers\OfficialCsvImportAction;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class ImportOfficialCsv extends Command
{
    protected $signature = 'ukk:import-csv';

    protected $description = 'Impor data awal resmi UKK Varian C melalui terminal';

    public function handle(OfficialCsvImportAction $import): int
    {
        try {
            $summary = $import->handle();
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());
            $this->displaySummary($import->failureSummary());

            return self::FAILURE;
        } catch (QueryException $exception) {
            Log::error('Impor CSV resmi gagal; transaksi database dibatalkan.', [
                'exception_class' => $exception::class,
            ]);

            $this->error('Impor gagal. Seluruh perubahan telah dibatalkan.');
            $this->displaySummary($import->failureSummary());

            return self::FAILURE;
        }

        $this->info('Impor tiga CSV resmi berhasil diproses.');
        $this->displaySummary($summary);
        $this->displayDetails($summary);

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    private function displaySummary(array $summary): void
    {
        $rows = [];

        foreach ([
            'bahan' => 'Bahan',
            'menu' => 'Menu',
            'resep' => 'Komposisi Resep',
            'total' => 'Total',
        ] as $key => $label) {
            $rows[] = [
                $label,
                $summary[$key]['berhasil'],
                $summary[$key]['dilewati'],
                $summary[$key]['gagal'],
            ];
        }

        $this->table(['Jenis Data', 'Berhasil', 'Dilewati', 'Gagal'], $rows);
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    private function displayDetails(array $summary): void
    {
        foreach ($summary['informasi'] ?? [] as $information) {
            $this->line("Informasi: {$information}");
        }

        foreach ($summary['perlu_ditinjau'] ?? [] as $review) {
            $this->warn($review);
        }
    }
}
