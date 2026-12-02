<?php

namespace App\Service\Controle;

use App\Entity\Livre;
use App\Entity\PropositionCorrection;
use App\Repository\PropositionCorrectionRepository;
use Doctrine\ORM\EntityManagerInterface;

class ControleurFiches
{
    public function __construct(
        private FicheLivreVerificateur $verificateur,
        private PropositionCorrectionRepository $propositionRepository,
        private EntityManagerInterface $em,
    ) {
    }

    /**
     * Contrôle un livre et enregistre les nouvelles anomalies (sans doublon en attente).
     *
     * @return int nombre de propositions créées
     */
    public function controler(Livre $livre): int
    {
        $crees = 0;

        foreach ($this->verificateur->verifier($livre) as $anomalie) {
            $existe = $this->propositionRepository->findOneBy([
                'livre' => $livre,
                'champ' => $anomalie->champ,
                'motif' => $anomalie->motif,
                'statut' => 'EN_ATTENTE',
            ]);
            if ($existe) {
                continue;
            }

            $p = new PropositionCorrection();
            $p->setLivre($livre);
            $p->setChamp($anomalie->champ);
            $p->setAncienneValeur($anomalie->valeurActuelle);
            $p->setValeurProposee($anomalie->valeurProposee);
            $p->setMotif($anomalie->motif);
            $p->setSource('REGLE');
            $p->setStatut('EN_ATTENTE');
            $p->setDateCreation(new \DateTimeImmutable());
            $this->em->persist($p);
            $crees++;
        }

        $this->em->flush();

        return $crees;
    }
}