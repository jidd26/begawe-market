<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
    protected $fillable = [
    'penjual_id',
    'transaksi_id',
    'first_name_keranjang',
    'status_pesanan',
    'status_pengiriman',
    
];

    public function transaksi()
    {
        return $this->belongsTo('App\Models\Transaksi', 'transaksi_id');
    }

    public function penjual()
    {
        return $this->belongsTo('App\Models\Penjual', 'penjual_id');
    }
}
