<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter login + peran (F01).
 *
 * Pemakaian di Routes:
 *   ['filter' => 'auth']               -> cukup login
 *   ['filter' => 'auth:admin']         -> hanya admin
 *   ['filter' => 'auth:admin,kaprodi'] -> admin atau kaprodi
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $isApi   = str_starts_with(ltrim($request->getUri()->getPath(), '/'), 'api/');

        if (! $session->get('logged_in')) {
            if ($isApi) {
                return service('response')->setStatusCode(401)
                    ->setJSON(['ok' => false, 'pesan' => 'Sesi login habis, silakan login ulang.']);
            }

            return redirect()->to(site_url('login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        if (! empty($arguments) && ! in_array($session->get('role'), $arguments, true)) {
            if ($isApi) {
                return service('response')->setStatusCode(403)
                    ->setJSON(['ok' => false, 'pesan' => 'Anda tidak punya akses.']);
            }

            return redirect()->to(site_url('dashboard'))->with('error', 'Anda tidak punya akses ke halaman itu.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
