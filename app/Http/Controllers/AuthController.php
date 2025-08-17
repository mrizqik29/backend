<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\UserM;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    // ===========================
    // REGISTER
    // ===========================
    public function register(Request $request)
    {
        // Validasi data
        $validator = Validator::make($request->all(), [
            'username' => 'required|unique:user_m',
            'password' => 'required|min:6',
            'nama'     => 'required|string',
            'ttl'      => 'required|date',
            'alamat'   => 'required|string',
            'nohp'     => 'required|string',
            'email'    => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Insert ke user_m
            $idUser = DB::table('user_m')->insertGetId([
                'username'   => $request->username,
                'password'   => Hash::make($request->password),
                'status'     => 1,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);

            // Insert ke user_d
            DB::table('user_d')->insert([
                'nama'       => $request->nama,
                'ttl'        => $request->ttl,
                'alamat'     => $request->alamat,
                'nohp'       => $request->nohp,
                'email'      => $request->email,
                'id_user'    => $idUser,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Registrasi berhasil'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Registrasi gagal',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // ===========================
    // LOGIN
    // ===========================
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // Ambil user dari model UserM
        $user = UserM::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Username atau password salah'
            ], 401);
        }

        if ($user->status != 1) {
            return response()->json([
                'message' => 'Akun tidak aktif. Silakan hubungi admin.'
            ], 403);
        }

        // Generate token pakai guard api
        $token = auth('api')->login($user);

        return response()->json([
            'message' => 'Login berhasil',
            'token'   => $token,
            'user'    => $user,
        ]);
    }

    // ===========================
    // LOGOUT
    // ===========================
    public function logout()
    {
        auth('api')->logout();
        return response()->json(['message' => 'Logout berhasil']);
    }
}
