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
        private AnalyseurSemantique $analyseur,
        private PropositionCorrectionRepository $propositionRepository,
        private EntityManagerInterface $em,
    ) {
    }

    /**
     * Contrôle un livre et enregistre les nouvelles anomalies (sans doublon en attente).
     *
     * @return int nombre de propositions créées
     */
    public function controler(Livre $livre, bool $avecIa = false): int
    {
        $anomalies = [];
        $champsDejaSignales = [];

        foreach ($this->verificateur->verifier($livre) as $a) {
            $anomalies[] = ['REGLE', $a];
            $champsDejaSignales[$a->champ] = true;
        }

        if ($avecIa) {
            try {
                foreach ($this->analyseur->analyser($livre) as $a) {
                    // Une règle a déjà signalé ce champ : on évite le doublon
                    if (isset($champsDejaSignales[$a->champ])) {
                        continue;
                    }
                    $anomalies[] = ['IA', $a];
                }
            } catch (\Throwable) {
                // Quota ou réseau : les contrôles par règles restent valides
            }
        }

        $crees = 0;
        $champsIa = [];

        foreach ($anomalies as [$source, $anomalie]) {
            $criteres = [
                'livre' => $livre,
                'champ' => $anomalie->champ,
                'source' => $source,
                'statut' => 'EN_ATTENTE',
            ];
            // Pour les règles PHP, le motif est stable ; pour l'IA, il est reformulé à chaque appel
            if ($source === 'REGLE') {
                $criteres['motif'] = $anomalie->motif;
            }

            if ($this->propositionRepository->findOneBy($criteres)) {
                continue;
            }

            // Une seule proposition IA par champ, même si le modèle en renvoie plusieurs
            if ($source === 'IA') {
                $cle = $livre->getId() . '|' . $anomalie->champ;
                if (isset($champsIa[$cle])) {
                    continue;
                }
                $champsIa[$cle] = true;
            }

            $p = new PropositionCorrection();
            $p->setLivre($livre);
            $p->setChamp($anomalie->champ);
            $p->setAncienneValeur($anomalie->valeurActuelle);
            $p->setValeurProposee($anomalie->valeurProposee);
            $p->setMotif($anomalie->motif);
            $p->setSource($source);
            $p->setStatut('EN_ATTENTE');
            $p->setDateCreation(new \DateTimeImmutable());
            $this->em->persist($p);
            $crees++;
        }

        $this->em->flush();

        return $crees;
    }
}
