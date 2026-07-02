<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Libraries\Cart;
use App\Services\RajaOngkirService;
use App\Models\TransactionModel;
use App\Models\TransactionDetailModel;
use App\Models\ProductModel;

class TransaksiController extends BaseController
{
    public function index()
    {
        $cart = new Cart();
        
        if (empty($cart->contents())) {
            $productModel = new ProductModel();
            $products = $productModel->findAll();
            if (!empty($products)) {
                $cart->add([
                    'id'     => $products[0]['id'],
                    'name'   => $products[0]['nama'],
                    'price'  => $products[0]['harga'],
                    'qty'    => 1,
                    'weight' => 500
                ]);
                if (isset($products[1])) {
                    $cart->add([
                        'id'     => $products[1]['id'],
                        'name'   => $products[1]['nama'],
                        'price'  => $products[1]['harga'],
                        'qty'    => 2,
                        'weight' => 300
                    ]);
                }
            }
        }

        return view('v_keranjang', [
            'cartItems' => $cart->contents(),
            'total'     => $cart->total()
        ]);
    }

    public function checkout()
    {
        $cart = new Cart();
        $cartItems = $cart->contents();
        
        if (empty($cartItems)) {
            return redirect()->to(base_url('keranjang'))->with('failed', 'Keranjang Anda kosong!');
        }

        return view('v_checkout', [
            'cartItems'   => $cartItems,
            'total'       => $cart->total(),
            'totalWeight' => $cart->totalWeight()
        ]);
    }

    public function destinations()
    {
        $search = $this->request->getGet('search') ?? '';
        $rajaOngkir = new RajaOngkirService();
        $destinations = $rajaOngkir->getDestination($search);

        $results = [];
        foreach ($destinations as $dest) {
            $results[] = [
                'id'   => $dest['id'],
                'text' => $dest['label']
            ];
        }

        return $this->response->setJSON(['results' => $results]);
    }

    public function costs()
    {
        $destination = $this->request->getGet('destination') ?? '';
        $weight = (int) ($this->request->getGet('weight') ?? 1000);
        $courier = $this->request->getGet('courier') ?? 'jne';
        $origin = env('RAJAONGKIR_ORIGIN') ?? '65005';

        if (empty($destination)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Destination is required']);
        }

        $rajaOngkir = new RajaOngkirService();
        $costs = $rajaOngkir->getCost($origin, $destination, $weight, $courier);

        return $this->response->setJSON($costs);
    }

    public function buy()
    {
        $session = session();
        $username = $session->get('username') ?? 'admin';

        $alamatInput = $this->request->getPost('alamat') ?? '';
        $destinationLabel = $this->request->getPost('destination_label') ?? '';
        $alamat = $alamatInput . ' | Wilayah: ' . $destinationLabel;
        
        $ongkir = (double) ($this->request->getPost('ongkir') ?? 0.0);
        $subtotal = (double) ($this->request->getPost('total_harga') ?? 0.0);
        
        // Load TransaksiHelper and calculate values
        helper('TransaksiHelper');
        $voucherCode = $this->request->getPost('voucher_code') ?? '';
        $ppn = hitung_ppn($subtotal);
        $biayaAdmin = hitung_biaya_admin($subtotal);
        $diskonVoucher = hitung_diskon_voucher($subtotal, $voucherCode);
        
        $totalHarga = $subtotal - $diskonVoucher + $ppn + $biayaAdmin + $ongkir;

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $transactionModel = new TransactionModel();
            $transactionDetailModel = new TransactionDetailModel();
            $productModel = new ProductModel();

            $transactionModel->save([
                'username'       => $username,
                'total_harga'    => $totalHarga,
                'alamat'         => $alamat,
                'ongkir'         => $ongkir,
                'status'         => 0,
                'ppn'            => $ppn,
                'biaya_admin'    => $biayaAdmin,
                'voucher_code'   => !empty($voucherCode) ? $voucherCode : null,
                'diskon_voucher' => $diskonVoucher
            ]);
            $transactionId = $transactionModel->insertID();

            $cart = new Cart();
            $cartItems = $cart->contents();

            if (empty($cartItems)) {
                throw new \Exception('Keranjang belanja kosong.');
            }

            foreach ($cartItems as $item) {
                $product = $productModel->find($item['id']);
                if ($product) {
                    if ($product['jumlah'] < $item['qty']) {
                        throw new \Exception('Stok untuk produk ' . $product['nama'] . ' tidak mencukupi.');
                    }
                    $productModel->update($item['id'], [
                        'jumlah' => $product['jumlah'] - $item['qty']
                    ]);
                }

                $transactionDetailModel->save([
                    'transaction_id' => $transactionId,
                    'product_id'     => $item['id'],
                    'jumlah'         => $item['qty'],
                    'diskon'         => 0.0,
                    'subtotal_harga' => $item['subtotal']
                ]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('failed', 'Gagal memproses transaksi.');
            } else {
                $db->transCommit();
                $cart->destroy();
                return redirect()->to(base_url('keranjang'))->with('success', 'Transaksi berhasil dibuat! Silakan bayar pesanan Anda.');
            }

        } catch (\Exception $e) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('failed', 'Error: ' . $e->getMessage());
        }
    }

    public function history()
    {
        $username = session()->get('username');

        $transactionModel = new TransactionModel();
        $transactionDetailModel = new TransactionDetailModel();

        $transactions = $transactionModel->where('username', $username)->findAll();
        $transactionIds = array_column($transactions, 'id');
        $products = $transactionDetailModel->getProductsByTransactionIds($transactionIds);

        $data = [
            'username'     => $username,
            'transactions' => $transactions,
            'products'     => $products,
        ];
        return view('v_history', $data);
    }
}
