<?php

namespace App\Http\Controllers;

use App\Models\KategoriMenu;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KategoriMenuController extends Controller
{
    private const MASTER_KATEGORI = [
        'DRINK' => 'Minuman',
        'FOOD' => 'Makanan',
    ];

    public function index(): View
    {
        $kategoriMenus = KategoriMenu::with([
            'menus' => fn ($query) => $query->orderBy('nama'),
        ])->orderBy('nama_kategori')->get();

        $menuTanpaKategori = Menu::whereNull('kategori_menu_id')
            ->orderBy('nama')
            ->get();

        return view('kategori-menu.index', [
            'kategoriMenus' => $kategoriMenus,
            'menuTanpaKategori' => $menuTanpaKategori,
            'kategoriTersedia' => $this->kategoriTersedia(),
        ]);
    }

    public function create(): View
    {
        return view('kategori-menu.form', [
            'kategoriMenu' => null,
            'kategoriTersedia' => $this->kategoriTersedia(),
            'menus' => Menu::orderBy('nama')->get(),
            'menuTerpilih' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        DB::transaction(function () use ($data): void {
            $kategoriMenu = KategoriMenu::create([
                'kode_kategori' => $data['kode_kategori'],
                'nama_kategori' => self::MASTER_KATEGORI[$data['kode_kategori']],
            ]);

            $this->simpanMenuKategori($kategoriMenu, $data['menu_ids'] ?? []);
        });

        return redirect()
            ->route('kategori-menu.index')
            ->with('success', 'Kategori menu berhasil ditambahkan.');
    }

    public function edit(KategoriMenu $kategoriMenu): View
    {
        return view('kategori-menu.form', [
            'kategoriMenu' => $kategoriMenu,
            'kategoriTersedia' => $this->kategoriTersedia($kategoriMenu),
            'menus' => Menu::orderBy('nama')->get(),
            'menuTerpilih' => $kategoriMenu->menus()->pluck('menu.id')->all(),
        ]);
    }

    public function update(Request $request, KategoriMenu $kategoriMenu): RedirectResponse
    {
        $data = $this->validasi($request, $kategoriMenu);

        DB::transaction(function () use ($data, $kategoriMenu): void {
            $kategoriMenu->update([
                'kode_kategori' => $data['kode_kategori'],
                'nama_kategori' => self::MASTER_KATEGORI[$data['kode_kategori']],
            ]);

            $this->simpanMenuKategori($kategoriMenu, $data['menu_ids'] ?? []);
        });

        return redirect()
            ->route('kategori-menu.index')
            ->with('success', 'Kategori menu berhasil diperbarui.');
    }

    public function destroy(KategoriMenu $kategoriMenu): RedirectResponse
    {
        $dapatDihapus = DB::transaction(function () use ($kategoriMenu): bool {
            $kategoriMenu = KategoriMenu::whereKey($kategoriMenu->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($kategoriMenu->menus()->exists()) {
                return false;
            }

            $kategoriMenu->delete();

            return true;
        });

        if (! $dapatDihapus) {
            return redirect()
                ->route('kategori-menu.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh menu.');
        }

        return redirect()
            ->route('kategori-menu.index')
            ->with('success', 'Kategori menu berhasil dihapus.');
    }

    private function validasi(Request $request, ?KategoriMenu $kategoriMenu = null): array
    {
        $data = $request->validate([
            'kode_kategori' => [
                'required',
                'string',
                Rule::in(array_keys(self::MASTER_KATEGORI)),
                Rule::unique('kategori_menu', 'kode_kategori')->ignore($kategoriMenu?->getKey()),
            ],
            'menu_ids' => ['sometimes', 'array'],
            'menu_ids.*' => ['required', 'integer', 'distinct', Rule::exists('menu', 'id')],
        ]);

        $kodeKategori = $data['kode_kategori'];
        $namaKategori = self::MASTER_KATEGORI[$kodeKategori];

        $namaSudahDipakai = KategoriMenu::query()
            ->where('nama_kategori', $namaKategori)
            ->when(
                $kategoriMenu !== null,
                fn ($query) => $query->where('id', '!=', $kategoriMenu->getKey())
            )
            ->exists();

        if ($namaSudahDipakai) {
            throw ValidationException::withMessages([
                'kode_kategori' => 'Kategori dari master resmi tersebut sudah terdaftar.',
            ]);
        }

        return $data;
    }

    private function kategoriTersedia(?KategoriMenu $kategoriMenu = null): array
    {
        $query = KategoriMenu::query();

        if ($kategoriMenu !== null) {
            $query->where('id', '!=', $kategoriMenu->getKey());
        }

        $kodeTerpakai = $query->pluck('kode_kategori')->all();

        return array_diff_key(self::MASTER_KATEGORI, array_flip($kodeTerpakai));
    }

    private function simpanMenuKategori(KategoriMenu $kategoriMenu, array $menuIds): void
    {
        $menuLama = Menu::where('kategori_menu_id', $kategoriMenu->getKey());

        if ($menuIds !== []) {
            $menuLama->whereNotIn('id', $menuIds);
        }

        $menuLama->update(['kategori_menu_id' => null]);

        if ($menuIds !== []) {
            Menu::whereIn('id', $menuIds)->update([
                'kategori_menu_id' => $kategoriMenu->getKey(),
            ]);
        }
    }
}
