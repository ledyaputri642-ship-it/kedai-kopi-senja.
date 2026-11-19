<?php

namespace App\Http\Controllers;

use App\Actions\PerbaruiKetersediaanMenu;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(PerbaruiKetersediaanMenu $ketersediaanMenu): View
    {
        $ketersediaanMenu->handle();
        $menu = DB::table('menu')->orderBy('nama')->get();

        return view('menu-pelanggan', compact('menu'));
    }

    public function kasir(PerbaruiKetersediaanMenu $ketersediaanMenu): View
    {
        $ketersediaanMenu->handle();
        $menu = DB::table('menu')->orderBy('nama')->get();

        return view('kasir.menu.index', compact('menu'));
    }
}