# Direction Frontend

## Decision

La stack frontend officielle des ecrans metier est le template admin precompile
charge depuis `public/assets`, avec Bootstrap style v4, jQuery et DataTables.

Vite reste reserve aux modules applicatifs controles, aujourd'hui
`resources/js/app.js` avec Alpine et Chart.js, et a une future migration
progressive du CSS applicatif si elle est decidee explicitement.

Tailwind est considere comme legacy/transitoire. Il peut rester present tant
que les vues Breeze, auth, profile et composants historiques en dependent, mais
il ne doit pas etre utilise pour creer de nouveaux ecrans metier.

## Regles D'Assets

- Les layouts principaux chargent d'abord le template admin depuis
  `public/assets/css` et `public/assets/js`.
- `public/assets/css/custom.css` est la seule couche d'override CSS applicatif
  tant que le CSS n'est pas rapatrie dans Vite.
- `@vite(['resources/css/app.css', 'resources/js/app.js'])` reste limite aux
  dependances applicatives deja controlees par le build.
- Ne pas ajouter Bootstrap via npm/Vite dans les vues tant que le template
  precompile fournit deja Bootstrap.
- Ne pas introduire de nouveau framework CSS ou JS sans decision technique
  explicite et documentee.

## Bootstrap, Stisla Et Composants

- Les nouvelles pages admin et metier doivent utiliser les classes et patterns
  Bootstrap/Stisla deja presents dans l'application.
- Les composants Blade destines aux pages metier doivent produire du markup
  compatible Bootstrap/Stisla.
- Les composants Breeze/Tailwind existants sont reserves aux zones legacy
  jusqu'a leur conversion.
- Les boutons, formulaires, cartes, alertes, badges et modales doivent suivre
  les conventions du template admin, pas un melange Bootstrap/Tailwind.

## DataTables Et jQuery

- DataTables reste centralise dans
  `resources/views/partials/datatables-assets.blade.php`.
- Les pages qui utilisent DataTables doivent inclure ce partial au lieu
  d'ajouter leurs propres fichiers CSS/JS DataTables.
- Ne pas charger une autre version de DataTables ou un autre adaptateur
  Bootstrap en parallele.
- Les comportements jQuery lies aux tableaux doivent rester proches du partial
  ou etre extraits ensemble dans un module dedie lors d'une migration future.

## Chart.js Et Scripts Inline

- Chart.js est fourni par Vite et expose via `window.Chart` pour compatibilite
  avec les vues Blade actuelles.
- Les scripts inline de graphiques peuvent rester en place pendant la
  transition.
- Une extraction vers un module Vite commun doit attendre que les graphiques
  partagent un contrat de donnees stable.

## Nettoyage Progressif

- `bootstrap` et `@popperjs/core` dans `package.json` sont candidats a
  suppression si l'audit confirme qu'ils ne sont pas utilises par le build.
- Tailwind, `@tailwindcss/forms` et la config Tailwind ne doivent etre retires
  qu'apres conversion des vues et composants qui les utilisent encore.
- Les vues auth/profile/Breeze et `resources/views/components/*` doivent etre
  converties ou isolees avant toute suppression de Tailwind.
- Les assets vendor precompiles dans `public/assets` ne doivent pas etre
  reecrits dans cette passe.

## Checklist Pour Les Nouvelles Pages

- Utiliser le layout admin existant.
- Utiliser Bootstrap/Stisla pour le markup et les etats visuels.
- Placer le CSS applicatif dans `public/assets/css/custom.css`.
- Utiliser le partial DataTables existant si un tableau dynamique est requis.
- Utiliser `window.Chart` pour les graphiques tant que la migration Vite des
  charts n'est pas faite.
- Eviter Tailwind pour tout nouvel ecran metier.
