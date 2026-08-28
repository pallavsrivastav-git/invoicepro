<?php
namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

class PdfService {

    public static function generateInvoicePdf(array $invoice, array $items, array $customer, array $payments = []): string {
        $html = self::renderInvoiceHtml($invoice, $items, $customer, $payments);
        return self::htmlToPdf($html);
    }

    public static function generateReceiptPdf(array $payment, array $invoice, array $customer): string {
        $html = self::renderReceiptHtml($payment, $invoice, $customer);
        return self::htmlToPdf($html);
    }

    private static function htmlToPdf(string $html): string {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('chroot', ROOT . '/public');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    // ── Classic Invoice Template (matches Nee-Swarth FZE sample exactly) ────
    public static function renderInvoiceHtml(array $inv, array $items, array $cust, array $payments = []): string {
        $templateId  = (int)($inv['template_id'] ?? 1);
        $primaryColor = setting('invoice_primary_color', '#1a56db');
        $font         = setting('invoice_font', 'Inter');
        $logoPath     = setting('company_logo', '');
        $logoTag      = '';
        if ($logoPath && file_exists(ROOT . '/public' . $logoPath)) {
            $logoData = base64_encode(file_get_contents(ROOT . '/public' . $logoPath));
            $mime     = mime_content_type(ROOT . '/public' . $logoPath);
            $logoTag  = "<img src=\"data:{$mime};base64,{$logoData}\" style=\"height:80px;width:auto;\">";
        }

        $currency     = $inv['currency'] ?? 'AED';
        $subtotal     = number_format((float)$inv['subtotal'], 2);
        $taxTotal     = number_format((float)$inv['tax_total'], 2);
        $total        = number_format((float)$inv['total'], 2);
        $amountDue    = number_format((float)$inv['amount_due'], 2);
        $bankDetails  = nl2br(e($inv['bank_details'] ?? setting('bank_details', '')));
        $notes        = e($inv['notes'] ?? '');
        $salesperson  = e($inv['salesperson_name'] ?? '');
        $poNumber     = e($inv['po_number'] ?? '');

        // Build rows
        $rows = '';
        $alt  = false;
        foreach ($items as $item) {
            $bg    = $alt ? '#f9fafb' : '#ffffff';
            $rows .= "
            <tr style=\"background:{$bg}\">
                <td style=\"padding:8px 6px;border-bottom:1px solid #e5e7eb;text-align:center\">" . e($item['quantity'] + 0) . "</td>
                <td style=\"padding:8px 6px;border-bottom:1px solid #e5e7eb;font-weight:600\">" . e($item['sku'] ?? '') . "</td>
                <td style=\"padding:8px 6px;border-bottom:1px solid #e5e7eb\">" . nl2br(e($item['description'])) . "</td>
                <td style=\"padding:8px 6px;border-bottom:1px solid #e5e7eb;text-align:right\">{$currency}" . number_format((float)$item['unit_price'], 2) . "</td>
                <td style=\"padding:8px 6px;border-bottom:1px solid #e5e7eb;text-align:right\">{$currency}" . number_format((float)$item['tax_amount'], 2) . "</td>
                <td style=\"padding:8px 6px;border-bottom:1px solid #e5e7eb;text-align:center\">" . number_format((float)$item['tax_rate'], 0) . "%</td>
                <td style=\"padding:8px 6px;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:600\">{$currency}" . number_format((float)$item['line_total'], 2) . "</td>
            </tr>";
            $alt = !$alt;
        }

        // Payments
        $paymentRows = '';
        foreach ($payments as $p) {
            $paymentRows .= "<tr><td>" . formatDate($p['payment_date']) . "</td><td>" . e(ucwords(str_replace('_',' ',$p['payment_mode']))) . "</td><td>" . e($p['reference_number'] ?? '-') . "</td><td style=\"text-align:right\">{$currency}" . number_format((float)$p['amount'], 2) . "</td></tr>";
        }

        $companyName = e(setting('company_name', 'Nee-Swarth FZE'));
        $companyTrn  = e(setting('company_trn', ''));
        $companyAddr = e(setting('company_address', ''));
        $companyEmail= e(setting('company_email', ''));

        $custBlock = "<strong>" . e($cust['company_name']) . "</strong><br>";
        if (!empty($cust['trn_number']))  $custBlock .= "TRN # " . e($cust['trn_number']) . "<br>";
        if (!empty($cust['address_line1'])) $custBlock .= e($cust['address_line1']) . "<br>";
        if (!empty($cust['address_line2'])) $custBlock .= e($cust['address_line2']) . "<br>";
        if (!empty($cust['city']))  $custBlock .= e($cust['city']);
        if (!empty($cust['country'])) $custBlock .= ($cust['city'] ? ', ' : '') . e($cust['country']);

        $headerColor   = $templateId === 2 ? $primaryColor : '#ffffff';
        $headerTxtColor= $templateId === 2 ? '#ffffff' : '#111827';

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'DejaVu Sans', Arial, sans-serif; font-size:11px; color:#111827; background:#fff; }
  .page { padding:30px 35px; }
  .title { text-align:center; font-size:22px; font-weight:700; color:{$primaryColor}; margin-bottom:22px; letter-spacing:1px; }
  .header-row { display:flex; justify-content:space-between; margin-bottom:20px; }
  .company-block { display:flex; align-items:flex-start; gap:12px; }
  .company-info { font-size:11px; line-height:1.6; }
  .company-info .name { font-size:13px; font-weight:700; color:{$primaryColor}; margin-bottom:3px; }
  .meta-table { font-size:11px; border-collapse:collapse; }
  .meta-table td { padding:2px 8px; vertical-align:top; }
  .meta-table td:first-child { color:#6b7280; white-space:nowrap; }
  .meta-table td:last-child { font-weight:600; }
  .bill-box { border:1px solid #d1d5db; padding:14px 16px; margin-bottom:18px; min-height:80px; font-size:11px; line-height:1.7; max-width:55%; }
  .bill-label { font-size:9px; color:#6b7280; text-transform:uppercase; letter-spacing:.5px; margin-bottom:4px; }
  .items-table { width:100%; border-collapse:collapse; margin-bottom:10px; font-size:10.5px; }
  .items-table thead tr { background:{$primaryColor}; color:#fff; }
  .items-table thead th { padding:9px 6px; text-align:left; }
  .items-table thead th.right { text-align:right; }
  .items-table thead th.center { text-align:center; }
  .totals { float:right; border-collapse:collapse; margin-top:8px; font-size:11px; }
  .totals td { padding:4px 10px; }
  .totals .label { color:#6b7280; text-align:right; }
  .totals .amount { text-align:right; font-weight:600; }
  .totals .grand { font-size:13px; font-weight:700; color:{$primaryColor}; }
  .totals .balance { font-size:12px; font-weight:700; }
  .clearfix::after { content:''; display:table; clear:both; }
  .section-label { font-weight:700; margin:16px 0 6px; font-size:11px; }
  .notes-block { font-size:11px; line-height:1.7; color:#374151; margin-bottom:12px; }
  .bank-block { font-size:10.5px; line-height:1.7; color:#374151; border-top:2px solid {$primaryColor}; padding-top:10px; margin-top:6px; }
  .footer { text-align:center; font-size:10px; color:#9ca3af; margin-top:20px; padding-top:12px; border-top:1px solid #e5e7eb; }
  .status-badge { display:inline-block; padding:2px 10px; border-radius:12px; font-size:10px; font-weight:700; }
  .divider { border:none; border-top:1px solid #e5e7eb; margin:12px 0; }
  .invoice-info { font-size:19px; font-weight:700; color:{$primaryColor}; }
</style>
</head>
<body>
<div class="page">

  <div class="title">TAX Invoice</div>

  <!-- Header: Company + Meta -->
  <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:20px">
    <tr>
      <td width="55%" valign="top">
        <table cellpadding="0" cellspacing="0">
          <tr>
            <td valign="middle" style="padding-right:12px">{$logoTag}</td>
            <td valign="middle">
              <div class="name" style="font-size:13px;font-weight:700;color:{$primaryColor};margin-bottom:3px">{$companyName}</div>
              <div style="font-size:11px;line-height:1.7;color:#374151">
                TRN # {$companyTrn}<br>
                {$companyAddr}<br>
                {$companyEmail}
              </div>
            </td>
          </tr>
        </table>
      </td>
      <td width="45%" valign="top">
        <table class="meta-table" style="float:right">
          <tr><td>Date:</td><td>" . formatDate($inv['invoice_date']) . "</td></tr>
          <tr><td>Invoice No.:</td><td>" . e($inv['invoice_number']) . "</td></tr>
          <tr><td>Due Date:</td><td>" . ($inv['due_date'] ? formatDate($inv['due_date']) : '-') . "</td></tr>
          " . ($salesperson ? "<tr><td>Salesperson:</td><td>{$salesperson}</td></tr>" : '') . "
          " . ($poNumber    ? "<tr><td>Customer PO No:</td><td>{$poNumber}</td></tr>" : '') . "
        </table>
      </td>
    </tr>
  </table>

  <!-- Bill To -->
  <div class="bill-box">
    <div class="bill-label">Bill To</div>
    {$custBlock}
  </div>

  <!-- Line Items -->
  <table class="items-table">
    <thead>
      <tr>
        <th class="center" width="5%">Qty</th>
        <th width="14%">Item</th>
        <th>Description</th>
        <th class="right" width="12%">Unit Price</th>
        <th class="right" width="12%">VAT</th>
        <th class="center" width="7%">TAX %</th>
        <th class="right" width="12%">Total</th>
      </tr>
    </thead>
    <tbody>
      {$rows}
    </tbody>
  </table>

  <!-- Totals -->
  <div class="clearfix">
    <table class="totals">
      <tr><td class="label">Subtotal</td><td class="amount">{$currency}{$subtotal}</td></tr>
      <tr><td class="label">VAT</td><td class="amount">{$currency}{$taxTotal}</td></tr>
      <tr><td class="label grand">Total</td><td class="amount grand">{$currency}{$total}</td></tr>
      <tr><td class="label balance">Balance Due</td><td class="amount balance">{$currency}{$amountDue}</td></tr>
    </table>
  </div>

  <!-- Notes -->
  " . ($notes ? "<div class=\"section-label\">Note: {$notes}</div>" : '') . "

  <!-- Bank Details -->
  " . ($bankDetails ? "<div class=\"bank-block\"><div class=\"section-label\">Bank Details:</div><div style=\"font-size:10.5px;line-height:1.8\">{$bankDetails}</div></div>" : '') . "

  <!-- Payments recorded -->
  " . ($paymentRows ? "<div class=\"section-label\" style=\"margin-top:14px\">Payments Received</div><table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"font-size:10.5px;border-collapse:collapse\"><thead><tr style=\"background:#f3f4f6\"><th style=\"padding:6px;text-align:left\">Date</th><th style=\"padding:6px;text-align:left\">Mode</th><th style=\"padding:6px;text-align:left\">Reference</th><th style=\"padding:6px;text-align:right\">Amount</th></tr></thead><tbody>{$paymentRows}</tbody></table>" : '') . "

  <div class="footer">
    Invoice #{$inv['invoice_number']}, Page 1<br>
    Please contact us for more information related to payment. Thank you for your trusted business with us.
  </div>

</div>
</body></html>
HTML;
    }

    // ── Payment Receipt Template ─────────────────────────────────────────────
    public static function renderReceiptHtml(array $pay, array $inv, array $cust): string {
        $primaryColor = setting('invoice_primary_color', '#1a56db');
        $currency     = $inv['currency'] ?? 'AED';
        $companyName  = e(setting('company_name', 'Nee-Swarth FZE'));
        $companyAddr  = e(setting('company_address', ''));
        $companyEmail = e(setting('company_email', ''));
        $companyTrn   = e(setting('company_trn', ''));
        $logoPath     = setting('company_logo', '');
        $logoTag      = '';
        if ($logoPath && file_exists(ROOT . '/public' . $logoPath)) {
            $logoData = base64_encode(file_get_contents(ROOT . '/public' . $logoPath));
            $mime     = mime_content_type(ROOT . '/public' . $logoPath);
            $logoTag  = "<img src=\"data:{$mime};base64,{$logoData}\" style=\"height:70px;width:auto;\">";
        }

        return <<<HTML
<!DOCTYPE html><html><head><meta charset="UTF-8">
<style>
body{font-family:'DejaVu Sans',Arial,sans-serif;font-size:11px;color:#111827}
.page{padding:40px 50px}
.title{text-align:center;font-size:20px;font-weight:700;color:{$primaryColor};margin-bottom:24px}
.receipt-box{border:2px solid {$primaryColor};border-radius:8px;padding:24px}
.row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f3f4f6}
.label{color:#6b7280}.value{font-weight:600}
.amount-big{font-size:24px;font-weight:700;color:{$primaryColor};text-align:center;padding:16px}
.footer{text-align:center;font-size:10px;color:#9ca3af;margin-top:20px}
</style></head>
<body><div class="page">
  <div class="title">Payment Receipt</div>
  <table width="100%" style="margin-bottom:20px">
    <tr><td>{$logoTag}</td><td style="text-align:right;font-size:11px;line-height:1.7">
      <strong style="color:{$primaryColor}">{$companyName}</strong><br>
      TRN # {$companyTrn}<br>{$companyAddr}<br>{$companyEmail}
    </td></tr>
  </table>
  <div class="receipt-box">
    <table width="100%" cellpadding="0" cellspacing="0">
      <tr><td class="label" style="padding:8px 0;border-bottom:1px solid #f3f4f6">Receipt No.</td><td class="value" style="padding:8px 0;border-bottom:1px solid #f3f4f6;text-align:right">" . e($pay['receipt_number']) . "</td></tr>
      <tr><td class="label" style="padding:8px 0;border-bottom:1px solid #f3f4f6">Invoice No.</td><td class="value" style="padding:8px 0;border-bottom:1px solid #f3f4f6;text-align:right">" . e($inv['invoice_number']) . "</td></tr>
      <tr><td class="label" style="padding:8px 0;border-bottom:1px solid #f3f4f6">Received From</td><td class="value" style="padding:8px 0;border-bottom:1px solid #f3f4f6;text-align:right">" . e($cust['company_name']) . "</td></tr>
      <tr><td class="label" style="padding:8px 0;border-bottom:1px solid #f3f4f6">Payment Date</td><td class="value" style="padding:8px 0;border-bottom:1px solid #f3f4f6;text-align:right">" . formatDate($pay['payment_date']) . "</td></tr>
      <tr><td class="label" style="padding:8px 0;border-bottom:1px solid #f3f4f6">Payment Mode</td><td class="value" style="padding:8px 0;border-bottom:1px solid #f3f4f6;text-align:right">" . e(ucwords(str_replace('_',' ',$pay['payment_mode']))) . "</td></tr>
      " . ($pay['reference_number'] ? "<tr><td class=\"label\" style=\"padding:8px 0;border-bottom:1px solid #f3f4f6\">Reference</td><td class=\"value\" style=\"padding:8px 0;border-bottom:1px solid #f3f4f6;text-align:right\">" . e($pay['reference_number']) . "</td></tr>" : '') . "
      <tr><td colspan="2"><div class="amount-big">Amount Received: {$currency}" . number_format((float)$pay['amount'], 2) . "</div></td></tr>
    </table>
  </div>
  <div class="footer">Receipt #{$pay['receipt_number']} &mdash; {$companyName} &mdash; Thank you for your payment!</div>
</div></body></html>
HTML;
    }
}

function e(string $val): string { return htmlspecialchars($val, ENT_QUOTES, 'UTF-8'); }
function formatDate(string $date): string { return date('j M Y', strtotime($date)); }
