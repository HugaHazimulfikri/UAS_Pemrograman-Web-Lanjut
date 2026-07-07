<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class AdminAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Pastikan user sudah login
        if (!session()->has('isLoggedIn')) {
            return redirect()->to(site_url('login'))->with('failed', 'Silakan login terlebih dahulu.');
        }

        // Pastikan role-nya adalah admin
        if (session()->get('role') !== 'admin') {
            return redirect()->to(base_url('/'))->with('failed', 'Anda tidak memiliki hak akses ke halaman produk.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do something here
    }
}
