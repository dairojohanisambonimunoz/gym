<?php

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class ReporteExporter {
    private $currency;

    public function __construct($currency = '$') {
        $this->currency = $currency;
    }

    public function exportExcel($title, array $columns, array $rows, array $summary, array $meta = []) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr(preg_replace('/[^A-Za-z0-9 ]/', '', $title), 0, 31));

        $rowIndex = 1;
        $sheet->setCellValue('A' . $rowIndex, $meta['company'] ?? APP_NAME);
        $sheet->getStyle('A' . $rowIndex)->getFont()->setBold(true)->setSize(14);
        $rowIndex++;

        $sheet->setCellValue('A' . $rowIndex, $title);
        $sheet->getStyle('A' . $rowIndex)->getFont()->setBold(true)->setSize(12);
        $rowIndex++;

        if (!empty($meta['period'])) {
            $sheet->setCellValue('A' . $rowIndex, 'Período: ' . $meta['period']);
            $rowIndex++;
        }

        $sheet->setCellValue('A' . $rowIndex, 'Generado: ' . date('d/m/Y H:i'));
        $rowIndex += 2;

        $colLetters = range('A', 'Z');
        $headerRow = $rowIndex;

        foreach ($columns as $i => $col) {
            $cell = $colLetters[$i] . $headerRow;
            $sheet->setCellValue($cell, $col['label']);
            $sheet->getStyle($cell)->applyFromArray([
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0D6EFD']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ]);
        }

        $rowIndex++;

        foreach ($rows as $dataRow) {
            foreach ($columns as $i => $col) {
                $value = $dataRow[$col['key']] ?? '';
                $sheet->setCellValue(
                    $colLetters[$i] . $rowIndex,
                    $this->formatCellValue($value, $col['format'] ?? 'text')
                );
            }
            $rowIndex++;
        }

        if (!empty($summary)) {
            $rowIndex++;
            $sheet->setCellValue('A' . $rowIndex, 'RESUMEN');
            $sheet->getStyle('A' . $rowIndex)->getFont()->setBold(true);
            $rowIndex++;

            foreach ($this->formatSummaryLines($summary) as $line) {
                $sheet->setCellValue('A' . $rowIndex, $line);
                $rowIndex++;
            }
        }

        $lastCol = $colLetters[count($columns) - 1];
        $sheet->getStyle('A' . $headerRow . ':' . $lastCol . ($rowIndex - 1))
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach (range(0, count($columns) - 1) as $i) {
            $sheet->getColumnDimension($colLetters[$i])->setAutoSize(true);
        }

        $filename = $this->buildFilename($title, 'xlsx');

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function exportPdf($title, array $columns, array $rows, array $summary, array $meta = []) {
        $data = [
            'title'    => $title,
            'columns'  => $columns,
            'rows'     => $rows,
            'summary'  => $summary,
            'meta'     => $meta,
            'currency' => $this->currency,
            'exporter' => $this
        ];

        ob_start();
        extract($data);
        require __DIR__ . '/../views/reportes/pdf.php';
        $html = ob_get_clean();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', count($columns) > 5 ? 'landscape' : 'portrait');
        $dompdf->render();

        $filename = $this->buildFilename($title, 'pdf');
        $dompdf->stream($filename, ['Attachment' => true]);
        exit;
    }

    public function formatDisplayValue($value, $format) {
        return $this->formatCellValue($value, $format);
    }

    private function formatCellValue($value, $format) {
        switch ($format) {
            case 'money':
                return format_money($value, $this->currency);
            case 'int':
                return (int) $value;
            case 'date':
                return $value ? date('d/m/Y', strtotime($value)) : '';
            case 'datetime':
                return $value ? date('d/m/Y H:i', strtotime($value)) : '';
            default:
                return $value;
        }
    }

    private function formatSummaryLines(array $summary) {
        $labels = [
            'total_registros'  => 'Registros',
            'total_ventas'     => 'Total ventas',
            'subtotal'         => 'Subtotal',
            'impuesto'         => 'Impuesto',
            'total'            => 'Total',
            'total_cantidad'   => 'Cantidad vendida',
            'total_monto'      => 'Monto total',
            'total_movimientos'=> 'Movimientos',
            'total_aperturas'  => 'Aperturas',
            'total_cierres'    => 'Cierres',
            'total_ingresos'   => 'Ingresos',
            'total_egresos'    => 'Egresos',
            'total_productos'  => 'Productos',
            'stock_bajo'       => 'Stock bajo',
            'unidades_totales' => 'Unidades en stock'
        ];

        $lines = [];
        foreach ($summary as $key => $value) {
            $label = $labels[$key] ?? ucfirst(str_replace('_', ' ', $key));
            if (is_numeric($value) && strpos($key, 'total') !== false && $key !== 'total_ventas' && $key !== 'total_registros'
                && $key !== 'total_movimientos' && $key !== 'total_productos' && $key !== 'total_cantidad'
                && $key !== 'stock_bajo' && $key !== 'unidades_totales') {
                $lines[] = $label . ': ' . format_money($value, $this->currency);
            } else {
                $lines[] = $label . ': ' . $value;
            }
        }

        return $lines;
    }

    private function buildFilename($title, $ext) {
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($title));
        return trim($slug, '-') . '-' . date('Ymd-His') . '.' . $ext;
    }
}
