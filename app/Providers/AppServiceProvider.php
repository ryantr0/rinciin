<?php

namespace App\Providers;

use App\Enums\SubscriptionStatus;
use App\Models\PromoCode;
use App\Models\Subscription;
use App\Services\Admin\ActionCenterService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        if ($this->app->isProduction()) {
            config(['app.debug' => false]);
        }

        Blade::directive('rupiah', function ($expression) {
            return "<?php echo 'Rp ' . number_format((int) ($expression), 0, ',', '.'); ?>";
        });

        Subscription::created(function (Subscription $sub): void {
            if ($sub->status === SubscriptionStatus::Paid && $sub->promo_code_id) {
                PromoCode::query()->where('id', $sub->promo_code_id)->increment('used_count');
            }
            ActionCenterService::invalidate();
        });

        Subscription::updated(function (Subscription $sub): void {
            if ($sub->wasChanged('status')) {
                $wasPaid = $sub->getOriginal('status') === SubscriptionStatus::Paid
                    || $sub->getOriginal('status') === SubscriptionStatus::Paid->value;
                if ($sub->status === SubscriptionStatus::Paid && ! $wasPaid && $sub->promo_code_id) {
                    PromoCode::query()->where('id', $sub->promo_code_id)->increment('used_count');
                }
                ActionCenterService::invalidate();
            }
        });
    }
}
