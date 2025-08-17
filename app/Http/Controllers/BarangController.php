<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use App\Models\JenisBarang;


class BarangController extends Controller
{
        public function getRuangan()
        {
            $data = DB::table('ruangan_m as r')
                ->join('departemen_m as d', 'r.departemen', '=', 'd.id') // join ke departemen_m
                ->select(
                    'r.id',
                    'r.namaruangan as ruangan',
                    'd.id as departemen_id',
                    // 'd.namadepartemen as departemen_nama'
                )
                ->orderBy('r.namaruangan')
                ->get();

            return response()->json($data);
        }

        public function getRuanganPengirim()
        {
            $data = DB::table('ruangan_m as r')
                ->join('departemen_m as d', 'r.departemen', '=', 'd.id')
                ->select('r.id', 'r.namaruangan as ruangan')
                ->where('d.id', 1) // departemen 1 = ruang pengirim
                ->orderBy('r.namaruangan')
                ->get();

            return response()->json($data);
        }

        public function getRuanganPenerima()
        {
            $data = DB::table('ruangan_m as r')
                ->join('departemen_m as d', 'r.departemen', '=', 'd.id')
                ->select('r.id', 'r.namaruangan as ruangan')
                ->where('d.id', 2) // departemen 2 = ruang penerima
                ->orderBy('r.namaruangan')
                ->get();

            return response()->json($data);
        }

        public function index()
        {
            $data = DB::table('barang_m as b')
                ->join('jenisbarang_m as j', 'b.jenisbarang', '=', 'j.id')
                ->join('stock_m as st', 'b.id', '=', 'st.barang')
                ->join('ruangan_m as ru', 'st.ruangan', '=', 'ru.id')
                ->select(
                    'b.id',
                    'b.namabarang',
                    'b.kodebarang',
                    'st.stock as jumlah',
                    'st.kadaluarsa',
                    'ru.namaruangan as ruangan',
                    'b.status',
                    'st.status',
                    'st.harga_jual as harga',
                    'j.namajenis as jenisbarang'
                )
                ->where('b.status', 1)
                ->where('st.status', 1)
                ->where('st.stock', '>', 0)
                ->orderBy('b.id', 'asc')
                ->get();

            return response()->json($data);
        }


        public function store(Request $request)
        {
            $validated = $request->validate([
                'namabarang'   => 'required|string|max:255',
                'kodebarang'   => 'required|string|max:100|unique:barang_m,kodebarang',
                'jumlah'       => 'required|integer|min:0',
                'min_jumlah'       => 'required|integer|min:0',
                'jenisbarang'  => 'required|exists:jenisbarang_m,id'
            ]);

            DB::table('barang_m')->insert([
                'namabarang'   => $validated['namabarang'],
                'kodebarang'   => $validated['kodebarang'],
                'jumlah'       => 0,
                'min_jumlah'       => $validated['min_jumlah'],
                'status'       => 1, // default aktif
                'jenisbarang'  => $validated['jenisbarang'],
                'created_at'   => Carbon::now(),
                'updated_at'   => Carbon::now(),
            ]);

            return response()->json(['message' => 'Barang berhasil ditambahkan'], 201);
        }

        public function getJenisBarang()
        {
            return DB::table('jenisbarang_m')->select('id', 'namajenis')->get();
        }

