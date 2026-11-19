<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResepController extends Controller
{
    public function index(): View
    {
        $menus = Menu::with(['resep.bahan'])
            ->orderBy('nama')
            ->get();

        foreach ($menus as $menu) {
            $menu->setAttribute(
                'hpp',
                round(
                    $menu->resep
                        ->where('aktif', true)
                        ->sum(fn (Resep $resep): float => $resep->biaya()),
                    2
                )
            );
        }

        return view('resep.index', compact('menus'));
    }

    public function create(Request $request): View
    {
        return view('resep.create', [
            'menus' => Menu::orderBy('nama')->get(),
            'bahan' => Bahan::orderBy('nama')->get(),
            'selectedMenuId' => $request->query('menu_id'),
            'komposisi' => old('komposisi', [['bahan_id' => '', 'jumlah' => '']]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'menu_id' => ['required', 'integer', Rule::exists('menu', 'id')],
            'komposisi' => ['required', 'array', 'min:1'],
            'komposisi.*.bahan_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('bahan', 'id'),
            ],
            'komposisi.*.jumlah' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'max:9999999999.99',
            ],
        ]);

        DB::transaction(function () use ($data): void {
            foreach ($data['komposisi'] as $baris) {
                Resep::create([
                    'menu_id' => $data['menu_id'],
                    'bahan_id' => $baris['bahan_id'],
                    'jumlah' => $baris['jumlah'],
                ]);
            }
        });

        return redirect()
            ->route('resep.index')
            ->with('success', 'Resep berhasil ditambahkan.');
    }

    public function edit(Resep $resep): View
    {
        $resep->load('bahan');

        return view('resep.edit', [
            'resep' => $resep,
            'bahan' => Bahan::orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, Resep $resep): RedirectResponse
    {
        $data = $request->validate([
            'bahan_id' => [
                'required',
                'integer',
                Rule::exists('bahan', 'id'),
                Rule::unique('resep', 'bahan_id')
                    ->where('menu_id', $resep->menu_id)
                    ->ignore($resep->getKey()),
            ],
            'jumlah' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'max:9999999999.99',
            ],
        ]);

        $resep->update($data);

        return redirect()
            ->route('resep.index')
            ->with('success', 'Komposisi resep berhasil diperbarui.');
    }

    public function toggleStatus(Resep $resep): RedirectResponse
    {
        $resep->update([
            'aktif' => ! $resep->aktif,
        ]);

        return redirect()
            ->route('resep.index')
            ->with('success', 'Status komposisi resep berhasil diperbarui.');
    }
}
