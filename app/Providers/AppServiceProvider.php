<?php

namespace App\Providers;

use App\Models\User;
use App\Models\AddonPayment;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Event;
use App\Events\ContactMessageReceived;
use App\Observers\AddonPaymentObserver;
use App\Observers\StockObserver;
use App\Services\Shared\StockLedger;
use App\Listeners\ContactMessageListener;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(StockLedger::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        AddonPayment::observe(AddonPaymentObserver::class);
        Product::observe(StockObserver::class);
        ProductAttributeValue::observe(StockObserver::class);

        // Hands server values to the page scripts, see resources/js/utils/page-data.js.
        Blade::directive('pageData', fn (string $data) => "<script type=\"application/json\" data-page-data><?php echo json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR); ?></script>");
    }
}
