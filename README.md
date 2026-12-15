# UH1 Diplômes

Application web de gestion et de suivi des diplômes de l'Université Hassan 1er. Elle accompagne chaque diplôme depuis son import jusqu'à sa remise à l'étudiant, en passant par les vérifications et signatures de l'établissement et de la présidence. Chaque étape est enregistrée avec son auteur et sa date.

![Tableau de bord d'un agent de scolarité](captures-visualisation/07-dashboard-scolarite-page-complete.png)

## Fonctionnalités

- **Circuit de validation** : chaque rôle ne peut effectuer que les actions prévues à son étape.
- **Renvoi pour correction** avec motif obligatoire.
- **Historique complet** de chaque diplôme : statut, acteur, date et commentaire.
- **Tableaux de bord par rôle** : priorités du jour, indicateurs et graphiques.
- **Import Excel/CSV** des étudiants et des diplômes, avec prévisualisation et rapport d'erreurs.
- **Export Excel** des listes, en tenant compte des filtres.
- **E-mail à l'étudiant** lorsque son diplôme est prêt à être retiré.

| Gestion des diplômes | Espace étudiant |
| --- | --- |
| ![Liste des diplômes](captures-visualisation/08-gestion-diplomes.png) | ![Historique côté étudiant](captures-visualisation/10-espace-etudiant-page-complete.png) |

![Import Excel](captures-visualisation/09-import-excel-formulaire.png)

Toutes les captures sont regroupées dans le dossier [`captures-visualisation/`](captures-visualisation). On y trouve aussi :

- [Page d'accueil](captures-visualisation/01-accueil.png)
- [Tableau de bord du super administrateur](captures-visualisation/02-dashboard-admin.png)
- [Liste des diplômes de la scolarité](captures-visualisation/03-dashboard-scolarite.png)
- [Fiche d'un diplôme et son historique](captures-visualisation/04-fiche-diplome-historique.png)
- [Aperçu d'un import Excel](captures-visualisation/05-import-excel-apercu.png)
- [Espace étudiant](captures-visualisation/06-espace-etudiant.png)

Toutes les données visibles sur les captures sont fictives.

## Rôles

| Rôle | Périmètre | Actions principales |
| --- | --- | --- |
| Étudiant | Ses diplômes | Suivre l'avancement et l'historique |
| Agent de scolarité | Son établissement | Vérifier, corriger, transmettre au doyen, remettre le diplôme |
| Doyen / Directeur | Son établissement | Signer, renvoyer pour correction, transmettre à la présidence |
| Agent de présidence | Son université | Réceptionner, vérifier, renvoyer à la scolarité |
| Président | Son université | Signer, transmettre à l'agent de présidence |
| Super administrateur (`supadmyn`) | Toute la plateforme | Gérer les utilisateurs, importer, consulter tous les diplômes |

## Circuit d'un diplôme

```mermaid
flowchart TD
    A[Importé] -->|Agent de scolarité| B[Vérifié par l'établissement]
    B -->|Agent de scolarité| C[Envoyé au doyen]
    C -->|Doyen| D[Signé par le doyen]
    D -->|Doyen| E[Envoyé à la présidence]
    E -->|Agent de présidence| F[Réceptionné]
    F -->|Agent de présidence| G[En attente de signature du président]
    G -->|Président| H[Signé, puis transmis à l'agent de présidence]
    H -->|Agent de présidence| I[Envoyé à la scolarité]
    I -->|Agent de scolarité| J[Prêt à être retiré]
    J -->|Agent de scolarité| K[Remis à l'étudiant]

    A -.->|Renvoi| R[Renvoyé pour correction]
    C -.->|Renvoi| R
    F -.->|Renvoi| R
    R -->|Agent de scolarité| S[Corrigé]
    S --> B
    S -.->|Renvoi| R
```

## Technologies

- PHP 8.3 et Laravel 13
- MySQL (SQLite pour les tests)
- Blade, template d'administration basé sur Bootstrap 4, jQuery et DataTables
- Chart.js, compilé avec Vite
- [Laravel Excel](https://laravel-excel.com) et [Laravel DataTables](https://yajrabox.com/docs/laravel-datatables)

## Installation

Prérequis :

- PHP 8.3 ou plus récent, avec les extensions habituelles de Laravel, ainsi que `zip` et `gd` (nécessaires aux fichiers Excel)
- Composer
- Node.js 20.19+ ou 22.12+
- MySQL

```bash
git clone https://github.com/keitadembafallo/suivi-diplomes-uh1.git
cd suivi-diplomes-uh1

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Créez une base MySQL vide, puis renseignez `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD` dans `.env`.

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

L'application est disponible sur <http://127.0.0.1:8000>.

Les e-mails passent par la file d'attente. Pour les traiter, lancez `php artisan queue:work` dans un second terminal. Avec la configuration par défaut, ils sont écrits dans `storage/logs/laravel.log` et non envoyés.

> **Extension `zip` sous Laragon ou XAMPP :** elle est souvent désactivée. Retirez le `;` devant `extension=zip` dans `php.ini`, puis relancez le serveur.

## Comptes de démonstration

`php artisan migrate --seed` crée des données fictives et les comptes suivants. Leur mot de passe est `password`.

| Rôle | E-mail |
| --- | --- |
| Super administrateur | `admin@example.com` |
| Agent de scolarité | `agent.scolarite@example.com` |
| Doyen | `doyen@example.com` |
| Agent de présidence | `agent.presidence@example.com` |
| Président | `president@example.com` |
| Étudiant (trois diplômes) | `etudiant.multi@example.com` |

## Avant une mise en production

- Ne lancez pas les seeders : ils créent des comptes dont le mot de passe est public.
- Les étudiants importés reçoivent eux aussi le mot de passe `password`, et l'application ne les oblige pas à le changer. Modifiez ce comportement dans [`EtudiantImportService`](app/Services/EtudiantImportService.php).
- Réglez `APP_ENV=production` et `APP_DEBUG=false`, et configurez un vrai service d'e-mail.

## Tests

```bash
php artisan test --testsuite=Feature
```

Les tests utilisent une base SQLite en mémoire : votre base de données n'est pas modifiée.

## Organisation du code

```text
app/Enums/DiplomeStatut.php      Statuts d'un diplôme
app/Services/                    Circuit de validation, droits, imports, statistiques
app/Http/Controllers/            Pages, listes, imports et exports
app/Exports/, app/Imports/       Fichiers Excel et CSV
database/seeders/                Données de démonstration
public/assets/                   Template d'administration, bibliothèques tierces et images
resources/views/roles/           Espaces de chaque rôle
docs/                            Conventions du frontend
captures-visualisation/          Captures d'écran de l'application
```

## Direction frontend

- **Template** : les pages utilisent le template d'administration chargé depuis `public/assets`, avec Bootstrap 4, jQuery et DataTables. Les nouvelles pages reprennent ses classes et ses composants.
- **Styles** : le CSS propre à l'application se trouve dans `public/assets/css/custom.css`. Les fichiers du template ne sont pas modifiés.
- **Tableaux** : toute page avec un tableau dynamique inclut `resources/views/partials/datatables-assets.blade.php`, sans charger une autre version de DataTables.
- **Graphiques** : Chart.js est compilé par Vite et accessible dans les vues avec `window.Chart`.
- **Dépendances** : ne pas charger Bootstrap avec Vite, car le template le fournit déjà, et ne pas ajouter de framework CSS ou JavaScript sans décision documentée.

## Auteur et licence

Projet réalisé par **KEITA Demba Fallo**.

Le code de l'application est distribué sous licence MIT. Le template et les bibliothèques de `public/assets` gardent leur propre licence. Les logos et noms de l'Université Hassan 1er et de ses établissements leur appartiennent et ne sont pas couverts par la licence MIT.
