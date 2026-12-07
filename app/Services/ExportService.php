<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportService
{
    /**
     * Merender HTML view menjadi PDF dan mengembalikan response download.
     */
    public function pdf(string $view, array $data, string $filename, string $orientation = 'portrait')
    {
        return service('response')
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '.pdf"')
            ->setBody($this->renderPdf($view, $data, $orientation));
    }

    /**
     * Merender view menjadi isi file PDF (string biner), misalnya untuk lampiran email.
     */
    public function renderPdf(string $view, array $data, string $orientation = 'portrait'): string
    {
        $options = new Options();
        // Gambar disisipkan sebagai data URI, jadi akses remote tidak diperlukan (mencegah SSRF).
        $options->set('isRemoteEnabled', false);
        $options->set('chroot', FCPATH);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view($view, $data));
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * Membuat file Excel dari header dan baris data.
     */
    public function excel(array $headers, array $rows, string $filename, string $title = 'Laporan')
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($title, 0, 30));

        $lastColumn = $this->columnLetter(max(1, count($headers)));

        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells('A1:' . $lastColumn . '1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'Dicetak ' . date('d/m/Y H:i') . ' - TIKETIN');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9);

        $column = 1;
        foreach ($headers as $header) {
            $sheet->setCellValue($this->columnLetter($column) . '3', $header);
            $column++;
        }

        $headerStyle = $sheet->getStyle('A3:' . $lastColumn . '3');
        $headerStyle->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $headerStyle->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('123B72');

        $rowNumber = 4;
        foreach ($rows as $row) {
            $column = 1;
            foreach ($row as $value) {
                $cell = $this->columnLetter($column) . $rowNumber;

                if (is_int($value) || is_float($value)) {
                    // Angka disimpan sebagai angka agar bisa dijumlah/diurutkan di Excel.
                    $sheet->setCellValueExplicit($cell, $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
                    $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('#,##0');
                } else {
                    $sheet->setCellValueExplicit($cell, (string) $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }

                $column++;
            }
            $rowNumber++;
        }

        for ($i = 1; $i <= count($headers); $i++) {
            $sheet->getColumnDimension($this->columnLetter($i))->setAutoSize(true);
        }

        $sheet->freezePane('A4');

        if ($rows !== []) {
            $sheet->setAutoFilter('A3:' . $lastColumn . ($rowNumber - 1));
        }

        $writer = new Xlsx($spreadsheet);
        $temp   = tempnam(sys_get_temp_dir(), 'tiketin_xls_');
        $writer->save($temp);
        $content = file_get_contents($temp);
        @unlink($temp);
        $spreadsheet->disconnectWorksheets();

        return service('response')
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '.xlsx"')
            ->setBody($content);
    }

    protected function columnLetter(int $index): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index);
    }
}
