<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
public function getJualData(Request $request)
{
    $query = DB::table('jual_m as j')
        ->join('karyawan_m as kr', 'kr.id', '=', 'j.karyawan')
        ->join('ruangan_m as ru', 'ru.id', '=', 'j.ruangan')
        ->join('metode_m as m', 'm.id', '=', 'j.metode')
        ->select(
            'j.struksell',
            'j.tanggal',
            'j.namapelanggan',
            'kr.nama',
            'ru.namaruangan',
            'j.total',
            'm.namametode',
            'j.catatan'
        )
        ->where('j.status', 1);

    if ($request->filled('nama')) {
        $query->where('j.namapelanggan', 'like', '%' . $request->nama . '%');
    }

    if ($request->filled('struksell')) {
        $query->where('j.struksell', 'like', '%' . $request->struksell . '%');
    }

    if ($request->filled('metode')) {
        $query->where('m.namametode', 'like', '%' . $request->metode . '%');
    }

    if ($request->filled('ruangan')) {
        $query->where('ru.namaruangan', 'like', '%' . $request->ruangan . '%');
    }

    if ($request->filled('start_date') && $request->filled('end_date')) {
        $query->whereBetween('j.tanggal', [$request->start_date, $request->end_date]);
    }

    $result = $query->get();

    return response()->json($result);
}

public function getDetailJual(Request $request)
{
    $struksell = $request->query('struksell');

    if (!$struksell) {
        return response()->json(['message' => 'Struksell wajib diisi'], 400);
    }

    $detail = DB::table('detailjual_t as dj')
        ->join('jual_m as j', 'j.id', '=', 'dj.id_jual')
        ->join('barang_m as br', 'br.id', '=', 'dj.barang')
        ->join('satuan_m as sat', 'sat.id', '=', 'br.satuan')
        ->where('dj.status', 1)
        ->where('j.struksell', $struksell)
        ->select(
            'br.namabarang',
            'dj.qty',
            'dj.harga',
            'dj.diskon',
            'dj.total',
            'sat.satuan'
        )
        ->get();

    return response()->json($detail);
}

public function getJualBarang()
{
    $data = DB::table('detailjual_t as dj')
    ->join('jual_m as j', 'j.id', '=', 'dj.id_jual')
    ->join('ruangan_m as ru', 'ru.id', '=','j.ruangan')
    ->join('karyawan_m as kr','kr.id', '=', 'j.karyawan')
    ->join('barang_m as br', 'br.id', '=', 'dj.barang')
    ->join('satuan_m as sat', 'sat.id', '=', 'br.satuan')
    ->join('jenisbarang_m as jb', 'jb.id', '=', 'br.jenisbarang')
    ->where('dj.status', 1)
    ->select(
        'br.namabarang',
        'ru.namaruangan',
        'jb.namajenis',
        'sat.satuan',
        'j.tanggal',
        'ru.id as idruangan',
        'br.kodebarang',
        'dj.qty',
        'dj.harga',
        'br.id as idbarang'
    )
    ->get();
    return response()->json($data);

}

public function getJualKasir()
{
    $data = DB::table('detailjual_t as dj')
    ->join('jual_m as j', 'j.id', '=', 'dj.id_jual')
    ->join('ruangan_m as ru', 'ru.id', '=','j.ruangan')
    ->join('karyawan_m as kr','kr.id', '=', 'j.karyawan')
    ->join('barang_m as br', 'br.id', '=', 'dj.barang')
    ->join('satuan_m as sat', 'sat.id', '=', 'br.satuan')
    ->join('jenisbarang_m as jb', 'jb.id', '=', 'br.jenisbarang')
    ->where('dj.status', 1)
    ->select(
        'br.namabarang',
        'kr.nama as karyawan',
        'jb.namajenis',
        'sat.satuan',
        'j.tanggal',
        'kr.id as idkaryawan',
        'br.kodebarang',
        'dj.qty',
        'dj.harga',
        'br.id as idbarang'
    )
    ->get();
    return response()->json($data);

}

public function getBarangWarning()
{
    // 1. SUM jumlah per barang dan ruangan
    $data = DB::table('stock_m as st')
        ->join('barang_m as b', 'b.id', '=', 'st.barang')
        ->join('ruangan_m as ru', 'st.ruangan', '=', 'ru.id')
        ->join('jenisbarang_m as j', 'b.jenisbarang', '=', 'j.id')
        ->select(
            'b.id as idbarang',
            'ru.id as idruangan',
            'b.namabarang',
            'b.kodebarang',
            DB::raw('SUM(st.stock) as jumlah'),
            'ru.namaruangan as ruangan',
            'j.namajenis as jenisbarang'
        )
        ->where('st.status', 1)
        ->groupBy(
            'b.id',
            'ru.id',
            'b.namabarang',
            'b.kodebarang',
            'ru.namaruangan',
            'j.namajenis'
        )
        ->get();

    // 2. SUM qty transaksi per barang dan ruangan
    $data2 = DB::table('detailtransaksi_t as dt')
        ->join('transaksi_m as tr', 'tr.id', '=', 'dt.transaksi')
        ->join('stock_m as st', function($join) {
            $join->on('st.barang', '=', 'dt.barang')
                 ->on('st.ruangan', '=', 'tr.ruangan');
        })
        ->select(
            'dt.barang as idbarang',
            'st.ruangan as idruangan',
            DB::raw('SUM(dt.qty) as qty')
        )
        ->where('dt.status', 1)
        ->whereIn('tr.tipe', [5, 2])
        ->groupBy('dt.barang', 'st.ruangan')
        ->get();

    // 3. Gabungkan $data dan $data2 berdasarkan idbarang dan idruangan
    $result = $data->map(function($item) use ($data2) {
        $match = $data2->firstWhere(function($d2) use ($item) {
            return $d2->idbarang == $item->idbarang && $d2->idruangan == $item->idruangan;
        });

        $item->qty = $match ? $match->qty : 0;
        return $item;
    });

    return response()->json($result);
}


}
