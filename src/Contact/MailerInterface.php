<?php

declare(strict_types=1);

namespace App\Contact;

interface MailerInterface
{
    /**
     * Dispatches the email via the configured transport.
     *
     * @return array{ok: bool, reason: string, user_message: string}
     */
    public function send(
        string $to,
        string $subject,
        string $textBody,
        string $htmlBody,
        string $from,
        ?string $replyTo,
        array $data,
        string $eventId,
        string $requestId
    ): array;

    public function resolveFromAddress(): string;

    /**
     * $context (opcional): brand, site, demo (bool), message_label, optional_label —
     * rótulos iguais aos do formulário do nicho; demo marca contatos vindos de uma demonstração.
     *
     * @param array{brand?: string, site?: string, demo?: bool, message_label?: string, optional_label?: string} $context
     */
    public function buildTextBody(
        string $eventId,
        string $requestId,
        string $submittedAt,
        array $data,
        string $origin,
        array $context = []
    ): string;

    public function buildHtmlBody(
        string $eventId,
        string $requestId,
        string $submittedAt,
        array $data,
        string $origin,
        string $brandName,
        array $context = []
    ): string;
}
