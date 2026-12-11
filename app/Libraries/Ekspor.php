<?php

namespace App\Libraries;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * F11 - Ekspor Excel (PhpSpreadsheet) dan PDF (Dompdf).
 * Jika pustaka belum dipasang lewat Composer, otomatis jatuh ke CSV / halaman cetak.
 *
 * Pasang pustaka:  composer require phpoffice/phpspreadsheet dompdf/dompdf
 */
class Ekspor
{
    public static function excelTersedia(): bool
    {
        return class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class);
    }

    public static function pdfTersedia(): bool
    {
        return class_exists(\Dompdf\Dompdf::class);
    }

    /**
     * @param list<list<string|int|float|null>> $baris  baris pertama dianggap judul kolom
     * @param list<string>                      $kepala baris keterangan di atas tabel (judul laporan, dsb.)
     */
    public static function excel(ResponseInterface $response, string $namaFile, array $baris, array $kepala = []): ResponseInterface
    {
        if (! self::excelTersedia()) {
            return self::csv($response, $namaFile, $baris, $kepala);
        }

        $ss    = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('Laporan');

        $r = 1;
        foreach ($kepala as $i => $teks) {
            $sheet->setCellValue('A' . $r, $teks);
            if ($i === 0) {
                $sheet->getStyle('A' . $r)->getFont()->setBold(true)->setSize(14);
            }
            $r++;
        }
        if ($kepala) {
            $r++;
        }

        $barisJudul = $r;
        $sheet->fromArray($baris, null, 'A' . $r, true);

        $kolomAkhir = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, count($baris[0] ?? [])));
        $barisAkhir = $r + count($baris) - 1;
        $sheet->getStyle("A{$barisJudul}:{$kolomAkhir}{$barisJudul}")->getFont()->setBold(true);
        $sheet->getStyle("A{$barisJudul}:{$kolomAkhir}{$barisJudul}")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('DCE6F1');
        $sheet->getStyle("A{$barisJudul}:{$kolomAkhir}{$barisAkhir}")->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        foreach ($sheet->getColumnIterator() as $kolom) {
            $sheet->getColumnDimension($kolom->getColumnIndex())->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss);
        ob_start();
        $writer->save('php://output');
        $isi = ob_get_clean();

        return $response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $namaFile . '.xlsx"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($isi);
    }

    /** CSV (pemisah titik koma agar langsung rapi di Excel berbahasa Indonesia). */
    public static function csv(ResponseInterface $response, string $namaFile, array $baris, array $kepala = []): ResponseInterface
    {
        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF"); // BOM UTF-8
        foreach ($kepala as $teks) {
            fputcsv($f, [$teks], ';');
        }
        if ($kepala) {
            fputcsv($f, [], ';');
        }
        foreach ($baris as $b) {
            fputcsv($f, $b, ';');
        }
        rewind($f);
        $isi = stream_get_contents($f);
        fclose($f);

        return $response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $namaFile . '.csv"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($isi);
    }

    /** PDF dari HTML (Dompdf). Mengembalikan null jika Dompdf belum terpasang. */
    public static function pdf(ResponseInterface $response, string $namaFile, string $html, string $orientasi = 'landscape'): ?ResponseInterface
    {
        if (! self::pdfTersedia()) {
            return null;
        }

        $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', $orientasi);
        $dompdf->render();

        return $response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $namaFile . '.pdf"')
            ->setBody($dompdf->output());
    }
}
