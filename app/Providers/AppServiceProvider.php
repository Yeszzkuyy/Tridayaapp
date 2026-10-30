<?php

namespace App\Providers;

use App\Console\DestructiveCommandGuard;
use App\Models\Customer;
use App\Models\Project;
use App\Observers\CustomerObserver;
use App\Observers\ProjectObserver;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // URL absolut (termasuk link reset password di email) harus memakai origin
        // kanonik dari konfigurasi, bukan Host/X-Forwarded-Host dari request.
        // Kalau APP_URL kosong, biarkan framework memakai request root.
        $this->bindCanonicalOrigin();

        // Super admin melewati semua cek permission/role.
        Gate::before(fn ($user, $ability) => $user->hasRole('super-admin') ? true : null);

        Customer::observe(CustomerObserver::class);
        Project::observe(ProjectObserver::class);

        // Pencarian seragam: case-insensitive + partial match + auto-trim.
        EloquentBuilder::macro('whereLike', function ($columns, $search) {
            $term = '%'.mb_strtolower(trim((string) $search)).'%';
            $columns = (array) $columns;

            // Nama kolom diinterpolasi ke SQL: hanya pola identifier valid.
            foreach ($columns as $column) {
                if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_.]*$/', (string) $column)) {
                    throw new \InvalidArgumentException('Kolom whereLike tidak valid.');
                }
            }

            return $this->where(function ($q) use ($columns, $term) {
                $q->whereRaw('LOWER('.$columns[0].') LIKE ?', [$term]);
                foreach (array_slice($columns, 1) as $column) {
                    $q->orWhereRaw('LOWER('.$column.') LIKE ?', [$term]);
                }
            });
        });

        // Guard perintah DB destruktif: default-deny, langsung ditolak tanpa bypass.
        // Lihat App\Console\DestructiveCommandGuard.
        Event::listen(CommandStarting::class, function (CommandStarting $event) {
            $connection = (string) ($event->input->getParameterOption('--database', config('database.default')));
            $cfg = config("database.connections.{$connection}", []);
            $guard = app(DestructiveCommandGuard::class);
            if ($guard->shouldGuard($event->command, (string) ($cfg['driver'] ?? ''), $cfg['database'] ?? null, $this->app->runningUnitTests())) {
                $guard->handle($event->command, $event->input, $event->output, $connection, (string) ($cfg['driver'] ?? ''), $cfg['database'] ?? null);
            }
        });
    }

    /**
     * Pin absolute URL generation (including the password-reset link mailed to
     * users) to the configured canonical origin. A request header must never be
     * able to choose the host that appears in a security e-mail.
     */
    private function bindCanonicalOrigin(): void
    {
        $root = rtrim((string) config('app.url'), '/');

        if ($root === '') {
            return;
        }

        URL::forceRootUrl($root);

        // Keep the session cookie policy deployment-driven as well; do not let
        // X-Forwarded-Proto decide whether the cookie carries Secure.
        if (config('session.secure') === null) {
            config(['session.secure' => str_starts_with($root, 'https://')]);
        }
    }
}
