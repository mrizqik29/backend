<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\UniversalExport;
use Maatwebsite\Excel\Excel as ExcelFormat;

class CetakController extends Controller
{
    public function exportExcelUniversal(Request $request)
    {
        // Ambil nama tabel dan nama file dari query string
        $tabel = $request->query('tabel'); // Contoh: logdata
        $namaFile = $request->query('nama_file', 'data.xlsx'); // Default jika tidak diberikan

        // Validasi: nama tabel harus diisi
        if (!$tabel) {
            return response()->json(['error' => 'Parameter "tabel" wajib diisi'], 400);
        }

        // Validasi: pastikan tabel tersedia di database
        if (!Schema::hasTable($tabel)) {
            return response()->json(['error' => 'Tabel tidak ditemukan'], 404);
        }

        // Ambil semua data dari tabel tersebut
        $data = DB::table($tabel)->get();

        // Validasi: jika data kosong, tampilkan warning
        if ($data->isEmpty()) {
            return response()->json(['error' => 'Data kosong, tidak bisa diekspor'], 204);
        }

        // Ekspor dan unduh sebagai file Excel
        return Excel::download(new UniversalExport($data), $namaFile, ExcelFormat::XLSX);
    }
}
