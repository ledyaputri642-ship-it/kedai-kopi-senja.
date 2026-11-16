<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuController extends Controller
{
    public function index()
    {
        $menu = DB::table('menu')
            ->where('status', 'tersedia')
            ->orderBy('nama')
            ->get();

        return view('menu-pelanggan', compact('menu'));
    }
}
