<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KirimController extends Controller
{

        public function store(Request $request)
        {
            DB::beginTransaction();
            try {
                /**
                 * =======================================================
                 * 1. Hitung total jumlah barang
                 * =======================================================
                 */
                $totalJumlah = array_sum(array_column($request->items, 'jumlah'));

                /**
                 * =======================================================
                 * 2. Simpan header ke sendbarang_m
                 * =======================================================
                 */
                $idSend = DB::table('sendbarang_m')->insertGetId([
                    'ruangawal'   => $request->ruang_pengirim,
                    'ruangakhir'  => $request->ruang_penerima,
                    'tanggal'     => $request->tanggal,
                    'jumlah'      => $totalJumlah,
                    'karyawan'    => $request->karyawan,
                    'status'      => 1,
                    'created_at'  => now(),
                    'updated_at'  => now()
                ]);

                /**
                 * =======================================================
                 * 3. Simpan header transaksi untuk pengirim
                 * =======================================================
                 */
                $idTransPengirim = DB::table('transaksi_m')->insertGetId([
                    'ruangan'   => $request->ruang_pengirim,
                    'tipe'      => 4,
                    'notrans'   => 'TFK-000' . date('my') . $idSend,
                    'tanggal'   => now(),
                    'pelanggan' => $request->karyawan,
                    'total'     => 0,
                    'created_at'=> now(),
                    'updated_at'=> now()
                ]);

                /**
                 * =======================================================
                 * 4. Simpan header transaksi untuk penerima
                 * =======================================================
                 */
                $idTransPenerima = DB::table('transaksi_m')->insertGetId([
                    'ruangan'   => $request->ruang_penerima,
                    'tipe'      => 4,
                    'notrans'   => 'TFT-000' . date('my') . $idSend,
                    'tanggal'   => now(),
                    'pelanggan' => $request->karyawan,
                    'total'     => 0,
                    'created_at'=> now(),
                    'updated_at'=> now()
                ]);

                /**
                 * =======================================================
                 * 5. Loop tiap barang (FIFO)
                 * =======================================================
                 */
                foreach ($request->items as $item) {
                    $jumlahDikirim = $item['jumlah'];
                    $barangId      = $item['idbarang'];

                    // Ambil stok ruang pengirim urut dari yang paling lama masuk
                    $stokBatchList = DB::table('stock_m')
                        ->where('barang', $barangId)
                        ->where('ruangan', $request->ruang_pengirim)
                        ->where('stock', '>', 0)
                        ->orderBy('created_at', 'asc')
                        ->get();

                    if ($stokBatchList->isEmpty()) {
                        throw new \Exception("Stok untuk barang ID {$barangId} tidak mencukupi di ruang pengirim.");
                    }

                    foreach ($stokBatchList as $batch) {
                        if ($jumlahDikirim <= 0) break;

                        $ambilDariBatch = min($batch->stock, $jumlahDikirim);
                        $jumlahDikirim -= $ambilDariBatch;

                        /**
                         * Kurangi stok ruang pengirim
                         */
                        DB::table('stock_m')
                            ->where('id', $batch->id)
                            ->decrement('stock', $ambilDariBatch);

                        /**
                         * Tambah stok penerima (update atau insert baru)
                         */
                        $stokPenerima = DB::table('stock_m')
                            ->where('barang', $barangId)
                            ->where('ruangan', $request->ruang_penerima)
                            ->where('kadaluarsa', $batch->kadaluarsa)
                            ->first();

                        if ($stokPenerima) {
                            DB::table('stock_m')
                                ->where('id', $stokPenerima->id)
                                ->increment('stock', $ambilDariBatch);
                        } else {
                            DB::table('stock_m')->insert([
                                'barang'      => $barangId,
                                'ruangan'     => $request->ruang_penerima,
                                'barangmasuk' => 0,
                                'kirimbarang' => $idSend,
                                'stock'       => $ambilDariBatch,
                                'kadaluarsa'  => $batch->kadaluarsa,
                                'harga_jual'  => $batch->harga_jual,
                                'status'      => 1,
                                'created_at'  => now(),
                                'updated_at'  => now()
                            ]);
                        }

                        /**
                         * =======================================================
                         * 6. Simpan detail ke detailtransaksi_t (pengirim)
                         * =======================================================
                         */
                        DB::table('detailtransaksi_t')->insert([
                            'transaksi'   => $idTransPengirim,
                            'barang'      => $barangId,
                            'qty'         => $ambilDariBatch,
                            'harga_beli'  => 0,
                            'harga_jual'  => $batch->harga_jual,
                            'total'       => 0,
                            'status'      => 1,
                            'created_at'  => now(),
                            'updated_at'  => now()
                        ]);

                        /**
                         * =======================================================
                         * 7. Simpan detail ke detailtransaksi_t (penerima)
                         * =======================================================
                         */
                        DB::table('detailtransaksi_t')->insert([
                            'transaksi'   => $idTransPenerima,
                            'barang'      => $barangId,
                            'qty'         => $ambilDariBatch,
                            'harga_beli'  => 0,
                            'harga_jual'  => $batch->harga_jual,
                            'total'       => 0,
                            'status'      => 1,
                            'created_at'  => now(),
                            'updated_at'  => now()
                        ]);

                        /**
                         * =======================================================
                         * 8. Simpan detailsendbarang_t (pengirim & penerima)
                         * =======================================================
                         */
                        // Pengirim
                        DB::table('detailsendbarang_t')->insert([
                            'barang'     => $barangId,
                            'ruangan'    => $request->ruang_pengirim,
                            'qtyin'      => 0,
                            'qtyout'     => $ambilDariBatch,
                            'hargajual'  => $batch->harga_jual,
                            'tanggal'    => $request->tanggal,
                            'status'     => 1,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);

                        // Penerima
                        DB::table('detailsendbarang_t')->insert([
                            'barang'     => $barangId,
                            'ruangan'    => $request->ruang_penerima,
                            'qtyin'      => $ambilDariBatch,
                            'qtyout'     => 0,
                            'hargajual'  => $batch->harga_jual,
                            'tanggal'    => $request->tanggal,
                            'status'     => 1,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);

                        /**
                         * =======================================================
                         * 9. Simpan logdata_m (pengirim & penerima)
                         * =======================================================
                         */
                        $namaBarang = DB::table('barang_m')->where('id', $barangId)->value('namabarang');
                        $namaRuangPengirim = DB::table('ruangan_m')->where('id', $request->ruang_pengirim)->value('namaruangan');
                        $namaRuangPenerima = DB::table('ruangan_m')->where('id', $request->ruang_penerima)->value('namaruangan');

                        // Pengirim
                        DB::table('logdata_m')->insert([
                            'keterangan' => "Barang {$namaBarang} telah dikirim ke ruangan {$namaRuangPenerima}",
                            'barang'     => $barangId,
                            'ruangan'    => $request->ruang_pengirim,
                            'awal'       => $batch->stock,
                            'masuk'      => 0,
                            'keluar'     => $ambilDariBatch,
                            'total'      => $batch->stock - $ambilDariBatch,
                            'status'     => 1,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);

                        // Penerima
                        DB::table('logdata_m')->insert([
                            'keterangan' => "Barang {$namaBarang} telah diterima dari ruangan {$namaRuangPengirim}",
                            'barang'     => $barangId,
                            'ruangan'    => $request->ruang_penerima,
                            'awal'       => $stokPenerima->stock ?? 0,
                            'masuk'      => $ambilDariBatch,
                            'keluar'     => 0,
                            'total'      => ($stokPenerima->stock ?? 0) + $ambilDariBatch,
                            'status'     => 1,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                    }

                    if ($jumlahDikirim > 0) {
                        throw new \Exception("Stok tidak cukup untuk barang ID {$barangId}.");
                    }
                }

                DB::commit();
                return response()->json(['status' => 'success', 'message' => 'Barang berhasil dikirim']);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
            }
        }

        public function getBarangByRuangan($ruanganId)
        {
                $data = DB::table('barang_m as b')
                    ->join('stock_m as st', 'b.id', '=', 'st.barang')
                    ->where('st.ruangan', $ruanganId)
                    ->where('st.stock', '>', 0) // hanya yang ada stok
                    ->select(
                        'b.id',
                        'b.namabarang',
                        'b.kodebarang',
                        'st.kadaluarsa',
                        'st.stock as jumlah'
                    )
                    ->get();

                return response()->json($data);
        }

        public function getStockBarang(Request $request)
        {
    $barangId = $request->barang;
    $ruanganId = $request->ruangan;

    $query = DB::table('stock_m as s')
        ->where('s.barang', $barangId);

    if (!empty($ruanganId)) {
        $query->where('s.ruangan', $ruanganId);
    }

    // Ambil semua stok yang ada, urutkan berdasarkan kadaluarsa (FIFO)
    $stocks = $query->orderBy('s.kadaluarsa', 'asc')->get();

    $stockTotal = $stocks->sum('stock'); // total stok semua batch
    $kadaluarsa = $stocks->isEmpty() ? null : $stocks->first()->kadaluarsa; // kadaluarsa terdekat
    $hargaJualTertinggi = $stocks->max('harga_jual'); // harga jual tertinggi

    return response()->json([
        'stock' => $stockTotal,
        'kadaluarsa' => $kadaluarsa,
        'harga_jual' => $hargaJualTertinggi,
        'stocks_detail' => $stocks // opsional, bisa juga dikirim semua stok detailnya
    ]);
        }

        public function getRuangan()
        {
            $data = DB::table('ruangan_m as r')
                ->join('departemen_m as d', 'r.departemen', '=', 'd.id') // join ke departemen_m
                ->select(
                    'r.id',
                    'r.namaruangan as ruangan',
                    'd.id as departemen_id',
                    'd.departemen as departemen_nama'
                )
                ->orderBy('r.namaruangan')
                ->get();

            return response()->json($data);
        }
 
}
