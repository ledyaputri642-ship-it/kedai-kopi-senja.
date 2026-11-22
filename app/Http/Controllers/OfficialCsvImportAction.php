<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OfficialCsvImportAction
{
    private const INGREDIENT_NAME_ALIASES = [
        'biji kopi arabica' => 'biji kopi arabika',
    ];

    private string $sourceDirectory;

    /**
     * @var array<string, int>
     */
    private array $sourceRowCounts = [
        'bahan' => 0,
        'menu' => 0,
        'resep' => 0,
    ];

    public function __construct(?string $sourceDirectory = null)
    {
        $this->sourceDirectory = $sourceDirectory
            ?? database_path('data/UKK_RPL_2026-2027_CSV_Siswa/Varian_C_Kafe');
    }

    /**
     * @return array{
     *     bahan: array{berhasil: int, dilewati: int, gagal: int},
     *     menu: array{berhasil: int, dilewati: int, gagal: int},
     *     resep: array{berhasil: int, dilewati: int, gagal: int},
     *     total: array{berhasil: int, dilewati: int, gagal: int},
     *     informasi: list<string>,
     *     perlu_ditinjau: list<string>
     * }
     */
    public function handle(): array
    {
        $sourceRows = $this->loadSourceRows();

        return DB::transaction(function () use ($sourceRows): array {
            $rows = $this->prepareRows($sourceRows, KategoriMenu::query()->get());
            $inspection = $this->inspectExistingData($rows);

            if ($inspection['conflicts'] !== []) {
                throw new InvalidArgumentException(
                    "Impor dibatalkan sebelum penulisan karena konflik identitas atau relasi:\n- "
                    .implode("\n- ", $inspection['conflicts'])
                );
            }

            $summary = $this->emptySummary();
            $ingredients = $this->importIngredients(
                $rows['bahan'],
                $inspection['ingredients'],
                $summary
            );
            $menus = $this->importMenus(
                $rows['menu'],
                $inspection['menus'],
                $summary
            );
            $review = [];

            $this->importRecipes(
                $rows['resep'],
                $menus,
                $ingredients,
                $summary,
                $inspection['information'],
                $review
            );

            return $this->addTotals(
                $summary,
                $inspection['information'],
                $review
            );
        });
    }

    /**
     * @return array<string, array{berhasil: int, dilewati: int, gagal: int}>
     */
    public function failureSummary(): array
    {
        $summary = $this->emptySummary();
        $failedRows = array_sum($this->sourceRowCounts);

        foreach ($this->sourceRowCounts as $entity => $count) {
            $summary[$entity]['gagal'] = $count;
        }

        $summary['total']['gagal'] = max(1, $failedRows);

        return $summary;
    }

    /**
     * @return array<string, array{berhasil: int, dilewati: int, gagal: int}>
     */
    private function emptySummary(): array
    {
        $summary = [];

        foreach (['bahan', 'menu', 'resep'] as $entity) {
            $summary[$entity] = [
                'berhasil' => 0,
                'dilewati' => 0,
                'gagal' => 0,
            ];
        }

        $summary['total'] = [
            'berhasil' => 0,
            'dilewati' => 0,
            'gagal' => 0,
        ];

        return $summary;
    }

    /**
     * @param  array<string, array{berhasil: int, dilewati: int, gagal: int}>  $summary
     * @param  list<string>  $information
     * @param  list<string>  $review
     * @return array<string, mixed>
     */
    private function addTotals(array $summary, array $information, array $review): array
    {
        foreach (array_keys($summary['total']) as $status) {
            foreach (['bahan', 'menu', 'resep'] as $entity) {
                $summary['total'][$status] += $summary[$entity][$status];
            }
        }

        $summary['informasi'] = $information;
        $summary['perlu_ditinjau'] = $review;

        return $summary;
    }

    /**
     * @return array<string, list<array<string, string>>>
     */
    private function loadSourceRows(): array
    {
        $sources = [];
        $sources['bahan'] = $this->readCsv('Data_Awal', 'bahan.csv', [
            'kode',
            'nama_bahan',
            'stok_awal',
            'satuan',
            'harga_per_satuan',
        ]);
        $this->sourceRowCounts['bahan'] = count($sources['bahan']);

        $sources['menu'] = $this->readCsv('Data_Awal', 'menu.csv', [
            'kode',
            'nama_menu',
            'kategori',
            'harga_jual',
        ]);
        $this->sourceRowCounts['menu'] = count($sources['menu']);

        $sources['resep'] = $this->readCsv('Data_Awal', 'resep.csv', [
            'kode_menu',
            'nama_bahan',
            'takaran',
            'satuan',
        ]);
        $this->sourceRowCounts['resep'] = count($sources['resep']);

        return $sources;
    }

    /**
     * @param  list<string>  $expectedHeader
     * @return list<array<string, string>>
     */
    private function readCsv(string $folder, string $filename, array $expectedHeader): array
    {
        $path = $this->sourceDirectory.DIRECTORY_SEPARATOR.$folder.DIRECTORY_SEPARATOR.$filename;

        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("File CSV tidak ditemukan atau tidak dapat dibaca: {$filename}.");
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new InvalidArgumentException("File CSV gagal dibuka: {$filename}.");
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '\\');

            if (! is_array($header)) {
                throw new InvalidArgumentException("Header CSV kosong: {$filename}.");
            }

            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]) ?? (string) $header[0];
            $header = array_map(fn ($column): string => trim((string) $column), $header);

            if ($header !== $expectedHeader) {
                throw new InvalidArgumentException("Header CSV tidak sesuai format resmi: {$filename}.");
            }

            $rows = [];
            $rowNumber = 1;

            while (($values = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                if ($values === [null]) {
                    continue;
                }

                $rowNumber++;

                if (count($values) !== count($header)) {
                    throw new InvalidArgumentException("Jumlah kolom CSV tidak valid: {$filename}.");
                }

                $row = array_combine($header, array_map(
                    fn ($value): string => trim((string) $value),
                    $values
                ));

                if ($row === false) {
                    throw new InvalidArgumentException("Baris CSV tidak dapat dibaca: {$filename}.");
                }

                $row['_baris'] = (string) $rowNumber;
                $rows[] = $row;
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  array<string, list<array<string, string>>>  $sourceRows
     * @return array{
     *     bahan: list<array<string, string>>,
     *     menu: list<array<string, string>>,
     *     resep: list<array<string, string>>
     * }
     */
    private function prepareRows(array $sourceRows, Collection $categories): array
    {
        $categoriesByName = [];

        foreach ($categories as $category) {
            $categoriesByName[$this->normalizeName($category->nama_kategori)][] = $category;
        }

        $ingredientsByName = [];
        $ingredientCodes = [];
        $normalizedIngredients = [];

        foreach ($sourceRows['bahan'] as $row) {
            $code = $this->requiredValue($row, 'kode', 'bahan.csv');
            $name = $this->requiredValue($row, 'nama_bahan', 'bahan.csv');
            $unit = $this->requiredValue($row, 'satuan', 'bahan.csv');
            $baseUnit = $this->normalizeUnit($unit, 'bahan.csv');
            $stock = $this->number($row['stok_awal'] ?? '', 'stok_awal', 'bahan.csv');
            $price = $this->number($row['harga_per_satuan'] ?? '', 'harga_per_satuan', 'bahan.csv', true);
            $factor = $this->unitFactor($unit);
            $normalizedName = $this->normalizeIngredientName($name);

            if (isset($ingredientsByName[$normalizedName])) {
                throw new InvalidArgumentException('Nama bahan berulang pada bahan.csv.');
            }

            if (isset($ingredientCodes[$code])) {
                throw new InvalidArgumentException('Kode bahan berulang pada bahan.csv.');
            }

            $ingredientsByName[$normalizedName] = $baseUnit;
            $ingredientCodes[$code] = true;
            $normalizedIngredients[] = [
                'kode' => $code,
                'nama' => $name,
                'satuan' => $baseUnit,
                'stok' => $this->decimalString($stock * $factor, 'stok_awal', 'bahan.csv'),
                'harga_per_satuan' => $this->decimalString($price / $factor, 'harga_per_satuan', 'bahan.csv'),
            ];
        }

        $menuCodes = [];
        $menuNames = [];
        $normalizedMenus = [];

        foreach ($sourceRows['menu'] as $row) {
            $code = $this->requiredValue($row, 'kode', 'menu.csv');
            $name = $this->requiredValue($row, 'nama_menu', 'menu.csv');
            $categoryName = $this->requiredValue($row, 'kategori', 'menu.csv');
            $categoryMatches = $categoriesByName[$this->normalizeName($categoryName)] ?? [];

            if (count($categoryMatches) !== 1) {
                throw new InvalidArgumentException(
                    "Kategori menu tidak dapat dipetakan secara unik ke kategori yang sudah ada: {$categoryName}."
                );
            }

            if (isset($menuCodes[$code])) {
                throw new InvalidArgumentException('Kode menu berulang pada menu.csv.');
            }

            $normalizedName = $this->normalizeName($name);

            if (isset($menuNames[$normalizedName])) {
                throw new InvalidArgumentException('Nama menu berulang pada menu.csv.');
            }

            $menuCodes[$code] = true;
            $menuNames[$normalizedName] = true;
            $price = $this->number($row['harga_jual'] ?? '', 'harga_jual', 'menu.csv', true);
            $normalizedMenus[] = [
                'kode' => $code,
                'nama' => $name,
                'kategori_menu_id' => (string) $categoryMatches[0]->getKey(),
                'harga' => $this->decimalString($price, 'harga_jual', 'menu.csv'),
            ];
        }

        $menuNamesByCode = [];

        foreach ($normalizedMenus as $menu) {
            $menuNamesByCode[$menu['kode']] = $menu['nama'];
        }

        $normalizedRecipes = [];
        $recipeKeys = [];

        foreach ($sourceRows['resep'] as $row) {
            $menuCode = $this->requiredValue($row, 'kode_menu', 'resep.csv');
            $ingredientName = $this->requiredValue($row, 'nama_bahan', 'resep.csv');
            $unit = $this->requiredValue($row, 'satuan', 'resep.csv');
            $baseUnit = $this->normalizeUnit($unit, 'resep.csv');
            $quantity = $this->number($row['takaran'] ?? '', 'takaran', 'resep.csv', true);

            if (! isset($menuCodes[$menuCode])) {
                throw new InvalidArgumentException(
                    "Kode menu resep tidak ditemukan pada menu.csv pada baris {$row['_baris']}: {$menuCode}."
                );
            }

            $normalizedIngredientName = $this->normalizeIngredientName($ingredientName);

            if (
                isset($ingredientsByName[$normalizedIngredientName])
                && $ingredientsByName[$normalizedIngredientName] !== $baseUnit
            ) {
                throw new InvalidArgumentException(
                    "Satuan resep tidak sesuai dengan bahan master pada baris {$row['_baris']}: {$ingredientName}."
                );
            }

            $recipeKey = $menuCode.'|'.$normalizedIngredientName;

            if (isset($recipeKeys[$recipeKey])) {
                throw new InvalidArgumentException(
                    "Resep menu-bahan berulang pada resep.csv baris {$row['_baris']}."
                );
            }

            $recipeKeys[$recipeKey] = true;
            $normalizedRecipes[] = [
                'kode_menu' => $menuCode,
                'nama_menu' => $menuNamesByCode[$menuCode],
                'nama_bahan' => $normalizedIngredientName,
                'jumlah' => $this->decimalString($quantity * $this->unitFactor($unit), 'takaran', 'resep.csv'),
                'satuan' => $baseUnit,
                '_baris' => $row['_baris'],
            ];
        }

        return [
            'bahan' => $normalizedIngredients,
            'menu' => $normalizedMenus,
            'resep' => $normalizedRecipes,
        ];
    }

    /**
     * @param  array{bahan: list<array<string, string>>, menu: list<array<string, string>>, resep: list<array<string, string>>}  $rows
     * @return array{
     *     ingredients: array<string, Bahan>,
     *     menus: array<string, Menu>,
     *     information: list<string>,
     *     conflicts: list<string>
     * }
     */
    private function inspectExistingData(array $rows): array
    {
        $information = [];
        $conflicts = [];
        $ingredientsByCode = [];
        $ingredientsByName = [];

        foreach (Bahan::query()->get() as $ingredient) {
            $ingredientsByCode[$ingredient->kode] = $ingredient;
            $ingredientsByName[$this->normalizeIngredientName($ingredient->nama)][] = $ingredient;
        }

        $ingredientMatches = [];

        foreach ($rows['bahan'] as $row) {
            $code = $row['kode'];
            $normalizedName = $this->normalizeIngredientName($row['nama']);
            $nameMatches = $ingredientsByName[$normalizedName] ?? [];
            $ingredient = $ingredientsByCode[$code] ?? null;

            if (count($nameMatches) > 1) {
                $candidateCodes = implode(', ', array_map(
                    fn (Bahan $candidate): string => $candidate->kode,
                    $nameMatches
                ));
                $conflicts[] = "Nama bahan {$row['nama']} cocok dengan beberapa kode yang sudah ada: {$candidateCodes}.";

                continue;
            }

            if ($ingredient !== null) {
                if ($this->normalizeIngredientName($ingredient->nama) !== $normalizedName) {
                    $conflicts[] = "Kode bahan {$code} sudah digunakan untuk {$ingredient->nama}, bukan {$row['nama']}.";

                    continue;
                }

                if ($ingredient->satuanDasar() !== $row['satuan']) {
                    $conflicts[] = "Satuan dasar bahan {$code} tidak cocok dengan satuan resmi {$row['satuan']}.";

                    continue;
                }

                $ingredientMatches[$code] = $ingredient;
                $this->reportIngredientDifferences($row, $ingredient, $information);

                if ($ingredient->satuan !== $row['satuan']) {
                    $information[] = "Bahan {$row['nama']}: satuan tersimpan {$ingredient->satuan} memiliki satuan dasar yang sama; satuan tersimpan dipertahankan.";
                }

                continue;
            }

            if ($nameMatches !== []) {
                $ingredient = $nameMatches[0];

                if ($ingredient->satuanDasar() !== $row['satuan']) {
                    $conflicts[] = "Nama bahan {$row['nama']} sudah ada dengan kode {$ingredient->kode}, tetapi satuannya tidak cocok.";

                    continue;
                }

                $ingredientMatches[$code] = $ingredient;
                $information[] = "Bahan {$row['nama']}: kode CSV {$code} berbeda dari kode tersimpan {$ingredient->kode}; data lama dipertahankan.";
                $this->reportIngredientDifferences($row, $ingredient, $information);
            }
        }

        $menusByCode = [];
        $menusByName = [];

        foreach (Menu::query()->get() as $menu) {
            $menusByCode[$menu->kode] = $menu;
            $menusByName[$this->normalizeName($menu->nama)][] = $menu;
        }

        $menuMatches = [];

        foreach ($rows['menu'] as $row) {
            $code = $row['kode'];
            $normalizedName = $this->normalizeName($row['nama']);
            $nameMatches = $menusByName[$normalizedName] ?? [];
            $menu = $menusByCode[$code] ?? null;

            if (count($nameMatches) > 1) {
                $candidateCodes = implode(', ', array_map(
                    fn (Menu $candidate): string => $candidate->kode,
                    $nameMatches
                ));
                $conflicts[] = "Nama menu {$row['nama']} cocok dengan beberapa kode yang sudah ada: {$candidateCodes}.";

                continue;
            }

            if ($menu !== null) {
                if ($this->normalizeName($menu->nama) !== $normalizedName) {
                    $conflicts[] = "Kode menu {$code} sudah digunakan untuk {$menu->nama}, bukan {$row['nama']}.";

                    continue;
                }

                if ((int) $menu->kategori_menu_id !== (int) $row['kategori_menu_id']) {
                    $conflicts[] = "Relasi kategori menu {$code} berbeda dari kategori pada menu.csv.";

                    continue;
                }

                $menuMatches[$code] = $menu;
                $this->reportMenuDifferences($row, $menu, $information);

                continue;
            }

            if ($nameMatches !== []) {
                $menu = $nameMatches[0];

                if ((int) $menu->kategori_menu_id !== (int) $row['kategori_menu_id']) {
                    $conflicts[] = "Nama menu {$row['nama']} sudah ada dengan kode {$menu->kode}, tetapi relasi kategorinya berbeda.";

                    continue;
                }

                $menuMatches[$code] = $menu;
                $information[] = "Menu {$row['nama']}: kode CSV {$code} berbeda dari kode tersimpan {$menu->kode}; data lama dipertahankan.";
                $this->reportMenuDifferences($row, $menu, $information);
            }
        }

        return [
            'ingredients' => $ingredientMatches,
            'menus' => $menuMatches,
            'information' => $information,
            'conflicts' => $conflicts,
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @param  list<string>  $information
     */
    private function reportIngredientDifferences(array $row, Bahan $ingredient, array &$information): void
    {
        if ($this->decimalString((float) $ingredient->harga_per_satuan, 'harga_per_satuan', 'database') !== $row['harga_per_satuan']) {
            $information[] = "Bahan {$row['nama']}: harga CSV {$row['harga_per_satuan']}, tersimpan {$ingredient->harga_per_satuan}; harga tersimpan dipertahankan.";
        }

        if ($this->decimalString((float) $ingredient->stok, 'stok', 'database') !== $row['stok']) {
            $information[] = "Bahan {$row['nama']}: stok CSV {$row['stok']}, tersimpan {$ingredient->stok}; stok tersimpan dipertahankan.";
        }

        if ((float) $ingredient->stok_minimum !== 0.0) {
            $information[] = "Bahan {$row['nama']}: stok minimum tersimpan {$ingredient->stok_minimum}; nilai tersimpan dipertahankan.";
        }

        if (! $ingredient->is_active) {
            $information[] = "Bahan {$row['nama']}: status nonaktif tersimpan dipertahankan.";
        }
    }

    /**
     * @param  array<string, string>  $row
     * @param  list<string>  $information
     */
    private function reportMenuDifferences(array $row, Menu $menu, array &$information): void
    {
        if ($this->decimalString((float) $menu->harga, 'harga', 'database') !== $row['harga']) {
            $information[] = "Menu {$row['nama']}: harga CSV {$row['harga']}, tersimpan {$menu->harga}; harga tersimpan dipertahankan.";
        }

        if ($menu->status !== 'tersedia') {
            $information[] = "Menu {$row['nama']}: status tersimpan {$menu->status}; status tersimpan dipertahankan.";
        }
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  array<string, Bahan>  $existing
     * @param  array<string, array{berhasil: int, dilewati: int, gagal: int}>  $summary
     * @return array<string, Bahan>
     */
    private function importIngredients(array $rows, array $existing, array &$summary): array
    {
        $ingredients = [];

        foreach ($rows as $row) {
            $code = $row['kode'];
            $normalizedName = $this->normalizeIngredientName($row['nama']);
            $ingredient = $existing[$code] ?? null;

            if ($ingredient === null) {
                $ingredient = Bahan::create([
                    'kode' => $code,
                    'nama' => $row['nama'],
                    'satuan' => $row['satuan'],
                    'stok' => $row['stok'],
                    'stok_minimum' => 0,
                    'harga_per_satuan' => $row['harga_per_satuan'],
                ]);
                $summary['bahan']['berhasil']++;
            } else {
                $summary['bahan']['dilewati']++;
            }

            $ingredients[$normalizedName] = $ingredient;
        }

        return $ingredients;
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  array<string, Menu>  $existing
     * @param  array<string, array{berhasil: int, dilewati: int, gagal: int}>  $summary
     * @return array<string, Menu>
     */
    private function importMenus(array $rows, array $existing, array &$summary): array
    {
        $menus = [];

        foreach ($rows as $row) {
            $code = $row['kode'];
            $menu = $existing[$code] ?? null;

            if ($menu === null) {
                $menu = Menu::create([
                    'kode' => $code,
                    'nama' => $row['nama'],
                    'kategori_menu_id' => (int) $row['kategori_menu_id'],
                    'harga' => $row['harga'],
                    'status' => 'tersedia',
                ]);
                $summary['menu']['berhasil']++;
            } else {
                $summary['menu']['dilewati']++;
            }

            $menus[$code] = $menu;
        }

        return $menus;
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  array<string, Menu>  $menus
     * @param  array<string, Bahan>  $ingredients
     * @param  array<string, array{berhasil: int, dilewati: int, gagal: int}>  $summary
     * @param  list<string>  $information
     * @param  list<string>  $review
     */
    private function importRecipes(
        array $rows,
        array $menus,
        array $ingredients,
        array &$summary,
        array &$information,
        array &$review
    ): void {
        foreach ($rows as $row) {
            $menu = $menus[$row['kode_menu']] ?? null;

            if ($menu === null) {
                throw new InvalidArgumentException("Menu resep tidak dapat dipetakan: {$row['kode_menu']}.");
            }

            $ingredient = $ingredients[$row['nama_bahan']] ?? null;

            if ($ingredient === null) {
                $summary['resep']['dilewati']++;
                $review[] = "resep.csv baris {$row['_baris']}: menu {$row['nama_menu']} ({$row['kode_menu']}), bahan {$row['nama_bahan']} tidak terdaftar di bahan.csv; baris dilewati.";

                continue;
            }

            if ($ingredient->satuanDasar() !== $row['satuan']) {
                $summary['resep']['dilewati']++;
                $review[] = "resep.csv baris {$row['_baris']}: menu {$row['nama_menu']}, bahan {$row['nama_bahan']} memiliki satuan resep yang tidak cocok; baris dilewati.";

                continue;
            }

            $existingRecipe = Resep::query()
                ->where('menu_id', $menu->getKey())
                ->where('bahan_id', $ingredient->getKey())
                ->first();

            if ($existingRecipe !== null) {
                $summary['resep']['dilewati']++;

                if ($this->decimalString((float) $existingRecipe->jumlah, 'jumlah', 'database') !== $row['jumlah']) {
                    $information[] = "Resep {$menu->nama} / {$ingredient->nama}: takaran CSV {$row['jumlah']}, tersimpan {$existingRecipe->jumlah}; resep tersimpan dipertahankan.";
                }

                continue;
            }

            Resep::create([
                'menu_id' => $menu->getKey(),
                'bahan_id' => $ingredient->getKey(),
                'jumlah' => $row['jumlah'],
            ]);
            $summary['resep']['berhasil']++;
        }
    }

    /**
     * @param  array<string, string>  $row
     */
    private function requiredValue(array $row, string $column, string $filename): string
    {
        $value = trim($row[$column] ?? '');

        if ($value === '') {
            throw new InvalidArgumentException("Kolom {$column} kosong pada {$filename}.");
        }

        return $value;
    }

    private function number(string $value, string $column, string $filename, bool $mustBePositive = false): float
    {
        if (! is_numeric($value)) {
            throw new InvalidArgumentException("Nilai {$column} bukan angka pada {$filename}.");
        }

        $number = (float) $value;

        if (
            ! is_finite($number)
            || $number < 0
            || ($mustBePositive && $number <= 0)
            || $number > 9999999999.99
        ) {
            throw new InvalidArgumentException("Nilai {$column} di luar batas pada {$filename}.");
        }

        return $number;
    }

    private function normalizeUnit(string $unit, string $filename): string
    {
        return match ($unit) {
            'kg', 'g' => 'g',
            'liter', 'ml' => 'ml',
            'pcs' => 'pcs',
            default => throw new InvalidArgumentException("Satuan tidak didukung pada {$filename}: {$unit}."),
        };
    }

    private function unitFactor(string $unit): int
    {
        return in_array($unit, ['kg', 'liter'], true) ? 1000 : 1;
    }

    private function decimalString(float $value, string $column, string $filename): string
    {
        $rounded = round($value, 2);

        if (! is_finite($rounded) || $rounded < 0 || $rounded > 9999999999.99) {
            throw new InvalidArgumentException("Nilai hasil normalisasi {$column} di luar batas pada {$filename}.");
        }

        return number_format($rounded, 2, '.', '');
    }

    private function normalizeIngredientName(string $name): string
    {
        $normalizedName = $this->normalizeName($name);

        return self::INGREDIENT_NAME_ALIASES[$normalizedName] ?? $normalizedName;
    }

    private function normalizeName(string $name): string
    {
        $trimmedName = trim($name);
        $collapsedName = preg_replace('/\s+/u', ' ', $trimmedName) ?? $trimmedName;

        return mb_strtolower($collapsedName, 'UTF-8');
    }
}
