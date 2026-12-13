<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Access;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Daftarkan layanan aplikasi.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap layanan aplikasi.
     */
    public function boot(): void
    {
        // Gerbang kasar lintas pimpinan; pemeriksaan per surat tetap lewat policy.
        Gate::define('letters.view', fn (User $user): bool => app(Access::class)->hasAnyCapability($user, 'letter.view'));

        Gate::define('letters.manage', fn (User $user): bool => app(Access::class)->hasAnyCapability($user, 'letter.manage'));

        Gate::define('letters.settings', fn (User $user): bool => app(Access::class)->hasAnyCapability($user, 'setting.manage'));

        Gate::define('events.view', fn (User $user): bool => app(Access::class)->hasAnyCapability($user, 'event.view'));

        Gate::define('events.manage', fn (User $user): bool => app(Access::class)->hasAnyCapability($user, 'event.manage'));

        Gate::define('settings.manage', fn (User $user): bool => app(Access::class)->hasAnyCapability($user, 'setting.manage'));
    }
}
