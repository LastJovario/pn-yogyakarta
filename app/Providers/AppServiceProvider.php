<?php

namespace App\Providers;

use App\Models\PengajuanKppi;
use App\Models\PengajuanPensiun;
use App\Models\User;
use App\Policies\PengajuanKppiPolicy;
use App\Policies\PengajuanPensiunPolicy;
use App\Services\SuratDocxGeneratorService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        SuratDocxGeneratorService::configurePhpWord();

        Gate::policy(PengajuanKppi::class, PengajuanKppiPolicy::class);
        Gate::policy(PengajuanPensiun::class, PengajuanPensiunPolicy::class);

        Gate::define('kppi.verify', fn (User $user): bool => $user->hasRole(['admin', 'operator']));
        Gate::define('kppi.approve.kasubag', fn (User $user): bool => $user->hasRole(['admin', 'kasubag', 'kasubag_kepegawaian']));
        Gate::define('kppi.approve.pimpinan', fn (User $user): bool => $user->hasRole(['admin', 'pimpinan', 'pimpinan_pn']));
        Gate::define('kppi.track.external', fn (User $user): bool => $user->hasRole(['admin', 'operator', 'pimpinan', 'pimpinan_pn']));
        Gate::define('kppi.manage.rules', fn (User $user): bool => $user->hasRole('admin'));

        Gate::define('pensiun.verify', fn (User $user): bool => $user->hasRole(['admin', 'operator']));
        Gate::define('pensiun.approve.kasubag', fn (User $user): bool => $user->hasRole(['admin', 'kasubag', 'kasubag_kepegawaian']));
        Gate::define('pensiun.approve.pimpinan', fn (User $user): bool => $user->hasRole(['admin', 'pimpinan', 'pimpinan_pn']));
        Gate::define('pensiun.track.external', fn (User $user): bool => $user->hasRole(['admin', 'operator', 'pimpinan', 'pimpinan_pn']));
        Gate::define('pensiun.manage.rules', fn (User $user): bool => $user->hasRole('admin'));
    }
}
