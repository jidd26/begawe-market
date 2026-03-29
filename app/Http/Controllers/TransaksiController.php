<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

use App\Models\checkout;
use App\Models\Keranjang;
use App\Models\Pesanan;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    public function transaksiUser($id)
    {
        $gtKeranjang = Keranjang::findOrFail($id);

        return view('user.transaksi.home_transaksi', compact('gtKeranjang'));


    }

      // Simpan data keranjang saat checkout, redirect ke place order
   public function checkout(Request $request, $keranjang_id)
{
    // Ambil data keranjang milik user
    $keranjang = Keranjang::with('buku')
        ->where('id', $keranjang_id)
        ->where('user_id', auth()->id())
        ->firstOrFail();

    // Hitung total
    $price = $keranjang->buku->harga_buku;
    $total = $keranjang->quantity * $price;

    // Simpan ke tabel checkouts
    $transaksi = Checkout::create([
        'penjual_id' => auth()->id(),
        'transaksi_id' => 'TRX-' . time(),
        'first_name_keranjang' => auth()->user()->first_name,
        'nama_buku_keranjang' => $keranjang->buku->nama_buku,
        'quantity_keranjang' => $keranjang->quantity,
        'price_keranjang' => $price,
        'gross_amount' => $total,
        'status_pesanan' => 'pending',
        'status_pengiriman' => 'belum dikirim',
    ]);

    return view('user.transaksi.home_transaksi', compact('transaksi'));
}

    // Tampilkan halaman place order dengan data transaksi
    public function placeOrder($transaksi_id)
    {
        $transaksi = checkout::where('transaksi_id', $transaksi_id)->firstOrFail();

        return view('place_order', compact('transaksi'));
    }

    // Proses place order (redirect ke WhatsApp)
    public function placeOrderSubmit(Request $request, $transaksi_id)
    {
        $transaksi = checkout::where('transaksi_id', $transaksi_id)->firstOrFail();

        $pesan = "* PESANAN BARU*%0A%0A"
            . " Nama: {$transaksi->first_name_keranjang}%0A"
            . " Buku: {$transaksi->nama_buku_keranjang}%0A"
            . " Jumlah: {$transaksi->quantity_keranjang}%0A"
            . " Harga: Rp {$transaksi->price_keranjang}%0A"
            . " Total: Rp {$transaksi->gross_amount}%0A"
            . "ID Transaksi: {$transaksi->transaksi_id}%0A"
            . " Status: {$transaksi->status_pesanan}";

        // Optional: update status pesanan jika perlu
        // $transaksi->status_pesanan = 'confirmed';
        // $transaksi->save();

        // Redirect ke WhatsApp dengan pesan
        return redirect("https://wa.me/6282280297735?text=$pesan");
    }



    // public function lanjut(Request $request)
    // {
    //     // Set your Merchant Server Key
    //     \Midtrans\Config::$serverKey = 'Mid-server-SIIPnombFqWXKbaWRdMJOkrH';
    //     // Set to Development/Sandbox Environment (default). Set to true for Production Environment (accept real transaction).
    //     \Midtrans\Config::$isProduction = false;
    //     // Set sanitization on (default)
    //     \Midtrans\Config::$isSanitized = true;
    //     // Set 3DS transaction for credit card to true
    //     \Midtrans\Config::$is3ds = true;

    //     // $qty = $request->get('quantity_keranjang');
    //     // $prc = $request->get('price_keranjang');
    //     // $totalS = $qty * $prc;

    //     // $params = array(
    //     //     'transaction_details' => array(
    //     //         'order_id' => rand(),
    //     //         'gross_amount' => $totalS,
    //     //     ),
    //     //     'item_details' => array(
    //     //         [
    //     //             'id' => rand(),
    //     //             'price' => $prc,
    //     //             'quantity' => $qty,
    //     //             'name' => $request->get('nama_buku_keranjang')
    //     //         ],
    //     //     ),
    //     //     'customer_details' => array(
    //     //         'first_name' => $request->get('first_name_keranjang'),
    //     //         'last_name' => $request->get('last_name_keranjang'),
    //     //         'email' => $request->get('email_keranjang'),
    //     //     ),
    //     // );

    //     // $snapToken = \Midtrans\Snap::getSnapToken($params);
    //     // return view('user.transaksi.lanjut_transaksi', [
    //     //     'snap_token' => $snapToken
    //     // ]);
    // }
    public function storeTransaksi(Request $request)
    {
        // return $request;
        $json = json_decode($request->get('json_response'));
        $trans = new Transaksi();
        $trans->penjual_id = $request->get('penjual_id');
        $trans->status = $json->transaction_status;
        $trans->nama_buku_keranjang = $request->get('nama_buku_keranjang');
        $trans->quantity_keranjang = $request->get('quantity_keranjang');
        $trans->price_keranjang = $request->get('price_keranjang');
        $trans->first_name_keranjang = $request->get('first_name_keranjang');
        $trans->last_name_keranjang = $request->get('last_name_keranjang');
        $trans->email_keranjang = $request->get('email_keranjang');
        $trans->transaction_id = $json->transaction_id;
        $trans->order_id = $json->order_id;
        $trans->gross_amount = $json->gross_amount;
        $trans->payment_type = $json->payment_type;
        $trans->transaction_time = isset($json->transaction_time) ? $json->transaction_time : null;
        $trans->payment_code = isset($json->payment_code) ? $json->payment_code : null;
        $trans->pdf_url = isset($json->pdf_url) ? $json->pdf_url : null;
        $trans->save();
        if ($trans) {
            $data = DB::table('keranjangs')->where('id', $request->get('id_transaksi'))->update(['level' => 2]);
            return redirect()->route('user.Home')->with('success', 'Transaksi Berhasil Dilakukan');
        }
    }

      public function viewTransaksiPenjual()
    {
        // Semua checkout yang belum memiliki record di tabel pesanan
        $dataPesanan = Checkout::where('penjual_id', auth()->guard('webpenjual')->user()->id)
                               ->whereDoesntHave('pesanan') // hanya yang belum diproses
                               ->latest()
                               ->get();

        return view('penjual.transaksi.index_transaksi', [
            'dataPesanan' => $dataPesanan
        ]);
    }

    // Update status pesanan
    public function sendToPesanan(Request $request)
    {
        $validasi = $request->validate([
            'penjual_id' => 'required',
            'checkout_id' => 'required',
            'first_name_keranjang' => 'required',
            'status_pesanan' => 'required'
        ]);

        // Simpan ke tabel pesanan
        Pesanan::create([
            'penjual_id' => $validasi['penjual_id'],
            'checkout_id' => $validasi['checkout_id'],
            'first_name_keranjang' => $validasi['first_name_keranjang'],
            'status_pesanan' => $validasi['status_pesanan']
        ]);

        $pesan = $validasi['status_pesanan'] === "Diterima" ? 'Pesanan Berhasil Diterima' : 'Pesanan Berhasil Ditolak';
        return redirect()->route('penjual.pesanan')->with('success', $pesan);
    }

    // Menampilkan semua pesanan yang sudah diproses (level 2)
    public function homePesananPenjual()
    {
        $penjual_id = Auth::guard('webpenjual')->user()->id;

        // Checkout yang belum punya entry di tabel pesanans
        $dPesanan = Checkout::where('penjual_id', Auth::guard('webpenjual')->user()->id)
        ->whereDoesntHave('pesanan') // butuh relasi di model Checkout
        ->latest()
        ->get();

        return view('penjual.transaksi.home_pesanan', [
            'dPesanan' => $dPesanan
        ]);
    }

    // Aksi Terima / Tolak pesanan
    public function updatePesanan(Request $request)
    {
        $request->validate([
            'checkout_id' => 'required|exists:checkouts,id',
            'status_pesanan' => 'required|in:Diterima,Ditolak'
        ]);

        $checkout = Checkout::findOrFail($request->checkout_id);

        // Simpan ke tabel pesanans
        Pesanan::create([
            'penjual_id' => $checkout->penjual_id,
            'checkout_id' => $checkout->id,
            'first_name_keranjang' => $checkout->first_name_keranjang,
            'nama_buku_keranjang' => $checkout->nama_buku_keranjang,
            'quantity_keranjang' => $checkout->quantity_keranjang,
            'price_keranjang' => $checkout->price_keranjang,
            'gross_amount' => $checkout->gross_amount,
            'status_pesanan' => $request->status_pesanan,
            'status_pengiriman' => 'belum dikirim',
        ]);

        return redirect()->route('penjual.pesanan')->with('success',
            'Pesanan berhasil diubah menjadi ' . $request->status_pesanan
        );
    }

    public function homeHistory()
    {
        $dataP = Pesanan::where('first_name_keranjang', '=', auth()->user()->first_name)->latest()->get();
        return view('user.history.home_history', [
            'dataP' => $dataP
        ]);
    }
}
