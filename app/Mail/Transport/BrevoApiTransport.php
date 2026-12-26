<?php

namespace App\Mail\Transport;

use App\Models\ApiKey;
use App\Models\SystemSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class BrevoApiTransport extends AbstractTransport
{
    protected function doSend(SentMessage $message): void
    {
        $apiKey = ApiKey::where('service', 'brevo')->first()?->api_key;
        if (! $apiKey) {
            throw new TransportException('Brevo email API key is not configured.');
        }

        $email = $message->getOriginalMessage();
        if (! $email instanceof Email) {
            throw new TransportException('Brevo can only send rendered email messages.');
        }
        if ($email->getAttachments()) {
            throw new TransportException('Brevo email sending does not support attachments yet.');
        }

        $from = $email->getFrom()[0] ?? null;
        $senderEmail = SystemSetting::get('brevo_sender_email', $from?->getAddress() ?? config('mail.from.address'));
        $senderName = SystemSetting::get('brevo_sender_name', $from?->getName() ?? config('mail.from.name'));
        $recipients = $this->formatAddresses($email->getTo());

        if (! $senderEmail || ! $recipients) {
            throw new TransportException('Brevo sender and recipient email addresses are required.');
        }

        $payload = [
            'sender' => array_filter([
                'email' => $senderEmail,
                'name' => $senderName ?: null,
            ]),
            'to' => $recipients,
            'subject' => $email->getSubject() ?? '',
        ];

        $replyTo = SystemSetting::get('brevo_reply_to');
        if ($replyTo) {
            $payload['replyTo'] = ['email' => $replyTo];
        } elseif ($email->getReplyTo()) {
            $payload['replyTo'] = $this->formatAddresses([$email->getReplyTo()[0]])[0];
        }

        foreach (['cc' => $email->getCc(), 'bcc' => $email->getBcc()] as $field => $addresses) {
            if ($addresses) {
                $payload[$field] = $this->formatAddresses($addresses);
            }
        }

        $html = $this->bodyToString($email->getHtmlBody());
        $text = $this->bodyToString($email->getTextBody());
        if ($html !== null) {
            $payload['htmlContent'] = $html;
        }
        if ($text !== null) {
            $payload['textContent'] = $text;
        }
        if ($html === null && $text === null) {
            throw new TransportException('Brevo cannot send an email without a text or HTML body.');
        }

        try {
            $response = Http::withHeaders(['api-key' => $apiKey])
                ->acceptJson()
                ->timeout(15)
                ->post('https://api.brevo.com/v3/smtp/email', $payload);
        } catch (ConnectionException $exception) {
            throw new TransportException('Could not connect to Brevo to send the email.', 0, $exception);
        }

        if (! $response->successful()) {
            $detail = $response->json('message');
            $detail = is_string($detail) ? trim($detail) : '';
            $message = 'Brevo rejected the email request (HTTP '.$response->status().').';

            if ($detail !== '') {
                $message .= ' '.mb_substr($detail, 0, 240);
            }

            throw new TransportException($message);
        }

        $messageId = $response->json('messageId');
        if (is_string($messageId) && $messageId !== '') {
            $message->setMessageId($messageId);
        }
    }

    public function __toString(): string
    {
        return 'brevo+api://api.brevo.com';
    }

    /**
     * @param  Address[]  $addresses
     * @return array<int, array{email: string, name?: string}>
     */
    private function formatAddresses(array $addresses): array
    {
        return array_map(static fn (Address $address): array => array_filter([
            'email' => $address->getAddress(),
            'name' => $address->getName() ?: null,
        ]), $addresses);
    }

    private function bodyToString(mixed $body): ?string
    {
        if (is_resource($body)) {
            $contents = stream_get_contents($body);

            return $contents === false ? null : $contents;
        }

        return is_string($body) ? $body : null;
    }
}
