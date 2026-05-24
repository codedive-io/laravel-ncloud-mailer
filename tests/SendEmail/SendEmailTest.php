<?php declare(strict_types=1);
namespace Codedive\LaravelNcloudMailDriver\Tests\SendEmail;

use Codedive\LaravelNcloudMailDriver\NcloudMailDriverServiceProvider;
use Codedive\LaravelNcloudMailDriver\Tests\TestCase;
use Codedive\LaravelNcloudSdk\LaravelNcloudSdkServiceProvider;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * 이메일 발송이 잘 되는지 테스트
 * @group integration
 */
#[\PHPUnit\Framework\Attributes\Group('integration')]
class SendEmailTest extends TestCase
{
    /**
     * @param $app
     * @return \class-string[]
     */
    protected function getPackageProviders($app): array
    {
        return [
            LaravelNcloudSdkServiceProvider::class,
            NcloudMailDriverServiceProvider::class,
        ];
    }

    /**
     * 환경변수 설정
     * @param $app
     * @return void
     */
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('ncloud_sdk', [
            'access_key' => env('NCLOUD_ACCESS_KEY'),
            'secret_key' => env('NCLOUD_SECRET_KEY'),
        ]);

        $app['config']->set('mail.from', [
            'address' => env('MAIL_FROM_ADDRESS'),
            'name' => env('MAIL_FROM_NAME'),
        ]);
    }

    /**
     * 이메일 발송 테스트
     * @return void
     */
    public function testSend()
    {
        $recipient = [
            new Address(env('MAIL_RECEIVER_ADDRESS'), env('MAIL_RECEIVER_NAME')),
        ];

        try {
            // 발송 성공 시
            Mail::driver('ncloud')->to($recipient)->send(new TestMail());
            $this->assertTrue(true);

        } catch (Throwable $e) {
            // 발송 실패 시
            print_r($e);
            $this->assertTrue(false);
        }
    }
}
