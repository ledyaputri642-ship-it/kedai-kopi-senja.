<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InvalidArgumentException;

class OfficialCsvImportController extends Controller
{
    public function index(): View
    {
        return view('import-csv.index', [
            'sourceFiles' => [
                'Data_Awal/bahan.csv',
                'Data_Awal/menu.csv',
                'Data_Awal/resep.csv',
                'Data_Seeder_CSV/master_kategori_menu.csv',
                'Data_Seeder_CSV/seed_stok_demo.csv',
            ],
        ]);
    }

    public function store(OfficialCsvImportAction $import): RedirectResponse
    {
        try {
            $summary = $import->handle((int) auth()->id());
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('import-csv.index')
                ->with('import_error', $exception->getMessage())
                ->with('import_summary', $import->failureSummary());
        } catch (QueryException $exception) {
            Log::error('Impor CSV resmi gagal; transaksi database dibatalkan.', [
                'exception_class' => $exception::class,
            ]);

            return redirect()
                ->route('import-csv.index')
                ->with('import_error', 'Impor gagal. Seluruh perubahan telah dibatalkan.')
                ->with('import_summary', $import->failureSummary());
        }

        return redirect()
            ->route('import-csv.index')
            ->with('success', 'Impor CSV resmi berhasil diproses.')
            ->with('import_summary', $summary);
    }
}
