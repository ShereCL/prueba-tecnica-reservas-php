<?php

declare(strict_types=1);

namespace App\View;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class TemplateRenderer
{
    private Environment $twig;

    public function __construct(string $directorioPlantillas)
    {
        $this->twig = new Environment(new FilesystemLoader($directorioPlantillas), [
            'autoescape' => 'html',
            'strict_variables' => true,
            'cache' => false,
        ]);
    }

    /** @param array<string, mixed> $datos */
    public function render(string $plantilla, array $datos = []): string
    {
        return $this->twig->render($plantilla, $datos);
    }
}