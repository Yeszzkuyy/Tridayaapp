<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Penjaga DESIGN_SYSTEM.md Bab 4.1 (Motion) dan Bab 4.2 (Polish Detail).
 *
 * Yang dijaga:
 * - token gerak resmi tetap ada di stylesheet;
 * - Bab 4.1 dan Bab 4.2 tidak hilang dari dokumen, dan AGENTS.md §3 tetap menunjuk;
 * - durasi animasi memakai skala resmi (bukan angka karangan);
 * - file yang sedang diubah tidak menambah pilihan bawaan browser
 *   atau teks di bawah 12px.
 *
 * Aturan hanya berlaku untuk baris yang BARU ditambah, supaya kode lama
 * tidak langsung dianggap salah (AGENTS.md §3: migrasi bertahap).
 */
class DesignSystemGuardTest extends TestCase
{
    /** Durasi resmi Bab 4.1 bagian A, ditambah 75ms bawaan lama. */
    private const APPROVED_DURATIONS = [75, 100, 150, 200, 300, 400, 500, 700];

    /** File lama yang masih memakai durasi di luar skala. */
    private const LEGACY_DURATION_FILES = [
        'resources/views/sales/schedules/index.blade.php',
    ];

    /** Komponen port template yang sengaja memakai durasi khusus. */
    private const ARBITRARY_DURATION_FILES = [
        'resources/views/components/flow-button.blade.php',
    ];

    public function test_motion_tokens_are_defined_in_stylesheet(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $tokens = [
            '--motion-instant: 100ms;',
            '--motion-quick: 150ms;',
            '--motion-fast: 200ms;',
            '--motion-base: 300ms;',
            '--motion-slow: 400ms;',
            '--motion-emphasis: 500ms;',
            '--motion-shine: 700ms;',
            '--motion-ease-ui: cubic-bezier(0.22, 1, 0.36, 1);',
            '--motion-ease-inout: ease-in-out;',
            '--motion-ease-out: ease-out;',
            '--motion-ease-bounce: cubic-bezier(0.34, 1.36, 0.64, 1);',
            '--motion-ease-linear: linear;',
        ];

        foreach ($tokens as $token) {
            $this->assertStringContainsString(
                $token,
                $css,
                'Token gerak hilang dari app.css: '.$token.' (DESIGN_SYSTEM.md Bab 4.1)'
            );
        }
    }

    public function test_design_system_keeps_motion_and_polish_chapters(): void
    {
        $doc = file_get_contents(base_path('DESIGN_SYSTEM.md'));

        $required = [
            '## 1. Hard Guardrails',
            '### 1.2 Tabel Keputusan Cepat',
            '## 2. Standar Komponen Blade',
            '### 2.1 Tombol',
            '### 2.2 Standar Dropdown',
            '### 2.3 Standar Feedback Aksi',
            '## 3. Standar Desain',
            '### 3.1 Lynk Dashboard Style',
            '### 3.2 Standar Tipografi',
            '### 3.3 Aturan Anti-Slop',
            '### 4.1 Motion',
            '#### A. Skala waktu resmi',
            '#### B. Kurva resmi',
            '#### C. Preset resmi',
            '#### D. Aturan pakai',
            '### 4.2 Polish Detail',
            '#### A. Radius bersarang',
            '#### D. Hover hanya untuk perangkat ber-mouse',
            '#### E. Scroll di dalam lapisan mengambang',
            'overscroll-behavior: contain',
        ];

        foreach ($required as $section) {
            $this->assertStringContainsString(
                $section,
                $doc,
                'Bab/bagian wajib hilang dari DESIGN_SYSTEM.md: '.$section
            );
        }
    }

    public function test_agents_points_ui_work_to_the_design_system(): void
    {
        $agents = file_get_contents(base_path('AGENTS.md'));

        $this->assertStringContainsString('DESIGN_SYSTEM.md', $agents);
        $this->assertStringContainsString('Bab 4.1', $agents, 'AGENTS.md §3 harus menunjuk aturan motion (Bab 4.1).');
        $this->assertStringContainsString('Bab 4.2', $agents, 'AGENTS.md §3 harus menunjuk aturan polish (Bab 4.2).');
    }

    public function test_durations_follow_the_approved_scale(): void
    {
        $offenders = [];

        foreach ($this->frontendFiles() as $file) {
            $relative = $this->relative($file);

            if (in_array($relative, self::LEGACY_DURATION_FILES, true)) {
                continue;
            }

            if (preg_match_all('/duration-(\d+)/', file_get_contents($file), $matches)) {
                foreach ($matches[1] as $value) {
                    if (! in_array((int) $value, self::APPROVED_DURATIONS, true)) {
                        $offenders[] = $relative.': duration-'.$value;

                        break;
                    }
                }
            }
        }

        $this->assertSame(
            [],
            array_values(array_unique($offenders)),
            'Durasi animasi di luar skala Bab 4.1. Pakai salah satu dari: '
            .implode(', ', self::APPROVED_DURATIONS).' ms.'
        );
    }

