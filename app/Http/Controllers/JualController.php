<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class JualController extends Controller
{
        public function store(Request $request)
        {
            DB::beginTransaction();
            try {
                $tanggalSekarang = Carbon::now()->format('Y-m-d');
                $tanggalStruk = Carbon::now()->format('dm');
                $createdAt = Carbon::now();

                // ===================== 1. Simpan ke jual_m =====================
                $jualId = DB::table('jual_m')->insertGetId([
                    'struksell'      => '',
                    'tanggal'        => $tanggalSekarang,
                    'pelanggan'      => $request->pelanggan_id ?? 2,
                    'namapelanggan'  => $request->pelanggan ?? '',
                    'karyawan'       => $request->id_karyawan,
                    'ruangan'        => $request->id_ruangan,
                    'total'          => collect($request->items)->sum('subtotal'),
                    'metode'         => $request->id_metode ?? null,
                    'statusbayar'    => 1,
                    'status'         => 1,
                    'catatan'        => $request->catatan ?? '',
                    'created_at'     => $createdAt,
                    'updated_at'     => $createdAt,
                ]);

                // Update struksell
                $struksell = 'SB-000' . $tanggalStruk . $jualId ;
                DB::table('jual_m')->where('id', $jualId)->update(['struksell' => $struksell]);

                // ===================== 2. Simpan detailjual_t =====================
                foreach ($request->items as $item) {
                    DB::table('detailjual_t')->insert([
                        'id_jual'    => $jualId,
                        'barang'     => $item['idbarang'],
                        'qty'        => $item['jumlah'],
                        'harga'      => $item['harga'],
                        'diskon'     => $item['diskon'] ?? 0,
                        'total'      => $item['subtotal'],
                        'status'     => 1,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                }

                // ===================== 3. Simpan ke transaksi_m dan detailtransaksi_t serta logdata_m dulu =====================
                $transaksiId = DB::table('transaksi_m')->insertGetId([
                    'ruangan'    => $request->id_ruangan,
                    'tipe'       => 2,
                    'notrans'    => '',
                    'tanggal'    => $tanggalSekarang,
                    'pelanggan'  => 2,
                    'total'      => collect($request->items)->sum(fn($i) => $i['jumlah'] * $i['harga']),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                $notrans = 'TFS-000' . $tanggalStruk . $transaksiId;
                DB::table('transaksi_m')->where('id', $transaksiId)->update(['notrans' => $notrans]);

                $karyawan = DB::table('karyawan_m')->where('id', $request->id_karyawan)->value('nama') ?? 'Unknown';

                foreach ($request->items as $item) {
                    $harga_jual = DB::table('stock_m')
                        ->where('barang', $item['idbarang'])
                        ->where('ruangan', $request->id_ruangan)
                        ->value('harga_jual') ?? 0;

                    $totalItem = $item['jumlah'] * $harga_jual;

                    DB::table('detailtransaksi_t')->insert([
                        'transaksi'   => $transaksiId,
                        'barang'      => $item['idbarang'],
                        'qty'         => $item['jumlah'],
                        'harga_beli'  => 0,
                        'harga_jual'  => $harga_jual,
                        'total'       => $totalItem,
                        'status'      => 1,
                        'created_at'  => $createdAt,
                        'updated_at'  => $createdAt,
                    ]);

                    $namaBarang = DB::table('barang_m')->where('id', $item['idbarang'])->value('namabarang') ?? 'Unknown';

                    // Ambil stok awal SUM stock_m sebelum update stok (stock > 0)
                    $stokAwal = DB::table('stock_m')
                        ->where('barang', $item['idbarang'])
                        ->where('ruangan', $request->id_ruangan)
                        ->where('stock', '>', 0)
                        ->sum('stock');

                    $stokTotal = max($stokAwal - $item['jumlah'], 0);

                    DB::table('logdata_m')->insert([
                        'keterangan' => "Barang $namaBarang telah terjual oleh $karyawan",
                        'barang'     => $item['idbarang'],
                        'ruangan'    => $request->id_ruangan,
                        'awal'       => $stokAwal,
                        'masuk'      => 0,
                        'keluar'     => $item['jumlah'],
                        'total'      => $stokTotal,
                        'status'     => 1,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                }

                // ===================== 4. Baru hitung pengurangan stok FIFO dan update stock_m =====================
                foreach ($request->items as $item) {
                    $qtySisa = $item['jumlah'];

                    $stokList = DB::table('stock_m')
                        ->where('barang', $item['idbarang'])
                        ->where('ruangan', $request->id_ruangan)
                        ->where('stock', '>', 0)
                        ->orderBy('kadaluarsa', 'asc')
                        ->get();

                    $penguranganStok = [];

                    foreach ($stokList as $stok) {
                        if ($qtySisa <= 0) break;

                        if ($stok->stock >= $qtySisa) {
                            $penguranganStok[] = [
                                'id'        => $stok->id,
                                'stok_baru' => $stok->stock - $qtySisa,
                                'kurang'    => $qtySisa,
                            ];
                            $qtySisa = 0;
                        } else {
                            $penguranganStok[] = [
                                'id'        => $stok->id,
                                'stok_baru' => 0,
                                'kurang'    => $stok->stock,
                            ];
                            $qtySisa -= $stok->stock;
                        }
                    }

                    if ($qtySisa > 0) {
                        throw new \Exception("Stok barang ID {$item['idbarang']} di ruangan {$request->id_ruangan} tidak cukup.");
                    }

                    foreach ($penguranganStok as $kurang) {
                        DB::table('stock_m')->where('id', $kurang['id'])->update([
                            'stock' => $kurang['stok_baru'],
                            'updated_at' => $createdAt
                        ]);
                    }
                }

                DB::commit();
                return response()->json([
                    'message' => 'Penjualan dan transaksi berhasil disimpan',
                    'jual_id' => $jualId,
                    'transaksi_id' => $transaksiId
                ], 201);

            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['error' => $e->getMessage()], 500);
            }
        }

        public function getMetode()
        {
            $data = DB::table('metode_m')
            ->select('id', 'namametode')
            ->get();

            return response()->json($data);
        }

        public function getKasir() {
            return DB::table('karyawan_m')
            ->select('id', 'nama')
            ->where('status', 1)
            ->where('id', '>', 2 )
            ->get();
        }

}
