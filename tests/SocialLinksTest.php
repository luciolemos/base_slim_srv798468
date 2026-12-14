<?php

declare(strict_types=1);

namespace Tests;

use App\Core\SocialLinks;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Support\TestAppFactory;

final class SocialLinksTest extends TestCase
{
    private const WA = 'https://wa.me/5584999990000';

    public function testEachNetworkTurnsOnWithARealAddressAndOffWhenEmptyOrPlaceholder(): void
    {
        $urls = SocialLinks::fromEnv([
            'INSTAGRAM_URL' => 'https://www.instagram.com/clinica/',
            'FACEBOOK_URL' => 'https://facebook.com/seu-perfil',
            'TIKTOK_URL' => 'https://www.tiktok.com/@clinica',
            'YOUTUBE_URL' => '',
            'LINKEDIN_URL' => '#',
            'X_URL' => 'https://x.com/',
        ], self::WA);

        self::assertSame([
            'instagram' => 'https://www.instagram.com/clinica/',
            'whatsapp' => self::WA,
            'facebook' => '',
            'tiktok' => 'https://www.tiktok.com/@clinica',
            'youtube' => '',
            'linkedin' => '',
            'x' => '',
        ], $urls);
    }

    public function testWhatsappLeavesTheFooterOnlyWithAnExplicitFalse(): void
    {
        self::assertSame('', SocialLinks::fromEnv(['SOCIAL_WHATSAPP' => 'false'], self::WA)['whatsapp']);
        self::assertSame(self::WA, SocialLinks::fromEnv(['SOCIAL_WHATSAPP' => 'true'], self::WA)['whatsapp']);
        self::assertSame(self::WA, SocialLinks::fromEnv(['SOCIAL_WHATSAPP' => ''], self::WA)['whatsapp']);
        self::assertSame(self::WA, SocialLinks::fromEnv(['SOCIAL_WHATSAPP' => 'talvez'], self::WA)['whatsapp']);
        self::assertSame(self::WA, SocialLinks::fromEnv([], self::WA)['whatsapp']);
    }

    public function testRejectsNonWebAddresses(): void
    {
        self::assertFalse(SocialLinks::isUsable('javascript:alert(1)'));
        self::assertFalse(SocialLinks::isUsable('ftp://instagram.com/clinica'));
        self::assertTrue(SocialLinks::isUsable('https://www.youtube.com/@clinica'));
    }

    public function testFooterShowsOnlyTheEnabledNetworksInOrder(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SERVER['HTTP_HOST'] = 'localhost';

        $app = TestAppFactory::create([
            'app_whatsapp_number' => '5584999990000',
            'storage_path' => sys_get_temp_dir() . '/social-tests-' . bin2hex(random_bytes(4)),
            'social_env' => [
                'INSTAGRAM_URL' => 'https://www.instagram.com/clinica/',
                'YOUTUBE_URL' => 'https://www.youtube.com/@clinica',
                'FACEBOOK_URL' => '',
            ],
        ]);
        $html = (string) $app->handle((new ServerRequestFactory())->createServerRequest('GET', '/medico/'))->getBody();

        self::assertSame(3, substr_count($html, 'class="footer-social-link"'));
        $instagram = strpos($html, 'instagram.com/clinica');
        $whatsapp = strpos($html, 'Tire suas dúvidas');
        $youtube = strpos($html, 'youtube.com/@clinica');
        self::assertNotFalse($instagram);
        self::assertTrue($instagram < $whatsapp && $whatsapp < $youtube, 'ordem: Instagram, WhatsApp, YouTube');
        self::assertStringContainsString('bi-youtube', $html);
        self::assertStringNotContainsString('Avisos e novidades', $html, 'Facebook vazio fica de fora');
    }
}
