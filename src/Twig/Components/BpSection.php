<?php

namespace App\Twig\Components;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
final class BpSection
{
    public string $nom;
    public string $titre;
    public string $sousTitre;
    public ?int $nombre;
    public array $colonnes;
    public string $messageEmpty;
    public string $couleur = "neutral";
    public array $elements;
    public array $proprietesElement = [];
    public ?string $lastVersionRoute = null;
    public ?string $editRoute = null;
    public ?string $pdfRoute = null;
    public ?string $facturesRoute = null;
    public int $page = 1;
    public int $pages = 1;
    public string $pageParam = '';
    
    public function getStepRouteParams(int $id): array
    {
        return [
            'id' => $id,
        ];
    }
}
