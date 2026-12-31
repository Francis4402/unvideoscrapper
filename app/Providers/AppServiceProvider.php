<?php

namespace App\Providers;

use Illuminate\Support\Facades\Http;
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
        $this->configureHttpClient();
    }

    /**
     * Keep TLS verification enabled everywhere while giving PHP an explicit CA
     * bundle. A stock Windows PHP build usually has curl.cainfo/openssl.cafile
     * empty, which makes every HTTPS request fail with "cURL error 60" as soon
     * as verification is not disabled.
     */
    protected function configureHttpClient(): void
    {
        $bundle = storage_path('certs/cacert.pem');

        if (is_file($bundle)) {
            Http::globalOptions(['verify' => $bundle]);
        }
    }
}
