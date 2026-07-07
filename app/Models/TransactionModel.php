<?php

namespace App\Models;
use CodeIgniter\Model;
class TransactionModel extends Model
{
    // 🔥 UBAH BARIS INI: Sesuaikan persis dengan gambar phpMyAdmin kamu (tanpa huruf 's')
    protected $table            = 'transaction'; 
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;

    // Daftarkan semua kolom database induk yang di-insert lewat controller
    protected $allowedFields = [
    'username',
    'alamat',
    'ongkir',
    'total_harga',
    'ppn',
    'biaya_admin',
    'kupon_code',
    'diskon_kupon',
    'status'
];
    // Dates (Ubah ke true jika tabel 'transaction' milikmu memiliki kolom created_at & updated_at)
    protected $useTimestamps = true; 
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $skipValidation = true;
}