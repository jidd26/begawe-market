<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Keranjang;
use App\Models\Transaksi;
use App\Models\Category;

class KeranjangUserController extends Controller
{
    public function indexKeranjang()
    {
        $keranjangUser = Keranjang::where('user_id', '=', auth()->user()->id)->where('level', '=', 1)->latest()->get();
        $ct = Category::all();
        return view('user.keranjang.home_keranjang', [
            'cate' => $ct,
            'keSer' => $keranjangUser
        ]);
    }

    public function storeToTransaksi(Request $request)
    {
        $request->validate([
        'first_name_keranjang' => 'required',
    ]);

    // Generate ID transaksi unik
    $transaksi_id = 'TRX-' . time();

    // Simpan ke database
    $transaksi = Transaksi::create([
        'penjual_id' => auth()->id(), // bisa diganti auth()->id()
        'transaksi_id' => $transaksi_id,
        'first_name_keranjang' => $request->first_name_keranjang,
        'status_pesanan' => 'pending',
        
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Checkout berhasil',
        'data' => $transaksi
    ]);
    }

    public function deleteKeranjang($id)
    {
        $kera = Keranjang::find($id);

        $kera->delete();
        return redirect()->route('user.keranjangUser')->with('success', 'Item Berhasil Dihapus');
    }
}
