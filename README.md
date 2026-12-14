# Landing Médica

Protótipo de landing page para serviços de saúde, pronto para derivar projetos como `/medico`, `/pediatria`, `/veterinaria`, `/odontologia` e outros subdiretórios.

## Requisitos

- PHP 8.3 ou 8.4
- Composer
- Node.js para testes E2E (Playwright), Lighthouse e para regenerar o Bootstrap reduzido (PurgeCSS via `npx`)

## Configuração

Copie `.env.example` para `.env` e ajuste:

- `APP_NAME`: nome público da clínica.
- `APP_PAGE_TITLE`: título da página.
- `APP_SLUG`: identificador curto da landing, por exemplo `medico`, `pediatria` ou `odontologia`.
- `APP_REQUEST_PREFIX`: prefixo dos protocolos, por exemplo `MED`, `PED`, `ODO`.
- `APP_CONTENT_FILE`: arquivo de conteúdo em `config/content/` sem a extensão `.php`; use `landing` para uma landing por repositório.
- `APP_CANONICAL_URL`: URL pública canônica da landing, com domínio e subcaminho; quando vazio, o app deriva do host da requisição.
- `APP_BASE`: subcaminho de publicação, por exemplo `/medico`, `/pediatria` ou `/odontologia`.
- `APP_PALETTE`: paleta padrão da landing (`blue`, `red`, `emerald`, `amber`, `violet`, `teal`, `coral` ou `green`). As três últimas acompanham as marcas (01/12/2026): `teal` (verde-azulado) para a MEDICARE, `coral` para a ALLEGRA e `green` (verde folha) para a HEALTH; a SMILE usa `blue` e a EMOTION, `red`. Foram geradas girando o tom da `emerald` (teal e green) e da `amber` (coral), com as cores de estado (checks verdes) mantidas; na coral, o tom claro do degradê foi puxado para o rosa, porque o brilho animado do topo o deixava amarelado. Cada paleta (`public/assets/css/palettes/*.css`) define, para o tema escuro, o fundo (`--bg0/1/2`), os destaques (`--gradA/B/C`), as bordas e o tom das superfícies (`--surface-rgb`, `--surface-low-rgb`, `--surface-deep-rgb`), do qual saem navbar, cards, vidro, pílulas e rodapé. Os blocos `html[data-niche=…]` do `landing.css` cuidam só de fontes e detalhes do nicho, nunca dessas cores.
- `APP_SHOW_PALETTE_SELECTOR`: use `true` em catálogo/demo para mostrar o seletor de cores; mantenha `false` na landing final.
- Redes sociais do rodapé: `INSTAGRAM_URL`, `FACEBOOK_URL`, `TIKTOK_URL`, `YOUTUBE_URL`, `LINKEDIN_URL`, `X_URL` e `SOCIAL_WHATSAPP`. Ver "Redes sociais no rodapé", abaixo.
- `APP_WHATSAPP_NUMBER` e `APP_WHATSAPP_MESSAGE`: número e mensagem inicial usados para gerar o link oficial de WhatsApp.
- `WHATSAPP_URL`: fallback legado de WhatsApp quando `APP_WHATSAPP_NUMBER` estiver vazio.
- `CONTACT_TO` e `CONTACT_FROM`: emails usados pelo formulário.
  No topo do aviso vai a logo da clínica (`brand.schema_logo`, o `logo-600.png` do nicho, com 40 px de altura, carregada pelo endereço público do site); nicho sem marca própria mostra só o nome. O aviso chega com o nome de quem preencheu o formulário ("Maria Silva via Clínica de Nutrição") e o endereço de `CONTACT_FROM`; responder vai para o paciente. `CONTACT_FROM` (e a conta do SMTP) deve ser **diferente** de `CONTACT_TO`: se for o mesmo Gmail, o Gmail mostra "eu" como remetente, seja qual for o nome. Recomendado: enviar pelo e-mail do domínio na Hostinger (`SMTP_HOST="smtp.hostinger.com"`, `SMTP_PORT="465"`, `SMTP_ENCRYPTION="ssl"`, `SMTP_USER` e `CONTACT_FROM` = `contato@natalcode.com.br`) e receber no Gmail em `CONTACT_TO`.
