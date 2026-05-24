<?php declare(strict_types=1);
namespace Codedive\LaravelNcloudMailDriver\Tests\SendEmail;

use Codedive\LaravelNcloudMailDriver\NcloudMailDriverServiceProvider;
use Codedive\LaravelNcloudMailDriver\Tests\TestCase;
use Codedive\LaravelNcloudSdk\LaravelNcloudSdkServiceProvider;
use Codedive\LaravelNcloudSdk\Services\CloudOutboundMailer\CloudOutboundMailerService;
use Codedive\LaravelNcloudSdk\Services\CloudOutboundMailer\Requests\CreateMailRequestRequest;
use Codedive\LaravelNcloudSdk\Services\CloudOutboundMailer\Responses\CreateMailRequestResponse;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\Response;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Mail;
use Mockery;

/**
 * Laravel mailer 가 ncloud transport 로 발송 요청을 위임하는지 검증한다.
 */
class NcloudMailerTransportTest extends TestCase
{
    /**
     * 메일 드라이버와 SDK 서비스 프로바이더를 함께 로드한다.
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
     * Laravel 기본 발신자 설정을 테스트용으로 고정한다.
     * @param $app
     * @return void
     */
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('mail.from', [
            'address' => 'sender@example.com',
            'name' => 'Sender',
        ]);
    }

    /**
     * ncloud mailer 가 제목, 본문, 수신자를 SDK 요청 객체로 변환한다.
     * @return void
     */
    public function testNcloudMailerBuildsOutboundMailerRequest(): void
    {
        $capturedRequest = null;
        $mailerService = Mockery::mock(CloudOutboundMailerService::class);
        $mailerService->shouldReceive('createMailRequest')
            ->once()
            ->with(Mockery::type(CreateMailRequestRequest::class))
            ->andReturnUsing(function (CreateMailRequestRequest $request) use (&$capturedRequest) {
                // 전송 직전 SDK 요청 객체를 잡아두고 아래에서 payload 를 검증한다.
                $capturedRequest = $request;

                return new CreateMailRequestResponse(new Response(new PsrResponse(201, [], json_encode([
                    'requestId' => 'request-1',
                    'count' => 1,
                ]))));
            });

        $this->app->instance(CloudOutboundMailerService::class, $mailerService);

        Mail::driver('ncloud')->to([
            new Address('receiver@example.com', 'Receiver'),
        ])->send(new TestMail());

        $payload = $capturedRequest->getFormParams();

        $this->assertSame('sender@example.com', $payload['senderAddress']);
        $this->assertSame('Sender', $payload['senderName']);
        $this->assertSame('Laravel Ncloud Mail Driver Test', $payload['title']);
        $this->assertSame('<p>Hello, This is test mail</p>', trim($payload['body']));
        $this->assertSame('receiver@example.com', $payload['recipients'][0]->getAddress());
        $this->assertSame('Receiver', $payload['recipients'][0]->getName());
        $this->assertSame('R', $payload['recipients'][0]->getType());
    }
}
