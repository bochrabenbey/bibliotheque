<?php

namespace App\Service\Controle;

final readonly class Anomalie
{
    public function __construct(
        public string $champ,
        public string $motif,
        public ?string $valeurActuelle = null,
        public ?string $valeurProposee = null,
    ) {
    }
}