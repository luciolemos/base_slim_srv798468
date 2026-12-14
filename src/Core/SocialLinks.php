<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Endereços dos canais exibidos no rodapé, lidos do .env.
 *
 * Cada rede liga quando a variável tem um endereço de verdade e desliga quando está vazia,
 * com "#" ou com o texto de exemplo do .env.example ("seu-perfil"). O WhatsApp usa o número
 * da clínica e pode sair só do rodapé com SOCIAL_WHATSAPP="false" (o botão flutuante fica).
 */
final class SocialLinks
{
    /** Rede => variável do .env, na ordem em que aparecem no rodapé. */
    public const ENV = [
        'instagram' => 'INSTAGRAM_URL',
        'whatsapp' => null,
        'facebook' => 'FACEBOOK_URL',
        'tiktok' => 'TIKTOK_URL',
        'youtube' => 'YOUTUBE_URL',
        'linkedin' => 'LINKEDIN_URL',
        'x' => 'X_URL',
    ];

    /**
     * @param array<string, mixed> $env
     * @return array<string, string> rede => endereço ('' quando desligada)
     */
    public static function fromEnv(array $env, string $whatsappUrl): array
    {
        $urls = [];
        foreach (self::ENV as $network => $variable) {
            $url = $variable === null ? $whatsappUrl : trim((string) ($env[$variable] ?? ''));
            $urls[$network] = self::isUsable($url) ? $url : '';
        }

        // Valor que não seja "false"/"0"/"no"/"off" (inclusive vazio ou digitado errado) mantém o WhatsApp.
        $showWhatsapp = filter_var($env['SOCIAL_WHATSAPP'] ?? 'true', FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($showWhatsapp === false && trim((string) $env['SOCIAL_WHATSAPP']) !== '') {
            $urls['whatsapp'] = '';
        }

        return $urls;
    }

    public static function isUsable(string $url): bool
    {
        if ($url === '' || $url === '#' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        if (str_contains($url, 'seu-perfil') || str_contains($url, 'example.com') || str_contains($url, 'exemplo.com')) {
            return false;
        }

        // Só o domínio da rede (instagram.com, sem o perfil) não leva a lugar nenhum.
        return trim((string) parse_url($url, PHP_URL_PATH), '/') !== '';
    }
}