- Configurações `SMTP_*`, se `MAIL_DRIVER="smtp"`.
- `LEAD_LOG_RETENTION_DAYS`: retenção dos logs de leads e fallback em `storage/`.
- `LEAD_LOG_HASH_SALT`: sal usado para pseudonimizar IP, user-agent e hashes operacionais; defina um valor privado no `.env` real.
- `RECAPTCHA_ENABLED`: mantenha `false` em homologação ou domínios ainda não cadastrados no Google; use `true` apenas no `.env` real de produção.
- `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY`, `RECAPTCHA_MIN_SCORE`, `RECAPTCHA_ALLOWED_HOSTNAME` e `RECAPTCHA_ACTION`: configuram o reCAPTCHA v3 do formulário; mantenha os segredos somente no `.env` não versionado da produção.

O arquivo `.env` não é versionado. Não coloque chaves secretas de SMTP/reCAPTCHA em `.env.example`, README ou arquivos de backup versionados.

## Redes sociais no rodapé

O bloco "Acompanhe a clínica" do rodapé mostra um botão para cada rede configurada no `.env`. A lógica fica em `src/Core/SocialLinks.php`.

| Rede | Variável | Texto do botão |
|---|---|---|
| Instagram | `INSTAGRAM_URL` | Dicas e novidades |
| WhatsApp | `SOCIAL_WHATSAPP` (número em `APP_WHATSAPP_NUMBER`) | Tire suas dúvidas |
| Facebook | `FACEBOOK_URL` | Avisos e novidades |
| TikTok | `TIKTOK_URL` | Vídeos curtos |
| YouTube | `YOUTUBE_URL` | Vídeos e orientações |
| LinkedIn | `LINKEDIN_URL` | Perfil profissional |
| X | `X_URL` | Notícias e avisos |

**Ligar e desligar**
- A rede aparece quando a variável tem o endereço completo do perfil, com `https://` e caminho (ex.: `https://www.instagram.com/clinica/`).
- Fica escondida quando a variável está vazia, tem só o domínio da rede, tem `#` ou um endereço de exemplo (`seu-perfil`, `example.com`, `exemplo.com`). Assim, um `.env` copiado do `.env.example` sem editar não mostra botões quebrados.
- O WhatsApp aparece por padrão, sempre que houver número. `SOCIAL_WHATSAPP="false"` tira o botão só do rodapé; o botão flutuante do canto da tela continua. Qualquer outro valor (ou a linha ausente) mantém o botão.
- A mudança vale no próximo carregamento da página; não há cache de configuração.

**Outros efeitos**
- Os endereços preenchidos também entram no `sameAs` dos dados estruturados (JSON-LD), que o Google usa para ligar o site aos perfis.
- A ordem é sempre a da tabela.

**Aparência**
- Até 3 redes ficam numa linha, ao lado dos dados da clínica.
- Com mais, os botões quebram em linhas de 3 no computador e ficam um embaixo do outro no celular.
- Os ícones vêm do subconjunto do Bootstrap Icons. Ao incluir uma rede nova no código, rode `php scripts/build-icons-css.php` e depois `--check` (ver "Assets de CSS reduzidos").

## Execução Local

```bash
composer install
bash scripts/dev-local.sh
```

Abra `http://127.0.0.1:8000/`.

## Estrutura do código

- `public/index.php`: ponto de entrada. Carrega o `.env`, abre a sessão e o autoload, e roda o app.
- `config/app.php`: monta o app (conteúdo, Twig e globais, reCAPTCHA, rate limit, e-mail, log de leads, controller, middlewares e rotas). É aqui que se liga um serviço novo.
- `routes/web.php`: rotas (`/`, `/privacidade`, envio do formulário).
- `src/`: controller, serviços do formulário (`Contact/`), SEO e conteúdo (`Core/`) e middleware de cabeçalhos de segurança.
- `views/`: templates Twig. `config/content/`: textos de cada nicho.

## Assets de CSS reduzidos

A página não carrega o Bootstrap nem o Bootstrap Icons completos, e sim versões reduzidas geradas a partir do que os templates usam. Isso mantém o LCP dentro do perfil `strict` do Lighthouse.

| Arquivo carregado | Gerado por | Quando rodar |
|---|---|---|
| `public/assets/vendor/bootstrap-icons/bootstrap-icons.subset.css` | `php scripts/build-icons-css.php` | ao usar um ícone `bi-*` novo em template, JS ou conteúdo |
| `public/assets/vendor/bootstrap/bootstrap.purged.min.css` | `bash scripts/build-bootstrap-css.sh` | ao usar uma classe do Bootstrap que ainda não aparecia no projeto |

