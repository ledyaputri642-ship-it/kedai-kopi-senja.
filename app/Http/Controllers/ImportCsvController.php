<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ImportCsvController extends Controller
{
    public function index()
    {
        return view('import-csv.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bahan' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'menu' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'resep' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $directory = 'imports/'.Str::uuid();
        $storage = Storage::disk('local');

        $storage->makeDirectory($directory.'/Data_Awal');

        try {
            foreach ([
                'bahan' => 'bahan.csv',
                'menu' => 'menu.csv',
                'resep' => 'resep.csv',
            ] as $field => $filename) {
                $validated[$field]->storeAs(
                    $directory.'/Data_Awal',
                    $filename,
                    'local'
                );
            }

            $sourceDirectory = $storage->path($directory);
            $import = new OfficialCsvImportAction($sourceDirectory);
            $summary = $import->handle();

            return back()
                ->with('success', 'Import data CSV berhasil diproses.')
                ->with('import_summary', $summary);
        } catch (InvalidArgumentException $exception) {
            return back()
                ->with('error', $exception->getMessage())
                ->with('import_summary', isset($import)
                    ? $import->failureSummary()
                    : null);
        } catch (QueryException $exception) {
            Log::error('Import CSV melalui dashboard gagal.', [
                'exception_class' => $exception::class,
            ]);

            return back()
                ->with('error', 'Import gagal. Seluruh perubahan database telah dibatalkan.')
                ->with('import_summary', isset($import)
                    ? $import->failureSummary()
                    : null);
        } finally {
            $storage->deleteDirectory($directory);
        }
    }
}
