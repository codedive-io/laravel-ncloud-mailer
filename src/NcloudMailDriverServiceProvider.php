<?php declare(strict_types=1);
namespace Codedive\LaravelNcloudMailDriver;

use Codedive\LaravelNcloudSdk\Services\CloudOutboundMailer\CloudOutboundMailerService;
use Illuminate\Mail\MailManager;
use Illuminate\Support\ServiceProvider;

/**
 * Laravel Ncloud Mailer Service provider
 */
class NcloudMailDriverServiceProvider extends ServiceProvider
{
    /**
     * Register
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ncloud_outbound_mail_driver.php', 'mail.mailers');
    }

    /**
     * @return void
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    public function boot(): void
    {
        // mail driver 확장
        $this->app->make(MailManager::class)->extend('ncloud', function () {
            return new NcloudMailerTransport(app()->make(CloudOutboundMailerService::class));
        });

        // publish
        $this->publishes([
            __DIR__.'/../config/ncloud_outbound_mail_driver.php' => config_path('ncloud_outbound_mail_driver.php'),
        ], 'laravel_ncloud_outbound_mail_driver');
    }
}
