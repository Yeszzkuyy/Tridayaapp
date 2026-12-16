<?php

namespace Database\Seeders;

use App\Models\SalesQuotationMapping;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mapping 21 baris Sales/Inside Sales x PT + rekap pusat "List Quotation".
 *
 * Idempoten: aman dijalankan berkali-kali. User dicari dengan LIKE
 * case-insensitive (ILIKE di PostgreSQL); bila tidak ditemukan, baris tetap
 * dibuat dengan user_id null agar Admin bisa menautkannya dari halaman
 * pengaturan.
 */
class SalesQuotationMappingSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            [
                'company' => 'NTI',
                'title' => 'Q-%s-2026-NTI',
                'tab' => 'TEMPLATE',
                'people' => [
                    ['Irfan', 'IM'],
                    ['Jeremi', 'JR'],
                    ['Tsamara', 'TP'],
                    ['Yanita', 'YT'],
                    ['Ardian Widhi P.', 'AWP'],
                    ['Dini', 'DN'],
                    ['Aldy', 'AL'],
                ],
            ],
            [
                'company' => 'MGK',
                'title' => 'Q-%s-MGK-2026',
                'tab' => 'TEMPLATE',
                'people' => [
                    ['Adi', 'AS'],
                    ['Yanita', 'YT'],
                    ['Yoan', 'YC'],
                    ['Dini', 'PP'],
                    ['Aldy', 'RE'],
                ],
            ],
            [
                'company' => 'TPS',
                'title' => 'Q-%s-TPS2026',
                'tab' => 'TEMPLATE',
                'people' => [
                    ['Ayu', 'AY'],
                    ['Deby', 'DB'],
                    ['Dini', 'DI'],
                    ['Aldy', 'RD'],
                ],
            ],
            [
                'company' => 'WANI',
                'title' => 'QUO-%s 2026',
                'tab' => 'TEMPLATE',
                'people' => [
                    ['Felicia', 'FL'],
                    ['Yanita', 'YTH'],
                    ['Dini', 'PM'],
                    ['Aldy', 'EN'],
                ],
            ],
            [
                'company' => 'ALL',
                'title' => 'List Quotation',
                'tab' => 'CURRENT_MONTH',
                'people' => [
                    ['List Quotation', 'RECAP'],
                ],
            ],
        ];

        // Mapping Sales yang sudah keluar tidak boleh tersisa/aktif lagi.
        $obsolete = [
            ['company' => 'MGK', 'sales_name' => 'Hendry', 'sales_code' => 'HS'],
        ];

        foreach ($obsolete as $row) {
            SalesQuotationMapping::query()
                ->where('company_code', $row['company'])
                ->where(function ($query) use ($row) {
                    $query->where('sales_name', $row['sales_name'])
                        ->orWhere('sales_code', $row['sales_code']);
                })
                ->delete();
        }

        foreach ($groups as $group) {
            foreach ($group['people'] as [$salesName, $salesCode]) {
                $user = $group['company'] === 'ALL' ? null : $this->findUser($salesName);
                $title = $group['company'] === 'ALL'
                    ? $group['title']
                    : sprintf($group['title'], $salesCode);

                $mapping = SalesQuotationMapping::query()->firstOrNew([
                    'sales_name' => $salesName,
                    'company_code' => $group['company'],
                ]);

                $isNew = ! $mapping->exists;

                $mapping->fill([
                    'sales_code' => $salesCode,
                    'spreadsheet_title' => $title,
                ]);

                if ($isNew) {
                    $mapping->template_tab_name = $group['tab'];
                    $mapping->is_active = true;
                }

                if ($group['company'] === 'ALL') {
                    $mapping->user_id = null;
                    $mapping->template_tab_name = 'CURRENT_MONTH';
                }

                // Jangan menimpa tautan Admin yang sudah ada (baik dengan
                // user lain maupun null). Seeder hanya mengisi yang kosong.
                if ($group['company'] !== 'ALL' && ! $mapping->user_id && $user !== null) {
                    $mapping->user_id = $user->id;
                }

                $mapping->save();
            }
        }
    }

    /**
     * Cari user dengan toleransi gelar, kapitalisasi, dan ejaan yang mirip.
     * NULL = belum ada user yang cocok (bukan error).
     */
    private function findUser(string $name): ?User
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $escaped = addcslashes($name, '%_\\');

        $user = User::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first()
            ?? User::query()->where('name', $like, $escaped.'%')->first()
            ?? User::query()->where('name', $like, '%'.$escaped.'%')->first();

        if ($user) {
            return $user;
        }

        // Fallback ejaan (mis. Jeremi -> Jeremy, Felicia -> Felisia).
        $needle = SalesQuotationMapping::normalizeName($name);
        $best = null;
        $bestScore = 0.0;

        foreach (User::query()->get(['id', 'name']) as $candidate) {
            $normalized = SalesQuotationMapping::normalizeName((string) $candidate->name);
            if ($normalized === '') {
                continue;
            }

            if ($normalized === $needle || str_starts_with($normalized, $needle.' ') || str_contains($normalized, $needle)) {
                return $candidate;
            }

            similar_text($needle, $normalized, $score);
            if ($score > $bestScore) {
                $best = $candidate;
                $bestScore = $score;
            }
        }

        return $bestScore >= 80.0 ? $best : null;
    }
}