        public function update(Request $request, $id)
        {
            $barangLama = DB::table('barang_m')->where('id', $id)->first();

            if (!$barangLama) {
                return response()->json(['message' => 'Data tidak ditemukan'], 404);
            }

            $validated = $request->validate([
                'namabarang'   => 'required|string|max:255',
                'kodebarang'   => 'required|string|max:100',
                'jumlah'       => 'required|integer|min:0',
                'jenisbarang'  => 'required|exists:jenisbarang_m,id',
                'kadaluarsa'   => 'nullable|date' // tambahkan validasi kadaluarsa
            ]);

            DB::beginTransaction();
            try {
                // Update barang_m
                DB::table('barang_m')->where('id', $id)->update([
                    'namabarang'   => $validated['namabarang'],
                    'kodebarang'   => $validated['kodebarang'],
                    'jenisbarang'  => $validated['jenisbarang'],
                    'updated_at'   => now(),
                ]);

                // Ambil ID ruangan dari stock_m berdasarkan kadaluarsa yang sama
                $idRuangan = DB::table('stock_m')
                    ->where('barang', $id)
                    ->where('kadaluarsa', $validated['kadaluarsa']) // kondisi tambahan
                    ->value('ruangan');

                if (!$idRuangan) {
                    DB::rollBack();
                    return response()->json(['message' => 'Data ruangan atau kadaluarsa tidak ditemukan untuk barang ini'], 404);
                }

                // Ambil stock lama
                $stockLama = DB::table('stock_m')
                    ->where('barang', $id)
                    ->where('ruangan', $idRuangan)
                    ->where('kadaluarsa', $validated['kadaluarsa']) // kondisi tambahan
                    ->value('stock') ?? 0;

                $stockBaru = $validated['jumlah'];

                // Update atau insert ke stock_m berdasarkan kadaluarsa yang sama
                if (DB::table('stock_m')
                    ->where('barang', $id)
                    ->where('ruangan', $idRuangan)
                    ->where('kadaluarsa', $validated['kadaluarsa'])
                    ->exists()
                ) {
                    DB::table('stock_m')
                        ->where('barang', $id)
                        ->where('ruangan', $idRuangan)
                        ->where('kadaluarsa', $validated['kadaluarsa'])
                        ->update([
                            'stock'      => $stockBaru,
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('stock_m')->insert([
                        'barang'     => $id,
                        'ruangan'    => $idRuangan,
                        'kadaluarsa' => $validated['kadaluarsa'],
                        'stock'      => $stockBaru,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Simpan log jika jumlah berubah
                if ($stockBaru != $stockLama) {
                    $masuk = 0;
                    $keluar = 0;
                    $total = 0;

                    if ($stockBaru > $stockLama) {
                        $masuk = $stockBaru - $stockLama;
                        $total = $stockLama + $masuk;
                    } elseif ($stockBaru < $stockLama) {
                        $keluar = $stockLama - $stockBaru;
                        $total = $stockLama - $keluar;
                    }

                    DB::table('logdata_m')->insert([
                        'keterangan' => "Data Barang {$validated['namabarang']} telah diubah",
                        'barang'     => $id,
                        'ruangan'    => $idRuangan,
                        'status'     => 1,
                        'awal'       => $stockLama,
                        'masuk'      => $masuk,
                        'keluar'     => $keluar,
                        'total'      => $total,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::commit();
                return response()->json(['message' => 'Data berhasil diperbarui']);
            } catch (\Exception $e) {
                DB::rollback();
                return response()->json([
                    'message' => 'Terjadi kesalahan',
                    'error' => $e->getMessage()
                ], 500);
            }
        }



        public function destroy($id)
        {
            $barang = DB::table('barang_m')->where('id', $id)->first();

            if (!$barang) {
                return response()->json(['message' => 'Data tidak ditemukan'], 404);
            }

            DB::table('barang_m')->where('id', $id)->update([
                'status' => 0,
                'updated_at' => now(),
            ]);

            return response()->json(['message' => 'Data berhasil di-nonaktifkan']);
        }

        // BARANG MASUK
        public function getBarang() {
            return DB::table('barang_m')
                ->select('id', 'namabarang', 'kodebarang', 'jenisbarang')
                ->where('status', 1)
                ->get();
        }

        public function getKaryawan() {
            return DB::table('karyawan_m')->select('id', 'nama')->where('status', 1)->get();
        }

        public function getMetode() {
            return DB::table('metode_m')->select('id', 'namametode')->where('status', 1)->get();
        }

        public function getDistributor() {
            return DB::table('distributor_m')->select('id', 'nama')->where('status', 1)->get();
        }

        public function simpanBarangMasuk(Request $request)
        {
            DB::beginTransaction();
            try {
                // Generate nomor faktur otomatis
                $lastId = DB::table('barangmasuk_t')->max('id') ?? 0;
                $nextId = str_pad($lastId + 1, 4, '0', STR_PAD_LEFT);
                $tanggal = date('d');
                $bulan = date('m');
                $faktur = "RY/{$bulan}/{$tanggal}/{$nextId}";

                // Simpan ke tabel barangmasuk_t
                $idBarangMasuk = DB::table('barangmasuk_t')->insertGetId([
                    'strukbarang' => $request->strukbarang,
                    'tanggal' => $request->tanggal,
                    'penerima' => $request->penerima,
                    'distributor' => $request->distributor,
                    'status' => 1,
                    'total' => 0,
                    'faktur' => $faktur,
                    'created_at' => $request->created_at,
                    'updated_at' => $request->updated_at,
                ]);

                $totalKeseluruhan = 0;
                $detailData = [];

                // =======================
                // Siapkan insert ke detailbarangmasuk_t
                // =======================
                foreach ($request->items as $item) {
                    // Hitung harga setelah diskon
                    $hargaSetelahDiskon = $item['harga'];

                    if (isset($item['diskonTipe']) && $item['diskonTipe'] === 'persen') {
                        // Diskon persen
                        $hargaSetelahDiskon -= ($item['harga'] * ($item['diskon'] / 100));
                    } else {
                        // Default: rupiah
                        $hargaSetelahDiskon -= $item['diskon'];
                    }

                    // Pastikan tidak minus
                    $hargaSetelahDiskon = max($hargaSetelahDiskon, 0);

                    // Hitung PPN
                    $ppnValue = $hargaSetelahDiskon * (($item['ppn'] ?? 0) / 100);

                    // Harga bersih
                    $hargaBersih = $hargaSetelahDiskon + $ppnValue;

                    // Subtotal
                    $subtotal = $hargaBersih * $item['jumlah'];

                    $totalKeseluruhan += $subtotal;
                    $kadaluarsa = $item['kadaluarsa'] ?? now()->addYears(5)->format('Y-m-d');

                    $detailData[] = [
                        'barangmasuk' => $idBarangMasuk,
                        'barang' => $item['idbarang'],
                        'kodebarang' => $item['kodebarang'],
                        'harga_beli_kotor' => $item['harga'],
                        'diskon' => $item['diskon'] ?? 0,
                        'persen' => $item['persen'] ?? 0,
                        'ppn' => $item['ppn'],
                        'harga_beli_bersih' => $hargaBersih,
                        'jumlah' => $item['jumlah'],
                        'total' => $subtotal,
                        'status' => 1,
                        'kadaluarsa' => $kadaluarsa,
                        'created_at' => $request->created_at,
                        'updated_at' => $request->updated_at,
                    ];
                }
                DB::table('detailbarangmasuk_t')->insert($detailData);

                // =====================
                // Buat data transaksi_m
                // =====================
                $lastTransId = DB::table('transaksi_m')->max('id') ?? 0;
                $nextTransId = $lastTransId + 1;
                $noTrans = sprintf("TFPB-000%s%s", date('Ymd'), $nextTransId);

                $idTransaksi = DB::table('transaksi_m')->insertGetId([
                    'tipe' => 1,
                    'notrans' => $noTrans,
                    'tanggal' => now()->format('Y-m-d'),
                    'pelanggan' => 1,
                    'ruangan' => 1,
                    'total' => $totalKeseluruhan,
                    'created_at' => $request->created_at,
                    'updated_at' => $request->updated_at,
                ]);

                // =====================
                // Loop item → insert ke stock_m & detailtransaksi_t
                // =====================
                foreach ($request->items as $item) {
                    $idBarang = $item['idbarang'];
                    $namabarang = $item['namabarang'];
                    $jumlahMasuk = $item['jumlah'];
                    $kadaluarsa = $item['kadaluarsa'] ?? now()->addYears(5)->format('Y-m-d');

                    // Hitung harga bersih untuk stok & penjualan
                    $hargaSetelahDiskon = $item['harga'];

                    if (isset($item['diskonTipe']) && $item['diskonTipe'] === 'persen') {
                        $hargaSetelahDiskon -= ($item['harga'] * ($item['diskon'] / 100));
                    } else {
                        $hargaSetelahDiskon -= $item['diskon'];
                    }

                    $hargaSetelahDiskon = max($hargaSetelahDiskon, 0);

                    $ppnValue = $hargaSetelahDiskon * (($item['ppn'] ?? 0) / 100);
                    $hargaBersih = $hargaSetelahDiskon + $ppnValue;

                    // Harga jual (tambahan margin 11% + 30%)
                    $hargaJual = $hargaBersih + ($hargaBersih * 0.11) + ($hargaBersih * 0.30);

                    // Cek stok lama berdasarkan barang & kadaluarsa
                    $stokExist = DB::table('stock_m')
                        ->where('barang', $idBarang)
                        ->whereDate('kadaluarsa', $kadaluarsa)
                        ->first();

                    if ($stokExist) {
                        // Update stok lama
                        $stokBaru = $stokExist->stock + $jumlahMasuk;

                        DB::table('stock_m')
                            ->where('id', $stokExist->id)
                            ->update([
                                'stock' => $stokBaru,
                                'harga_jual' => $hargaJual,
                                'updated_at' => $request->updated_at
                            ]);

                        $stokLama = $stokExist->stock;
                    } else {
                        // Barang baru
                        $stokLama = 0;
                        $stokBaru = $jumlahMasuk;

                        DB::table('stock_m')->insert([
                            'barang' => $idBarang,
                            'ruangan' => 1,
                            'stock' => $stokBaru,
                            'barangmasuk' => $idBarangMasuk,
                            'kadaluarsa' => $kadaluarsa,
                            'harga_jual' => $hargaJual,
                            'kirimbarang' => 0,
                            'status' => 1,
                            'created_at' => $request->created_at,
                            'updated_at' => $request->updated_at,
                        ]);
                    }

                    // Insert ke detailtransaksi_t
                    DB::table('detailtransaksi_t')->insert([
                        'transaksi' => $idTransaksi,
                        'barang' => $idBarang,
                        'qty' => $jumlahMasuk,
                        'harga_beli' => $hargaBersih,
                        'harga_jual' => 0,
                        'total' => $hargaBersih * $jumlahMasuk,
                        'status' => 1,
                        'created_at' => $request->created_at,
                        'updated_at' => $request->updated_at,
                    ]);

                    // Simpan log
                    DB::table('logdata_m')->insert([
                        'keterangan' => "Penerimaan Barang " . $namabarang,
                        'barang' => $idBarang,
                        'ruangan' => 1,
                        'awal' => $stokLama,
                        'masuk' => $jumlahMasuk,
                        'keluar' => 0,
                        'total' => $stokBaru,
                        'status' => 1,
                        'created_at' => $request->created_at,
                        'updated_at' => $request->updated_at,
                    ]);
                }

                // Update total di barangmasuk_t
                DB::table('barangmasuk_t')
                    ->where('id', $idBarangMasuk)
                    ->update([
                        'total' => $totalKeseluruhan,
                        'updated_at' => $request->updated_at,
                    ]);

                DB::commit();
                return response()->json([
                    'message' => 'Barang masuk berhasil disimpan',
                    'faktur' => $faktur
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Gagal menyimpan barang masuk',
                    'error' => $e->getMessage()
                ], 500);
            }
        }

        public function ViewBarangIn()
        {
            $data = DB::table('barangmasuk_t')
                ->where('barangmasuk_t.status', 1)
                ->join('karyawan_m', 'barangmasuk_t.penerima', '=', 'karyawan_m.id')
                ->join('distributor_m', 'barangmasuk_t.distributor', '=', 'distributor_m.id')
                ->leftJoin('detailbarangmasuk_t', function ($join) {
                    $join->on('barangmasuk_t.id', '=', 'detailbarangmasuk_t.barangmasuk')
                        ->where('detailbarangmasuk_t.status', 1 );
                })
                ->select(
                    'barangmasuk_t.id',
                    'barangmasuk_t.strukbarang',
                    'barangmasuk_t.faktur',
                    'barangmasuk_t.total',
                    'barangmasuk_t.tanggal',
                    'karyawan_m.nama as penerima',
                    'distributor_m.nama as distributor',
                    DB::raw('COUNT(detailbarangmasuk_t.id) as jumlah')
                )
                ->groupBy(
                    'barangmasuk_t.id',
                    'barangmasuk_t.strukbarang',
                    'barangmasuk_t.faktur',
                    'barangmasuk_t.total',
                    'barangmasuk_t.tanggal',
                    'karyawan_m.nama',
                    'distributor_m.nama'
                )
                ->get();

            return response()->json($data);
        }

        public function getDetail($id)
        {
            $details = DB::table('detailbarangmasuk_t')
                ->join('barang_m', 'detailbarangmasuk_t.barang', '=', 'barang_m.id')
                ->select(
                    'detailbarangmasuk_t.id',
                    'barang_m.namabarang',
                    'detailbarangmasuk_t.kodebarang',
                    'detailbarangmasuk_t.harga_beli_bersih as harga',
                    'detailbarangmasuk_t.jumlah',
                    'detailbarangmasuk_t.total'
                )
                ->where('detailbarangmasuk_t.barangmasuk', $id)
                ->where('detailbarangmasuk_t.status', 1)
                ->get();

            return response()->json($details);
        }

        public function destroybarangmasuk($id)
        {
            DB::beginTransaction();

            try {
                $details = DB::table('detailbarangmasuk_t')
                    ->where('barangmasuk', $id)
                    ->where('status', 1)
                    ->get();

                foreach ($details as $detail) {
                    $barangId = $detail->barang;
                    $jumlahKeluar = $detail->jumlah;
                    $kadaluarsa = $detail->kadaluarsa ?? now()->addYears(5)->format('Y-m-d');

                    // Ambil stok saat ini dari stock_m berdasarkan barang & kadaluarsa
                    $stokRow = DB::table('stock_m')
                        ->where('barang', $barangId)
                        ->whereDate('kadaluarsa', $kadaluarsa)
                        ->where('status', 1)
                        ->first();

                    if (!$stokRow) {
                        DB::rollBack();
                        return response()->json([
                            'message' => 'Stok tidak ditemukan.',
                            'barang_id' => $barangId
                        ], 400);
                    }

                    $currentStock = $stokRow->stock;

                    // Validasi: tidak boleh minus
                    if ($currentStock < $jumlahKeluar) {
                        DB::rollBack();
                        return response()->json([
                            'message' => 'Stok barang tidak mencukupi untuk melakukan pengurangan karena sudah ada transaksi.',
                            'barang_id' => $barangId,
                            'stok_saat_ini' => $currentStock,
                            'jumlah_dikurangi' => $jumlahKeluar
                        ], 400);
                    }

                    // Kurangi jumlah stok di stock_m
                    DB::table('stock_m')
                        ->where('id', $stokRow->id)
                        ->decrement('stock', $jumlahKeluar);

                    // Ambil nama barang untuk log
                    $namaBarang = DB::table('barang_m')->where('id', $barangId)->value('namabarang');

                    // Hitung total setelah pengurangan
                    $total = $currentStock - $jumlahKeluar;
                    $ruanganId = $stokRow->ruangan ?? null;

                    // Masukkan log ke logdata_m
                    DB::table('logdata_m')->insert([
                        'keterangan' => 'Barang ' . $namaBarang . ' telah dihapus dari penerimaan',
                        'barang' => $barangId,
                        'ruangan' => $ruanganId,
                        'awal' => $currentStock,
                        'masuk' => 0,
                        'keluar' => $jumlahKeluar,
                        'total' => $total,
                        'status' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Soft delete master dan detail
                DB::table('barangmasuk_t')
                    ->where('id', $id)
                    ->update(['status' => 0, 'updated_at' => now()]);

                DB::table('detailbarangmasuk_t')
                    ->where('barangmasuk', $id)
                    ->update(['status' => 0, 'updated_at' => now()]);

                DB::commit();
                return response()->json(['message' => 'Data berhasil dihapus.']);

            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Terjadi kesalahan saat menghapus data.',
                    'error' => $e->getMessage()
                ], 500);
            }
        }


}
