<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contact\ContactValidator;
use App\Contact\LeadLoggerInterface;
use App\Contact\MailerInterface;
use App\Contact\RateLimiterInterface;
use App\Contact\RecaptchaVerifierInterface;
use App\Core\SeoMetadata;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class HomeController
{
    private const ALLOWED_PALETTES     = ['blue', 'red', 'emerald', 'amber', 'violet', 'teal', 'coral', 'green'];
    private const CSRF_SESSION_KEY     = 'contact_csrf_token';
    private const FORM_FLASH_KEY       = 'form_flash';
    private const HONEYPOT_FIELD       = 'website';

    public function __construct(
        private Twig $twig,
        private array $config,
        private RecaptchaVerifierInterface $recaptchaVerifier,
        private RateLimiterInterface $rateLimiter,
        private MailerInterface $mailer,
        private LeadLoggerInterface $leadLogger,
    ) {
    }

    /**
     * Ícone do nicho para quem pede /favicon.ico direto. Nas demonstrações da Hostinger quem
     * responde é a regra do .htaccess da raiz; esta rota cobre os outros ambientes.
     */
    public function favicon(Request $request, Response $response): Response
    {
        $icon = (string) ($this->landingContent()['brand']['icons']['ico'] ?? '');
        $file = dirname(__DIR__, 2) . '/public/' . ltrim($icon, '/');
        $contents = $icon !== '' && is_file($file) ? file_get_contents($file) : false;
        if ($contents === false) {
            return $response->withStatus(404);
        }

        $response->getBody()->write($contents);

        return $response
            ->withHeader('Content-Type', 'image/x-icon')
            ->withHeader('Cache-Control', 'public, max-age=604800');
    }

    public function home(Request $request, Response $response): Response
    {
        $queryParams = $request->getQueryParams();
        $hasSeoVariantQuery = $this->hasSeoVariantQuery($queryParams);
        // APP_NOINDEX: site de demonstração (portfólio) fica fora do Google.
        $shouldNoindex = $hasSeoVariantQuery || (bool) ($this->config['noindex'] ?? false);

        $palette = $this->resolvePalette($queryParams);

        $flash = $this->pullFormFlash();
        if ($shouldNoindex) {
            $response = $response->withHeader('X-Robots-Tag', 'noindex, nofollow');
        }

        $landingContent = $this->landingContent();
        $seo = new SeoMetadata($this->config, $landingContent);
        $seoMeta = $seo->meta();

        return $this->twig->render($response, 'pages/home.twig', [
            'app_name' => $this->config['app_name'] ?? 'Clínica Médica',
            'app_mark' => $this->config['app_mark'] ?? 'M',
            'app_slug' => $this->config['app_slug'] ?? 'medico',
            'page_title' => $this->config['page_title'] ?? null,
            'landing_content' => $landingContent,
            'seo_meta' => $seoMeta,
            'structured_data_json' => $seo->structuredDataJson($seoMeta),
            'palette' => $palette,
            'show_palette_selector' => (bool) ($this->config['show_palette_selector'] ?? false),
            'recaptcha_enabled' => $this->recaptchaVerifier->isFrontendEnabled(),
            'recaptcha_site_key' => $this->recaptchaVerifier->siteKey(),
            'recaptcha_action' => $this->recaptchaVerifier->action(),
            'canonical_url' => $seoMeta['canonical_url'],
            'should_noindex' => $shouldNoindex,
            'csrf_token' => $this->issueContactCsrfToken(),
            'allowed_palettes' => self::ALLOWED_PALETTES,
            'form_status' => $flash['status'] ?? null,
            'form_data' => $flash['data'] ?? [
                'nome' => '',
                'telefone' => '',
                'email' => '',
                'empresa' => '',
                'mensagem' => '',
            ],
            'form_errors' => $flash['errors'] ?? [],
        ]);
    }

    /**
     * Política de privacidade (LGPD): descreve o tratamento que o site realmente faz
     * (formulário, logs mascarados, backup cifrado, reCAPTCHA, cookies).
     */
    public function privacy(Request $request, Response $response): Response
    {
        $landingContent = $this->landingContent();
        $seo = new SeoMetadata($this->config, $landingContent);
        $seoMeta = $seo->meta();
        $canonical = $seoMeta['canonical_url'] . 'privacidade';
        $seoMeta['title'] = 'Política de privacidade | ' . $this->brandName();
        $seoMeta['description'] = 'Como ' . $this->brandName() . ' trata os dados pessoais enviados pelo site, conforme a LGPD.';
        $seoMeta['canonical_url'] = $canonical;

        $shouldNoindex = (bool) ($this->config['noindex'] ?? false);
        if ($shouldNoindex) {
            $response = $response->withHeader('X-Robots-Tag', 'noindex, nofollow');
        }

        return $this->twig->render($response, 'pages/privacy.twig', [
            'app_name' => $this->config['app_name'] ?? 'Clínica Médica',
            'app_slug' => $this->config['app_slug'] ?? 'medico',
            'landing_content' => $landingContent,
            'seo_meta' => $seoMeta,
            'structured_data_json' => '',
            'palette' => $this->resolvePalette($request->getQueryParams()),
            'canonical_url' => $canonical,
            'should_noindex' => $shouldNoindex,
            'allowed_palettes' => self::ALLOWED_PALETTES,
            'recaptcha_enabled' => $this->recaptchaVerifier->isFrontendEnabled(),
            'lead_retention_days' => max(1, (int) ($this->config['lead_log_retention_days'] ?? 30)),
        ]);
    }

    public function contact(Request $request, Response $response): Response
    {
        $parsed = $request->getParsedBody();
        $post   = is_array($parsed) ? $parsed : [];

        if (!$this->hasValidCsrfToken((string) ($post['csrf_token'] ?? ''))) {
            $this->setFormFlash([
                'type'    => 'error',
                'message' => 'Sua sessão expirou ou o formulário ficou inválido. Atualize a página e tente novamente.',
            ]);
            return $this->redirectToForm($response);
        }

        if ($this->isBotSubmission($post)) {
            $this->setFormFlash([
                'type'    => 'warning',
                'message' => 'Não foi possível processar o envio. Revise os campos e tente novamente.',
            ]);
            return $this->redirectToForm($response);
        }

        $data = [
            'nome'     => trim((string) ($post['nome'] ?? '')),
            'telefone' => trim((string) ($post['telefone'] ?? '')),
            'email'    => trim((string) ($post['email'] ?? '')),
            'empresa'  => trim((string) ($post['empresa'] ?? '')),
            'mensagem' => trim((string) ($post['mensagem'] ?? '')),
        ];

        $clientIp  = $this->resolveClientIp();
        $userAgent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

        if ($this->rateLimiter->hasHit($clientIp)) {
            $this->setFormFlash([
                'type'    => 'warning',
                'message' => 'Recebemos muitas tentativas seguidas desta origem. Aguarde alguns minutos e tente novamente.',
            ], $data);
            return $this->redirectToForm($response);
        }

        $errors = $this->validateContact($data);
        if ($errors !== []) {
            $this->setFormFlash(
                ['type' => 'error', 'message' => 'Revise os campos e tente novamente.'],
                $data,
                $errors
            );
            return $this->redirectToForm($response);
        }

        $eventId   = $this->newTrackingEventId();
        $requestId = $this->newRequestId();

        $recaptchaResult = $this->recaptchaVerifier->verify((string) ($post['recaptcha_token'] ?? ''), $clientIp);
        if (!$recaptchaResult['ok']) {
            $reason = 'reCAPTCHA falhou: ' . (string) ($recaptchaResult['error'] ?? 'erro desconhecido');
            $this->leadLogger->persistEvent($eventId, $requestId, 'failure', $reason, $data, $clientIp, $userAgent);
            $this->setFormFlash([
                'type'           => 'warning',
                'message'        => 'Não foi possível validar o reCAPTCHA. Atualize a página e tente novamente.',
                'event_id'       => $eventId,
                'request_id'     => $requestId,
                'tracking_event' => 'lead_form_submit_failure',
            ], $data);
            return $this->redirectToForm($response);
        }

        $to = $this->config['contact_to'] ?? null;
        if (!$to) {
            $reason = 'CONTACT_TO ausente no .env';
            $this->leadLogger->persistFallbackLead($data, $reason, $eventId, $requestId, $clientIp);
            $this->leadLogger->persistEvent($eventId, $requestId, 'failure', $reason, $data, $clientIp, $userAgent);
            $this->setFormFlash([
                'type'           => 'warning',
                'message'        => 'Recebemos sua solicitação de agendamento, mas o e-mail de destino não está configurado no servidor. Entre em contato também pelo WhatsApp.',
                'event_id'       => $eventId,
                'request_id'     => $requestId,
                'tracking_event' => 'lead_form_submit_failure',
            ]);
            return $this->redirectToForm($response);
        }

        $submittedAt = date('d/m/Y H:i:s');
        $origin      = $this->resolveOrigin();
        $emailContext = $this->emailContext($origin);
        $subject     = ($emailContext['demo'] ? '[Demonstração] ' : '')
            . $this->brandName() . ' | Nova solicitação de agendamento - Protocolo ' . $requestId;
        $textBody    = $this->mailer->buildTextBody($eventId, $requestId, $submittedAt, $data, $origin, $emailContext);
        $htmlBody    = $this->mailer->buildHtmlBody($eventId, $requestId, $submittedAt, $data, $origin, $this->brandName(), $emailContext);
        $from        = $this->mailer->resolveFromAddress();
        $replyTo     = ($data['email'] !== '' && filter_var($data['email'], FILTER_VALIDATE_EMAIL))
            ? $data['email']
            : null;

        $sendResult = $this->mailer->send($to, $subject, $textBody, $htmlBody, $from, $replyTo, $data, $eventId, $requestId);
        if (!$sendResult['ok']) {
            $this->leadLogger->persistFallbackLead($data, $sendResult['reason'], $eventId, $requestId, $clientIp);
            $this->leadLogger->persistEvent($eventId, $requestId, 'failure', $sendResult['reason'], $data, $clientIp, $userAgent);
            $this->setFormFlash([
                'type'           => 'warning',
                'message'        => $sendResult['user_message'],
                'event_id'       => $eventId,
                'request_id'     => $requestId,
                'tracking_event' => 'lead_form_submit_failure',
            ]);
            return $this->redirectToForm($response);
        }

        $this->leadLogger->persistEvent($eventId, $requestId, 'success', 'Email enviado com sucesso', $data, $clientIp, $userAgent);
        $this->setFormFlash([
            'type'           => 'success',
            'message'        => 'Recebemos sua solicitação de agendamento. Protocolo: ' . $requestId . '. Em breve retornaremos no WhatsApp/e-mail.',
            'event_id'       => $eventId,
            'request_id'     => $requestId,
            'tracking_event' => 'lead_form_submit_success',
        ]);

        return $this->redirectToForm($response);
    }


    private function issueContactCsrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }

        $token = $_SESSION[self::CSRF_SESSION_KEY] ?? null;
        if (is_string($token) && $token !== '') {
            return $token;
        }

        try {
            $token = bin2hex(random_bytes(32));
        } catch (\Throwable $e) {
            return '';
        }

        $_SESSION[self::CSRF_SESSION_KEY] = $token;
        return $token;
    }

    private function hasValidCsrfToken(string $token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        $expected = $_SESSION[self::CSRF_SESSION_KEY] ?? null;
        return is_string($expected) && $expected !== '' && $token !== '' && hash_equals($expected, $token);
    }

    private function isBotSubmission(array $post): bool
    {
        $honeypot = trim((string) ($post[self::HONEYPOT_FIELD] ?? ''));
        return $honeypot !== '';
    }

    private function validateContact(array $data): array
    {
        return (new ContactValidator())->validate($data);
    }


    private function resolveClientIp(): string
    {
        $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        $trustedProxies = $this->trustedProxies();

        if ($remoteAddr !== '' && in_array($remoteAddr, $trustedProxies, true)) {
            $candidates = [
                trim((string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '')),
                trim((string) ($_SERVER['HTTP_X_REAL_IP'] ?? '')),
            ];

            $forwardedFor = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
            if ($forwardedFor !== '') {
                $parts = explode(',', $forwardedFor);
                $first = trim($parts[0]);
                if ($first !== '') {
                    $candidates[] = $first;
                }
            }

            foreach ($candidates as $candidate) {
                if ($this->isValidIp($candidate)) {
                    return $candidate;
                }
            }
        }

        return $this->isValidIp($remoteAddr) ? $remoteAddr : 'unknown';
    }

    /**
     * @return array<int, string>
     */
    private function trustedProxies(): array
    {
        $raw = $this->config['trusted_proxies'] ?? [];
        if (!is_array($raw)) {
            return [];
        }

        $valid = [];
        foreach ($raw as $ip) {
            if (is_string($ip) && $this->isValidIp($ip)) {
                $valid[] = $ip;
            }
        }

        return array_values(array_unique($valid));
    }

    private function isValidIp(string $value): bool
    {
        return $value !== '' && filter_var($value, FILTER_VALIDATE_IP) !== false;
    }

    private function setFormFlash(array $status, ?array $data = null, ?array $errors = null): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION[self::FORM_FLASH_KEY] = [
            'status' => $status,
            'data' => $data ?? [
                'nome' => '',
                'telefone' => '',
                'email' => '',
                'empresa' => '',
                'mensagem' => '',
            ],
            'errors' => $errors ?? [],
        ];
    }

    private function pullFormFlash(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }

        $flash = $_SESSION[self::FORM_FLASH_KEY] ?? null;
        if ($flash !== null) {
            unset($_SESSION[self::FORM_FLASH_KEY]);
        }
        return is_array($flash) ? $flash : null;
    }

    private function redirectToForm(Response $response): Response
    {
        $base = $this->config['base_url'] ?? '';
        return $response
            ->withHeader('Location', rtrim($base, '/') . '/#form-orcamento')
            ->withStatus(302);
    }

    /**
     * Paleta ativa: ?palette= (demonstração) > APP_PALETTE > blue.
     */
    private function resolvePalette(array $queryParams): string
    {
        $paletteFromQuery = strtolower((string) ($queryParams['palette'] ?? ''));
        $paletteFromConfig = strtolower((string) ($this->config['palette'] ?? 'blue'));

        foreach ([$paletteFromQuery, $paletteFromConfig] as $candidate) {
            if (in_array($candidate, self::ALLOWED_PALETTES, true)) {
                return $candidate;
            }
        }

        return 'blue';
    }

    private function hasSeoVariantQuery(array $queryParams): bool
    {
        return array_key_exists('palette', $queryParams);
    }

    private function landingContent(): array
    {
        $content = $this->config['landing_content'] ?? [];
        return is_array($content) ? $content : [];
    }

    private function resolveOrigin(): string
    {
        $publicOrigin = trim((string) ($this->config['public_origin'] ?? ''));
        if ($publicOrigin !== '') {
            return rtrim($publicOrigin, '/');
        }

        $forwardedProto = strtolower(trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
        $scheme = $forwardedProto === 'https' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $configuredHost = trim((string) ($this->config['public_host'] ?? ''));
        $host = $configuredHost !== '' ? $configuredHost : (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $base = rtrim((string) ($this->config['base_url'] ?? ''), '/');
        return $scheme . '://' . $host . ($base !== '' ? $base : '');
    }

    private function newTrackingEventId(): string
    {
        $prefix = $this->eventPrefix();
        try {
            return $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(6));
        } catch (\Throwable $e) {
            return $prefix . '_' . date('YmdHis') . '_' . substr(sha1((string) microtime(true)), 0, 12);
        }
    }

    private function newRequestId(): string
    {
        $prefix = $this->requestPrefix();
        try {
            return $prefix . '-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        } catch (\Throwable $e) {
            return $prefix . '-' . date('Ymd') . '-' . strtoupper(substr(sha1((string) microtime(true)), 0, 4));
        }
    }

    /**
     * Contexto do e-mail de agendamento: mesmos rótulos do formulário do nicho e
     * marcação de demonstração (APP_NOINDEX), para o e-mail dizer de onde veio o contato.
     *
     * @return array{brand: string, site: string, demo: bool, message_label: string, optional_label: string}
     */
    private function emailContext(string $origin): array
    {
        $fields = $this->landingContent()['form']['fields'] ?? [];

        return [
            'brand' => $this->brandName(),
            'site' => (string) (parse_url($origin, PHP_URL_HOST) ?: $origin),
            'demo' => (bool) ($this->config['noindex'] ?? false),
            'message_label' => (string) ($fields['message_label'] ?? 'Motivo da consulta'),
            'optional_label' => (string) ($fields['optional_label'] ?? 'Convênio / observações'),
            ...$this->emailLogo($origin),
        ];
    }

    /**
     * Logo da clínica no topo do e-mail: o mesmo PNG dos dados estruturados (brand.schema_logo),
     * pelo endereço público do site, com 40 px de altura. Nicho sem marca própria: sem logo.
     *
     * @return array{logo?: string, logo_width?: int, logo_height?: int}
     */
    private function emailLogo(string $origin): array
    {
        $path = ltrim(trim((string) ($this->landingContent()['brand']['schema_logo'] ?? '')), '/');
        $file = dirname(__DIR__, 2) . '/public/' . $path;
        if ($path === '' || !is_file($file)) {
            return [];
        }

        $size = @getimagesize($file);
        if ($size === false || $size[1] <= 0) {
            return [];
        }

        $height = 40;

        return [
            // Versão pelo conteúdo: logo trocada com o mesmo nome não fica presa no cache do e-mail.
            'logo' => rtrim($origin, '/') . '/' . $path . '?v=' . substr((string) md5_file($file), 0, 8),
            'logo_width' => (int) round($size[0] * $height / $size[1]),
            'logo_height' => $height,
        ];
    }

    private function brandName(): string
    {
        $name = trim((string) ($this->config['app_name'] ?? ''));
        return $name !== '' ? $name : 'Clínica Médica';
    }

    private function eventPrefix(): string
    {
        $slug = strtolower(trim((string) ($this->config['app_slug'] ?? '')));
        if ($slug === '') {
            $slug = trim((string) ($this->config['base_url'] ?? ''), '/');
        }

        $slug = preg_replace('/[^a-z0-9]+/', '_', strtolower($slug)) ?? '';
        $slug = trim($slug, '_');
        return $slug !== '' ? $slug : 'landing';
    }

    private function requestPrefix(): string
    {
        $configured = strtoupper(trim((string) ($this->config['request_prefix'] ?? '')));
        $configured = preg_replace('/[^A-Z0-9]/', '', $configured) ?? '';
        if ($configured !== '') {
            return substr($configured, 0, 12);
        }

        $slug = strtoupper(str_replace('_', '', $this->eventPrefix()));
        return substr($slug !== '' ? $slug : 'LANDING', 0, 6);
    }
}
