<?php
namespace App\Controllers;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Services\PdfService;

class ReportController extends BaseController {

    private function baseQuery(): string {
        $user = currentUser();
        if (hasRole('admin','finance_manager')) return "1=1";
        $stmt = db()->prepare("SELECT id FROM customers WHERE created_by=? OR assigned_to=?");
        $stmt->execute([$user['id'],$user['id']]);
        $cids = array_column($stmt->fetchAll(),'id') ?: [0];
        return "i.created_by = {$user['id']} OR i.customer_id IN (" . implode(',',array_map('intval',$cids)) . ")";
    }

    public function index(): void {
        requireLogin();
        $customers = db()->query("SELECT id, company_name FROM customers WHERE is_active=1 ORDER BY company_name")->fetchAll();
        $this->view('reports/index', compact('customers'));
    }

    public function generate(): void {
        requireLogin();
        verifyCsrf();
        $data = $this->fetchData();
        $this->json($data);
    }

    public function export(): void {
        requireLogin();
        verifyCsrf();
        $format  = $_POST['format'] ?? 'excel';
        $columns = $_POST['columns'] ?? $this->defaultColumns();
        $data    = $this->fetchData();

        if ($format === 'pdf') {
            $this->exportPdf($data['rows'], $columns, $data['summary']);
        } else {
            $this->exportExcel($data['rows'], $columns, $data['summary']);
        }
    }

    private function fetchData(): array {
        $p          = $_POST;
        $base       = $this->baseQuery();
        $conditions = [$base];
        $params     = [];

        if (!empty($p['date_from'])) { $conditions[] = "i.invoice_date >= ?"; $params[] = $p['date_from']; }
        if (!empty($p['date_to']))   { $conditions[] = "i.invoice_date <= ?"; $params[] = $p['date_to']; }
        if (!empty($p['status']))    { $conditions[] = "i.status = ?";        $params[] = $p['status']; }
        if (!empty($p['customer_id'])){ $conditions[] = "i.customer_id = ?"; $params[] = $p['customer_id']; }
        if (!empty($p['currency']))  { $conditions[] = "i.currency = ?";     $params[] = $p['currency']; }

        $where = implode(' AND ', $conditions);
        $stmt  = db()->prepare(
            "SELECT i.id, i.invoice_number, i.invoice_date, i.due_date, i.status, i.currency,
                    i.subtotal, i.tax_total, i.discount_amount, i.total, i.amount_paid, i.amount_due,
                    i.po_number, i.salesperson_name, i.recurring_type,
                    c.company_name as customer_name, c.trn_number as customer_trn,
                    u.name as created_by_name
             FROM invoices i
             JOIN customers c ON c.id=i.customer_id
             JOIN users u ON u.id=i.created_by
             WHERE {$where}
             ORDER BY i.invoice_date DESC"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $summary = [
            'total_invoices'  => count($rows),
            'total_revenue'   => array_sum(array_column($rows,'total')),
            'total_paid'      => array_sum(array_column($rows,'amount_paid')),
            'total_outstanding'=> array_sum(array_column($rows,'amount_due')),
            'total_tax'       => array_sum(array_column($rows,'tax_total')),
        ];

        return compact('rows','summary');
    }