Os dois arquivos gerados são versionados. O `quality-gate` roda `build-icons-css.php --check` e falha se o subconjunto de ícones estiver desatualizado. Classes que o JavaScript adiciona em tempo de execução precisam estar na *safelist* de `build-bootstrap-css.sh`.

`scripts/create-landing.sh` regenera o subconjunto de ícones na cópia nova.

## Imagens: uma pasta por modelo

Cada modelo (nicho) tem todas as suas imagens em `public/assets/img/<slug>/`, com os mesmos nomes em todos:

```
public/assets/img/
├── medico/            marca do Medicare (logo, foto, avatar, ícones) + imagens do nicho
│   ├── mark.svg       símbolo
│   ├── hero-640.webp  hero-960.webp  hero-1896.webp  hero-mobile-640.webp   imagem de topo
│   ├── og.jpg         compartilhamento (1200 × 630)
│   ├── logo.webp  logo@2x.webp  logo-dark.webp  logo-dark@2x.webp  logo-600.png
│   ├── foto-360…1260.{webp,avif}   foto recortada do topo
│   ├── avatar-56/112/168.webp      responsável técnico
│   └── icons/         favicon.ico, apple-touch-icon.png, icon-192/512.png, icon-maskable-512.png, site.webmanifest
├── psicologia/  pediatria/  nutricao/  odontologia/  estetica/  veterinaria/
│                      mark.svg, hero-*.webp, og.jpg (e a marca própria, quando houver)
└── shared/avatars/    imagens usadas por mais de um modelo
```

Marca nova de um nicho (logo, foto, ícones): coloque os arquivos na pasta dele e ligue no bloco `brand` de `config/content/<slug>.php`.

## Logo e foto da marca (Medicare)

Os originais ficam em `resources/brand/` (fora de `public/`, não são publicados). As versões servidas ficam em `public/assets/img/medico/` e são ligadas no bloco `brand` de `config/content/landing.php`. Para regenerá-las após trocar um original (ImageMagick com suporte a AVIF):

```bash
# Foto do topo: 6 larguras em AVIF e WebP
convert resources/brand/hero.png -trim +repage /tmp/hero.png
for w in 360 540 720 900 1080 1260; do
  convert /tmp/hero.png -filter Lanczos -resize ${w}x -strip -quality 80 -define webp:alpha-quality=85 public/assets/img/medico/foto-$w.webp
  convert /tmp/hero.png -filter Lanczos -resize ${w}x -strip -quality 55 public/assets/img/medico/foto-$w.avif
done
```

**Identidade (01/12/2026)**: cruz com o traço de batimento, "MEDICARE" e "CLÍNICA MÉDICA" espaçado. Cores: verde-petróleo `#0F5E63`, menta claro `#E3F1EF`, grafite `#0B2E30`; "CLÍNICA MÉDICA" em `#4F6A6C`. Originais: a folha (`resources/brand/medicare-identidade.png`), os vetores (`resources/brand/svg/`), o logo em 2048 px (`logo.png`) e a foto (`hero.png`).

- **Vetores**: o logo horizontal da folha, vetorizado por camada (símbolo, nome, subtítulo) com OpenCV + `potrace`. `medicare-horizontal.svg` (claro), `medicare-horizontal-dark.svg` (escuro: cruz branca com o batimento em verde-petróleo, nome branco, subtítulo menta), `medicare-simbolo.svg`, `medicare-icone.svg` (quadrado verde-petróleo arredondado, cruz branca) e as versões sem cantos para Android e iOS.
- **Logo**: renderizado dos SVGs no Chromium, 44 e 88 px de altura e 203 px de largura (`brand.logo.width`); `logo-600.png` com 600 × 130 é o logo dos dados estruturados (JSON-LD).
- **Ícones** (em `public/assets/img/medico/icons/`): `favicon.ico` (16, 32 e 48 px), `icon-192`/`icon-512` (arredondados), `icon-maskable-512` e `apple-touch-icon` (quadrados, sem transparência); `mark.svg` é o ícone arredondado; o `site.webmanifest` usa o verde-petróleo.
- **OG**: 1200 × 630, fundo menta, logo, "Atendimento médico com hora marcada" em URW Gothic e a foto recortada.
- **Foto**: o logo antigo do bolso do jaleco foi apagado com `cv2.inpaint` (pixels com cor e o texto escuro, sem tocar no estetoscópio) e o novo aplicado em modo multiplicar. Nichos não herdam o bloco `brand`, e o `create-landing.sh` remove o bloco, `public/assets/img/medico/` e `resources/brand/` ao gerar outra clínica.

