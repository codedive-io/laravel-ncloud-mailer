<?php declare(strict_types=1);
namespace Codedive\LaravelNcloudMailDriver\Tests\SendEmail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * 테스트용 메일
 */
class TestMail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Laravel Ncloud Mail Driver Test'
        );
    }

    public function content(): Content
    {
        view()->addLocation(__DIR__.'/blade');
        return new Content(
            view: 'testmail'
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
