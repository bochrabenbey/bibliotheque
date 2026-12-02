<?php

namespace App\DataFixtures;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use App\Entity\Livre;
use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $agent = new Utilisateur();
        $agent->setEmail('agent@biblio.tn')->setNom('Agent')->setPrenom('Biblio')->setRoles(['ROLE_AGENT']);
        $agent->setPassword($this->hasher->hashPassword($agent, 'agent123'));
        $manager->persist($agent);

        $cat = (new Categorie())->setNom('Roman');
        $edi = (new Editeur())->setNom('Gallimard');
        $aut = (new Auteur())->setNom('Camus')->setPrenom('Albert');
        $manager->persist($cat);
        $manager->persist($edi);
        $manager->persist($aut);

        $bon = (new Livre())
            ->setTitre("L'Étranger")->setIsbn('9782070360024')
            ->setResume("Meursault, un employé algérois, assiste à l'enterrement de sa mère puis commet un meurtre sur une plage.")
            ->setAnneePublication(1942)->setNbPages(186)->setLangue('Français')->setNbExemplaires(2)
            ->setCategorie($cat)->setEditeur($edi)->addAuteur($aut);
        $manager->persist($bon);

        $mauvais = (new Livre())
            ->setTitre('Livre défectueux')->setIsbn('123')->setResume('ok')
            ->setAnneePublication(2090)->setNbPages(0)->setNbExemplaires(1)
            ->setCategorie($cat);
        $manager->persist($mauvais);

        $manager->flush();
    }
}
