<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardManajerController extends Controller
{
    public function index(): View
    {
        $pesananHariIni = DB::table('pesanan')
            ->whereDate('created_at', today());

        $jumlahPesananHariIni = (clone $pesananHariIni)->count();
        $jumlahPesananBaru = DB::table('pesanan')
            ->where('status', 'baru')
            ->count();
        $penjualanSelesaiHariIni = DB::table('pesanan')
            ->where('status', 'selesai')
            ->whereDate('updated_at', today())
            ->sum('total');

        return view('dashboard-manajer', compact(
            'jumlahPesananHariIni',
            'jumlahPesananBaru',
            'penjualanSelesaiHariIni'
        ));
    }
}
