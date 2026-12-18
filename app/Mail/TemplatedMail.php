<?php

namespace App\Mail;

use App\Enums\MailAudience;
use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Contracts\Mail\Mailer as MailerContract;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Throwable;

class TemplatedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{name: string, mime: string, content: string}>  $files  content เป็น base64 เพื่อให้ serialize เข้าคิวได้
     */
    public function __construct(
        public readonly MailAudience $audience,
        public readonly string $mailSubject,
        public readonly string $viewName,
        public readonly array $data = [],
        public readonly ?string $recipientName = null,
        public readonly array $files = [],
        public readonly ?int $emailLogId = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.from.address'),
                config('mail.from.name'),
            ),
            subject: $this->mailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: $this->viewName,
            with: array_merge($this->data, [
                'audience' => $this->audience,
                'recipientName' => $this->recipientName,
                'appName' => config('app.name'),
                'appUrl' => config('app.url'),
                'supportEmail' => config('cct_mail.support_email'),
                'layout' => $this->audience->layout(),
            ]),
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        return array_map(
            fn (array $file) => Attachment::fromData(fn () => base64_decode($file['content']), $file['name'])->withMime($file['mime']),
            $this->files,
        );
    }

    /**
     * @param  MailFactory|MailerContract  $mailer
     * @return mixed
     */
    public function send($mailer)
    {
        try {
            $result = parent::send($mailer);
            $this->emailLog()?->markSent();

            return $result;
        } catch (Throwable $exception) {
            $this->emailLog()?->markFailed($exception->getMessage());

            throw $exception;
        }
    }

    public function failed(?Throwable $exception = null): void
    {
        $this->emailLog()?->markFailed($exception?->getMessage() ?: 'ส่งอีเมลไม่สำเร็จ');
    }

    private function emailLog(): ?EmailLog
    {
        if (! $this->emailLogId) {
            return null;
        }

        return EmailLog::query()->find($this->emailLogId);
    }
}
