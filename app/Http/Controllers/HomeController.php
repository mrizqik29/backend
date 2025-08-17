<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;


class HomeController extends Controller
{
    public function TopBarang()
    {
        $startDate = Carbon::now()->subYear()->startOfDay();
        $endDate   = Carbon::now()->endOfDay();

        $data = DB::table('detailjual_t as dj')
            ->join('jual_m as j', 'j.id', '=', 'dj.id_jual')
            ->join('barang_m as br', 'br.id', '=', 'dj.barang')
            ->where('dj.status', 1)
            ->whereBetween('j.tanggal', [$startDate, $endDate])
            ->select('br.namabarang', 'dj.qty', 'br.id')
            ->get();

        return response()->json($data);
    }

    public function getPembelian()
    {
        $data = DB::table('detailbarangmasuk_t')
            ->select(DB::raw('SUM(total) as pembelian'))
            ->where('status', 1)
            ->first();

        return response()->json($data);
    }

    public function getPenjualan()
    {
        $data = DB::table('detailjual_t')
            ->select(DB::raw('SUM(total) as penjualan'))
            ->where('status', 1)
            ->first();

        return response()->json($data);
    }
}
