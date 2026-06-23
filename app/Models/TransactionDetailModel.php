<?php

namespace App\Models;

use CodeIgniter\Model;

class TransactionDetailModel extends Model
{
    // Sesuaikan persis dengan nama tabel di phpMyAdmin kamu
    protected $table            = 'transaction_detail'; 
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;

    // Field yang diizinkan untuk di-insert dari perulangan (looping) di controller
    protected $allowedFields    = ['transaction_id', 'product_id', 'jumlah', 'diskon', 'subtotal_harga']; 

    // Dates (Aktifkan jika tabel detailmu memiliki kolom created_at & updated_at)
    protected $useTimestamps = true; 
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $skipValidation = true;
    public function getProductsByTransactionIds(array $transactionIds)
{
    if (empty($transactionIds)) {
        return [];
    }

    $details = $this->select('transaction_detail.*, product.nama, product.harga, product.foto')
        ->join('product', 'transaction_detail.product_id = product.id')
        ->whereIn('transaction_id', $transactionIds)
        ->findAll();

    $products = [];

    foreach ($details as $detail) {
        $products[$detail['transaction_id']][] = $detail;
    }

    return $products;
}
}