## Marca da psicologia (EMOTION)

Mesmo kit do Medicare, em `public/assets/img/psicologia/`, ligado no bloco `brand` de `config/content/psicologia.php`. Originais em `resources/brand/psicologia/`: a folha de identidade (`emotion-identidade.png`), os vetores (`svg/`), o logo em 2048 px (`logo.png`) e a foto do topo (`hero.png`).

- **Identidade (01/12/2026)**: coração com uma onda, "EMOTION" e "PSICOLOGIA" espaçado. Cores: rosa-malva `#B4566E` (chamado de "violeta" na folha), lavanda clara `#EFE8F7`, ameixa escuro `#2A1F3D`; "PSICOLOGIA" em `#645A75`.
- **Vetores**: o logo horizontal da folha, vetorizado por camada com OpenCV + `potrace`. `emotion-horizontal.svg` (claro), `emotion-horizontal-dark.svg` (escuro: coração branco com a onda em rosa-malva, nome branco, subtítulo lavanda), `emotion-simbolo.svg`, `emotion-icone.svg` (quadrado rosa-malva arredondado com o coração branco) e as versões sem cantos para Android e iOS.
- **Logo**: renderizado dos SVGs no Chromium, 44 e 88 px de altura e 202 px de largura (`brand.logo.width`); `logo-600.png` com 600 × 131.
- **Ícones**: `favicon.ico` (16, 32 e 48 px), `icon-192`/`icon-512` (arredondados), `icon-maskable-512` e `apple-touch-icon` (quadrados, sem transparência); `mark.svg` é o ícone arredondado; o manifesto usa o rosa-malva e aponta para os ícones com versão.
- **OG**: 1200 × 630, fundo lavanda, logo, "Atendimento psicológico com escuta qualificada" em URW Gothic e a foto recortada.
- **Foto**: o logo antigo do peito do jaleco foi apagado com `cv2.inpaint` e o novo aplicado em modo multiplicar. `hero.png` é a foto já recortada (1063 × 1278); larguras 360, 540, 720 e 900 mais a nativa de 1063 (sem ampliar), em WebP e AVIF.
- **Avatar**: recorte 540 × 540 do rosto na foto (`+315+40` no recorte), sobre `#f5efe6`, em 56/112/168 px (o rosto não mudou).

## Marca da pediatria (ALLEGRA)

Mesmo kit, em `public/assets/img/pediatria/`, ligado no bloco `brand` de `config/content/pediatria.php`. Originais em `resources/brand/pediatria/`: a folha de identidade (`allegra-identidade.png`), os vetores (`svg/`), o logo em 2048 px (`logo.png`) e a foto do topo (`hero.png`).

- **Identidade (01/12/2026)**: balão sorridente com "ALLEGRA" e "PEDIATRIA" espaçado. Cores: coral `#C24A2C`, pêssego claro `#FDEBE3`, cacau `#3A1F17`; "PEDIATRIA" em `#70564E`.
- **Vetores**: o logo horizontal da folha vetorizado com o `potrace` (recorte ampliado 4×, uma camada por cor). `svg/allegra-horizontal.svg` (claro), `svg/allegra-horizontal-dark.svg` (escuro: símbolo branco com o rosto em coral, nome branco, "PEDIATRIA" pêssego), `svg/allegra-simbolo.svg`, `svg/allegra-icone.svg` (quadrado coral arredondado, símbolo branco) e `svg/allegra-icone-maskable.svg` / `svg/allegra-icone-quadrado.svg` (sem cantos, para Android e iOS).
- **Logo**: renderizado dos SVGs no Chromium, 44 e 88 px de altura e 189 px de largura (`brand.logo.width`); `logo-600.png` com 600 × 140.
- **Ícones**: `favicon.ico` (16, 32 e 48 px), `icon-192`/`icon-512` (ícone arredondado), `icon-maskable-512` e `apple-touch-icon` (quadrados, sem transparência). `mark.svg` é o ícone arredondado.
- **OG**: 1200 × 630, fundo pêssego, logo, "Consulta pediátrica com hora marcada" em URW Gothic e a foto recortada.
- **Foto**: pediatra de jaleco, com estetoscópio e de braços cruzados, de meio corpo (1137 × 1378, proporção vertical como a da EMOTION), sem crianças na imagem. O logo antigo do bolso do jaleco foi apagado com `cv2.inpaint` e o novo aplicado em modo multiplicar. `hero.png` é essa foto; larguras 360 a 1080 mais a nativa de 1137 (sem ampliar), em WebP e AVIF.
- **Avatar**: rosto da pediatra (`520 × 520+350+20` na foto), sobre o pêssego `#FDEBE3`, em 56/112/168 px.
- **Ícones**: coração com as crianças e a cruz, recortado do logo (650 px de largura, sem o pedaço do "A").

