# EventHub — Plateforme de gestion d'événements et de billetterie en ligne

Projet réalisé dans le cadre du module **Développement des applications sécurisées** (**TEK-UP**) par :
- **Ranim Ferjaoui**
- **Tassnim Bes Laroussy**
- **Salma Be Youssef**

## Stack technique
- **PHP 8.2+**, **Symfony 7.4**, **Twig**, **Doctrine ORM & Migrations**, **MySQL / MariaDB**
- **Bootstrap 5**, **jQuery** (filtres catalogue et ajout panier AJAX), **Chart.js**
- **DomPDF** + **Endroid QR Code** (e-billets PDF avec QR code unique)
- **KnpPaginatorBundle** (pagination catalogue, commandes, admin)

## Modèle de données (8 entités + 2 enums)
- Entités : `User`, `Category`, `Event`, `Venue`, `Zone`, `TypeTicket`, `Order` (`orders`), `Ticket`
- Énumérations : `App\Enum\EventStatut`, `App\Enum\CmdStatut`
- Diagramme corrigé : [`docs/finalclass.drawio`](docs/finalclass.drawio)

## Installation & Lancement
1. Démarrer MySQL (ex. XAMPP MySQL sur `127.0.0.1:3306`) et vérifier `.env.local` :
   ```env
   DATABASE_URL="mysql://root:@127.0.0.1:3306/eventhub?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
   ```
2. Installer les dépendances (si nécessaire) :
   ```bash
   composer install
   ```
3. Créer la base, exécuter les migrations et charger les fixtures :
   ```bash
   php bin/console doctrine:database:create --if-not-exists
   php bin/console doctrine:migrations:migrate --no-interaction
   php bin/console doctrine:fixtures:load --no-interaction
   ```
4. Lancer le serveur local :
   ```bash
   symfony server:start
   ```
   (ou `php -S 127.0.0.1:8000 -t public`)

## Comptes de démonstration (Fixtures)
- **Administrateur** : `admin@eventhub.tn` / `Admin123!`
- **Clients** :
  - `ranim@eventhub.tn` / `Client123!`
  - `tassnim@eventhub.tn` / `Client123!`
  - `salma@eventhub.tn` / `Client123!`

## Tests
```bash
php bin/phpunit
```
