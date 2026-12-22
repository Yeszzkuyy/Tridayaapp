<?php

namespace App\Services;

use App\Models\Proposal;
use App\Support\QuotationHeader;

/**
 * Menyusun draf email quotation siap kirim.
 *
 * Isi memakai data quotation + kop PT di config/companies.php supaya
 * penerima, kontak, dan rekaman penawaran sama dengan yang tercetak di PDF.
 */
class QuotationEmailDraftService
{
    /**
     * @return array{to:string,subject:string,body:string,pdf_url:?string,has_pdf:bool}
     */
    public function build(Proposal $proposal): array
    {
        $proposal->loadMissing([
            'items',
            'lead.customer.contacts',
            'lead.assignee',
            'salesOwner',
            'creator',
        ]);

        $pt = strtoupper((string) ($proposal->letterhead_pt
            ?: $proposal->lead?->customer?->pt_group
            ?: 'WANI'));

        $company = config('companies.'.$pt) ?? config('companies.WANI');
        $customer = $proposal->lead?->customer;
        $sales = $proposal->salesOwner
            ?: $proposal->lead?->assignee
            ?: $proposal->creator;

        $customerPicEmail = (string) ($proposal->contact_email
            ?: $customer?->picEmail()
            ?: $customer?->email
            ?: '');

        $picName = (string) ($proposal->contact_name
            ?: $customer?->picName()
            ?: $customer?->name
            ?: '-');

        $number = $this->numberWithRevision($proposal);
        $companyName = (string) ($company['name'] ?? '-');
        $customerName = (string) ($proposal->customer ?: $customer?->name ?: '-');
        $proposalDate = $proposal->proposal_date?->translatedFormat('d F Y') ?: '-';
        $validUntil = $proposal->valid_until?->translatedFormat('d F Y') ?: '-';
        $itemCount = $proposal->items->count();
        $grandTotal = 'Rp '.number_format((float) $proposal->grand_total, 0, ',', '.');
        $payment = $proposal->payment_terms_text
            ?: $proposal->payment_terms
            ?: $proposal->paymentTermsSummary();
        if (blank($payment) || $payment === '-') {
            $payment = $proposal->paymentLabel();
        }
        $delivery = $proposal->delivery_terms
            ?: QuotationHeader::deliveryTime($proposal->items);
        $warranty = $proposal->warranty_terms ?: '-';

        $salesName = $sales?->name ?: '-';
        $salesEmail = $sales?->email ?: ($company['email'] ?? '-');
        $salesPhone = $sales?->phone
            ?: (($company['sales_phone'] ?? '') ?: (($company['contact_phone'] ?? '') ?: ($company['phone'] ?? '-')));

        $body = implode("\n", [
            'Dear Bapak/Ibu '.$picName.',',
            '',
            'Terima kasih atas kepercayaan Anda. Bersama email ini kami sampaikan penawaran harga (Quotation) nomor '.$number.' untuk '.$customerName.'.',
            '',
            'Ringkasan Penawaran:',
            '- Tanggal: '.$proposalDate,
            '- Berlaku hingga: '.$validUntil,
            '- Jumlah Item: '.$itemCount.' item',
            '- Grand Total: '.$grandTotal,
            '- Payment: '.$payment,
            '- Delivery: '.$delivery,
            '- Warranty: '.$warranty,
            '',
            'Dokumen penawaran lengkap terlampir dalam format PDF pada email ini. Silakan ditinjau, dan mohon hubungi kami apabila ada pertanyaan atau kebutuhan penyesuaian.',
            '',
            'Best regards,',
            $salesName,
            $companyName,
            $salesEmail,
            $salesPhone,
        ]);

        return [
            'to' => $customerPicEmail,
            'subject' => 'Quotation '.$number.' - '.$companyName,
            'body' => $body,
            'pdf_url' => $proposal->pdf_path ? route('sales.proposals.pdf', $proposal) : null,
            'has_pdf' => (bool) $proposal->pdf_path,
        ];
    }

    /**
     * Nomor quotation + penanda revisi (R1, R2, ...) bila nomor belum memuatnya.
     */
    public function numberWithRevision(Proposal $proposal): string
    {
        $number = (string) $proposal->proposal_number;
        $revision = (int) ($proposal->revision_number ?? 0);

        if ($revision > 0 && ! preg_match('/R\d+/i', $number)) {
            return $number.' R'.$revision;
        }

        return $number;
    }
}