## Marca da nutrição (HEALTH, antes NUTRIRE)

Mesmo kit, em `public/assets/img/nutricao/`, ligado no bloco `brand` de `config/content/nutricao.php`. Originais em `resources/brand/nutricao/`: a folha de identidade (`health-identidade.png`), os vetores (`svg/`), o logo em 2048 px (`logo.png`) e a foto do topo (`hero.png`).

- **Identidade (01/12/2026)**: a marca passou de NUTRIRE para **HEALTH**: maçã com folha e brilho, "HEALTH" e "NUTRIÇÃO" espaçado. Cores: verde folha `#2F7D3A`, verde claro `#E6F2E2`, verde musgo `#1E3320`; "NUTRIÇÃO" em `#556957`.
- **Vetores**: o logo horizontal da folha, vetorizado por camada com OpenCV + `potrace`. `health-horizontal.svg` (claro), `health-horizontal-dark.svg` (escuro: maçã branca com o brilho em verde, nome branco, subtítulo verde claro), `health-vertical.svg` (maçã em cima, como na folha), `health-simbolo.svg`, `health-icone.svg` (quadrado verde arredondado com a maçã branca) e as versões sem cantos para Android e iOS.
- **Logo**: renderizado dos SVGs no Chromium, 44 e 88 px de altura e 157 px de largura (`brand.logo.width`); `logo-600.png` com 600 × 168.
- **Ícones**: `favicon.ico` (16, 32 e 48 px), `icon-192`/`icon-512` (arredondados), `icon-maskable-512` e `apple-touch-icon` (quadrados, sem transparência); `mark.svg` é o ícone arredondado; o manifesto usa o verde folha, o nome HEALTH e os ícones com versão.
- **OG**: 1200 × 630, fundo verde claro, logo, "Consulta nutricional com plano personalizado" em URW Gothic e a foto recortada.
- **Foto**: nutricionista de jaleco com uma maçã na mão e uma tigela de frutas. O logo NUTRIRE do peito do jaleco foi apagado com `cv2.inpaint` (sem tocar na gravata) e o logo horizontal da HEALTH (maçã ao lado do nome, em tamanho pequeno) aplicado em modo multiplicar; o tecido reconstruído onde não há logo por cima é suavizado. `hero.png` é essa foto (1260 × 994); larguras 360 a 1260 em WebP e AVIF. Por ser mais larga que alta, usa `'wide' => true` no `hero_image`: a foto ocupa a coluna inteira (até 680 px em tablet) em vez do limite de 540 px dos recortes em pé.
- **Avatar**: rosto do nutricionista (`440 × 440+505+50` na foto recortada), sobre `#f3f1e8` (o rosto não mudou).

## Marca da odontologia (SMILE, antes SORRIRE)

Mesmo kit, em `public/assets/img/odontologia/`, ligado no bloco `brand` de `config/content/odontologia.php`. Originais em `resources/brand/odontologia/`: a folha de identidade (`smile-identidade.png`), os vetores (`svg/`), o logo em 2048 px (`logo.png`) e a foto do topo (`hero.png`).

