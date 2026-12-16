<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadTask;

/**
 * Sumber prefill Project Description untuk Create Quotation.
 *
 * Memakai kolom utama Lead yang di UI berlabel Project Name (`kebutuhan`).
 * Kolom Requirement opsional (`project_name`) tidak dipakai untuk prefill.
 */
class QuotationProjectDescriptionPrefill
{
    public static function forLead(?Lead $lead, ?LeadTask $leadTask = null): string
    {
        $candidates = [
            $leadTask?->getAttribute('project_description'),
            $lead?->getAttribute('project_description'),
            $lead?->getAttribute('kebutuhan'),
            $leadTask?->getAttribute('kebutuhan'),
        ];

        foreach ($candidates as $candidate) {
            $value = trim((string) $candidate);

            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    public static function forCustomer(?Customer $customer): ?string
    {
        if (! $customer) {
            return null;
        }

        $value = trim((string) ($customer->getAttribute('project_description')
            ?? $customer->getAttribute('project_name')));

        return $value !== '' ? $value : null;
    }
}
