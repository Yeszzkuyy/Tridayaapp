<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Guard konsistensi bahasa: en.json & id.json wajib paritas kunci,
 * dan setiap kunci __()/trans_choice() literal di view/app wajib ada terjemahannya.
 */
class LangParityTest extends TestCase
{
    private static function langPath(string $locale): string
    {
        return dirname(__DIR__, 2) . "/lang/{$locale}.json";
    }

    private static function load(string $locale): array
    {
        return json_decode(file_get_contents(self::langPath($locale)), true) ?: [];
    }

    public function test_en_and_id_json_have_identical_key_sets(): void
    {
        $en = array_keys(self::load('en'));
        $id = array_keys(self::load('id'));
        sort($en);
        sort($id);

        $missingInId = array_diff($en, $id);
        $missingInEn = array_diff($id, $en);

        $this->assertSame([], array_values($missingInId), 'Kunci di en.json tapi tidak ada di id.json: ' . implode(', ', array_slice($missingInId, 0, 20)));
        $this->assertSame([], array_values($missingInEn), 'Kunci di id.json tapi tidak ada di en.json: ' . implode(', ', array_slice($missingInEn, 0, 20)));
    }

    private function assertLiteralCallsTranslated(string $pattern, string $label, array $en, array $id): void
    {
        $missing = [];

        foreach (['resources/views', 'app'] as $dir) {
            $base = dirname(__DIR__, 2) . '/' . $dir;
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (! preg_match('/\.php$/', $file->getFilename())) {
                    continue;
                }
                $src = file_get_contents($file->getPathname());
                if (preg_match_all($pattern, $src, $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $match) {
                        $raw = ($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? '');
                        $key = stripcslashes($raw);
                        if (! array_key_exists($key, $en) || ! array_key_exists($key, $id)) {
                            $missing[] = $key . ' (' . substr($file->getPathname(), strlen(dirname(__DIR__, 2)) + 1) . ')';
                        }
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), "Kunci {$label} belum diterjemahkan: " . implode('; ', array_slice(array_unique($missing), 0, 20)));
    }

    public function test_every_literal_translation_key_is_translated(): void
    {
        $pattern = '/__\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/su';
        $this->assertLiteralCallsTranslated($pattern, '__()', self::load('en'), self::load('id'));
    }

    public function test_every_trans_choice_key_is_translated(): void
    {
        $pattern = '/trans_choice\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/su';
        $this->assertLiteralCallsTranslated($pattern, 'trans_choice()', self::load('en'), self::load('id'));
    }

    public function test_dashboard_copy_uses_formal_anda_and_clear_terms(): void
    {
        $id = self::load('id');
        $keys = [
            'Your scheduled activities and active tasks for today.',
            'Your technical schedules, field work, and active engineering tasks.',
            'Your scheduled meetings, customer follow-ups, and active deals.',
            'Your assigned quotation and inside sales tasks.',
            'Active schedules, ongoing projects, and operational priorities today.',
            'Your tasks and active projects for today.',
            'Your assigned requests, surveys, installations, and schedules.',
            'No leads assigned to you yet.',
        ];

        foreach ($keys as $key) {
            $this->assertArrayHasKey($key, $id);
            $value = strtolower((string) $id[$key]);
            $this->assertDoesNotMatchRegularExpression('/\b(kamu|kepadamu|aktifmu|milikmu)\b/u', $value, $key);
            $this->assertStringNotContainsString('di-assign', $value, $key);
        }
    }
}
