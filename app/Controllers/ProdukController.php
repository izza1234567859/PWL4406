<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\API\ResponseTrait; 
use App\Models\ProductModel;
use Dompdf\Dompdf;

class ProdukController extends BaseController
{   
    use ResponseTrait; 

    protected $productModel; 
    protected $model;
    protected $token;

    public function __construct()
    {
        helper('form');
        $this->productModel = new ProductModel();
        $this->model = new ProductModel(); 
        $this->token = env('MY_API_KEY');
    }

    // =========================================================================
    // LAYER WEB (Tampilan HTML, CRUD Biasa, & Cetak PDF)
    // =========================================================================

    public function index()
    {
        return view('produk/index', [
            'products' => $this->productModel->findAll()
        ]);
    }

 public function create()
{
    $data = [
        'nama'   => $this->request->getPost('nama'),
        'harga'  => $this->request->getPost('harga'),
        'jumlah' => $this->request->getPost('jumlah'),
    ];

    $foto = $this->request->getFile('foto');

    if ($foto && $foto->isValid() && !$foto->hasMoved()) {
        $namaFoto = $foto->getRandomName();
        $foto->move(FCPATH . 'img', $namaFoto);

        $data['foto'] = $namaFoto;
    }

    $this->productModel->insert($data);

    return redirect()->to(base_url('produk'))
                     ->with('success', 'Data berhasil ditambahkan');
}
public function edit($id)
{
    $dataProduk = $this->productModel->find($id);

    $dataForm = [
        'nama' => $this->request->getPost('nama'),
        'harga' => $this->request->getPost('harga'),
        'jumlah' => $this->request->getPost('jumlah') 
    ];

    if ($this->request->getPost('check') == 1) {
        if ($dataProduk['foto'] != '' and file_exists("img/" . $dataProduk['foto'] . "")) {
            unlink("img/" . $dataProduk['foto']);
        }

        $dataFoto = $this->request->getFile('foto');

        if ($dataFoto->isValid()) {
            $fileName = $dataFoto->getRandomName();
            $dataFoto->move('img/', $fileName);
            
            $dataForm['foto'] = $fileName;
        }
    }

    $this->productModel->update($id, $dataForm);

    return redirect('produk')->with('success', 'Data Berhasil Diubah');
}

public function update($id)
{
    $produk = $this->productModel->find($id);

    if (!$produk) {
        return redirect()->to(base_url('produk'))
                         ->with('error', 'Produk tidak ditemukan');
    }

    $data = [
        'nama'   => $this->request->getPost('nama'),
        'harga'  => $this->request->getPost('harga'),
        'jumlah' => $this->request->getPost('jumlah'),
    ];

    // Cek apakah user ingin mengganti foto
    if ($this->request->getPost('check') == 1) {

        $foto = $this->request->getFile('foto');

        if ($foto && $foto->isValid() && !$foto->hasMoved()) {

            // Hapus foto lama
            if (!empty($produk['foto']) && file_exists(FCPATH . 'img/' . $produk['foto'])) {
                unlink(FCPATH . 'img/' . $produk['foto']);
            }

            // Simpan foto baru
            $namaFoto = $foto->getRandomName();
            $foto->move(FCPATH . 'img', $namaFoto);

            $data['foto'] = $namaFoto;
        }
    }

    $this->productModel->update($id, $data);

    return redirect()->to(base_url('produk'))
                     ->with('success', 'Data berhasil diubah');
}
    public function show($id = null)
    {
        if (!$this->authenticate()) {
            return $this->unauthorized();
        }

        $product = $this->model->find($id);

        if (!$product) {
            return $this->failNotFound('Produk tidak ditemukan');
        }

        return $this->respond($product);
    } 

    public function delete($id = null)
    {
        if (!$this->authenticate()) {
            return $this->unauthorized();
        }

        if (!$this->model->find($id)) {
            return $this->failNotFound('Produk tidak ditemukan');
        }

        $this->model->delete($id);

        return $this->respondDeleted([
            'message' => 'Produk berhasil dihapus'
        ]);
    }

    public function download()
    {
        $products = $this->productModel->findAll();

        $html = view('produk/download_pdf', [
            'products' => $products
        ]);

        $filename = date('Y-m-d-H-i-s') . '-produk.pdf';

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $dompdf->stream($filename, [
            'Attachment' => true
        ]);
    }

    // =========================================================================
    // LAYER API (JSON Response dengan Fitur Pagination & Bearer Auth)
    // =========================================================================

    private function authenticate()
    {
        $header = $this->request->getHeaderLine('Authorization');

        if (empty($header)) {
            return false;
        }

        if (!preg_match('/Bearer\s+(.*)$/i', $header, $matches)) {
            return false;
        }

        return $matches[1] === $this->token;
    }

    private function unauthorized()
    {
        return $this->respond([
            'status'  => false,
            'message' => 'Unauthorized'
        ], 401);
    }

    public function apiIndex()
    {
        // 🔥 Bagian pengecekan CI_DEBUG bawaan toolbar sudah dihapus di sini

        if (!$this->authenticate()) {
            return $this->unauthorized();
        }

        $page = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 10);

        $products = $this->model->paginate($perPage, 'default', $page);

        return $this->respond([
            'data' => $products,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'last_page'    => $this->model->pager->getPageCount(),
                'total_data'   => $this->model->pager->getTotal(),
                'has_next'     => $page < $this->model->pager->getPageCount(),
                'has_prev'     => $page > 1,
            ]
        ]);
    }
}