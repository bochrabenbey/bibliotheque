# Bibliothèque : gestion et emprunt de livres (Symfony)

Mini-projet de l'atelier Framework Web Avancé (ISET Sfax, 2026/2027).
Application web de gestion d'une bibliothèque avec deux profils (agent bibliothèque, étudiant)
et un **agent IA de contrôle des fiches de livres**.

## Prérequis

- PHP 8.3 ou plus (testé avec PHP 8.5)
- Composer
- MySQL ou MariaDB (testé avec MariaDB 10.4 via XAMPP)
- Symfony CLI (facultatif, sinon `php -S 127.0.0.1:8000 -t public`)
- Une clé API Gemini (facultatif : sans elle, tout fonctionne sauf l'analyse IA)

## Installation

```bash
git clone https://github.com/bochrabenbey/bibliotheque.git
cd bibliotheque
composer install
```

Créer le fichier `.env.local` à la racine (il n'est pas versionné) :

```dotenv
DATABASE_URL="mysql://root:@127.0.0.1:3306/bibliotheque?serverVersion=mariadb-10.4.32&charset=utf8mb4"
GEMINI_API_KEY=votre_cle_gemini
```

Adapter `serverVersion` à votre serveur (`8.0` pour MySQL 8, `mariadb-x.y.z` pour MariaDB).
La clé Gemini s'obtient sur https://aistudio.google.com/apikey.

Créer la base, les tables et les données de démonstration :

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
```

Lancer le serveur :

```bash
symfony server:start
```

Puis ouvrir http://127.0.0.1:8000

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|------|--------|--------------|
| Agent bibliothèque | agent@biblio.tn | agent123 |
| Étudiant | etudiant@biblio.tn | etudiant123 |

Un nouvel utilisateur peut aussi s'inscrire sur `/register` : il reçoit le rôle étudiant.

## Fonctionnalités

### Agent bibliothèque (`/agent`)
- Gestion des catégories, éditeurs, auteurs et livres (CRUD)
- Consultation des emprunts et retours, des livres non retournés (retards signalés) et des utilisateurs
- Enregistrement d'un emprunt (uniquement depuis une réservation active : un livre non réservé ne peut pas être emprunté)
- Enregistrement du retour
- Tableau de bord avec statistiques
- Contrôle des fiches par l'agent IA (`/agent/controle`)

### Étudiant (`/etudiant`)
- Consultation paginée du catalogue
- Recherche par titre, catégorie, auteur et éditeur
- Réservation d'un livre et consultation de ses réservations

### Annulation des réservations après 24 h

```bash
php bin/console app:reservations:expirer
```

Cette commande passe en `EXPIREE` les réservations actives de plus de 24 h.
En production, elle serait planifiée toutes les heures (cron ou planificateur de tâches Windows).

## Agent IA : contrôle des fiches de livres

L'agent examine les fiches, détecte les informations manquantes ou incohérentes et propose des corrections.
Il ne modifie jamais un livre lui-même : l'agent bibliothèque valide ou rejette chaque proposition.

Trois couches :

1. **Règles PHP** (`src/Service/Controle/FicheLivreVerificateur.php`) : champs vides, ISBN invalide
   (clé de contrôle ISBN-10 et ISBN-13), ISBN en double, année dans le futur, nombre de pages négatif,
   résumé trop court, éditeur ou auteur manquant.
2. **Analyse sémantique par LLM** (`src/Service/Controle/AnalyseurSemantique.php`) avec `symfony/ai-bundle`
   et Gemini : résumé incohérent avec le titre ou la catégorie, titre suspect, langue incohérente.
3. **Validation humaine** : chaque anomalie devient une `PropositionCorrection` (statut en attente,
   validée ou rejetée) traitée dans `/agent/controle`.

Utilisation : se connecter en agent, ouvrir « Contrôle IA », cocher « Inclure l'analyse IA » et lancer le contrôle.

Commandes utiles en ligne de commande :

```bash
php bin/console app:livres:controler    # règles PHP sur tout le catalogue
php bin/console app:ia:tester 1         # analyse IA d'un livre (id en argument)
```

La configuration de l'agent est dans `config/packages/ai.yaml`.

## Tests

```bash
vendor/bin/phpunit tests
```

Les tests couvrent les règles de contrôle des fiches (ISBN, année, pages, résumé, éditeur, auteurs).

## Structure du projet

```
src/Controller/Agent/     espace agent (CRUD, emprunts, contrôle IA, dashboard)
src/Controller/Etudiant/  espace étudiant
src/Entity/               Livre, Auteur, Categorie, Editeur, Utilisateur, Reservation, Emprunt, PropositionCorrection
src/Service/Controle/     règles PHP, analyse IA, orchestration
src/Command/              commandes console
src/DataFixtures/         jeu de données de démonstration
templates/                vues Twig
tests/                    tests PHPUnit
```

## Notes de sécurité

- La clé API est uniquement dans `.env.local`, jamais dans le dépôt.
- Les fiches de livres sont envoyées à Gemini lors de l'analyse IA (données de catalogue, non personnelles).
- Accès protégé par rôles (`ROLE_AGENT`, `ROLE_ETUDIANT`) et jetons CSRF sur les actions sensibles.