    public function test_arbitrary_durations_stay_in_the_flow_button(): void
    {
        $offenders = [];

        foreach ($this->frontendFiles() as $file) {
            $relative = $this->relative($file);

            if (in_array($relative, self::ARBITRARY_DURATION_FILES, true)) {
                continue;
            }

            if (preg_match('/duration-\[/', file_get_contents($file))) {
                $offenders[] = $relative;
            }
        }

        $this->assertSame(
            [],
            $offenders,
            'Durasi bebas (duration-[...]) tidak diizinkan; pakai token --motion-* atau kelas duration-N dari Bab 4.1.'
        );
    }

    public function test_changed_files_do_not_add_native_select(): void
    {
        $offenders = [];

        foreach ($this->addedLines() as $relative => $lines) {
            if (! str_starts_with($relative, 'resources/views/')) {
                continue;
            }

            foreach ($lines as $line) {
                if ($this->isComment($line)) {
                    continue;
                }

                if (preg_match('/<select[\s>]/', $line)) {
                    $offenders[] = $relative.': '.trim($line);

                    break;
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            'Pilihan baru wajib memakai <x-glide-select> (Bab 2.2), bukan <select> bawaan browser.'
        );
    }

    public function test_changed_files_do_not_add_text_below_12px(): void
    {
        $offenders = [];

        foreach ($this->addedLines() as $relative => $lines) {
            if (! str_starts_with($relative, 'resources/views/')) {
                continue;
            }

            foreach ($lines as $line) {
                if ($this->isComment($line)) {
                    continue;
                }

                if (preg_match('/text-\[(?:[0-9]|1[01])px\]|font-size:\s*(?:[0-9]|1[01])px/', $line)) {
                    $offenders[] = $relative.': '.trim($line);

                    break;
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            'Ukuran teks minimum 12px (Bab 3.2 A). Perbaiki layout, jangan mengecilkan teks.'
        );
    }

    /**
     * @return list<string>
     */
    private function frontendFiles(): array
    {
        $files = [];

        foreach (['views', 'js'] as $folder) {
            $root = resource_path($folder);

            if (! is_dir($root)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($root),
            );

            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                if (! preg_match('/\.(blade\.php|jsx|js|css)$/', $file->getFilename())) {
                    continue;
                }

                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    private function relative(string $path): string
    {
        return str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);
    }

    /**
     * Baris yang baru ditambah dibanding main.
     *
     * Saat dipanggil hook, hanya isi yang di-stage yang dinilai supaya
     * pekerjaan orang lain yang belum di-commit tidak ikut terblokir.
     * Saat dijalankan manual, seluruh perubahan kerja yang dinilai.
     *
     * @return array<string, list<string>>
     */
    private function addedLines(): array
    {
        $result = [];
        $base = $this->baseCommit();
        $commitMode = trim($this->git(['diff', '--cached', '--name-only'])) !== '';

        if ($base !== null) {
            $arguments = ['diff'];

            if ($commitMode) {
                $arguments[] = '--cached';
            }

            $arguments[] = '-U0';
            $arguments[] = $base;
            $arguments[] = '--';
            $arguments[] = 'resources/views';

            $diff = $this->git($arguments);
            $current = null;

            foreach (preg_split('/\R/', (string) $diff) ?: [] as $line) {
                if (str_starts_with($line, '+++ b/')) {
                    $current = substr($line, 6);

                    continue;
                }

                if ($current === null) {
                    continue;
                }

                if (str_starts_with($line, '+') && ! str_starts_with($line, '+++')) {
                    $result[$current][] = substr($line, 1);
                }
            }
        }

        $newFiles = $this->git($commitMode
            ? ['diff', '--cached', '--name-only', '--diff-filter=A', '--', 'resources/views']
            : ['ls-files', '--others', '--exclude-standard', '--', 'resources/views']);

        foreach (preg_split('/\R/', (string) $newFiles) ?: [] as $path) {
            if (trim($path) === '') {
                continue;
            }

            $full = base_path($path);

            if (! is_file($full)) {
                continue;
            }

            $result[$path] = preg_split('/\R/', (string) file_get_contents($full)) ?: [];
        }

        return $result;
    }

    private function baseCommit(): ?string
    {
        foreach (['origin/main', 'main'] as $branch) {
            $base = trim((string) $this->git(['merge-base', 'HEAD', $branch]));

            if ($base !== '') {
                return $base;
            }
        }

        return null;
    }

    private function git(array $arguments): string
    {
        $command = 'git -C '.escapeshellarg(base_path());

        foreach ($arguments as $argument) {
            $command .= ' '.escapeshellarg($argument);
        }

        return (string) shell_exec($command.' 2>/dev/null');
    }

    private function isComment(string $line): bool
    {
        $trimmed = ltrim($line);

        return str_starts_with($trimmed, '{{--')
            || str_starts_with($trimmed, '//')
            || str_starts_with($trimmed, '<!--')
            || str_starts_with($trimmed, '*');
    }
}
