@extends('layouts.manajer')

@section('title', 'Edit Komposisi Resep')
@section('heading', 'Data Resep')

@section('content')
    <h2>Edit Komposisi Resep</h2>

    <div style="background:#fff; padding:22px; border-radius:8px; max-width:650px;">
        <p style="margin-bottom:16px; color:#78685e;">
            {{ $resep->menu->kode }} — {{ $resep->menu->nama }}
        </p>

        @if ($errors->any())
            <div role="alert" style="margin-bottom:16px; padding:12px; border-radius:6px; background:#fdecea; color:#8a2721;">
                <ul style="padding-left:18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('resep.update', $resep) }}" method="POST">
            @csrf
            @method('PUT')

            <div style="margin-bottom:18px;">
                <label for="bahan_id">Bahan</label>
                <select id="bahan_id" name="bahan_id" required
                        style="display:block; width:100%; margin-top:6px;">
                    @foreach ($bahan as $item)
                        <option value="{{ $item->id }}" data-satuan="{{ $item->satuanDasar() }}"
                            @selected((string) old('bahan_id', $resep->bahan_id) === (string) $item->id)>
                            {{ $item->kode }} — {{ $item->nama }} ({{ $item->satuanDasar() }})
                        </option>
                    @endforeach
                </select>
                @error('bahan_id')
                    <small style="color:#8a2721;">{{ $message }}</small>
                @enderror
            </div>

            <div style="margin-bottom:20px;">
                <label for="jumlah">Takaran (<span id="satuan-label">{{ $resep->bahan->satuanDasar() }}</span>)</label>
                <input id="jumlah" type="number" name="jumlah" min="0.01" max="9999999999.99" step="0.01"
                       value="{{ old('jumlah', $resep->jumlah) }}" required
                       style="display:block; width:100%; margin-top:6px;">
                @error('jumlah')
                    <small style="color:#8a2721;">{{ $message }}</small>
                @enderror
            </div>

            <button type="submit"
                    style="padding:10px 16px; border:0; border-radius:5px; background:#3b2922; color:#fff;">
                Simpan Perubahan
            </button>
            <a href="{{ route('resep.index') }}" style="margin-left:10px; color:#555; text-decoration:none;">
                Batal
            </a>
        </form>
    </div>

    <script>
        document.getElementById('bahan_id').addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            document.getElementById('satuan-label').textContent = selectedOption.dataset.satuan || '—';
        });
    </script>
@endsection
