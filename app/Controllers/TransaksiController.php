<?php

namespace App\Controllers;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Services\RajaOngkirService;
use App\Models\TransactionModel;
use App\Models\TransactionDetailModel;
    class TransaksiController extends BaseController
    {
        protected $cart;
        protected $transactionModel;
        protected $transactionDetailModel;

        public function __construct()
        {   
            $this->cart = service('cart');
            $this->transactionModel = new TransactionModel();
            $this->transactionDetailModel = new TransactionDetailModel(); 
            helper(['number']);
        }

        // TAMPILKAN KERANJANG
        public function index()
        {
            helper(['form', 'number']);
        $data = [
        'items' => $this->cart->contents(),
        'total' => $this->cart->total()
    ];

            return view('v_keranjang', $data);
        }
        // TAMBAH KE CART
        public function cart_add()
        {
            $this->cart->insert([
                'id'    => $this->request->getPost('id'),
                'qty'   => 1,
                'price' => $this->request->getPost('harga'),
                'name'  => $this->request->getPost('nama'),
                'options' => [
                    'foto' => $this->request->getPost('foto')
                ]
            ]);

            session()->setFlashdata(
                'success',
                'Produk berhasil ditambahkan ke keranjang.'
            );

            return redirect()->to(base_url('/'));
        }
        public function cart_edit()
    {
        $i = 1;
        foreach ($this->cart->contents() as $item) {
            $qty = $this->request->getPost('qty' . $i++);

            $this->cart->update([
                'rowid' => $item['rowid'],
                'qty'   => $qty
            ]);
        }

        session()->setFlashdata(
            'success',
            'Keranjang berhasil diperbarui'
        );
        return redirect()->to(base_url('keranjang'));
    }   
        public function cart_delete($rowid)
    {
        $this->cart->remove($rowid);

        session()->setFlashdata(
            'success',
            'Produk berhasil dihapus dari keranjang'
        );

        return redirect()->to(base_url('keranjang'));
    }
        public function cart_clear()
    {
        $this->cart->destroy();

        session()->setFlashdata(
            'success',
            'Keranjang berhasil dikosongkan'
        );

        return redirect()->to(base_url('keranjang'));
    }
        public function checkout()
    {  
        helper(['form', 'number']);
        
        $data = [
            'items' => $this->cart->contents(),
            'total' => $this->cart->total() 
        ];

        return view('v_checkout', $data);
    }   
        public function destinations()
    {
        $search = $this->request->getGet('q'); 

        $results = [
            'id'   => $search,
            'text' => $search
        ];
        $service = new RajaOngkirService();
    $response = $service->getDestination($search);

    $results = [];
    $data = $response['data'] ?? [];

    foreach ($data as $item) {
        $results[] = [
            'id'   => $item['id'],
            'text' => $item['label']
        ];
    }

        return $this->response->setJSON([
            'results' => $results
        ]);
    }
        public function costs()
    {
        $origin = '64999';
        $destination = $this->request->getGet('destination');
        $weight = '1000';
        $courier = 'jne'; 

        $service = new RajaOngkirService();
        $response = $service->getCost($origin, $destination, $weight, $courier);

        $results = [];
        $data = $response['data'] ?? [];

        foreach ($data as $item) {
            $results[] = [
                'service'     => $item['service'],
                'description' => $item['description'],
                'cost'        => $item['cost'],
                'etd'         => $item['etd']
            ];
        }

        return $this->response->setJSON($results);
    }
   public function buy()
{

    helper('transaksi');

    $cartItems = $this->cart->contents();

    if (empty($cartItems)) {
        return redirect()->back()->with('error', 'Keranjang kosong');
    }

    // HITUNG SUBTOTAL
    $subtotal = 0;
    foreach ($cartItems as $item) {
        $subtotal += $item['qty'] * $item['price'];
    }

    // INPUT
    $ongkir = (float) $this->request->getPost('layanan');
    $kupon  = $this->request->getPost('kupon_code');

    // 🔥 PASTIKAN FUNCTION INI ADA DI helper('transaksi')
    $ppn        = hitung_ppn($subtotal);
    $biayaAdmin = hitung_biaya_admin($subtotal);
    $diskonData = hitung_diskon_kupon($subtotal, $kupon);

    $diskonKupon = $diskonData['diskon'] ?? 0;
    $kodeKupon   = $diskonData['kode'] ?? null;

    // GRAND TOTAL
    $grandTotal = $subtotal - $diskonKupon + $ppn + $biayaAdmin + $ongkir;

    // DB TRANSACTION
    $db = \Config\Database::connect();
    $db->transStart();

    // SIMPAN TRANSAKSI
    $transactionId = $this->transactionModel->insert([
        'username'      => $this->request->getPost('username'),
        'alamat'        => $this->request->getPost('alamat'),
        'ongkir'        => $ongkir,
        'total_harga'   => $grandTotal,
        'ppn'           => $ppn,
        'biaya_admin'   => $biayaAdmin,
        'kupon_code'    => $kodeKupon,
        'diskon_kupon'  => $diskonKupon,
        'status'        => 0,
    ], true); // TRUE = langsung return insert ID

    // SIMPAN DETAIL
    foreach ($cartItems as $item) {
        $this->transactionDetailModel->insert([
            'transaction_id' => $transactionId,
            'product_id'     => $item['id'],
            'jumlah'         => $item['qty'],
            'diskon'         => 0,
            'subtotal_harga' => $item['qty'] * $item['price']
        ]);
    }

    $db->transComplete();

    // CLEAR CART
    $this->cart->destroy();

    return redirect()->to(base_url('history'))
        ->with('success', 'Pesanan berhasil dibuat');
}
        public function history()
    {
        $username = session()->get('username');

        $transactions = $this->transactionModel
            ->where('username', $username)
            ->orderBy('created_at', 'DESC')
            ->findAll();

        $transactionIds = [];

        if (!empty($transactions)) {
            $transactionIds = array_column($transactions, 'id');
        }

        $products = [];

        if (!empty($transactionIds)) {
            $products = $this->transactionDetailModel
                ->getProductsByTransactionIds($transactionIds);
        }

        $data = [
            'username'     => $username,
            'transactions' => $transactions,
            'products'     => $products,
        ];

        return view('v_history', $data);
    }
    }