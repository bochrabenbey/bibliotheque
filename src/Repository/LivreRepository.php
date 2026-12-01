<?php

namespace App\Repository;

use App\Entity\Livre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Livre>
 */
class LivreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Livre::class);
    }

    /**
     * Recherche de livres par titre, catégorie, auteur ou éditeur.
     */
    public function searchQueryBuilder(?string $q, ?int $categorie, ?int $auteur, ?int $editeur): QueryBuilder
    {
        $qb = $this->createQueryBuilder('l')
            ->leftJoin('l.categorie', 'c')->addSelect('c')
            ->leftJoin('l.editeur', 'e')->addSelect('e')
            ->leftJoin('l.auteurs', 'a')->addSelect('a')
            ->orderBy('l.titre', 'ASC');

        if ($q) {
            $qb->andWhere('l.titre LIKE :q')->setParameter('q', '%' . $q . '%');
        }
        if ($categorie) {
            $qb->andWhere('c.id = :categorie')->setParameter('categorie', $categorie);
        }
        if ($editeur) {
            $qb->andWhere('e.id = :editeur')->setParameter('editeur', $editeur);
        }
        if ($auteur) {
            $qb->andWhere('a.id = :auteur')->setParameter('auteur', $auteur);
        }

        return $qb;
    }
}
