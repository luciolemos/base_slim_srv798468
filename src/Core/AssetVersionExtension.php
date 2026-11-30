<?php

declare(strict_types=1);

namespace App\Core;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Filtro "versioned" (logo, foto do topo e avatar): acrescenta "?v=" + 8 caracteres do md5 do arquivo em public/.
 * Uma imagem trocada com o mesmo nome (ex.: logo.webp) ganha endereço novo e não fica
 * presa no cache de 7 dias do navegador.
 */
final class AssetVersionExtension extends AbstractExtension
{
    public function __construct(private readonly string $publicPath)
    {
    }

    public function getFilters(): array
    {
        return [new TwigFilter('versioned', $this->versioned(...))];
    }

    /** @var array<string, string> mesmo arquivo pedido várias vezes na página (preload, srcset) */
    private array $memo = [];

    public function versioned(string $path): string
    {
        if (isset($this->memo[$path])) {
            return $this->memo[$path];
        }
        $file = rtrim($this->publicPath, '/') . '/' . ltrim($path, '/');
        $hash = is_file($file) ? md5_file($file) : false;

        return $this->memo[$path] = $hash !== false ? $path . '?v=' . substr($hash, 0, 8) : $path;
    }
}
