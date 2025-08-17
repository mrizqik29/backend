<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserM;

class UserMController extends Controller
{
    // Fungsi untuk ambil semua data dari tabel user_m
    public function index()
    {
        return response()->json(UserM::all());
    }

    // Fungsi untuk simpan data baru (opsional kalau nanti ingin pakai POST)
    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'status' => 'required|boolean',
        ]);

        $user = UserM::create([
            'username' => $request->username,
            'password' => bcrypt($request->password), // hash password
            'status' => $request->status,
        ]);

        return response()->json($user, 201);
    }
}