    private function exportExcel(array $rows, array $columns, array $summary): void {
        $spread = new Spreadsheet();
        $sheet  = $spread->getActiveSheet();
        $sheet->setTitle('Invoice Report');

        // Title
        $sheet->setCellValue('A1', setting('company_name','Nee-Swarth FZE') . ' - Invoice Report');
        $sheet->setCellValue('A2', 'Generated: ' . date('j M Y H:i'));
        $sheet->mergeCells('A1:' . chr(64+count($columns)) . '1');

        // Summary
        $sheet->setCellValue('A3', 'Total Invoices: ' . $summary['total_invoices']);
        $sheet->setCellValue('C3', 'Revenue: ' . number_format($summary['total_revenue'],2));
        $sheet->setCellValue('E3', 'Outstanding: ' . number_format($summary['total_outstanding'],2));

        // Headers
        $colLabels = $this->columnLabels();
        $colIdx    = 4;
        foreach ($columns as $i => $col) {
            $sheet->setCellValue(chr(65+$i) . $colIdx, $colLabels[$col] ?? $col);
            $sheet->getStyle(chr(65+$i) . $colIdx)->getFont()->setBold(true);
            $sheet->getStyle(chr(65+$i) . $colIdx)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('1A56DB');
            $sheet->getStyle(chr(65+$i) . $colIdx)->getFont()->getColor()->setRGB('FFFFFF');
        }

        // Data rows
        foreach ($rows as $r => $row) {
            foreach ($columns as $i => $col) {
                $val = $row[$col] ?? '';
                if (in_array($col,['total','subtotal','tax_total','amount_paid','amount_due','discount_amount'])) {
                    $val = (float)$val;
                }
                if ($col === 'status') $val = ucfirst($val);
                $sheet->setCellValue(chr(65+$i) . ($colIdx+1+$r), $val);
            }
        }

        // Auto-size
        foreach (range('A', chr(64+count($columns))) as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="invoice-report-' . date('Y-m-d') . '.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spread);
        $writer->save('php://output');
        exit;
    }

    private function exportPdf(array $rows, array $columns, array $summary): void {
        $colLabels   = $this->columnLabels();
        $primaryColor= setting('invoice_primary_color','#1a56db');
        $companyName = setting('company_name','Nee-Swarth FZE');

        $headers = '';
        foreach ($columns as $col) {
            $headers .= '<th style="padding:8px 6px;background:' . $primaryColor . ';color:#fff;text-align:left;font-size:10px">' . ($colLabels[$col]??$col) . '</th>';
        }

        $rowsHtml = '';
        $alt = false;
        foreach ($rows as $row) {
            $bg = $alt ? '#f9fafb' : '#fff';
            $rowsHtml .= "<tr style=\"background:{$bg}\">";
            foreach ($columns as $col) {
                $v = e($row[$col] ?? '');
                if ($col === 'status') $v = ucfirst($v);
                if (in_array($col,['total','subtotal','tax_total','amount_paid','amount_due'])) {
                    $v = ($row['currency']??'AED') . number_format((float)($row[$col]??0),2);
                }
                $rowsHtml .= "<td style=\"padding:6px;font-size:9px;border-bottom:1px solid #e5e7eb\">{$v}</td>";
            }
            $rowsHtml .= "</tr>";
            $alt = !$alt;
        }

        $html = <<<HTML
<!DOCTYPE html><html><head><meta charset="UTF-8">
<style>body{font-family:'DejaVu Sans',Arial,sans-serif;font-size:10px;color:#111827}
.page{padding:30px}.title{font-size:18px;font-weight:700;color:{$primaryColor};margin-bottom:4px}
.summary{background:#f3f4f6;padding:10px;border-radius:4px;margin-bottom:16px;font-size:10px}
table{width:100%;border-collapse:collapse}
</style></head><body><div class="page">
<div class="title">{$companyName} — Invoice Report</div>
<div style="font-size:10px;color:#6b7280;margin-bottom:12px">Generated: {date('j M Y H:i')}</div>
<div class="summary">
  Total Invoices: <strong>{$summary['total_invoices']}</strong> &nbsp;|&nbsp;
  Revenue: <strong>{$companyName[0]}ED {$summary['total_revenue']}</strong> &nbsp;|&nbsp;
  Paid: <strong>AED {$summary['total_paid']}</strong> &nbsp;|&nbsp;
  Outstanding: <strong>AED {$summary['total_outstanding']}</strong>
</div>
<table><thead><tr>{$headers}</tr></thead><tbody>{$rowsHtml}</tbody></table>
</div></body></html>
HTML;

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="invoice-report-' . date('Y-m-d') . '.pdf"');
        echo $dompdf->output();
        exit;
    }

    private function defaultColumns(): array {
        return ['invoice_number','invoice_date','customer_name','status','subtotal','tax_total','total','amount_paid','amount_due'];
    }

    private function columnLabels(): array {
        return [
            'invoice_number'  => 'Invoice #',
            'invoice_date'    => 'Date',
            'due_date'        => 'Due Date',
            'customer_name'   => 'Customer',
            'customer_trn'    => 'Customer TRN',
            'status'          => 'Status',
            'currency'        => 'Currency',
            'subtotal'        => 'Subtotal',
            'tax_total'       => 'VAT/Tax',
            'discount_amount' => 'Discount',
            'total'           => 'Total',
            'amount_paid'     => 'Paid',
            'amount_due'      => 'Balance Due',
            'po_number'       => 'PO Number',
            'salesperson_name'=> 'Salesperson',
            'created_by_name' => 'Created By',
            'recurring_type'  => 'Recurring',
        ];
    }
}