- **Identidade (01/12/2026)**: a marca passou de SORRIRE para **SMILE**: dente com um sorriso vazado, "SMILE" e "ODONTOLOGIA" espaçado. Cores: azul `#1F6FB2`, azul gelo `#E4F0FA`, azul marinho `#12283D`; "ODONTOLOGIA" em `#4A5D70`.
- **Vetores**: o logo horizontal da folha, vetorizado por camada com OpenCV + `potrace`. `smile-horizontal.svg` (claro), `smile-horizontal-dark.svg` (escuro: dente branco com o sorriso em azul, nome branco, subtítulo azul gelo), `smile-simbolo.svg`, `smile-icone.svg` (quadrado azul arredondado com o dente branco) e as versões sem cantos para Android e iOS.
- **Logo**: renderizado dos SVGs no Chromium, 44 e 88 px de altura e 145 px de largura (`brand.logo.width`); `logo-600.png` com 600 × 182.
- **Ícones**: `favicon.ico` (16, 32 e 48 px), `icon-192`/`icon-512` (arredondados), `icon-maskable-512` e `apple-touch-icon` (quadrados, sem transparência); `mark.svg` é o ícone arredondado; o manifesto usa o azul, o nome SMILE e os ícones com versão.
- **OG**: 1200 × 630, fundo azul gelo, logo, "Atendimento odontológico com hora marcada" em URW Gothic e a foto recortada.
- **Foto**: dentista de jaleco, braços cruzados, já recortada (953 × 1159, em pé, sem `wide`). O logo SORRIRE do peito do jaleco foi apagado com `cv2.inpaint` e o logo horizontal da SMILE aplicado em modo multiplicar; o alfa do recorte original foi mantido. `hero.png` é essa foto; larguras 360, 540, 720 e 900 mais a nativa de 953, em WebP e AVIF.
- **Avatar**: rosto da dentista (`580 × 580+182+0` na foto recortada), sobre `#eef5f2` (o rosto não mudou).
- **Paleta** recomendada no `.env`: `APP_PALETTE="blue"` (a da demonstração publicada, combina com o azul da marca).

**Logos padronizadas (todos os modelos, 30/11/2026)**: as cinco marcas usam o mesmo desenho (símbolo à esquerda, nome em caixa alta, linha dourada e "Clínica ..." embaixo), em `resources/brand/<slug>/logo.png` (Medicare: `resources/brand/logo.png`), 2048 × 682 com fundo transparente. Ao gerar: alfa < 10% zerado e `-trim`; 44 e 88 px de altura (a largura vai em `brand.logo.width`; as cinco marcas ganharam identidade própria em 01/12/2026: MEDICARE, ALLEGRA, EMOTION, HEALTH, antes NUTRIRE, e SMILE, antes SORRIRE; veja acima); `logo-600.png` em paleta de 256 cores. No `-dark`, o texto (à direita do símbolo, vermelho < 45%) vira `#e3efe7`; na MEDICARE e na EMOTION, também o verde-escuro do símbolo (a cruz e a cabeça), que sumiria no fundo escuro. Restos de recorte apagados nos originais: o "CO" sob o símbolo da EMOTION e um traço dourado ao lado da maçã da NUTRIRE. Os ícones não mudaram (os símbolos são os mesmos).

**Imagens com versão no endereço**: o logo do topo usa o filtro Twig `versioned` (`src/Core/AssetVersionExtension.php`), que acrescenta `?v=` + 8 caracteres do md5 do arquivo; o logo do e-mail recebe a mesma versão. Trocar um arquivo mantendo o nome muda o endereço, e ninguém fica com a imagem antiga do cache de 7 dias.

**Padrão dos ícones (todos os modelos)**: `favicon.ico` (16/32/48) e `icon-192/512.png` são um quadrado branco com cantos arredondados (raio de 22% do lado, cantos transparentes) e o símbolo ocupando 64% (69% no favicon); `apple-touch-icon.png` (180) e `icon-maskable-512.png` são quadrados opacos, porque o sistema arredonda sozinho, com o símbolo em 65% e 54% (área segura do maskable). PNGs em paleta de 255 cores (`PNG8:`).

## Criando uma nova landing

1. Copie este projeto para o novo diretório, por exemplo `/var/www/pediatria`.
2. Remova a identidade Git herdada se o destino for outro repositório.
3. Ajuste `.env`: `APP_BASE`, nome público, links sociais, WhatsApp, SMTP e reCAPTCHA.
4. Troque textos no arquivo ativo de `config/content/` e imagens em `public/assets/img/<slug>/`.
5. Rode `composer test` e `bash scripts/run-tests.sh --url "http://127.0.0.1:8000/"`.

Também há um gerador para criar uma cópia limpa do protótipo:

```bash
bash scripts/create-landing.sh --list-presets
bash scripts/create-landing.sh pediatria --name "Clínica Pediátrica" --mark P --palette emerald --request-prefix PED
```

