# Charte graphique — Tsenako

## Intention

Une interface de gestion calme et lisible, inspirée des tons du lagon. Le bleu-vert sert aux actions et à la navigation ; le jaune vanille attire l'œil sur un élément actif. Les couleurs de statut complètent toujours un libellé écrit.

## Couleurs

| Usage | Clair | Sombre |
|---|---|---|
| Fond général | `#eef1ef` | `#0c181d` |
| Surface / carte | `#ffffff` | `#13242b` |
| Surface secondaire | `#f6f8f7` | `#182c34` |
| Texte principal | `#16242b` | `#e5eef0` |
| Texte secondaire | `#55666d` | `#92a8ae` |
| Action principale | `#0b5f6e` | `#46b8c9` |
| Surbrillance vanille | `#f0c05a` | `#f0c05a` |
| Succès | `#1d7347` | `#6fd3a0` |
| Alerte | `#8f5a00` | `#f0c05a` |
| Erreur / rupture | `#b3261e` | `#ff9b92` |

Le thème sombre suit le réglage `prefers-color-scheme` du système. Les couleurs exactes sont définies dans les variables CSS de `public/assets/css/app.css`.

## Typographie et formes

- Titres : **Bricolage Grotesque**, fournie localement dans `public/assets/fonts/`.
- Texte et formulaires : **Public Sans**, également fournie localement ; les polices système servent de repli.
- Cartes : coins arrondis de 10 px ; champs et petits boutons : 7 px.
- Bouton principal plein bleu-vert ; bouton secondaire discret ; bouton de suppression réservé aux actions destructives.
- Montants présentés en ariary (Ar), nombres entiers.

## États et accessibilité

- Stock normal, faible et en rupture : couleur associée à un libellé textuel (« Disponible », « Stock faible », « Rupture »).
- Le focus clavier doit rester visible ; les contrôles ont un contour de focus bleu-vert.
- Les erreurs ont un texte explicite et sont reliées au formulaire ; la couleur seule ne porte jamais le sens.
- Les tableaux et formulaires s'adaptent aux petits écrans selon la feuille de style.

Cette charte consigne les choix présents dans le CSS. Une vérification instrumentée des contrastes et des essais utilisateurs restent à consigner dans le suivi du projet.
