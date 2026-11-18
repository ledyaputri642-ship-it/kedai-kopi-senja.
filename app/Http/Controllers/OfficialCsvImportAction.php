<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\StokMasuk;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OfficialCsvImportAction
{
    private const INGREDIENT_NAME_ALIASES = [
        'biji kopi arabica' => 'biji kopi arabika',
    ];

    private const STOCK_IMPORT_NOTE = 'CSV resmi: seed_stok_demo.csv';

    private string $sourceDirectory;

    /**
     * @var array<string, int>
     */
    private array $sourceRowCounts = [
        'kategori_menu' => 0,
        'bahan' => 0,
        'menu' => 0,
        'resep' => 0,
        'stok' => 0,
    ];

    public function __construct(?string $sourceDirectory = null)
    {
        $this->sourceDirectory = $sourceDirectory
            ?? database_path('data/UKK_RPL_2026-2027_CSV_Siswa/Varian_C_Kafe');
    }

    /**
     * @return array<string, array{berhasil: int, dilewati: int, gagal: int}>
     */
    public function handle(int $managerId): array
    {
        $sourceRows = $this->loadSourceRows();
        $rows = $this->prepareRows($sourceRows);

        return DB::transaction(function () use ($rows, $managerId): array {
            $summary = $this->emptySummary();
            $categoryIds = $this->importCategories($rows['kategori_menu'], $summary);
            $ingredients = $this->importIngredients($rows['bahan'], $summary);
            $menus = $this->importMenus($rows['menu'], $categoryIds, $summary);

            $this->importRecipes($rows['resep'], $menus, $ingredients, $summary);
            $this->importStock($rows['stok'], $ingredients, $managerId, $summary);

            return $this->addTotals($summary);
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

        foreach (['kategori_menu', 'bahan', 'menu', 'resep', 'stok'] as $entity) {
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
     * @return array<string, array{berhasil: int, dilewati: int, gagal: int}>
     */
    private function addTotals(array $summary): array
    {
        foreach (array_keys($summary['total']) as $status) {
            foreach (['kategori_menu', 'bahan', 'menu', 'resep', 'stok'] as $entity) {
                $summary['total'][$status] += $summary[$entity][$status];
            }
        }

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

        $sources['kategori_menu'] = $this->readCsv('Data_Seeder_CSV', 'master_kategori_menu.csv', [
            'kode_kategori',
            'nama_kategori',
        ]);
        $this->sourceRowCounts['kategori_menu'] = count($sources['kategori_menu']);

        $sources['stok'] = $this->readCsv('Data_Seeder_CSV', 'seed_stok_demo.csv', [
            'nama_bahan',
            'jumlah',
            'satuan',
        ]);
        $this->sourceRowCounts['stok'] = count($sources['stok']);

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

            while (($values = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                if ($values === [null]) {
                    continue;
                }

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

                $rows[] = $row;
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  array<string, list<array<string, string>>>  $sourceRows
     * @return array<string, list<array<string, string>>>
     */
    private function prepareRows(array $sourceRows): array
    {
        $categoryCodesByName = [];

        foreach ($sourceRows['kategori_menu'] as $row) {
            $code = $this->requiredValue($row, 'kode_kategori', 'master_kategori_menu.csv');
            $name = $this->requiredValue($row, 'nama_kategori', 'master_kategori_menu.csv');
            $normalizedName = $this->normalizeName($name);

            if (isset($categoryCodesByName[$normalizedName])) {
                throw new InvalidArgumentException('Nama kategori berulang pada master_kategori_menu.csv.');
            }

            $categoryCodesByName[$normalizedName] = $code;
        }

        $ingredientsByName = [];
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

            $ingredientsByName[$normalizedName] = $baseUnit;
            $normalizedIngredients[] = [
                'kode' => $code,
                'nama' => $name,
                'satuan' => $baseUnit,
                'stok' => $this->decimalString($stock * $factor, 'stok_awal', 'bahan.csv'),
                'harga_per_satuan' => $this->decimalString($price / $factor, 'harga_per_satuan', 'bahan.csv'),
            ];
        }

        $menuCodes = [];
        $normalizedMenus = [];

        foreach ($sourceRows['menu'] as $row) {
            $code = $this->requiredValue($row, 'kode', 'menu.csv');
            $name = $this->requiredValue($row, 'nama_menu', 'menu.csv');
            $categoryName = $this->requiredValue($row, 'kategori', 'menu.csv');
            $categoryCode = $categoryCodesByName[$this->normalizeName($categoryName)] ?? null;

            if ($categoryCode === null) {
                throw new InvalidArgumentException("Kategori menu tidak ada pada master_kategori_menu.csv: {$categoryName}.");
            }

            if (isset($menuCodes[$code])) {
                throw new InvalidArgumentException('Kode menu berulang pada menu.csv.');
            }

            $menuCodes[$code] = true;
            $price = $this->number($row['harga_jual'] ?? '', 'harga_jual', 'menu.csv', true);
            $normalizedMenus[] = [
                'kode' => $code,
                'nama' => $name,
                'kategori_kode' => $categoryCode,
                'harga' => $this->decimalString($price, 'harga_jual', 'menu.csv'),
            ];
        }

        $normalizedRecipes = [];

        foreach ($sourceRows['resep'] as $row) {
            $menuCode = $this->requiredValue($row, 'kode_menu', 'resep.csv');
            $ingredientName = $this->requiredValue($row, 'nama_bahan', 'resep.csv');
            $unit = $this->requiredValue($row, 'satuan', 'resep.csv');
            $baseUnit = $this->normalizeUnit($unit, 'resep.csv');
            $quantity = $this->number($row['takaran'] ?? '', 'takaran', 'resep.csv', true);

            if (! isset($menuCodes[$menuCode])) {
                throw new InvalidArgumentException("Kode menu resep tidak ditemukan pada menu.csv: {$menuCode}.");
            }

            $normalizedIngredientName = $this->normalizeIngredientName($ingredientName);

            if (
                isset($ingredientsByName[$normalizedIngredientName])
                && $ingredientsByName[$normalizedIngredientName] !== $baseUnit
            ) {
                throw new InvalidArgumentException("Satuan resep tidak sesuai dengan bahan master: {$ingredientName}.");
            }

            $normalizedRecipes[] = [
                'kode_menu' => $menuCode,
                'nama_bahan' => $normalizedIngredientName,
                'jumlah' => $this->decimalString($quantity * $this->unitFactor($unit), 'takaran', 'resep.csv'),
                'satuan' => $baseUnit,
            ];
        }

        $normalizedStock = [];

        foreach ($sourceRows['stok'] as $row) {
            $ingredientName = $this->requiredValue($row, 'nama_bahan', 'seed_stok_demo.csv');
            $unit = $this->requiredValue($row, 'satuan', 'seed_stok_demo.csv');
            $baseUnit = $this->normalizeUnit($unit, 'seed_stok_demo.csv');
            $quantity = $this->number($row['jumlah'] ?? '', 'jumlah', 'seed_stok_demo.csv', true);
            $normalizedIngredientName = $this->normalizeIngredientName($ingredientName);

            if (
                isset($ingredientsByName[$normalizedIngredientName])
                && $ingredientsByName[$normalizedIngredientName] !== $baseUnit
            ) {
                throw new InvalidArgumentException("Satuan stok tidak sesuai dengan bahan master: {$ingredientName}.");
            }

            $normalizedStock[] = [
                'nama_bahan' => $normalizedIngredientName,
                'jumlah' => $this->decimalString($quantity * $this->unitFactor($unit), 'jumlah', 'seed_stok_demo.csv'),
                'satuan' => $baseUnit,
            ];
        }

        return [
            'kategori_menu' => $sourceRows['kategori_menu'],
            'bahan' => $normalizedIngredients,
            'menu' => $normalizedMenus,
            'resep' => $normalizedRecipes,
            'stok' => $normalizedStock,
        ];
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  array<string, array{berhasil: int, dilewati: int, gagal: int}>  $summary
     * @return array<string, int>
     */
    private function importCategories(array $rows, array &$summary): array
    {
        $byCode = [];
        $byName = [];

        foreach (KategoriMenu::query()->get() as $category) {
            $byCode[$category->kode_kategori] = $category;
            $byName[$this->normalizeName($category->nama_kategori)] = $category;
        }

        $categoryIds = [];

        foreach ($rows as $row) {
            $code = $row['kode_kategori'];
            $name = $row['nama_kategori'];
            $category = $byCode[$code] ?? $byName[$this->normalizeName($name)] ?? null;

            if ($category === null) {
                $category = KategoriMenu::create([
                    'kode_kategori' => $code,
                    'nama_kategori' => $name,
                ]);
                $summary['kategori_menu']['berhasil']++;
            } else {
                $summary['kategori_menu']['dilewati']++;
            }

            $byCode[$code] = $category;
            $byName[$this->normalizeName($name)] = $category;
            $categoryIds[$code] = (int) $category->getKey();
        }

        return $categoryIds;
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  array<string, array{berhasil: int, dilewati: int, gagal: int}>  $summary
     * @return array<string, Bahan>
     */
    private function importIngredients(array $rows, array &$summary): array
    {
        $byCode = [];
        $byName = [];

        foreach (Bahan::query()->get() as $ingredient) {
            $byCode[$ingredient->kode] = $ingredient;
            $byName[$this->normalizeIngredientName($ingredient->nama)] = $ingredient;
        }

        $ingredients = [];

        foreach ($rows as $row) {
            $code = $row['kode'];
            $name = $row['nama'];
            $normalizedName = $this->normalizeIngredientName($name);
            $ingredient = $byCode[$code] ?? $byName[$normalizedName] ?? null;

            if ($ingredient === null) {
                $ingredient = Bahan::create([
                    'kode' => $code,
                    'nama' => $name,
                    'satuan' => $row['satuan'],
                    'stok' => $row['stok'],
                    'stok_minimum' => 0,
                    'harga_per_satuan' => $row['harga_per_satuan'],
                ]);
                $summary['bahan']['berhasil']++;
            } else {
                $summary['bahan']['dilewati']++;
            }

            $byCode[$code] = $ingredient;
            $byName[$normalizedName] = $ingredient;
            $ingredients[$normalizedName] = $ingredient;
        }

        return $ingredients;
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  array<string, int>  $categoryIds
     * @param  array<string, array{berhasil: int, dilewati: int, gagal: int}>  $summary
     * @return array<string, array{menu: Menu, allow_recipes: bool}>
     */
    private function importMenus(array $rows, array $categoryIds, array &$summary): array
    {
        $byCode = [];
        $byName = [];

        foreach (Menu::query()->get() as $menu) {
            $byCode[$menu->kode] = $menu;
            $byName[$this->normalizeName($menu->nama)] = $menu;
        }

        $menus = [];

        foreach ($rows as $row) {
            $code = $row['kode'];
            $normalizedName = $this->normalizeName($row['nama']);
            $menu = $byCode[$code] ?? null;
            $allowRecipeImport = true;

            if ($menu === null) {
                $menu = $byName[$normalizedName] ?? null;
                $allowRecipeImport = $menu === null;
            }

            if ($menu === null) {
                $categoryId = $categoryIds[$row['kategori_kode']] ?? null;

                if ($categoryId === null) {
                    throw new InvalidArgumentException('Kategori menu tidak dapat dipetakan ke master kategori.');
                }

                $menu = Menu::create([
                    'kode' => $code,
                    'nama' => $row['nama'],
                    'kategori_menu_id' => $categoryId,
                    'harga' => $row['harga'],
                    'status' => 'tersedia',
                ]);
                $summary['menu']['berhasil']++;
            } else {
                $summary['menu']['dilewati']++;
            }

            $byCode[$code] = $menu;
            $byName[$normalizedName] = $menu;
            $menus[$code] = [
                'menu' => $menu,
                'allow_recipes' => $allowRecipeImport,
            ];
        }

        return $menus;
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  array<string, array{menu: Menu, allow_recipes: bool}>  $menus
     * @param  array<string, Bahan>  $ingredients
     * @param  array<string, array{berhasil: int, dilewati: int, gagal: int}>  $summary
     */
    private function importRecipes(array $rows, array $menus, array $ingredients, array &$summary): void
    {
        foreach ($rows as $row) {
            $menuEntry = $menus[$row['kode_menu']] ?? null;

            if ($menuEntry === null) {
                throw new InvalidArgumentException("Menu resep tidak dapat dipetakan: {$row['kode_menu']}.");
            }

            if (! $menuEntry['allow_recipes']) {
                $summary['resep']['dilewati']++;

                continue;
            }

            $ingredient = $ingredients[$row['nama_bahan']] ?? null;

            if ($ingredient === null) {
                $summary['resep']['dilewati']++;

                continue;
            }

            if ($ingredient->satuanDasar() !== $row['satuan']) {
                $summary['resep']['dilewati']++;

                continue;
            }

            $exists = Resep::query()
                ->where('menu_id', $menuEntry['menu']->getKey())
                ->where('bahan_id', $ingredient->getKey())
                ->exists();

            if ($exists) {
                $summary['resep']['dilewati']++;

                continue;
            }

            Resep::create([
                'menu_id' => $menuEntry['menu']->getKey(),
                'bahan_id' => $ingredient->getKey(),
                'jumlah' => $row['jumlah'],
            ]);
            $summary['resep']['berhasil']++;
        }
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  array<string, Bahan>  $ingredients
     * @param  array<string, array{berhasil: int, dilewati: int, gagal: int}>  $summary
     */
    private function importStock(array $rows, array $ingredients, int $managerId, array &$summary): void
    {
        foreach ($rows as $row) {
            $ingredient = $ingredients[$row['nama_bahan']] ?? null;

            if ($ingredient === null || $ingredient->satuan !== $row['satuan']) {
                $summary['stok']['dilewati']++;

                continue;
            }

            $exists = StokMasuk::query()
                ->where('bahan_id', $ingredient->getKey())
                ->where('jumlah', $row['jumlah'])
                ->where('keterangan', self::STOCK_IMPORT_NOTE)
                ->exists();

            if ($exists) {
                $summary['stok']['dilewati']++;

                continue;
            }

            StokMasuk::create([
                'bahan_id' => $ingredient->getKey(),
                'user_id' => $managerId,
                'jumlah' => $row['jumlah'],
                'tanggal' => now()->toDateString(),
                'keterangan' => self::STOCK_IMPORT_NOTE,
            ]);

            $ingredient->stok = $this->decimalString(
                (float) $ingredient->stok + (float) $row['jumlah'],
                'stok',
                'seed_stok_demo.csv'
            );
            $ingredient->save();
            $summary['stok']['berhasil']++;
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