Quando existir um arquivo de nicho com o mesmo slug, como `config/content/pediatria.php`, o gerador define `APP_CONTENT_FILE="pediatria"` automaticamente, mantém os assets específicos desse nicho e remove variações de nichos não usados na cópia final.

## Testes

```bash
composer test          # PHPUnit
composer analyse       # PHPStan (nível 5, ver phpstan.neon)
npx playwright test    # E2E
bash scripts/quality-gate.sh   # tudo o que o CI roda antes dos testes de navegador
```

Os scripts em `scripts/` também mantêm smoke tests de paleta, formulário e frontend para ambientes publicados.

Valide conteúdo, SEO e assets antes de publicar:

```bash
php scripts/validate-landing-content.php
php scripts/validate-landing-content.php --content pediatria --slug pediatria
php scripts/validate-landing-content.php --content odontologia --slug odontologia
php scripts/validate-landing-content.php --content veterinaria --slug veterinaria
bash scripts/audit-generated-landings.sh
```

`scripts/audit-generated-landings.sh` cria cópias temporárias para os presets, confere `.env`, conteúdo ativo, assets obrigatórios e ausência de arquivos herdados de outros nichos. O `quality-gate` roda essa auditoria automaticamente.

## Privacidade e retenção

`lead-events.log` registra eventos operacionais sem nome, telefone, email, mensagem, IP ou user-agent em texto claro. Quando o e-mail falha, `contatos-fallback.log` guarda o contato completo para recuperação manual e deve ser retido por pouco tempo.

Limpeza manual ou por cron:

```bash
php scripts/prune-lead-data.php --days 30
php scripts/prune-lead-data.php --days 30 --dry-run
```

## Conteúdo

O conteúdo principal está em:

- `config/content/landing.php`: inclui os blocos `clinic` (endereço, horários, responsável técnico com registro no conselho, exigido pela Resolução CFM nº 2.336/2023) e `privacy` (e-mail do encarregado), que alimentam o rodapé, o JSON-LD e a página `/privacidade`. Os valores de exemplo (`Exemplo`, `00000`, `@example.com`) aparecem como `[info]` no `validate-landing-content.php` até serem trocados pelos reais.
- `views/partials/navbar.twig`
- `views/partials/footer.twig`
- `public/assets/img/`

Para protótipos com mais de uma variação no mesmo repositório, crie outro arquivo em `config/content/`, por exemplo `config/content/pediatria.php`, e aponte `APP_CONTENT_FILE="pediatria"`. Quando `APP_CONTENT_FILE` não é informado, o app tenta `APP_SLUG` e depois volta para `landing`.

A seção `seo` em `config/content/landing.php` controla título, descrição, Open Graph, Twitter Card e JSON-LD. Para novos nichos, ajuste principalmente `seo.schema.type`, por exemplo `MedicalClinic`, `Dentist` ou `VeterinaryCare`, além de imagem social, área atendida e serviços.

Use `typography.profile` para diferenciar a personalidade visual de cada landing sem alterar o layout. Perfis disponíveis: `clinical` para clínica médica, `family` para pediatria/família, `premium` para estética ou odontologia de alto padrão, `warm` para veterinária ou atendimento acolhedor e `technical` para páginas mais objetivas. O perfil troca famílias tipográficas, pesos e ritmo dos títulos via CSS variables.

Os presets recomendados para cada nicho ficam em `config/presets/niches.php`. O gerador `scripts/create-landing.sh` usa esses presets para sugerir nome, paleta, tipografia, schema SEO e prefixo de protocolo quando o slug é conhecido.

Os conteúdos de nicho versionados são `config/content/pediatria.php`, `config/content/odontologia.php`, `config/content/veterinaria.php`, `config/content/estetica.php` e `config/content/psicologia.php`. Eles herdam a estrutura base de `landing.php` e sobrescrevem textos, SEO, tipografia, serviços, FAQ e mensagens de formulário para cada área.

As imagens principais seguem nomes padronizados em `public/assets/img/{slug}/`: `hero-640.webp`, `hero-960.webp`, `hero-1896.webp`, `hero-mobile-640.webp`, `og.jpg` e `mark.svg`. O corte mobile é vertical para preservar o rosto/atendimento em telas estreitas. O gerador cria a pasta do slug novo com as imagens genéricas do médico como ponto de partida; depois substitua esses arquivos por imagens finais do nicho.

O Twig roda com `auto_reload`, então templates alterados por deploy são recompilados sozinhos; não é preciso limpar `storage/cache/twig`.
