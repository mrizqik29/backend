<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            // Simpan order_m
            $idOrder = DB::table('order_m')->insertGetId([
                'noorder'     => '', // diupdate setelah dapat ID
                'tanggal'     => Carbon::now()->toDateString(),
                'ruangkirim'  => $request->ruang_tujuan, // dari frontend ruang_order
                'ruangterima' => $request->ruang_order,
                'pengorder'   => $request->karyawan,
                'pengirim'    => 0,
                'status'      => 1,
                'catatan'     => $request->catatan ?? '',
                'created_at'  => now(),
                'updated_at'  => now()
            ]);

            // Update noorder setelah tahu ID
            $noOrder = 'OB-' . now()->format('dmY') . '-' . str_pad($idOrder, 4, '0', STR_PAD_LEFT);
            DB::table('order_m')->where('id', $idOrder)->update(['noorder' => $noOrder]);

            // Loop detail barang
            foreach ($request->items as $item) {
                DB::table('detailorder_t')->insert([
                    'idorder'    => $idOrder,
                    'barang'     => $item['idbarang'],
                    'satuan'     => $item['idsatuan'],
                    'stock'      => $item['stock'],
                    'jumlah'     => $item['jumlah'],
                    'kadaluarsa' => $item['kadaluarsa'] ?? null,
                    'status'     => 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            DB::commit();

            return response()->json(['message' => 'Order berhasil disimpan', 'noorder' => $noOrder], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal menyimpan order', 'error' => $e->getMessage()], 500);
        }
    }

    // Ambil semua ruangan
    public function getRuangan()
    {
        return DB::table('ruangan_m')
            ->select('id', 'namaruangan as ruangan') // pastikan kolom 'ruangan' sesuai nama di tabel
            ->where('status', 1)
            ->get();
    }

    // Ambil semua karyawan
    public function getKaryawan()
    {
        return DB::table('karyawan_m')->where('status', 1)->get();
    }

    // Ambil barang by ruangan dengan stok > 0
    public function getBarangByRuang($idRuang)
    {
        $data = DB::table('stock_m as s')
            ->join('barang_m as b', 's.barang', '=', 'b.id')
            ->join('satuan_m as sat', 'b.satuan', '=', 'sat.id')
            ->select(
                'b.id as idbarang',
                'b.namabarang',
                'b.kodebarang',
                'sat.id as idsatuan',
                'sat.satuan',
                's.stock',
                's.kadaluarsa'
            )
            ->where('s.ruangan', $idRuang)
            ->where('s.stock', '>', 0)
            ->get();

        return response()->json($data);
    }

    public function index()
    {
        $orders = DB::table('order_m')
            ->join('ruangan_m as rk', 'order_m.ruangkirim', '=', 'rk.id')
            ->join('ruangan_m as rt', 'order_m.ruangterima', '=', 'rt.id')
            ->join('karyawan_m as k', 'order_m.pengorder', '=', 'k.id')
            ->select(
                'order_m.id',
                'order_m.noorder',
                'order_m.tanggal',
                'rk.namaruangan as ruangkirim',
                'rt.namaruangan as ruangterima',
                'k.nama as pengorder',
                'order_m.catatan',
                'order_m.status',
                'order_m.created_at',
                'order_m.updated_at'
            )
            ->where('order_m.status', '!=', 0)
            ->orderBy('order_m.status', 'asc')
            ->orderBy('order_m.created_at', 'asc') 
            ->get();

        // Mapping status
        foreach ($orders as $order) {
            switch ($order->status) {
                case 1:
                    $order->status_text = 'Pending';
                    break;
                case 2:
                    $order->status_text = 'Dikirim';
                    break;
                case 3:
                    $order->status_text = 'Diterima';
                    break;
                case 4:
                    $order->status_text = 'Selesai';
                    break;
                default:
                    $order->status_text = '-';
            }
        }

        return response()->json($orders);
    }

        public function Pending()
    {
        $orders = DB::table('order_m')
            ->join('ruangan_m as rk', 'order_m.ruangkirim', '=', 'rk.id')
            ->join('ruangan_m as rt', 'order_m.ruangterima', '=', 'rt.id')
            ->join('karyawan_m as k', 'order_m.pengorder', '=', 'k.id')
            ->select(
                'order_m.id',
                'order_m.noorder',
                'order_m.tanggal',
                'rk.namaruangan as ruangkirim',
                'rt.namaruangan as ruangterima',
                'k.nama as pengorder',
                'order_m.catatan',
                'order_m.status',
                'order_m.created_at',
                'order_m.updated_at'
            )
            ->whereIn('order_m.status', [1, 4])
            ->orderBy('order_m.status', 'asc')
            ->get();

        // Mapping status
        foreach ($orders as $order) {
            switch ($order->status) {
                case 1:
                    $order->status_text = 'Pending';
                    break;
                case 2:
                    $order->status_text = 'Dikirim';
                    break;
                case 3:
                    $order->status_text = 'Diterima';
                    break;
                case 4:
                    $order->status_text = 'Selesai';
                    break;
                default:
                    $order->status_text = '-';
            }
        }

        return response()->json($orders);
    }

    public function detail($id)
    {
        $details = DB::table('detailorder_t as d')
            ->join('barang_m as b', 'd.barang', '=', 'b.id')
            ->join('satuan_m as s', 'b.satuan', '=', 's.id')
            ->select(
                'd.id',
                'b.namabarang as barang',
                'b.kodebarang',
                's.satuan',
                'd.stock',
                'd.jumlah',
                'd.kadaluarsa',
                'd.status',
                'd.created_at',
                'd.updated_at'
            )
            ->where('d.idorder', $id)
            ->where('d.status', 1)
            ->get(); // ambil semua data

        return response()->json($details);
    }

    public function detailEdit($id)
    {
        $details = DB::table('detailorder_t as d')
            ->join('barang_m as b', 'd.barang', '=', 'b.id')
            ->join('satuan_m as s', 'b.satuan', '=', 's.id')
            ->select(
                'd.barang as idbarang',
                'b.namabarang',
                'b.kodebarang',
                's.id as idsatuan',
                's.satuan',
                'd.stock',
                'd.jumlah',
                'd.kadaluarsa',
                'd.status'
            )
            ->where('d.idorder', $id)
            ->get();

        return response()->json($details);
    }

    // Ambil data 1 order untuk edit (header + catatan, dsb.)
    public function show($id)
    {
        $order = DB::table('order_m')
            ->select(
                'id',
                'noorder',
                'tanggal',
                'ruangkirim as ruang_order',
                'ruangterima as ruang_tujuan',
                'pengorder as karyawan',
                'catatan'
            )
            ->where('id', $id)
            ->first();

        if (!$order) {
            return response()->json(['message' => 'Order tidak ditemukan'], 404);
        }

        return response()->json($order);
    }

    // Update order dan detailnya
    public function update(Request $request, $id)
    {
        $request->validate([
            'ruang_order' => 'required',
            'ruang_tujuan' => 'required',
            'tanggal' => 'required|date',
            'karyawan' => 'required',
            'items' => 'required|array|min:1'
        ]);

        DB::beginTransaction();
        try {
            // Update header order
            DB::table('order_m')
                ->where('id', $id)
                ->update([
                    'ruangkirim'  => $request->ruang_order,
                    'ruangterima' => $request->ruang_tujuan,
                    'tanggal'     => $request->tanggal,
                    'pengorder'   => $request->karyawan,
                    'catatan'     => $request->catatan ?? '',
                    'updated_at'  => now()
                ]);

            foreach ($request->items as $item) {
                // Jika barang sudah ada di detailorder_t
                $exists = DB::table('detailorder_t')
                    ->where('idorder', $id)
                    ->where('barang', $item['idbarang'])
                    ->exists();

                if ($exists) {
                    DB::table('detailorder_t')
                        ->where('idorder', $id)
                        ->where('barang', $item['idbarang'])
                        ->update([
                            'satuan'     => $item['idsatuan'],
                            'stock'      => $item['stock'],
                            'jumlah'     => $item['jumlah'],
                            'kadaluarsa' => $item['kadaluarsa'] ?? null,
                            'status'     => $item['status'], // 1 aktif, 0 dihapus
                            'updated_at' => now()
                        ]);
                } else {
                    DB::table('detailorder_t')->insert([
                        'idorder'    => $id,
                        'barang'     => $item['idbarang'],
                        'satuan'     => $item['idsatuan'],
                        'stock'      => $item['stock'],
                        'jumlah'     => $item['jumlah'],
                        'kadaluarsa' => $item['kadaluarsa'] ?? null,
                        'status'     => $item['status'],
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            }

            DB::commit();
            return response()->json(['message' => 'Order berhasil diperbarui']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal update order', 'error' => $e->getMessage()], 500);
        }
    }

public function kirim(Request $request, $id)
{
    try {
        DB::beginTransaction();

        // Update header order
        DB::table('order_m')
            ->where('id', $id)
            ->update([
                'ruangterima' => $request->ruang_tujuan,
                'ruangkirim'  => $request->ruang_order,
                'tanggal'     => $request->tanggal,
                'pengorder'   => $request->karyawan, // dropdown karyawan
                'pengirim'    => $request->pengirim, // dropdown pengirim
                'catatan'     => $request->catatan ?? '', // jangan null
                'status'      => 2,
                'updated_at'  => now()
            ]);

        // Hapus detail lama
        DB::table('detailorder_t')->where('idorder', $id)->delete();

        // Insert ulang barang yang dikirim
        foreach ($request->items as $item) {
            if ($item['status'] == 0) {
                continue; // skip barang yang dihapus
            }

            DB::table('detailorder_t')->insert([
                'idorder'    => $id,
                'barang'     => $item['idbarang'],   // id barang
                'satuan'     => $item['idsatuan'],   // id satuan, bukan text
                'stock'      => $item['stock'],
                'jumlah'     => $item['jumlah'],
                'kadaluarsa' => $item['kadaluarsa'] ?? null,
                'status'     => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

        DB::commit();
        return response()->json(['message' => 'Order berhasil dikirim'], 200);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'Gagal mengirim order',
            'error'   => $e->getMessage()
        ], 500);
    }
}

public function getPengirim($id)
{
    $order = DB::table('order_m')
        ->join('karyawan_m', 'order_m.pengirim', '=', 'karyawan_m.id')
        ->select('karyawan_m.id', 'karyawan_m.nama')
        ->where('order_m.id', $id)
        ->first();

    if (!$order) {
        return response()->json(['message' => 'Data tidak ditemukan'], 404);
    }

    return response()->json($order);
}

public function konfirmasi(Request $request)
{
    try {
        DB::beginTransaction();

        // Validasi awal
        if (!$request->filled('pengirim') || !$request->filled('karyawan') || !$request->filled('id')) {
            return response()->json([
                'message' => 'Data pengirim, pengorder, atau ID tidak boleh kosong.',
                'error' => 'Invalid request'
            ], 422);
        }

        // Ambil data order
        $order = DB::table('order_m')->where('id', $request->id)->first();
        if (!$order) {
            return response()->json(['message' => 'Data order tidak ditemukan'], 404);
        }

        // Ubah status order menjadi 4
        DB::table('order_m')->where('id', $request->id)->update([
            'status' => 4,
            'updated_at' => now()
        ]);

        // Inisialisasi variabel
        $ruangTerimaId = $request->ruang_order;
        $ruangKirimId  = $request->ruang_tujuan;
        $tanggal       = $request->tanggal;
        $karyawan      = $request->karyawan;
        $pengirim      = $request->pengirim;

        $generateNoTrans = function ($id) use ($tanggal) {
            return 'TFB-' . str_replace('-', '', $tanggal) . str_pad($id, 3, '0', STR_PAD_LEFT);
        };

        $transaksiIDs = [];

        // Buat dua transaksi (tipe 4: keluar, tipe 5: masuk)
        foreach ([
            ['ruangan' => $ruangKirimId, 'tipe' => 4, 'pelanggan' => $pengirim],
            ['ruangan' => $ruangTerimaId, 'tipe' => 5, 'pelanggan' => $karyawan],
        ] as $trx) {
            $idTrans = DB::table('transaksi_m')->insertGetId([
                'ruangan'    => $trx['ruangan'],
                'tipe'       => $trx['tipe'],
                'notrans'    => 'TMP',
                'tanggal'    => $tanggal,
                'pelanggan'  => $trx['pelanggan'],
                'total'      => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $notrans = $generateNoTrans($idTrans);
            DB::table('transaksi_m')->where('id', $idTrans)->update(['notrans' => $notrans]);

            $transaksiIDs[$trx['tipe']] = $idTrans;
        }

        // Proses tiap item
        foreach ($request->items as $item) {
            $barangId    = $item['idbarang'];
            $jumlah      = $item['jumlah'];
            $kadaluarsa  = $item['kadaluarsa'] ?? null;

            $harga_jual = DB::table('stock_m')
                ->where('barang', $barangId)
                ->where('ruangan', $ruangKirimId)
                ->value('harga_jual') ?? 0;

            // Insert ke detailtransaksi
            foreach ([4, 5] as $tipe) {
                DB::table('detailtransaksi_t')->insert([
                    'transaksi'  => $transaksiIDs[$tipe],
                    'barang'     => $barangId,
                    'qty'        => $jumlah,
                    'harga_beli' => 0,
                    'harga_jual' => $harga_jual,
                    'total'      => 0,
                    'status'     => 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            // Update stock pengirim (dikurangi)
            DB::table('stock_m')
                ->where('barang', $barangId)
                ->where('ruangan', $ruangKirimId)
                ->decrement('stock', $jumlah);

            // Cek apakah stock penerima sudah ada
            $existing = DB::table('stock_m')
                ->where('barang', $barangId)
                ->where('ruangan', $ruangTerimaId)
                ->first();

            if ($existing) {
                DB::table('stock_m')->where('id', $existing->id)->update([
                    'stock'      => $existing->stock + $jumlah,
                    'kadaluarsa' => $kadaluarsa,
                    'updated_at' => now()
                ]);
            } else {
                $ref = DB::table('stock_m')
                    ->where('barang', $barangId)
                    ->where('ruangan', $ruangKirimId)
                    ->first();

                DB::table('stock_m')->insert([
                    'barang'      => $barangId,
                    'ruangan'     => $ruangTerimaId,
                    'barangmasuk' => $ref->barangmasuk ?? 0,
                    'kirimbarang' => 0,
                    'stock'       => $jumlah,
                    'kadaluarsa'  => $kadaluarsa,
                    'harga_jual'  => $harga_jual,
                    'status'      => 1,
                    'created_at'  => now(),
                    'updated_at'  => now()
                ]);
            }

            // LOGDATA: ambil data untuk log
            $namaBarang        = DB::table('barang_m')->where('id', $barangId)->value('namabarang') ?? '-';
            $namaRuanganKirim  = DB::table('ruangan_m')->where('id', $ruangKirimId)->value('namaruangan') ?? '-';
            $namaRuanganTerima = DB::table('ruangan_m')->where('id', $ruangTerimaId)->value('namaruangan') ?? '-';

            $stockKirimAwal  = DB::table('stock_m')->where('barang', $barangId)->where('ruangan', $ruangKirimId)->value('stock') ?? 0;
            $stockTerimaAwal = DB::table('stock_m')->where('barang', $barangId)->where('ruangan', $ruangTerimaId)->value('stock') ?? 0;

            // Insert log untuk ruang kirim
            DB::table('logdata_m')->insert([
                'keterangan' => "Barang $namaBarang telah dikirim ke ruangan $namaRuanganTerima",
                'barang'     => $barangId,
                'ruangan'    => $ruangKirimId,
                'awal'       => $stockKirimAwal + $jumlah,
                'masuk'      => 0,
                'keluar'     => $jumlah,
                'total'      => $stockKirimAwal,
                'status'     => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Insert log untuk ruang terima
            DB::table('logdata_m')->insert([
                'keterangan' => "Barang $namaBarang telah menerima barang dari ruangan $namaRuanganKirim",
                'barang'     => $barangId,
                'ruangan'    => $ruangTerimaId,
                'awal'       => $existing ? ($existing->stock - $jumlah) : 0,
                'masuk'      => $jumlah,
                'keluar'     => 0,
                'total'      => $existing ? $existing->stock : $jumlah,
                'status'     => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::commit();
        return response()->json(['message' => 'Order berhasil dikonfirmasi']);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'Gagal konfirmasi order',
            'error' => $e->getMessage()
        ], 500);
    }
}
}
