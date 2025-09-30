<?php declare(strict_types=1);
namespace Codedive\LaravelNcloudMailDriver;

use Codedive\LaravelNcloudSdk\Services\CloudOutboundMailer\CloudOutboundMailerService;
use Codedive\LaravelNcloudSdk\Services\CloudOutboundMailer\Models\RecipientForRequest;
use Codedive\LaravelNcloudSdk\Services\CloudOutboundMailer\Requests\CreateMailRequestRequest;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;
use Throwable;

/**
 * 네이버 Ncloud Outbound Mailer 를 이용하여 메일 전송
 */
class NcloudMailerTransport extends AbstractTransport
{
    protected CloudOutboundMailerService $mailerService;

    /**
     * 생성자
     * sonarlint 에서 아래 경고가 오탐되어 무시하도록 조치 함
     * @SuppressWarnings('php:S1185')
     */
    public function __construct(CloudOutboundMailerService $mailerService)
    {
        parent::__construct();
        $this->mailerService = $mailerService;
    }

    /**
     * 메일 전송 실행
     * @param SentMessage $message
     * @return void
     */
    protected function doSend(SentMessage $message): void
    {
        try {
            $email = MessageConverter::toEmail($message->getOriginalMessage());

            $fromEmail = $email->getFrom();
            if (empty($fromEmail)) {
                throw new TransportException('Email must have a sender address.');
            }

            $subject = $email->getSubject();
            $body = $email->getHtmlBody() ?? $email->getTextBody();

            // 메일 발송 Request 생성
            $createMailRequestRequest = new CreateMailRequestRequest();
            $createMailRequestRequest->senderAddress($fromEmail[0]->getAddress())
                ->individual(true)
                ->senderName($fromEmail[0]->getName())
                ->title($subject)
                ->body($body);

            // 수신자 정보 설정
            $recipients = [];
            $recipientsByTypes = [
                'R' => $email->getTo(),
                'C' => $email->getCc(),
                'B' => $email->getBcc(),
            ];

            foreach($recipientsByTypes as $type => $addresses) {
                foreach($addresses as $recipient) {
                    $recipients[] = new RecipientForRequest($recipient->getAddress(), $recipient->getName(), $type);
                }
            }

            if (empty($recipients)) {
                throw new TransportException('Email must have at least one recipient.');
            }

            $createMailRequestRequest->recipients($recipients);

            // 응답 확인
            $createMailRequestResponse = $this->mailerService->createMailRequest($createMailRequestRequest);

            $httpStatusCode = $createMailRequestResponse->getHttpStatusCode();

            if ($httpStatusCode != '201') {
                throw new TransportException('Cloud Outbound Mailer Error: Http status code '.$httpStatusCode);
            }

        } catch(Throwable $e) {
            Log::error('Ncloud Mailer Transport Error', [
                'error' => $e,
                'message' => $e->getMessage(),
            ]);

            throw new TransportException($e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * @return string class name
     */
    public function __toString(): string
    {
        return 'ncloud';
    }
}
