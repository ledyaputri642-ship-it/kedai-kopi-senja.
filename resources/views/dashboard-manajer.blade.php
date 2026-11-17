@extends('layouts.manajer')

@section('title', 'Dashboard Manajer')
@section('heading', 'Dashboard Manajer')

@section('content')
    <h2>Selamat datang, {{ Auth::user()->name }}.</h2>
    <p>Gunakan menu di samping untuk mengelola operasional kedai.</p>
@endsection
