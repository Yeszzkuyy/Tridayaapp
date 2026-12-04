<?php

namespace App\Services;

use App\Models\Proposal;

/**
 * Menyusun draf email quotation siap kirim.
 *
 * Isi memakai data quotation + kop PT di config/companies.php supaya
 * penerima, kontak, dan rekening sama dengan yang tercetak di PDF.
 * Teks email mengikuti bahasa dokumen quotation (Inggris).
 */
class QuotationEmailDraftService
{
    /**
     * @return array{to:string,subject:string,body:string,pdf_url:?string,has_pdf:bool}
     */
    public function build(Proposal $proposal): array
    {
        $proposal->loadMissing(['lead.customer', 'lead.assignee', 'creator', 'items']);

        $pt = strtoupper((string) ($proposal->letterhead_pt
            ?: $proposal->lead?->customer?->pt_group
            ?: 'WANI'));

        $company = config('companies.'.$pt) ?? config('companies.WANI');

        $to = (string) ($proposal->contact_email
            ?: $proposal->lead?->customer?->email
            ?: '');

        $contactName = $proposal->contact_name
            ?: $proposal->customer
            ?: 'Sir/Madam';

        $salesName = $proposal->lead?->assignee?->name
            ?: $proposal->creator?->name;

        $date = $proposal->proposal_date?->translatedFormat('d F Y') ?? '-';
        $validUntil = $proposal->valid_until?->translatedFormat('d F Y') ?? '-';
        $total = number_format((float) $proposal->grand_total, 0, ',', '.');

        $lines = [
            'Dear '.$contactName.',',
            '',
            'Thank you for your interest. Please find our quotation '.$proposal->proposal_number
                .' for '.($proposal->customer ?: '-').' below.',
            '',
            'Quotation details:',
            '- Date: '.$date,
            '- Valid until: '.$validUntil,
            '- Items: '.$proposal->items->count().' line(s)',
            '- Grand total: Rp '.$total,
        ];

        $payment = $proposal->payment_terms_text ?: $proposal->payment_terms;
        if ($payment) {
            $lines[] = '- Payment: '.$payment;
        }
        if ($proposal->delivery_terms) {
            $lines[] = '- Delivery: '.$proposal->delivery_terms;
        }
        if ($proposal->warranty_terms) {
            $lines[] = '- Warranty: '.$proposal->warranty_terms;
        }

        $bank = $company['bank'] ?? [];
        if (! empty($bank['account'])) {
            $lines[] = '';
            $lines[] = 'Payment by bank transfer to '.($bank['name'] ?? '')
                .' account No. '.$bank['account'].', '.($bank['holder'] ?? '').'.';
        }

        $lines[] = '';
        $lines[] = 'Kindly review the quotation and let us know if you have any questions.';
        $lines[] = '';
        $lines[] = 'Best regards,';

        if ($salesName) {
            $lines[] = $salesName;
        }
        if (! empty($company['name'])) {
            $lines[] = $company['name'];
        }
        $phone = $company['sales_phone'] ?? $company['phone'] ?? null;
        if ($phone) {
            $lines[] = $phone;
        }
        if (! empty($company['email'])) {
            $lines[] = $company['email'];
        }

        return [
            'to' => $to,
            'subject' => 'Quotation '.$proposal->proposal_number.' - '.($company['name'] ?? ''),
            'body' => implode("\n", $lines),
            'pdf_url' => $proposal->pdf_path ? route('sales.proposals.pdf', $proposal) : null,
            'has_pdf' => (bool) $proposal->pdf_path,
        ];
    }
}
