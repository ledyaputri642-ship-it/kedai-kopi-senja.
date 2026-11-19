<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;

class BahanController extends Controller
{
    public function index()
    {
        $bahan = Bahan::orderBy('nama')->get();

        return view('bahan.index', compact('bahan'));
    }

    public function create()
    {
        return view('bahan.create');
    }

    private function aturanValidasi($id = null)
    {
        return [
            'kode' => [
                'required',
                'string',
                'max:20',
                Rule::unique('bahan', 'kode')->ignore($id),
            ],

            'nama' => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($id) {
                    $nama = mb_strtolower(trim($value));

                    $query = Bahan::whereRaw(
                        'LOWER(TRIM(nama)) = ?',
                        [$nama]
                    );

                    if ($id) {
                        $query->where('id', '!=', $id);
                    }

                    if ($query->exists()) {
                        $fail('Nama bahan sudah terdaftar.');
                    }
                },
            ],

            'satuan' => 'required|in:g,ml,pcs',
            'stok_minimum' => 'required|numeric|min:0',
            'harga_per_satuan' => 'required|numeric|min:0',
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturanValidasi());

        $data['nama'] = trim($data['nama']);
        $data['stok'] = 0;

        Bahan::create($data);

        return redirect()
            ->route('bahan.index')
            ->with('success', 'Bahan berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $bahan = Bahan::findOrFail($id);

        return view('bahan.edit', compact('bahan'));
    }

    public function update(Request $request, $id)
    {
        $bahan = Bahan::findOrFail($id);

        $data = $request->validate($this->aturanValidasi($id));

        $data['nama'] = trim($data['nama']);

        // Stok tidak boleh diubah melalui halaman Edit.
        $bahan->update($data);

        return redirect()
            ->route('bahan.index')
            ->with('success', 'Data bahan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $bahan = Bahan::findOrFail($id);

        try {
            $bahan->delete();

            return redirect()->route('bahan.index')
                ->with('success', 'Bahan berhasil dihapus.');
        } catch (QueryException $e) {
            return redirect()->route('bahan.index')
                ->withErrors([
                    'hapus' => 'Bahan tidak dapat dihapus karena masih digunakan atau memiliki riwayat terkait.'
                ]);
        }
    }
}