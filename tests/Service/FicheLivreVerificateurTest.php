<?php

namespace App\Tests\Service\Controle;

use App\Entity\Auteur;
use App\Entity\Editeur;
use App\Entity\Livre;
use App\Repository\LivreRepository;
use App\Service\Controle\FicheLivreVerificateur;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FicheLivreVerificateurTest extends TestCase
{
    private function verificateur(): FicheLivreVerificateur
    {
        $repo = $this->createStub(LivreRepository::class);
        $repo->method('findBy')->willReturn([]);

        return new FicheLivreVerificateur($repo);
    }

    private function livreValide(): Livre
    {
        return (new Livre())
            ->setTitre("L'Étranger")
            ->setIsbn('9782070360024')
            ->setResume("Meursault, un employé algérois, assiste à l'enterrement de sa mère puis commet un meurtre sur une plage.")
            ->setAnneePublication(1942)
            ->setNbPages(186)
            ->setLangue('Français')
            ->setNbExemplaires(2)
            ->setEditeur((new Editeur())->setNom('Gallimard'))
            ->addAuteur((new Auteur())->setNom('Camus')->setPrenom('Albert'));
    }

    /** @return string[] */
    private function champs(Livre $livre): array
    {
        return array_map(
            fn ($a) => $a->champ,
            $this->verificateur()->verifier($livre),
        );
    }

    public function testFicheValideSansAnomalie(): void
    {
        $this->assertSame([], $this->champs($this->livreValide()));
    }

    #[DataProvider('isbnValides')]
    public function testIsbnValide(string $isbn): void
    {
        $livre = $this->livreValide()->setIsbn($isbn);
        $this->assertNotContains('isbn', $this->champs($livre));
    }

    public static function isbnValides(): array
    {
        return [
            'ISBN-13' => ['9782070360024'],
            'ISBN-13 avec tirets' => ['978-2-07-036002-4'],
            'ISBN-10' => ['2070360024'],
        ];
    }

    #[DataProvider('isbnInvalides')]
    public function testIsbnInvalide(string $isbn): void
    {
        $livre = $this->livreValide()->setIsbn($isbn);
        $this->assertContains('isbn', $this->champs($livre));
    }

    public static function isbnInvalides(): array
    {
        return [
            'trop court' => ['123'],
            'mauvaise clé ISBN-13' => ['9782070360025'],
            'mauvaise clé ISBN-10' => ['2070360025'],
            'lettres' => ['ABCDEFGHIJKLM'],
        ];
    }

    public function testIsbnManquant(): void
    {
        $livre = $this->livreValide()->setIsbn(null);
        $this->assertContains('isbn', $this->champs($livre));
    }

    public function testAnneeDansLeFutur(): void
    {
        $livre = $this->livreValide()->setAnneePublication((int) date('Y') + 1);
        $this->assertContains('anneePublication', $this->champs($livre));
    }

    public function testAnneeAvantImprimerie(): void
    {
        $livre = $this->livreValide()->setAnneePublication(1200);
        $this->assertContains('anneePublication', $this->champs($livre));
    }

    public function testNombreDePagesNegatif(): void
    {
        $livre = $this->livreValide()->setNbPages(-5);
        $this->assertContains('nbPages', $this->champs($livre));
    }

    public function testResumeTropCourt(): void
    {
        $livre = $this->livreValide()->setResume('ok');
        $this->assertContains('resume', $this->champs($livre));
    }

    public function testEditeurEtAuteurManquants(): void
    {
        $livre = $this->livreValide()->setEditeur(null);
        $livre->removeAuteur($livre->getAuteurs()->first());

        $champs = $this->champs($livre);
        $this->assertContains('editeur', $champs);
        $this->assertContains('auteurs', $champs);
    }

    public function testAucunExemplaire(): void
    {
        $livre = $this->livreValide()->setNbExemplaires(0);
        $this->assertContains('nbExemplaires', $this->champs($livre));
    }
}
