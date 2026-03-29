<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Checkout extends Model
{
    use HasFactory;

    // Nama tabel
    protected $table = 'checkouts';

    // Kolom yang bisa diisi massal
    protected $fillable = [
    'penjual_id',
    'transaksi_id',
    'first_name_keranjang',
    'nama_buku_keranjang',
    'quantity_keranjang',
    'price_keranjang',
    'gross_amount',
    'status_pesanan',
    'status_pengiriman',
];

    // Jika ingin otomatis cast tipe data tertentu
    protected $casts = [
        'quantity_keranjang' => 'integer',
        'price_keranjang' => 'integer',
        'gross_amount' => 'integer',
    ];

    // Relasi (opsional, jika nanti ingin relasi ke user)
    public function penjual()
    {
        return $this->belongsTo(User::class, 'penjual_id');
    }

    public function pesanan()
{
    return $this->hasOne(Pesanan::class, 'checkout_id');
}
}
