@extends('layouts.manajer')

@section('title', 'Ganti Password')
@section('heading', 'Ganti Password Manajer')

@section('content')
<div style="max-width:560px;background:white;border:1px solid #eee5dc;border-radius:10px;padding:22px">
    @if(session('success'))
        <p style="color:#256029;margin-bottom:14px">{{ session('success') }}</p>
    @endif
    @if($errors->any())
        <p style="color:#a52d2d;margin-bottom:14px">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ route('manajer.password.update') }}">
        @csrf
        <div style="margin-bottom:15px">
            <label>Password Lama</label><br>
            <input type="password" name="current_password" required autocomplete="current-password" style="width:100%">
        </div>
        <div style="margin-bottom:15px">
            <label>Password Baru</label><br>
            <input type="password" name="password" required minlength="8" autocomplete="new-password" style="width:100%">
        </div>
        <div style="margin-bottom:18px">
            <label>Konfirmasi Password Baru</label><br>
            <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" style="width:100%">
        </div>
        <button type="submit" style="padding:10px 16px;background:#493329;color:white;border:0;border-radius:6px">Simpan Password</button>
    </form>
</div>
@endsection
