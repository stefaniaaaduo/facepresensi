<?php

namespace App\Controllers;

use App\Libraries\Ekspor;
use App\Libraries\SesiPresensi;

/**
 * F08 - Rekap per pertemuan dan per mata kuliah; persentase kehadiran tiap mahasiswa.
 * F11 - Laporan per kelas/prodi/periode; ekspor Excel dan PDF siap cetak (format daftar hadir).
 *
 * Cakupan data: admin = semua, kaprodi = prodinya, dosen = jadwal yang diampu.
 */
class Laporan extends BaseController
{
    /** Potongan WHERE sesuai peran. Alias tabel: j = jadwal, k = kelas. */
    private function cakupan(): array
    {
        return match ($this->role()) {
            'kaprodi' => [' AND k.prodi_id = ?', [(int) session('prodi_id')]],
            'dosen'   => [' AND j.dosen_id = ?', [$this->dosenId()]],
            default   => ['', []],
        };
    }

    /** Filter dari query string: prodi, kelas, jadwal, dari, sampai. */
    private function filter(): array
    {
        $f = [
            'prodi'  => (int) $this->request->getGet('prodi'),
            'kelas'  => (int) $this->request->getGet('kelas'),
            'jadwal' => (int) $this->request->getGet('jadwal'),
            'dari'   => (string) $this->request->getGet('dari'),
            'sampai' => (string) $this->request->getGet('sampai'),
        ];
        foreach (['dari', 'sampai'] as $t) {
            if ($f[$t] !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$t])) {
                $f[$t] = '';
            }
        }

        return $f;
    }

    private function dataRekap(array $f): array
    {
        [$where, $binds] = $this->cakupan();
        if ($f['prodi']) {
            $where .= ' AND k.prodi_id = ?';
            $binds[] = $f['prodi'];
        }
        if ($f['kelas']) {
            $where .= ' AND k.id = ?';
            $binds[] = $f['kelas'];
        }
        if ($f['jadwal']) {
            $where .= ' AND j.id = ?';
            $binds[] = $f['jadwal'];
        }
        if ($f['dari']) {
            $where .= ' AND s.dibuka >= ?';
            $binds[] = $f['dari'] . ' 00:00:00';
        }
        if ($f['sampai']) {
            $where .= ' AND s.dibuka <= ?';
            $binds[] = $f['sampai'] . ' 23:59:59';
        }

        return $this->db->query(
            "SELECT m.nim, m.nama, k.nama AS kelas, pr.kode AS prodi, mk.nama AS mk, j.id AS jadwal_id,
                    SUM(p.status = 'hadir') AS hadir, SUM(p.status = 'terlambat') AS terlambat,
                    SUM(p.status = 'izin') AS izin, SUM(p.status = 'sakit') AS sakit, SUM(p.status = 'alpa') AS alpa,
                    COUNT(p.id) AS total,
                    ROUND(100 * SUM(p.status IN ('hadir','terlambat')) / COUNT(p.id), 1) AS persen
               FROM presensi p
               JOIN sesi_presensi s ON s.id = p.sesi_id
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN mata_kuliah mk ON mk.id = j.mk_id
               JOIN mahasiswa m ON m.id = p.mahasiswa_id
               JOIN kelas k ON k.id = m.kelas_id
               JOIN prodi pr ON pr.id = k.prodi_id
              WHERE s.status = 'ditutup' {$where}
              GROUP BY m.id, j.id, m.nim, m.nama, k.nama, pr.kode, mk.nama
              ORDER BY k.nama, mk.nama, m.nim",
            $binds
        )->getResultArray();
    }

    public function index()
    {
        (new SesiPresensi($this->db))->tutupKedaluwarsa();
        $f = $this->filter();
        [$where, $binds] = $this->cakupan();

        $opsi = [
            'prodi'  => $this->role() === 'admin' ? $this->db->query('SELECT id, kode, nama FROM prodi ORDER BY kode')->getResultArray() : [],
            'kelas'  => $this->db->query(
                "SELECT DISTINCT k.id, k.nama FROM kelas k LEFT JOIN jadwal j ON j.kelas_id = k.id WHERE 1=1 {$where} ORDER BY k.nama",
                $binds
            )->getResultArray(),
            'jadwal' => $this->db->query(
                "SELECT j.id, mk.nama AS mk, k.nama AS kelas FROM jadwal j
                   JOIN mata_kuliah mk ON mk.id = j.mk_id JOIN kelas k ON k.id = j.kelas_id
                  WHERE 1=1 {$where} ORDER BY mk.nama, k.nama",
                $binds
            )->getResultArray(),
        ];

        return view('laporan/index', [
            'judul'  => 'Laporan Kehadiran',
            'f'      => $f,
            'opsi'   => $opsi,
            'rows'   => $this->dataRekap($f),
            'excelOk' => Ekspor::excelTersedia(),
        ]);
    }

    public function excel()
    {
        $f    = $this->filter();
        $rows = $this->dataRekap($f);

        $baris = [['NIM', 'Nama', 'Prodi', 'Kelas', 'Mata Kuliah', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Pertemuan', 'Kehadiran (%)']];
        foreach ($rows as $r) {
            $baris[] = [$r['nim'], $r['nama'], $r['prodi'], $r['kelas'], $r['mk'], (int) $r['hadir'], (int) $r['terlambat'],
                (int) $r['izin'], (int) $r['sakit'], (int) $r['alpa'], (int) $r['total'], (float) $r['persen']];
        }
        $periode = ($f['dari'] ?: 'awal') . ' s.d. ' . ($f['sampai'] ?: 'sekarang');

        return Ekspor::excel($this->response, 'rekap-kehadiran-' . date('Ymd'), $baris, [
            'Rekap Kehadiran Mahasiswa - Politeknik Negeri Medan',
            'Periode: ' . $periode,
            'Dicetak: ' . tgl_indo(date('Y-m-d H:i:s')),
        ]);
    }

    public function pdf()
    {
        $f    = $this->filter();
        $data = [
            'rows'    => $this->dataRekap($f),
            'periode' => ($f['dari'] ? tgl_indo($f['dari'], false) : 'awal') . ' s.d. ' . ($f['sampai'] ? tgl_indo($f['sampai'], false) : 'sekarang'),
        ];
        $html = view('laporan/rekap_cetak', $data + ['pdf' => true]);

        return Ekspor::pdf($this->response, 'rekap-kehadiran-' . date('Ymd'), $html)
            ?? $this->response->setBody(view('laporan/rekap_cetak', $data + ['pdf' => false]));
    }

    // ------------------------------------------------------------------ daftar hadir per mata kuliah (jadwal)
    private function jadwalBoleh(int $id): ?array
    {
        [$where, $binds] = $this->cakupan();

        return $this->db->query(
            "SELECT j.*, mk.kode AS mk_kode, mk.nama AS mk, mk.sks, k.nama AS kelas, pr.nama AS prodi, d.nama AS dosen, d.nidn
               FROM jadwal j
               JOIN mata_kuliah mk ON mk.id = j.mk_id
               JOIN kelas k ON k.id = j.kelas_id
               JOIN prodi pr ON pr.id = k.prodi_id
               JOIN dosen d ON d.id = j.dosen_id
              WHERE j.id = ? {$where}",
            array_merge([$id], $binds)
        )->getRowArray();
    }

    private function dataDaftarHadir(array $jadwal): array
    {
        $sesi = $this->db->table('sesi_presensi')->where('jadwal_id', $jadwal['id'])
            ->orderBy('pertemuan_ke')->get()->getResultArray();
        $mhs = $this->db->table('mahasiswa')->where('kelas_id', $jadwal['kelas_id'])
            ->orderBy('nim')->get()->getResultArray();

        $peta = [];
        if ($sesi) {
            $rows = $this->db->table('presensi')->select('sesi_id, mahasiswa_id, status')
                ->whereIn('sesi_id', array_column($sesi, 'id'))->get()->getResultArray();
            foreach ($rows as $r) {
                $peta[$r['mahasiswa_id']][$r['sesi_id']] = $r['status'];
            }
        }

        foreach ($mhs as &$m) {
            $n = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
            foreach ($sesi as $s) {
                $st = $peta[$m['id']][$s['id']] ?? null;
                if ($st) {
                    $n[$st]++;
                }
            }
            $total       = array_sum($n);
            $m['jumlah'] = $n;
            $m['persen'] = $total ? round(100 * ($n['hadir'] + $n['terlambat']) / $total, 1) : null;
        }
        unset($m);

        return ['sesi' => $sesi, 'mhs' => $mhs, 'peta' => $peta];
    }

    public function jadwal(int $id)
    {
        $jadwal = $this->jadwalBoleh($id);
        if (! $jadwal) {
            return redirect()->to(site_url('laporan'))->with('error', 'Data tidak ditemukan atau di luar akses Anda.');
        }

        return view('laporan/jadwal', array_merge(['jadwal' => $jadwal, 'pdf' => false], $this->dataDaftarHadir($jadwal)));
    }

    public function jadwalPdf(int $id)
    {
        $jadwal = $this->jadwalBoleh($id);
        if (! $jadwal) {
            return redirect()->to(site_url('laporan'))->with('error', 'Data tidak ditemukan atau di luar akses Anda.');
        }
        $html = view('laporan/jadwal', array_merge(['jadwal' => $jadwal, 'pdf' => true], $this->dataDaftarHadir($jadwal)));
        $nama = 'daftar-hadir-' . $jadwal['mk_kode'] . '-' . $jadwal['kelas'];

        return Ekspor::pdf($this->response, $nama, $html)
            ?? redirect()->to(site_url('laporan/jadwal/' . $id . '?cetak=1'));
    }

    public function jadwalExcel(int $id)
    {
        $jadwal = $this->jadwalBoleh($id);
        if (! $jadwal) {
            return redirect()->to(site_url('laporan'))->with('error', 'Data tidak ditemukan atau di luar akses Anda.');
        }
        $d = $this->dataDaftarHadir($jadwal);

        $judul = ['No', 'NIM', 'Nama'];
        foreach ($d['sesi'] as $s) {
            $judul[] = 'P' . $s['pertemuan_ke'] . ' (' . date('d/m', strtotime($s['dibuka'])) . ')';
        }
        array_push($judul, 'H', 'T', 'I', 'S', 'A', '%');
        $baris = [$judul];
        $kode  = ['hadir' => 'H', 'terlambat' => 'T', 'izin' => 'I', 'sakit' => 'S', 'alpa' => 'A'];
        foreach ($d['mhs'] as $i => $m) {
            $b = [$i + 1, $m['nim'], $m['nama']];
            foreach ($d['sesi'] as $s) {
                $b[] = $kode[$d['peta'][$m['id']][$s['id']] ?? ''] ?? '-';
            }
            array_push($b, ...array_values($m['jumlah']));
            $b[]     = $m['persen'];
            $baris[] = $b;
        }

        return Ekspor::excel($this->response, 'daftar-hadir-' . $jadwal['mk_kode'] . '-' . $jadwal['kelas'], $baris, [
            'Daftar Hadir Mahasiswa - ' . $jadwal['mk_kode'] . ' ' . $jadwal['mk'],
            'Kelas ' . $jadwal['kelas'] . ' · ' . $jadwal['prodi'] . ' · Dosen: ' . $jadwal['dosen'],
            'Keterangan: H = Hadir, T = Terlambat, I = Izin, S = Sakit, A = Alpa',
        ]);
    }

    // ------------------------------------------------------------------ rekap per pertemuan
    public function sesi(int $id)
    {
        $lib  = new SesiPresensi($this->db);
        $sesi = $lib->ambil($id);
        if (! $sesi || ! $this->jadwalBoleh((int) $sesi['jadwal_id'])) {
            return redirect()->to(site_url('laporan'))->with('error', 'Data tidak ditemukan atau di luar akses Anda.');
        }
        $rekap = $lib->rekap($id);

        return view('laporan/sesi', ['sesi' => $sesi, 'rekap' => $rekap, 'jumlah' => SesiPresensi::hitung($rekap)]);
    }
}
