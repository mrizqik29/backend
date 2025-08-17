<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LogController extends Controller
{
public function log(Request $request)
{
    try {
        $logdata = DB::table('logdata_m as log')
            ->join('barang_m as br', 'log.barang', '=', 'br.id')
            ->join('ruangan_m as ru', 'log.ruangan', '=', 'ru.id')
            ->select(
                'log.id',
                'log.keterangan as keterangan',
                'br.namabarang as barang',
                'br.kodebarang as kode',
                'ru.namaruangan as ruangan',
                'log.awal',
                'log.masuk',
                'log.keluar',
                'log.total',
                'log.created_at as tanggal'
            )
            ->where('log.status', 1);

        // Filter Nama Barang
        if ($request->filled('nama')) {
            $logdata->where('br.namabarang', 'like', '%' . $request->nama . '%');
        }

        // Filter Ruangan
        if ($request->filled('ruangan')) {
            $logdata->where('ru.namaruangan', $request->ruangan);
        }

        // Filter Rentang Tanggal
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $logdata->whereBetween(DB::raw('DATE(log.created_at)'), [
                $request->start_date,
                $request->end_date
            ]);
        } elseif ($request->filled('start_date')) {
            $logdata->whereDate('log.created_at', '>=', $request->start_date);
        } elseif ($request->filled('end_date')) {
            $logdata->whereDate('log.created_at', '<=', $request->end_date);
        } else {
            // Default ke hari ini jika tidak ada filter tanggal
            $logdata->whereDate('log.created_at', now()->toDateString());
        }

        $result = $logdata->orderByDesc('log.id')->get();

        return response()->json($result, 200);
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Gagal mengambil data log',
            'error' => $e->getMessage()
        ], 500);
    }
}

}
