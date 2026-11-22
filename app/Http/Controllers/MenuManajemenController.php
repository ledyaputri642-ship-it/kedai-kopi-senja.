<?php

namespace App\Http\Controllers;

use App\Actions\PerbaruiKetersediaanMenu;
use App\Models\KategoriMenu;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuManajemenController extends Controller
{
    private const MASTER_KATEGORI = ['DRINK', 'FOOD'];

    public function index(PerbaruiKetersediaanMenu $ketersediaanMenu): View
    {
        $ketersediaanMenu->handle();

        $menus = Menu::with('kategoriMenu')
            ->orderBy('nama')
            ->get();

        $kategoriMenus = KategoriMenu::withCount('menus')->orderBy('nama_kategori')->get();

        return view('data-menu.index', compact('menus', 'kategoriMenus'));
    }

    public function create(): View
    {
        return view('data-menu.form', [
            'menu' => null,
            'kategoriMenus' => $this->kategoriResmi(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Menu::create($this->validasi($request));

        return redirect()
            ->route('data-menu.index')
            ->with('success', 'Menu berhasil ditambahkan.');
    }

    public function edit(Menu $menu): View
    {
        return view('data-menu.form', [
            'menu' => $menu,
            'kategoriMenus' => $this->kategoriResmi($menu),
        ]);
    }

    public function update(Request $request, PerbaruiKetersediaanMenu $ketersediaanMenu, Menu $menu): RedirectResponse
    {
        $menu->update($this->validasi($request, $menu));
        $ketersediaanMenu->handle();

        return redirect()
            ->route('data-menu.index')
            ->with('success', 'Menu berhasil diperbarui.');
    }

    private function validasi(Request $request, ?Menu $menu = null): array
    {
        $uniqueKode = Rule::unique('menu', 'kode');

        if ($menu !== null) {
            $uniqueKode->ignore($menu->getKey());
        }

        return $request->validate([
            'kode' => ['required', 'string', 'max:20', $uniqueKode],
            'nama' => ['required', 'string', 'max:255'],
            'kategori_menu_id' => [
                'required',
                'integer',
                Rule::exists('kategori_menu', 'id')
                    ->where(function ($query) use ($menu): void {
                        $query->whereIn('kode_kategori', self::MASTER_KATEGORI)
                            ->where(function ($statusQuery) use ($menu): void {
                                $statusQuery->where('is_active', true);

                                if ($menu?->kategori_menu_id !== null) {
                                    $statusQuery->orWhere('id', $menu->kategori_menu_id);
                                }
                            });
                    }),
            ],
            'harga' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'max:9999999999.99',
            ],
            'is_active' => ['required', 'boolean'],
        ], [
            'kode.required' => 'Kode menu wajib diisi.',
            'kode.unique' => 'Kode menu sudah digunakan.',
            'nama.required' => 'Nama menu wajib diisi.',
            'kategori_menu_id.required' => 'Kategori menu wajib dipilih.',
            'kategori_menu_id.exists' => 'Pilih kategori dari master DRINK atau FOOD.',
            'harga.required' => 'Harga jual wajib diisi.',
            'harga.numeric' => 'Harga jual harus berupa angka.',
            'harga.decimal' => 'Harga jual maksimal memiliki dua angka desimal.',
            'harga.gt' => 'Harga jual harus lebih dari nol.',
            'is_active.required' => 'Status aktivasi manual wajib dipilih.',
            'is_active.boolean' => 'Status aktivasi manual tidak valid.',
        ]);
    }

    private function kategoriResmi(?Menu $menu = null): Collection
    {
        return KategoriMenu::query()
            ->whereIn('kode_kategori', self::MASTER_KATEGORI)
            ->where(function ($query) use ($menu): void {
                $query->where('is_active', true);

                if ($menu?->kategori_menu_id !== null) {
                    $query->orWhere('id', $menu->kategori_menu_id);
                }
            })
            ->orderBy('nama_kategori')
            ->get();
    }
}
