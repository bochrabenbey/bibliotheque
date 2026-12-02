<?php

namespace App\DataFixtures;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    /** Complète 12 chiffres avec la clé de contrôle ISBN-13. */
    private function isbn13(string $prefixe12): string
    {
        $somme = 0;
        for ($i = 0; $i < 12; $i++) {
            $somme += (int) $prefixe12[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return $prefixe12 . ((10 - $somme % 10) % 10);
    }

    public function load(ObjectManager $manager): void
    {
        // Comptes
        $agent = (new Utilisateur())->setEmail('agent@biblio.tn')->setNom('Agent')->setPrenom('Biblio')->setRoles(['ROLE_AGENT']);
        $agent->setPassword($this->hasher->hashPassword($agent, 'agent123'));
        $manager->persist($agent);

        $etudiant = (new Utilisateur())->setEmail('etudiant@biblio.tn')->setNom('Ben Salah')->setPrenom('Amine')->setRoles(['ROLE_ETUDIANT']);
        $etudiant->setPassword($this->hasher->hashPassword($etudiant, 'etudiant123'));
        $manager->persist($etudiant);

        // Catégories
        $cats = [];
        foreach (['Roman', 'Science-fiction', 'Sciences', 'Histoire', 'Jeunesse'] as $nom) {
            $cats[$nom] = (new Categorie())->setNom($nom);
            $manager->persist($cats[$nom]);
        }

        // Éditeurs
        $edis = [];
        foreach (['Gallimard', 'Flammarion', 'Albin Michel', 'Le Livre de Poche'] as $nom) {
            $edis[$nom] = (new Editeur())->setNom($nom);
            $manager->persist($edis[$nom]);
        }

        // Auteurs
        $auts = [];
        foreach ([
            'Camus' => 'Albert', 'Saint-Exupéry' => 'Antoine de', 'Hugo' => 'Victor', 'Zola' => 'Émile',
            'Herbert' => 'Frank', 'Hawking' => 'Stephen', 'Harari' => 'Yuval Noah', 'Dumas' => 'Alexandre',
            'Céline' => 'Louis-Ferdinand', 'Voltaire' => 'François-Marie', 'Flaubert' => 'Gustave',
        ] as $nom => $prenom) {
            $auts[$nom] = (new Auteur())->setNom($nom)->setPrenom($prenom);
            $manager->persist($auts[$nom]);
        }

        $isbnGerminal = $this->isbn13('978207041239');

        $donnees = [
            // --- Fiches correctes ---
            ['titre' => "L'Étranger", 'isbn' => $this->isbn13('978207036002'), 'annee' => 1942, 'pages' => 186, 'langue' => 'Français', 'ex' => 3,
             'cat' => 'Roman', 'edi' => 'Gallimard', 'aut' => ['Camus'],
             'resume' => "Meursault, un employé algérois, assiste à l'enterrement de sa mère puis commet un meurtre sur une plage."],
            ['titre' => 'Le Petit Prince', 'isbn' => $this->isbn13('978207061275'), 'annee' => 1943, 'pages' => 96, 'langue' => 'Français', 'ex' => 4,
             'cat' => 'Jeunesse', 'edi' => 'Gallimard', 'aut' => ['Saint-Exupéry'],
             'resume' => "Un aviateur échoué dans le désert rencontre un petit garçon venu d'une autre planète, qui lui raconte ses voyages."],
            ['titre' => 'Les Misérables', 'isbn' => $this->isbn13('978207040850'), 'annee' => 1862, 'pages' => 1488, 'langue' => 'Français', 'ex' => 2,
             'cat' => 'Roman', 'edi' => 'Le Livre de Poche', 'aut' => ['Hugo'],
             'resume' => "Jean Valjean, ancien forçat, tente de se reconstruire tandis que l'inspecteur Javert le poursuit dans la France du XIXe siècle."],
            ['titre' => 'Germinal', 'isbn' => $isbnGerminal, 'annee' => 1885, 'pages' => 592, 'langue' => 'Français', 'ex' => 2,
             'cat' => 'Roman', 'edi' => 'Le Livre de Poche', 'aut' => ['Zola'],
             'resume' => "Étienne Lantier arrive dans un bassin minier du Nord et devient le meneur d'une grève des mineurs durement réprimée."],
            ['titre' => 'Dune', 'isbn' => $this->isbn13('978226600001'), 'annee' => 1965, 'pages' => 612, 'langue' => 'Français', 'ex' => 2,
             'cat' => 'Science-fiction', 'edi' => 'Flammarion', 'aut' => ['Herbert'],
             'resume' => "Paul Atréides et sa famille s'installent sur la planète désertique Arrakis, seule source de l'épice la plus précieuse de l'univers."],
            ['titre' => 'Une brève histoire du temps', 'isbn' => $this->isbn13('978208120001'), 'annee' => 1988, 'pages' => 256, 'langue' => 'Français', 'ex' => 1,
             'cat' => 'Sciences', 'edi' => 'Flammarion', 'aut' => ['Hawking'],
             'resume' => "Une introduction accessible à la cosmologie : Big Bang, trous noirs et nature du temps, expliqués sans formules."],
            ['titre' => 'Sapiens', 'isbn' => $this->isbn13('978222675000'), 'annee' => 2011, 'pages' => 512, 'langue' => 'Français', 'ex' => 2,
             'cat' => 'Histoire', 'edi' => 'Albin Michel', 'aut' => ['Harari'],
             'resume' => "Une histoire de l'humanité, des premiers Homo sapiens aux révolutions cognitive, agricole et scientifique."],

            // --- Fiches volontairement erronées ---
            ['titre' => 'Le Comte de Monte-Cristo', 'isbn' => '1234567890', 'annee' => 1844, 'pages' => 1200, 'langue' => 'Français', 'ex' => 1,
             'cat' => 'Roman', 'edi' => 'Le Livre de Poche', 'aut' => ['Dumas'],
             'resume' => "Edmond Dantès, injustement emprisonné, s'évade et prépare sa vengeance contre ceux qui l'ont trahi."],
            ['titre' => 'Voyage au bout de la nuit', 'isbn' => $this->isbn13('978207036003'), 'annee' => 2087, 'pages' => 504, 'langue' => 'Français', 'ex' => 1,
             'cat' => 'Roman', 'edi' => 'Gallimard', 'aut' => ['Céline'],
             'resume' => "Ferdinand Bardamu traverse la guerre, l'Afrique coloniale et l'Amérique, dans un récit sombre et sans illusions."],
            ['titre' => 'Candide', 'isbn' => $this->isbn13('978207040851'), 'annee' => 1759, 'pages' => -5, 'langue' => 'Français', 'ex' => 1,
             'cat' => 'Roman', 'edi' => 'Gallimard', 'aut' => ['Voltaire'],
             'resume' => "Un jeune homme naïf, élevé dans l'optimisme, découvre les malheurs du monde au fil de ses voyages."],
            ['titre' => 'Madame Bovary', 'isbn' => $this->isbn13('978207041240'), 'annee' => 1857, 'pages' => 464, 'langue' => null, 'ex' => 1,
             'cat' => 'Roman', 'edi' => null, 'aut' => ['Flaubert'], 'resume' => null],
            ['titre' => 'Test', 'isbn' => null, 'annee' => null, 'pages' => null, 'langue' => null, 'ex' => 0,
             'cat' => 'Roman', 'edi' => null, 'aut' => [], 'resume' => 'abc'],
            ['titre' => 'Germinal (réédition)', 'isbn' => $isbnGerminal, 'annee' => 1990, 'pages' => 600, 'langue' => 'Français', 'ex' => 1,
             'cat' => 'Roman', 'edi' => 'Gallimard', 'aut' => ['Zola'],
             'resume' => "Réédition du roman de Zola sur la vie des mineurs et la grève de leur compagnie, avec une préface inédite."],
            // Invisible pour les règles PHP : seule l'IA peut la détecter
            ['titre' => 'Notre-Dame de Paris', 'isbn' => $this->isbn13('978207040852'), 'annee' => 1831, 'pages' => 640, 'langue' => 'Français', 'ex' => 1,
             'cat' => 'Roman', 'edi' => 'Gallimard', 'aut' => ['Hugo'],
             'resume' => "Recette de tarte aux pommes avec de la cannelle et du sucre roux, à servir tiède avec une boule de glace."],
        ];

        $livres = [];
        foreach ($donnees as $d) {
            $livre = (new Livre())
                ->setTitre($d['titre'])
                ->setIsbn($d['isbn'])
                ->setResume($d['resume'])
                ->setAnneePublication($d['annee'])
                ->setNbPages($d['pages'])
                ->setLangue($d['langue'])
                ->setNbExemplaires($d['ex'])
                ->setCategorie($cats[$d['cat']])
                ->setEditeur($d['edi'] ? $edis[$d['edi']] : null);
            foreach ($d['aut'] as $nom) {
                $livre->addAuteur($auts[$nom]);
            }
            $manager->persist($livre);
            $livres[$d['titre']] = $livre;
        }

        // Réservation active (visible dans « Réservations actives » côté agent)
        $r1 = (new Reservation())
            ->setUtilisateur($etudiant)->setLivre($livres['Dune'])
            ->setDateReservation(new \DateTimeImmutable('-2 hours'))->setStatut('ACTIVE');
        $manager->persist($r1);

        // Emprunt en retard (visible dans « Livres non retournés »)
        $r2 = (new Reservation())
            ->setUtilisateur($etudiant)->setLivre($livres['Le Petit Prince'])
            ->setDateReservation(new \DateTimeImmutable('-31 days'))->setStatut('EMPRUNTEE');
        $manager->persist($r2);

        $e2 = (new Emprunt())
            ->setReservation($r2)
            ->setDateEmprunt(new \DateTimeImmutable('-30 days'))
            ->setDateRetourPrevue(new \DateTimeImmutable('-16 days'));
        $manager->persist($e2);

        $manager->flush();
    }
}
