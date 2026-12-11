<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Induk semua controller FacePresensi.
 */
abstract class BaseController extends Controller
{
    /**
     * Helper yang otomatis dimuat di semua controller dan view.
     *
     * @var list<string>
     */
    protected $helpers = ['url', 'form', 'presensi'];

    protected BaseConnection $db;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->db = db_connect();
    }

    /** Peran user yang sedang login: admin, kaprodi, dosen, mahasiswa. */
    protected function role(): ?string
    {
        return session('role');
    }

    /** id tabel mahasiswa milik user yang login (null kalau bukan mahasiswa). */
    protected function mahasiswaId(): ?int
    {
        return session('role') === 'mahasiswa' ? (int) session('ref_id') : null;
    }

    /** id tabel dosen milik user yang login (dosen & kaprodi). */
    protected function dosenId(): ?int
    {
        return in_array(session('role'), ['dosen', 'kaprodi'], true) ? (int) session('ref_id') : null;
    }

    /** Respons JSON seragam untuk API. */
    protected function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data);
    }
}
