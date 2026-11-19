<?php

namespace App\Console\Commands;

use App\Http\Controllers\OfficialCsvImportAction;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class ImportOfficialCsv extends Command
{
    protected $signature = 'ukk:import-csv {manager_email : Email akun Manajer yang mencatat stok impor}';

    protected $description = 'Impor data awal resmi UKK Varian C melalui terminal';

    public function handle(OfficialCsvImportAction $import): int
    {
        $manager = User::query()
            ->where('email', $this->argument('manager_email'))
            ->where('role', 'manajer')
            ->first();

        if ($manager === null) {
            $this->error('Email harus terdaftar sebagai akun Manajer.');

            return self::FAILURE;
        }

        try {
            $summary = $import->handle((int) $manager->getKey());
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

        $this->info('Impor CSV resmi berhasil diproses.');
        $this->displaySummary($summary);

        return self::SUCCESS;
    }

    /**
     * @param  array<string, array{berhasil: int, dilewati: int, gagal: int}>  $summary
     */
    private function displaySummary(array $summary): void
    {
        $rows = [];

        foreach ([
            'kategori_menu' => 'Kategori Menu',
            'bahan' => 'Bahan',
            'menu' => 'Menu',
            'resep' => 'Komposisi Resep',
            'stok' => 'Stok Demo',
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
}
