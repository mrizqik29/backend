<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DataController extends Controller
{
    // ---------------- BARANG ----------------
    public function storeBarang(Request $request)
    {
        DB::table('barang_m')->insert([
            'namabarang' => $request->namabarang,
            'kodebarang' => $request->kodebarang,
            'jenisbarang' => $request->jenisbarang,
            'satuan' => $request->satuan, // <-- Simpan satuan
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        return response()->json(['message' => 'Barang berhasil disimpan']);
    }

    // ---------------- SATUAN ----------------
    public function storeSatuan(Request $request)
    {
        DB::table('satuan_m')->insert([
            'satuan' => $request->satuan,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        return response()->json(['message' => 'Satuan berhasil disimpan']);
    }

    public function getSatuan()
    {
        return DB::table('satuan_m')
            ->where('status', 1)
            ->select('id', 'satuan')
            ->get();
    }

    // ---------------- JENIS BARANG ----------------
    public function storeJenis(Request $request)
    {
        DB::table('jenisbarang_m')->insert([
            'namajenis' => $request->namajenis,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        return response()->json(['message' => 'Jenis Barang berhasil disimpan']);
    }

    public function getJenis()
    {
        return DB::table('jenisbarang_m')
            ->where('status', 1)
            ->get();
    }

    // ---------------- RUANGAN ----------------
    public function storeRuangan(Request $request)
    {
        DB::table('ruangan_m')->insert([
            'namaruangan' => $request->ruangan,
            'departemen' => $request->departemen,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        return response()->json(['message' => 'Ruangan berhasil disimpan']);
    }

    // ---------------- DEPARTEMEN ----------------
    public function storeDepartemen(Request $request)
    {
        DB::table('departemen_m')->insert([
            'departemen' => $request->namadepartemen,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        return response()->json(['message' => 'Departemen berhasil disimpan']);
    }

    public function getDepartemen()
{
    return DB::table('departemen_m')
        ->select('id', 'departemen')
        ->get();
}
}
