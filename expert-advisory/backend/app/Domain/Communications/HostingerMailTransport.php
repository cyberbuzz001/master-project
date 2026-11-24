<?php

declare(strict_types=1);

namespace App\Domain\Communications;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

class HostingerMailTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiToken,
        private readonly string $noreplyMailboxId = 'ACcddb3592086bbc69279c0a455288',
        private readonly string $supportMailboxId = 'AC64ef67d3389f7859cf1511b80867'
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $toAddresses = array_map(fn ($addr) => $addr->getAddress(), $email->getTo());
        $ccAddresses = array_map(fn ($addr) => $addr->getAddress(), $email->getCc());
        $bccAddresses = array_map(fn ($addr) => $addr->getAddress(), $email->getBcc());

        $fromAddresses = $email->getFrom();
        $from = ! empty($fromAddresses) ? $fromAddresses[0]->getAddress() : 'noreply@expertstocks.in';
        $fromName = ! empty($fromAddresses) ? $fromAddresses[0]->getName() : 'Expert Stocks Consultancy';

        // Select correct mailbox resourceId based on From address
        $targetMailbox = str_contains($from, 'support') ? $this->supportMailboxId : $this->noreplyMailboxId;

        $payload = [
            'to' => $toAddresses,
            'displayName' => $fromName ?: 'Expert Stocks Consultancy',
            'subject' => $email->getSubject() ?: 'Expert Stocks Notification',
        ];

        if (! empty($ccAddresses)) {
            $payload['cc'] = $ccAddresses;
        }
        if (! empty($bccAddresses)) {
            $payload['bcc'] = $bccAddresses;
        }

        if ($email->getTextBody()) {
            $payload['text'] = $email->getTextBody();
        }
        if ($email->getHtmlBody()) {
            $payload['html'] = $email->getHtmlBody();
        }

        $response = Http::withToken($this->apiToken)
            ->timeout(12)
            ->post("https://api.mail.hostinger.com/api/v1/mailboxes/{$targetMailbox}/send", $payload);

        if (! $response->successful()) {
            throw new \RuntimeException('Hostinger Mail API delivery failure: ' . $response->body());
        }
    }

    public function __toString(): string
    {
        return 'hostinger';
    }
}
