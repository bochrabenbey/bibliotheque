<?php

namespace App\Service\Controle;

use App\Entity\Livre;
use App\Repository\LivreRepository;

class FicheLivreVerificateur
{
    public function __construct(private LivreRepository $livreRepository)
    {
    }

    /**
     * @return Anomalie[]
     */
    public function verifier(Livre $livre): array
    {
        $anomalies = [];
        $anneeCourante = (int) date('Y');

        if (trim((string) $livre->getTitre()) === '') {
            $anomalies[] = new Anomalie('titre', 'Le titre est vide.');
        }

        $isbn = $livre->getIsbn();
        if ($isbn === null || trim($isbn) === '') {
            $anomalies[] = new Anomalie('isbn', 'ISBN manquant.');
        } else {
            $normalise = preg_replace('/[\s-]/', '', $isbn);
            if (!$this->isbnValide($normalise)) {
                $anomalies[] = new Anomalie('isbn', 'ISBN invalide (format ou clé de contrôle incorrects).', $isbn);
            } else {
                foreach ($this->livreRepository->findBy(['isbn' => $isbn]) as $autre) {
                    if ($autre->getId() !== $livre->getId()) {
                        $anomalies[] = new Anomalie('isbn', 'ISBN déjà utilisé par le livre #' . $autre->getId() . '.', $isbn);
                        break;
                    }
                }
            }
        }

        $annee = $livre->getAnneePublication();
        if ($annee === null) {
            $anomalies[] = new Anomalie('anneePublication', 'Année de publication manquante.');
        } elseif ($annee > $anneeCourante) {
            $anomalies[] = new Anomalie('anneePublication', 'Année de publication dans le futur.', (string) $annee);
        } elseif ($annee < 1450) {
            $anomalies[] = new Anomalie('anneePublication', 'Année antérieure à l\'imprimerie : probablement une erreur.', (string) $annee);
        }

        $pages = $livre->getNbPages();
        if ($pages === null) {
            $anomalies[] = new Anomalie('nbPages', 'Nombre de pages manquant.');
        } elseif ($pages <= 0) {
            $anomalies[] = new Anomalie('nbPages', 'Nombre de pages nul ou négatif.', (string) $pages);
        }

        $resume = trim((string) $livre->getResume());
        if ($resume === '') {
            $anomalies[] = new Anomalie('resume', 'Résumé manquant.');
        } elseif (mb_strlen($resume) < 50) {
            $anomalies[] = new Anomalie('resume', 'Résumé trop court (moins de 50 caractères).', $resume);
        }

        if (trim((string) $livre->getLangue()) === '') {
            $anomalies[] = new Anomalie('langue', 'Langue manquante.');
        }
        if ($livre->getEditeur() === null) {
            $anomalies[] = new Anomalie('editeur', 'Éditeur manquant.');
        }
        if ($livre->getAuteurs()->isEmpty()) {
            $anomalies[] = new Anomalie('auteurs', 'Aucun auteur renseigné.');
        }
        if ($livre->getNbExemplaires() < 1) {
            $anomalies[] = new Anomalie('nbExemplaires', 'Nombre d\'exemplaires inférieur à 1.', (string) $livre->getNbExemplaires());
        }

        return $anomalies;
    }

    private function isbnValide(string $isbn): bool
    {
        if (preg_match('/^\d{9}[\dXx]$/', $isbn)) {
            $somme = 0;
            for ($i = 0; $i < 10; $i++) {
                $c = strtoupper($isbn[$i]);
                $somme += ($c === 'X' ? 10 : (int) $c) * (10 - $i);
            }
            return $somme % 11 === 0;
        }

        if (preg_match('/^\d{13}$/', $isbn)) {
            $somme = 0;
            for ($i = 0; $i < 13; $i++) {
                $somme += (int) $isbn[$i] * ($i % 2 === 0 ? 1 : 3);
            }
            return $somme % 10 === 0;
        }

        return false;
    }
}