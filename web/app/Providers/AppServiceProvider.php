<?php

namespace App\Providers;

use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Policies\MeasurementSessionPolicy;
use App\Policies\PatientPolicy;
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
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(MeasurementSession::class, MeasurementSessionPolicy::class);
    }
}
