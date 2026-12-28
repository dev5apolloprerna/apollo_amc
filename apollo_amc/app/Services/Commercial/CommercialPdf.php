<?php

namespace App\Services\Commercial;

use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\CustomerInvoice;
use App\Models\CustomerPayment;
use App\Models\Quotation;
use App\Services\Billing\InvoicePdfService;
use App\Support\Tenancy\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

/** A4 PDFs for quotations, tax invoices and payment receipts (company branding, GST split, amount in words). */
final class CommercialPdf
{
    public static function quotation(Quotation $q, bool $inline = false): Response
    {
        $q->loadMissing(['customer', 'quotationItems' => fn ($i) => $i->orderBy('sort_order')]);

        return self::render('QUOTATION', $q->quotation_no, $q, $q->quotationItems, [
            'Date' => $q->quotation_date->format('d M Y'), 'Valid until' => $q->valid_until->format('d M Y'),
        ], (float) $q->grand_total, $q->terms, $inline);
    }

    public static function invoice(CustomerInvoice $inv, bool $inline = false): Response
    {
        $inv->loadMissing(['customer', 'amcContract:id,contract_no', 'customerInvoiceItems' => fn ($i) => $i->orderBy('sort_order')]);
        $meta = ['Invoice date' => $inv->invoice_date->format('d M Y')];
        if ($inv->due_date) {
            $meta['Due date'] = $inv->due_date->format('d M Y');
        }
        if ($inv->amcContract) {
            $meta['Contract'] = $inv->amcContract->contract_no;
        }
        $terms = CompanySetting::where('key', 'invoice_terms')->value('value');

        return self::render($inv->status === 'cancelled' ? 'TAX INVOICE (CANCELLED)' : 'TAX INVOICE', $inv->invoice_no, $inv, $inv->customerInvoiceItems, $meta,
            (float) $inv->total_amount, is_string($terms) ? $terms : null, $inline, ['paid' => (float) $inv->amount_paid, 'balance' => (float) $inv->balance]);
    }

    public static function receipt(CustomerPayment $p): Response
    {
        $p->loadMissing(['customer', 'customerInvoice:id,invoice_no', 'amcContract:id,contract_no']);
        $company = app(TenantContext::class)->company();

        return Pdf::loadView('pdf.receipt', [
            'p' => $p, 'company' => $company, 'logo' => self::logo($company), 'words' => InvoicePdfService::inWords((float) $p->amount),
            'settings' => CompanySetting::pluck('value', 'key'),
        ])->setPaper('a5', 'landscape')->download(str_replace('/', '-', $p->receipt_no).'.pdf');
    }

    private static function render(string $title, string $number, $doc, $items, array $meta, float $total, ?string $terms, bool $inline, array $extra = []): Response
    {
        $company = app(TenantContext::class)->company();
        $pdf = Pdf::loadView('pdf.commercial', [
            'title' => $title, 'number' => $number, 'doc' => $doc, 'items' => $items, 'meta' => $meta, 'company' => $company, 'logo' => self::logo($company),
            'words' => InvoicePdfService::inWords($total), 'terms' => $terms, 'settings' => CompanySetting::pluck('value', 'key'), 'extra' => $extra,
            'intra' => QuotationService::intraState($company->state_code, $doc->place_of_supply),
        ])->setPaper('a4');
        $file = str_replace('/', '-', $number).'.pdf';

        return $inline ? $pdf->stream($file) : $pdf->download($file);
    }

    private static function logo(Company $company): ?string
    {
        $path = $company->logo_path;
        if (! $path || ! Storage::disk('local')->exists($path) || Storage::disk('local')->size($path) > 1_000_000) {
            return null;
        }

        return 'data:'.(Storage::disk('local')->mimeType($path) ?: 'image/png').';base64,'.base64_encode(Storage::disk('local')->get($path));
    }
}
