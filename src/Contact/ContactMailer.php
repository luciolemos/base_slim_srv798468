<?php

declare(strict_types=1);

namespace App\Contact;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Handles email delivery (SMTP / native mail / custom sender) and body building.
 *
 * Config keys: mail_driver, smtp_host, smtp_port, smtp_user, smtp_pass,
 *              smtp_encryption, smtp_auth, smtp_timeout, app_name,
 *              contact_from, mail_sender (callable, optional)
 */
final class ContactMailer implements MailerInterface
{
    public function __construct(private array $config) {}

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
    ): array {
        $customSender = $this->config['mail_sender'] ?? null;
        if (is_callable($customSender)) {
            $result = $customSender([
                'to'         => $to,
                'subject'    => $subject,
                'text_body'  => $textBody,
                'html_body'  => $htmlBody,
                'from'       => $from,
                'reply_to'   => $replyTo,
                'data'       => $data,
                'event_id'   => $eventId,
                'request_id' => $requestId,
            ]);

            if (!is_array($result) || !($result['ok'] ?? false)) {
                $err = is_array($result) ? (string) ($result['error'] ?? 'erro desconhecido') : 'erro desconhecido';
                return [
                    'ok'           => false,
                    'reason'       => 'mail_sender falhou: ' . $err,
                    'user_message' => 'Recebemos sua solicitação de agendamento, mas o envio de e-mail falhou no servidor. Entre em contato também pelo WhatsApp.',
                ];
            }

            return ['ok' => true, 'reason' => '', 'user_message' => ''];
        }

        if ($this->useSmtpDriver()) {
            if (!$this->isSmtpConfigured()) {
                return [
                    'ok'           => false,
                    'reason'       => 'SMTP selecionado, mas incompleto no .env',
                    'user_message' => 'Recebemos sua solicitação de agendamento, mas o SMTP está incompleto no servidor. Entre em contato também pelo WhatsApp.',
                ];
            }

            $smtpResult = $this->sendViaSmtp($to, $subject, $textBody, $htmlBody, $from, $replyTo, $this->senderName($data));
            if (!$smtpResult['ok']) {
                return [
                    'ok'           => false,
                    'reason'       => 'SMTP falhou: ' . ($smtpResult['error'] ?? 'erro desconhecido'),
                    'user_message' => 'Recebemos sua solicitação de agendamento, mas o envio de e-mail falhou no SMTP. Entre em contato também pelo WhatsApp.',
                ];
            }

            return ['ok' => true, 'reason' => '', 'user_message' => ''];
        }

        if (!$this->canUseNativeMail()) {
            return [
                'ok'           => false,
                'reason'       => 'Transporte de email indisponível (sendmail_path inválido)',
                'user_message' => 'Recebemos sua solicitação de agendamento, mas o servidor de e-mail não está configurado. Entre em contato também pelo WhatsApp.',
            ];
        }

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . mb_encode_mimeheader($this->senderName($data), 'UTF-8', 'B') . ' <' . $from . '>',
        ];
        if ($replyTo !== null) {
            $headers[] = 'Reply-To: ' . $replyTo;
        }

        $sent = mail($to, $subject, $textBody, implode("\r\n", $headers));
        if (!$sent) {
            return [
                'ok'           => false,
                'reason'       => 'mail() retornou false',
                'user_message' => 'Recebemos sua solicitação de agendamento, mas o envio de e-mail falhou no servidor. Entre em contato também pelo WhatsApp.',
            ];
        }

        return ['ok' => true, 'reason' => '', 'user_message' => ''];
    }

    /**
     * Nome do remetente: quem preencheu o formulário + "via" + a clínica ("Maria Silva via
     * Clínica de Nutrição"), para a caixa de entrada mostrar quem pediu o agendamento.
     * O endereço continua o do site (CONTACT_FROM), o único que o SMTP autoriza.
     *
     * @param array<string, mixed> $data
     */
    public function senderName(array $data): string
    {
        $brand = trim((string) ($this->config['app_name'] ?? 'Clínica Médica'));
        $name  = trim((string) preg_replace('/[\x00-\x1F\x7F]+|\s{2,}/u', ' ', (string) ($data['nome'] ?? '')));
        if ($name === '') {
            return $brand;
        }
        if (mb_strlen($name) > 60) {
            $name = rtrim(mb_substr($name, 0, 60)) . '…';
        }

        return $name . ' via ' . $brand;
    }

    public function resolveFromAddress(): string
    {
        $from = (string) ($this->config['contact_from'] ?? '');
        if ($from !== '') {
            return $from;
        }

        $configuredHost = trim((string) ($this->config['public_host'] ?? ''));
        $host = $configuredHost !== '' ? $configuredHost : (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $host = preg_replace('/:\d+$/', '', (string) $host) ?? 'localhost';
        $host = preg_replace('/[^A-Za-z0-9.-]/', '', $host) ?? 'localhost';
        if ($host === '' || $host === '.' || $host === '-') {
            $host = 'localhost';
        }

        return 'no-reply@' . $host;
    }

    public function buildTextBody(
        string $eventId,
        string $requestId,
        string $submittedAt,
        array $data,
        string $origin,
        array $context = []
    ): string {
        $c = $this->context($context, $origin, (string) ($this->config['app_name'] ?? ''));
        $optional = trim((string) ($data['empresa'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));

        $lines = [
            mb_strtoupper($c['brand']) . ' — NOVA SOLICITAÇÃO DE AGENDAMENTO',
            str_repeat('=', 48),
        ];
        if ($c['demo']) {
            $lines[] = 'DEMONSTRAÇÃO NATALCODE: contato enviado pela demo ' . $c['site'] . '.';
            $lines[] = 'Quem preencheu testou o modelo de site e pode ser um cliente em potencial.';
            $lines[] = '';
        }
        array_push(
            $lines,
            'Protocolo: ' . $requestId,
            'Recebido em: ' . $submittedAt,
            'Site: ' . $c['site'],
            '',
            'CONTATO',
            '- Nome: ' . (string) ($data['nome'] ?? '-'),
            '- Telefone/WhatsApp: ' . $this->formatPhone((string) ($data['telefone'] ?? '')),
            '- E-mail: ' . ($email !== '' ? $email : '-'),
            '- ' . $c['optional_label'] . ': ' . ($optional !== '' ? $optional : '-'),
            '',
            mb_strtoupper($c['message_label']),
            str_repeat('-', 48),
            (string) ($data['mensagem'] ?? ''),
            '',
            str_repeat('-', 48),
            'ID técnico: ' . $eventId,
        );

        return implode("\n", $lines);
    }

    public function buildHtmlBody(
        string $eventId,
        string $requestId,
        string $submittedAt,
        array $data,
        string $origin,
        string $brandName,
        array $context = []
    ): string {
        $c = $this->context($context, $origin, $brandName);
        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

        $email    = trim((string) ($data['email'] ?? ''));
        $optional = trim((string) ($data['empresa'] ?? ''));
        $name     = $e((string) ($data['nome'] ?? '-'));
        $phone    = $e($this->formatPhone((string) ($data['telefone'] ?? '')));
        $message  = nl2br($e((string) ($data['mensagem'] ?? '')));

        $whatsNumber = $this->normalizeWhatsappNumber((string) ($data['telefone'] ?? ''));
        $whatsText = $c['demo']
            ? 'Olá! Aqui é da NatalCode. Vi que você testou a demonstração ' . $c['site'] . ' (protocolo ' . $requestId . '). Posso te ajudar com um site assim?'
            : 'Olá! Recebemos sua solicitação de agendamento (protocolo ' . $requestId . '). Vamos continuar por aqui.';
        $whatsHref = $whatsNumber !== null ? 'https://wa.me/' . $whatsNumber . '?text=' . rawurlencode($whatsText) : '';
        $replyHref = $email !== ''
            ? 'mailto:' . $email . '?subject=' . rawurlencode('Re: ' . $c['brand'] . ' — protocolo ' . $requestId)
            : '';

        $row = static fn (string $label, string $value): string => <<<HTML
          <tr>
            <td style="padding:10px 14px 10px 0;border-bottom:1px solid #eef0f3;vertical-align:top;width:40%;font-size:12px;color:#6b7280;text-transform:uppercase;letter-spacing:.04em;">{$label}</td>
            <td style="padding:10px 0;border-bottom:1px solid #eef0f3;vertical-align:top;font-size:15px;line-height:1.45;color:#111827;word-break:break-word;">{$value}</td>
          </tr>
HTML;

        $rows = $row('Nome', $name)
            . $row('Telefone/WhatsApp', $phone)
            . $row('E-mail', $email !== '' ? $e($email) : '-')
            . $row($e($c['optional_label']), $optional !== '' ? $e($optional) : '-');

        $demoBanner = $c['demo'] ? <<<HTML
        <div style="margin:0 0 16px;padding:12px 14px;border:1px solid #fcd34d;border-radius:8px;background:#fffbeb;color:#78350f;font-size:13px;line-height:1.5;">
          <strong>Demonstração NatalCode.</strong> Contato enviado pela demo {$e($c['site'])}: quem preencheu testou o modelo de site e pode ser um cliente em potencial.
        </div>
HTML : '';

        $buttons = '';
        if ($replyHref !== '') {
            $buttons .= '<td style="padding:0 6px 0 0;"><a href="' . $e($replyHref) . '" style="display:block;padding:12px 14px;background:#111827;color:#ffffff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:700;text-align:center;">Responder por e-mail</a></td>';
        }
        if ($whatsHref !== '') {
            $buttons .= '<td style="padding:0 0 0 6px;"><a href="' . $e($whatsHref) . '" style="display:block;padding:12px 14px;background:#16a34a;color:#ffffff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:700;text-align:center;">Abrir WhatsApp</a></td>';
        }
        $buttonsTable = $buttons !== ''
            ? '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin-top:18px;border-collapse:collapse;"><tr>' . $buttons . '</tr></table>'
            : '';

        $brand = $e($c['brand']);
        $site = $e($c['site']);
        // Logo da clínica (quando o nicho tem marca própria); sem logo, fica o nome em texto.
        $brandHeader = $c['logo'] !== '' && $c['logo_width'] > 0 && $c['logo_height'] > 0
            ? '<img src="' . $e($c['logo']) . '" width="' . $c['logo_width'] . '" height="' . $c['logo_height'] . '" alt="' . $brand . '" style="display:block;border:0;width:' . $c['logo_width'] . 'px;height:' . $c['logo_height'] . 'px;margin:0 0 12px;">'
            : '<div style="font-size:13px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.06em;">' . $brand . '</div>';
        $messageLabel = $e($c['message_label']);

        return <<<HTML
<div style="background:#f4f5f7;padding:16px;font-family:Arial,Helvetica,sans-serif;color:#111827;">
  <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">
    <tr>
      <td style="padding:18px 20px;border-bottom:1px solid #e5e7eb;">
        {$brandHeader}
        <div style="font-size:20px;line-height:1.3;font-weight:800;margin-top:4px;">Nova solicitação de agendamento</div>
        <div style="margin-top:10px;font-size:13px;color:#4b5563;line-height:1.5;">
          <span style="display:inline-block;padding:2px 8px;border:1px solid #d1d5db;border-radius:999px;background:#f3f4f6;color:#111827;font-family:Consolas,'Courier New',monospace;font-size:12px;">{$e($requestId)}</span>
          &nbsp;{$e($submittedAt)} · {$site}
        </div>
      </td>
    </tr>
    <tr>
      <td style="padding:18px 20px;">
{$demoBanner}
        <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;">
{$rows}
        </table>

        <div style="margin-top:18px;font-size:12px;color:#6b7280;text-transform:uppercase;letter-spacing:.04em;">{$messageLabel}</div>
        <div style="margin-top:6px;padding:12px 14px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;line-height:1.6;font-size:15px;word-break:break-word;">{$message}</div>

        {$buttonsTable}
      </td>
    </tr>
    <tr>
      <td style="padding:12px 20px;border-top:1px solid #eef0f3;font-size:11px;color:#9ca3af;line-height:1.5;">
        Enviado pelo formulário de {$site} · ID técnico {$e($eventId)}
      </td>
    </tr>
  </table>
</div>
HTML;
    }

    /**
     * Rótulos, marca e site do e-mail. Os rótulos vêm do formulário do nicho
     * (form.fields em config/content), para o e-mail usar os mesmos nomes da página.
     *
     * @return array{brand: string, site: string, demo: bool, message_label: string, optional_label: string, logo: string, logo_width: int, logo_height: int}
     */
    private function context(array $context, string $origin, string $fallbackBrand): array
    {
        $site = (string) ($context['site'] ?? '');
        if ($site === '') {
            $site = (string) (parse_url($origin, PHP_URL_HOST) ?: $origin);
        }
        $brand = trim((string) ($context['brand'] ?? '')) ?: trim($fallbackBrand) ?: 'Clínica';
        $optionalLabel = trim(str_replace(' / ', '/', (string) ($context['optional_label'] ?? ''))) ?: 'Observações';

        return [
            'brand' => $brand,
            'site' => $site,
            'demo' => (bool) ($context['demo'] ?? false),
            'message_label' => trim((string) ($context['message_label'] ?? '')) ?: 'Mensagem',
            'optional_label' => $optionalLabel,
            'logo' => trim((string) ($context['logo'] ?? '')),
            'logo_width' => (int) ($context['logo_width'] ?? 0),
            'logo_height' => (int) ($context['logo_height'] ?? 0),
        ];
    }

    /**
     * Telefone legível: +55 (84) 99636-0721. Aceita o número com ou sem o código do país.
     */
    public function formatPhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (strlen($digits) >= 12 && str_starts_with($digits, '55')) {
            $digits = substr($digits, 2);
        }
        $digits = ltrim($digits, '0');
        if (strlen($digits) === 11) {
            return sprintf('+55 (%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7));
        }
        if (strlen($digits) === 10) {
            return sprintf('+55 (%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6));
        }

        return trim($raw) !== '' ? trim($raw) : '-';
    }

    private function normalizeWhatsappNumber(string $rawPhone): ?string
    {
        $digits = preg_replace('/\D+/', '', $rawPhone);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '55') && strlen($digits) >= 12) {
            return $digits;
        }

        if (strlen($digits) === 10 || strlen($digits) === 11) {
            return '55' . $digits;
        }

        return strlen($digits) >= 12 ? $digits : null;
    }

    private function useSmtpDriver(): bool
    {
        return strtolower(trim((string) ($this->config['mail_driver'] ?? 'mail'))) === 'smtp';
    }

    private function isSmtpConfigured(): bool
    {
        $host = trim((string) ($this->config['smtp_host'] ?? ''));
        $user = trim((string) ($this->config['smtp_user'] ?? ''));
        $pass = (string) ($this->config['smtp_pass'] ?? '');
        $port = (int) ($this->config['smtp_port'] ?? 0);
        return $host !== '' && $user !== '' && $pass !== '' && $port > 0;
    }

    private function sendViaSmtp(
        string $to,
        string $subject,
        string $textBody,
        string $htmlBody,
        string $from,
        ?string $replyTo,
        string $fromName
    ): array {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host     = (string) $this->config['smtp_host'];
            $mail->Port     = (int) $this->config['smtp_port'];
            $mail->SMTPAuth = (bool) $this->config['smtp_auth'];
            $mail->Username = (string) $this->config['smtp_user'];
            $mail->Password = (string) $this->config['smtp_pass'];
            $mail->Timeout  = (int) $this->config['smtp_timeout'];
            $mail->CharSet  = 'UTF-8';

            $enc = strtolower(trim((string) ($this->config['smtp_encryption'] ?? 'tls')));
            if ($enc === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($enc === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure  = '';
                $mail->SMTPAutoTLS = false;
            }

            $mail->setFrom($from, $fromName);
            $mail->addAddress($to);
            if ($replyTo !== null) {
                $mail->addReplyTo($replyTo);
            }

            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $textBody;
            $mail->isHTML(true);

            $mail->send();
            return ['ok' => true];
        } catch (MailException $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function canUseNativeMail(): bool
    {
        if (\PHP_OS_FAMILY === 'Windows') {
            return true;
        }

        $sendmailPath = trim((string) ini_get('sendmail_path'));
        if ($sendmailPath === '') {
            return false;
        }

        $parts  = preg_split('/\s+/', $sendmailPath);
        $binary = $parts[0] ?? '';
        return $binary !== '' && is_executable($binary);
    }
}
