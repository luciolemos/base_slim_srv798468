<?php

declare(strict_types=1);

namespace Tests;

use App\Contact\ContactMailer;
use PHPUnit\Framework\TestCase;

final class ContactMailerBodyTest extends TestCase
{
    private ContactMailer $mailer;

    /** @var array<string, string> */
    private array $data = [
        'nome' => 'Maria Souza',
        'telefone' => '+55 84 99636-0721',
        'email' => 'maria@exemplo.com.br',
        'empresa' => 'Prefiro à tarde',
        'mensagem' => "Quero iniciar terapia.\nPode ser online?",
    ];

    protected function setUp(): void
    {
        $this->mailer = new ContactMailer(['app_name' => 'Clínica de Psicologia']);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function html(array $context = []): string
    {
        return $this->mailer->buildHtmlBody('psicologia_1', 'PSI-20261128-ABCD', '28/11/2026 18:19:18', $this->data, 'https://psicologia.natalcode.com.br', 'EMOTION', $context);
    }

    public function testSenderNameShowsWhoFilledTheForm(): void
    {
        self::assertSame('CEDE via Clínica de Psicologia', $this->mailer->senderName(['nome' => '  CEDE ']));
        self::assertSame('Maria Bcc: x@y.com via Clínica de Psicologia', $this->mailer->senderName(['nome' => "Maria\r\nBcc: x@y.com"]));
        self::assertSame(str_repeat('Á', 60) . '… via Clínica de Psicologia', $this->mailer->senderName(['nome' => str_repeat('Á', 80)]));
        self::assertSame('Clínica de Psicologia', $this->mailer->senderName(['nome' => '']));
    }

    public function testPhoneIsFormattedWithOrWithoutCountryCode(): void
    {
        self::assertSame('+55 (84) 99636-0721', $this->mailer->formatPhone('+55 84 99636-0721'));
        self::assertSame('+55 (84) 99636-0721', $this->mailer->formatPhone('(84) 99636-0721'));
        self::assertSame('+55 (84) 99636-0721', $this->mailer->formatPhone('084996360721'));
        self::assertSame('+55 (84) 3201-1234', $this->mailer->formatPhone('84 3201-1234'));
        self::assertSame('123', $this->mailer->formatPhone('123'));
    }

    public function testHtmlUsesNicheLabelsBrandAndFormattedPhone(): void
    {
        $html = $this->html(['message_label' => 'Motivo do contato', 'optional_label' => 'Horário / observações práticas']);

        self::assertStringContainsString('EMOTION', $html);
        self::assertStringContainsString('Nova solicitação de agendamento', $html);
        self::assertStringContainsString('Motivo do contato', $html);
        self::assertStringContainsString('Horário/observações práticas', $html);
        self::assertStringNotContainsString('Convênio', $html);
        self::assertStringContainsString('+55 (84) 99636-0721', $html);
        self::assertStringContainsString('Quero iniciar terapia.<br />', $html);
        self::assertStringContainsString('https://wa.me/5584996360721?text=', $html);
        self::assertStringContainsString('mailto:maria@exemplo.com.br?subject=', $html);
        self::assertStringContainsString('psicologia.natalcode.com.br', $html);
        self::assertStringNotContainsString('Demonstração NatalCode', $html);
    }

    public function testDemoContextAddsBannerAndProspectWhatsappMessage(): void
    {
        $html = $this->html(['demo' => true]);

        self::assertStringContainsString('Demonstração NatalCode', $html);
        self::assertStringContainsString(rawurlencode('Aqui é da NatalCode'), $html);
    }

    public function testLogoReplacesBrandTextWhenTheNicheHasOne(): void
    {
        $html = $this->html(['brand' => 'EMOTION', 'logo' => 'https://psicologia.natalcode.com.br/assets/img/psicologia/logo-600.png', 'logo_width' => 124, 'logo_height' => 40]);
        self::assertStringContainsString('<img src="https://psicologia.natalcode.com.br/assets/img/psicologia/logo-600.png" width="124" height="40" alt="EMOTION"', $html);
        self::assertStringNotContainsString('letter-spacing:.06em;">EMOTION</div>', $html);

        $plain = $this->html(['brand' => 'EMOTION']);
        self::assertStringNotContainsString('<img', $plain);
        self::assertStringContainsString('letter-spacing:.06em;">EMOTION</div>', $plain);
    }

    public function testDefaultsWithoutContextKeepGenericLabels(): void
    {
        $html = $this->mailer->buildHtmlBody('id', 'MED-1', 'agora', $this->data, 'https://medicina.natalcode.com.br', 'MEDICARE');

        self::assertStringContainsString('MEDICARE', $html);
        self::assertStringContainsString('Mensagem', $html);
        self::assertStringContainsString('Observações', $html);
    }

    public function testTextBodyMirrorsHtml(): void
    {
        $text = $this->mailer->buildTextBody('psicologia_1', 'PSI-20261128-ABCD', '28/11/2026 18:19:18', $this->data, 'https://psicologia.natalcode.com.br', [
            'brand' => 'EMOTION',
            'demo' => true,
            'message_label' => 'Motivo do contato',
            'optional_label' => 'Horário / observações práticas',
        ]);

        self::assertStringContainsString('EMOTION — NOVA SOLICITAÇÃO DE AGENDAMENTO', $text);
        self::assertStringContainsString('DEMONSTRAÇÃO NATALCODE', $text);
        self::assertStringContainsString('- Telefone/WhatsApp: +55 (84) 99636-0721', $text);
        self::assertStringContainsString('- Horário/observações práticas: Prefiro à tarde', $text);
        self::assertStringContainsString('MOTIVO DO CONTATO', $text);
        self::assertStringContainsString('ID técnico: psicologia_1', $text);
    }

    public function testHtmlEscapesUserInput(): void
    {
        $this->data['nome'] = '<script>alert(1)</script>';
        $html = $this->html();

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }
}
