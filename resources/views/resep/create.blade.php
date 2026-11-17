@extends('layouts.manajer')

@section('title', 'Tambah Resep')
@section('heading', 'Data Resep')

@section('content')
    <h2>Tambah Komposisi Resep</h2>

    <div style="background:#fff; padding:22px; border-radius:8px; max-width:900px;">
        @if ($errors->any())
            <div role="alert" style="margin-bottom:16px; padding:12px; border-radius:6px; background:#fdecea; color:#8a2721;">
                <ul style="padding-left:18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($menus->isEmpty() || $bahan->isEmpty())
            <p style="margin-bottom:16px; color:#78685e;">
                Resep memerlukan data menu dan bahan yang sudah terdaftar.
            </p>
        @endif

        <form action="{{ route('resep.store') }}" method="POST">
            @csrf

            <div style="margin-bottom:18px;">
                <label for="menu_id">Menu</label>
                <select id="menu_id" name="menu_id" required
                        style="display:block; width:100%; margin-top:6px;"
                        @disabled($menus->isEmpty() || $bahan->isEmpty())>
                    <option value="">Pilih menu</option>
                    @foreach ($menus as $menu)
                        <option value="{{ $menu->id }}"
                            @selected((string) old('menu_id', $selectedMenuId) === (string) $menu->id)>
                            {{ $menu->kode }} — {{ $menu->nama }}
                        </option>
                    @endforeach
                </select>
                @error('menu_id')
                    <small style="color:#8a2721;">{{ $message }}</small>
                @enderror
            </div>

            <fieldset style="margin-bottom:20px; padding:14px; border:1px solid #ded4ca; border-radius:6px;">
                <legend>Komposisi bahan</legend>
                <p style="margin-bottom:12px; color:#78685e;">
                    Takaran diisi dalam satuan dasar. Harga per kg/liter dihitung setara per g/ml untuk HPP.
                </p>

                <div id="komposisi-list" style="display:grid; gap:12px;">
                    @foreach ($komposisi as $index => $baris)
                        <div class="komposisi-row" style="display:grid; grid-template-columns:minmax(0, 2fr) minmax(110px, 1fr) auto; align-items:end; gap:10px;">
                            <div>
                                <label for="bahan-{{ $index }}">Bahan</label>
                                <select id="bahan-{{ $index }}" name="komposisi[{{ $index }}][bahan_id]" required
                                        style="display:block; width:100%; margin-top:6px;"
                                        @disabled($bahan->isEmpty())>
                                    <option value="">Pilih bahan</option>
                                    @foreach ($bahan as $item)
                                        <option value="{{ $item->id }}" data-satuan="{{ $item->satuanDasar() }}"
                                            @selected((string) ($baris['bahan_id'] ?? '') === (string) $item->id)>
                                            {{ $item->kode }} — {{ $item->nama }} ({{ $item->satuanDasar() }})
                                        </option>
                                    @endforeach
                                </select>
                                @error("komposisi.$index.bahan_id")
                                    <small style="color:#8a2721;">{{ $message }}</small>
                                @enderror
                            </div>
                            <div>
                                <label for="jumlah-{{ $index }}">Takaran (<span class="satuan-label">—</span>)</label>
                                <input id="jumlah-{{ $index }}" type="number" name="komposisi[{{ $index }}][jumlah]"
                                       min="0.01" max="9999999999.99" step="0.01"
                                       value="{{ $baris['jumlah'] ?? '' }}" required
                                       style="display:block; width:100%; margin-top:6px;">
                                @error("komposisi.$index.jumlah")
                                    <small style="color:#8a2721;">{{ $message }}</small>
                                @enderror
                            </div>
                            <button type="button" class="hapus-baris"
                                    style="padding:9px 10px; border:0; border-radius:5px; background:#8a2721; color:#fff;">
                                Hapus baris
                            </button>
                        </div>
                    @endforeach
                </div>

                @error('komposisi')
                    <small style="display:block; margin-top:10px; color:#8a2721;">{{ $message }}</small>
                @enderror
                @error('komposisi.*.bahan_id')
                    <small style="display:block; margin-top:10px; color:#8a2721;">{{ $message }}</small>
                @enderror

                <button id="tambah-baris" type="button"
                        style="margin-top:14px; padding:8px 12px; border:1px solid #795548; border-radius:5px; background:#fff; color:#594438;">
                    + Tambah Bahan
                </button>
            </fieldset>

            <button type="submit" @disabled($menus->isEmpty() || $bahan->isEmpty())
                    style="padding:10px 16px; border:0; border-radius:5px; background:#3b2922; color:#fff;">
                Simpan Resep
            </button>
            <a href="{{ route('resep.index') }}" style="margin-left:10px; color:#555; text-decoration:none;">
                Batal
            </a>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const list = document.getElementById('komposisi-list');
            const addButton = document.getElementById('tambah-baris');
            let nextIndex = Array.from(list.querySelectorAll('select')).reduce(function (next, select) {
                const match = select.name.match(/^komposisi\[(\d+)\]/);

                return match ? Math.max(next, Number(match[1]) + 1) : next;
            }, 0);

            function updateUnit(row) {
                const select = row.querySelector('select');
                const selectedOption = select.options[select.selectedIndex];
                row.querySelector('.satuan-label').textContent = selectedOption.dataset.satuan || '—';
            }

            list.querySelectorAll('.komposisi-row').forEach(function (row) {
                updateUnit(row);
                row.querySelector('select').addEventListener('change', function () {
                    updateUnit(row);
                });
            });

            addButton.addEventListener('click', function () {
                const row = list.firstElementChild.cloneNode(true);
                row.querySelectorAll('select, input').forEach(function (field) {
                    field.name = field.name.replace(/komposisi\[\d+\]/, 'komposisi[' + nextIndex + ']');
                    field.value = '';
                });
                row.querySelectorAll('label[for]').forEach(function (label) {
                    label.htmlFor = label.htmlFor.replace(/\d+$/, nextIndex);
                });
                row.querySelectorAll('small').forEach(function (error) {
                    error.remove();
                });
                row.querySelector('select').addEventListener('change', function () {
                    updateUnit(row);
                });
                updateUnit(row);
                list.appendChild(row);
                nextIndex++;
            });

            list.addEventListener('click', function (event) {
                if (!event.target.classList.contains('hapus-baris')) {
                    return;
                }

                const row = event.target.closest('.komposisi-row');

                if (list.children.length > 1) {
                    row.remove();
                    return;
                }

                row.querySelector('select').value = '';
                row.querySelector('input').value = '';
                row.querySelectorAll('small').forEach(function (error) {
                    error.remove();
                });
                updateUnit(row);
            });
        });
    </script>
@endsection
