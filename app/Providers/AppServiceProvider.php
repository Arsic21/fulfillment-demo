<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Model;
use App\Couriers\CourierGateway;
use App\Couriers\SoapCourierGateway;

class AppServiceProvider extends ServiceProvider {
    /**
     * Register any application services.
     */
    public function register(): void {
        $this->app->singleton(CourierGateway::class, fn() => new SoapCourierGateway(
            config('fulfillment.courier.soap_url')
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void {
        Model::preventLazyLoading(! app()->isProduction());
        //
    }
}
