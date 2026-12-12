<?php
/** Textes en français (langue par défaut). Ajouter une clé ici, puis sa traduction dans en.php. */
return [
    // Gabarit commun
    'app.name'            => 'Tsenako',
    'app.footer'          => 'Tsenako · Gestion du magasin',
    'a11y.skip'           => 'Aller au contenu',
    'a11y.main_menu'      => 'Menu principal',
    'a11y.breadcrumb'     => "Fil d'Ariane",
    'nav.dashboard'       => 'Tableau de bord',
    'nav.orders'          => 'Commandes',
    'nav.products'        => 'Produits',
    'nav.categories'      => 'Catégories',
    'nav.journal'         => 'Journal',
    'nav.profile'         => 'Mon profil',
    'nav.logout'          => 'Déconnexion',
    'nav.login'           => 'Connexion',
    'nav.register'        => 'Inscription',
    'nav.home'            => 'Accueil',
    'flash.success'       => '✔ Succès :',
    'flash.error'         => '✖ Erreur :',
    'flash.info'          => 'ℹ Information :',
    'notice.unverified'   => 'Adresse e-mail non confirmée : consultation seule.',
    'notice.resend'       => 'Renvoyer le lien',
    'alerts.badge'        => '{count} produit(s) en alerte de stock',
    'login.required'      => 'Connectez-vous pour continuer.',

    // Pages d'erreur
    'error.403.title'     => 'Accès refusé',
    'error.403.text'      => "Vous n'avez pas les droits nécessaires pour accéder à cette page.",
    'error.404.title'     => 'Page introuvable',
    'error.404.text'      => "La page demandée n'existe pas ou n'existe plus.",
    'error.back_products' => 'Retour aux produits',
    'error.csrf'          => 'Votre formulaire a expiré et rien n’a été enregistré. Revenez à la page précédente, rechargez-la, puis réessayez.',

    // Accueil
    'home.title'          => 'Accueil',
    'home.lead'           => 'Gestion du catalogue de produits du magasin.',
    'home.see_products'   => 'Voir les produits',
    'home.register'       => 'Créer un compte',
    'home.login'          => 'Se connecter',

    // Pages principales (titres et fil d'Ariane)
    'products.title'      => 'Produits',
    'orders.title.mine'   => 'Mes commandes',
    'orders.title.all'    => 'Toutes les commandes',
    'dashboard.title'     => 'Tableau de bord',

    // Connexion
    'login.title'         => 'Connexion',
    'login.email'         => 'E-mail',
    'login.password'      => 'Mot de passe',
    'login.forgot'        => 'Mot de passe oublié ?',
    'login.submit'        => 'Se connecter',
    'login.loading'       => 'Connexion…',
    'login.no_account'    => 'Pas encore de compte ?',
    'login.register_link' => "S'inscrire",

    // Profil et préférences
    'profile.title'       => 'Mon profil',
    'profile.role'        => 'Rôle',
    'role.admin'          => 'Administrateur',
    'role.user'           => 'Utilisateur',
    'profile.saving'      => 'Enregistrement…',
    'profile.updated'     => 'Profil mis à jour.',
    'prefs.title'         => 'Préférences',
    'prefs.language'      => "Langue de l'interface",
    'prefs.lang.fr'       => 'Français',
    'prefs.lang.en'       => 'English',
    'prefs.notifications' => 'Recevoir les notifications de stock (produits en rupture ou en stock faible)',
    'prefs.save'          => 'Enregistrer les préférences',
    'prefs.saved'         => 'Préférences enregistrées.',
    'prefs.invalid_lang'  => 'Langue non disponible.',
    'prefs.hint'          => 'Ces préférences sont gardées sur le serveur : vous les retrouvez sur tous vos appareils.',

    // Perte de connexion (étape 4)
    'net.offline'         => 'Vous êtes hors ligne. Les envois sont en pause ; ce que vous avez saisi est conservé.',
    'net.online_again'    => 'Connexion rétablie. Vous pouvez réessayer.',
    'net.failed'          => 'Le réseau a coupé : votre demande n’a pas pu être envoyée. Ce que vous avez saisi est conservé.',
    'net.timeout'         => 'Le serveur met trop de temps à répondre. Votre saisie est conservée ; réessayez dans un instant.',
    'net.retry'           => 'Réessayer',
    'net.sending'         => 'Envoi en cours…',
    'net.duplicate'       => 'Cette demande avait déjà été enregistrée : rien n’a été créé en double.',
    'net.busy'            => 'Cette demande est déjà en cours de traitement. Patientez un instant avant de vérifier le résultat.',
];
