<?php

namespace App\Services\Billing;

use App\Models\Company;
use App\Models\SubscriptionInvoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/** Apollo SaaS GST tax invoice PDF. */
class InvoicePdfService
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function download(SubscriptionInvoice $invoice): Response
    {
        $invoice->loadMissing('subscriptionInvoiceItems', 'payment');
        $company = Company::find($invoice->company_id);
        $billing = (array) $this->subscriptions->setting('apollo_billing', []);

        $pdf = Pdf::loadView('pdf.saas-invoice', [
            'invoice' => $invoice,
            'items' => $invoice->subscriptionInvoiceItems,
            'company' => $company,
            'supplier' => $billing,
            'intra' => (float) $invoice->igst == 0.0,
            'amountInWords' => self::inWords((float) $invoice->total_amount),
        ])->setPaper('a4');

        return $pdf->download(str_replace('/', '-', $invoice->invoice_no).'.pdf');
    }

    /** Indian numbering: 79900.50 → "Seventy Nine Thousand Nine Hundred Rupees and Fifty Paise Only". */
    public static function inWords(float $amount): string
    {
        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);
        $words = $rupees === 0 ? 'Zero' : self::convert($rupees);
        $out = $words.' Rupees';
        if ($paise > 0) {
            $out .= ' and '.self::convert($paise).' Paise';
        }

        return $out.' Only';
    }

    private static function convert(int $n): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve',
            'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $two = fn (int $x) => $x < 20 ? $ones[$x] : trim($tens[intdiv($x, 10)].' '.$ones[$x % 10]);
        $parts = [];
        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand'], [100, 'Hundred']] as [$div, $name]) {
            if ($n >= $div) {
                $q = intdiv($n, $div);
                $parts[] = ($div === 10000000 ? self::convert($q) : $two($q)).' '.$name;
                $n %= $div;
            }
        }
        if ($n > 0) {
            $parts[] = $two($n);
        }

        return implode(' ', $parts);
    }
}
