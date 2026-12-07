# CoolConsent — Bannière cookies et consentement pour PrestaShop

> Les services qui déposent des cookies attendent l'accord du visiteur, sans rien modifier dans vos modules ni votre thème.

*Cookie banner and consent management for PrestaShop. Free & open source (OSL 3.0).*

![PrestaShop 1.7.6 → 9](https://img.shields.io/badge/PrestaShop-1.7.6%20%E2%86%92%209-blue) [![Téléchargements](https://img.shields.io/github/downloads/zenmod40/coolconsent/total.svg)](https://github.com/zenmod40/coolconsent/releases) [![Version](https://img.shields.io/github/v/release/zenmod40/coolconsent)](https://github.com/zenmod40/coolconsent/releases/latest)
![License: OSL 3.0](https://img.shields.io/badge/License-OSL--3.0-blue)

## Ce que fait CoolConsent

- **Bannière de consentement** en trois placements (carte flottante, barre en bas, fenêtre au centre), sur la base de [tarteaucitron.js](https://tarteaucitron.io), bibliothèque française libre. Refuser est aussi simple qu'accepter, « Continuer sans accepter » vaut refus, le choix est gardé de 1 à 12 mois (6 par défaut, la durée recommandée par la CNIL).
- **Blocage automatique** : avant que la page parte vers le visiteur, CoolConsent repère les scripts et iframes des services connus (Google Analytics, Google Ads, pixel Meta, TikTok, Pinterest, Snapchat, LinkedIn, Bing, Criteo, Hotjar, Clarity, Matomo, YouTube, Vimeo, Google Maps, chats en ligne…) et les met en attente. Ils partent une fois le service autorisé. Les vidéos et cartes refusées laissent place à un aperçu avec un bouton pour les autoriser.
- **Relevé des scripts tiers** : chaque domaine externe chargé par la boutique est listé dans le back-office, avec le module qui l'ajoute quand il est connu. Un script inconnu se classe en un clic.
- **Google Consent Mode v2** : signaux refusés par défaut, mis à jour selon le choix du visiteur. Google Tag Manager reste chargé et ses balises Google suivent le choix.
- **Preuves** : chaque changement de la bannière crée une version datée, avec ce qui a changé et une empreinte de son code. Le dossier se télécharge en JSON. Les choix des visiteurs sont enregistrés avec un identifiant aléatoire, sans adresse IP ni navigateur, et effacés passé le délai que vous réglez.
- **Cookies effacés au retrait de l'accord** : quand le visiteur refuse un service qu'il avait accepté, les cookies que ce service a posés sur la boutique (`_ga`, `_fbp`, `_pk_id`…) sont supprimés aussitôt.
- **Compatible cache de pages** : la page envoyée est la même pour tous les visiteurs, le choix est appliqué dans le navigateur.

Les paiements (Stripe, PayPal, Mollie), les captchas et les bibliothèques techniques ne sont jamais bloqués.

Tant qu'aucun service soumis au consentement n'est relevé sur la boutique, la bannière ne s'affiche pas : il n'y aurait rien à faire accepter. Elle apparaît d'elle-même dès qu'un tel service est ajouté.

## Compatibilité

PrestaShop **1.7.6 → 9.x** · PHP **7.1+** · Aucune dépendance Composer.

## Installation

1. Télécharger la dernière release (`coolconsent_vX.Y.Z.zip`, dans les *Assets*).
2. Back-office PrestaShop → **Modules** → **Téléverser un module**.
3. Installer, puis ouvrir la configuration de **CoolConsent**.
4. Parcourir quelques pages de la boutique, puis classer dans l'onglet **Scripts détectés** les scripts marqués « À classer ».

Si un autre bandeau de consentement est installé, désactivez-le : CoolConsent le signale dans l'onglet Scripts détectés.

## Pour les développeurs de modules

Un module peut déclarer ses services :

```php
public function hookActionCoolConsentRegisterServices()
{
    return [[
        'key' => 'monmodule',
        'name' => 'Mon service',
        'category' => 'analytics', // analytics, ads, social, media, support, necessary
        'policy_url' => 'https://exemple.fr/confidentialite',
        'patterns' => ['cdn\.exemple\.fr/'], // facultatif : scripts à bloquer automatiquement
        'cookies' => ['mon_id', 'mon_sess_*'],  // facultatif : effacés au refus (« * » final = début du nom)
    ]];
}
```

Puis attendre l'accord dans la page, par un script en attente :

```html
<script type="text/plain" data-cc-service="monmodule">demarrer();</script>
```

ou en JavaScript :

```js
(window.coolconsentReady = window.coolconsentReady || []).push(function (CoolConsent) {
    CoolConsent.on('monmodule', demarrer, arreter);
});
// CoolConsent.has('monmodule') : true, false, ou null si le visiteur n'a pas encore choisi
// CoolConsent.open() : rouvre les choix
// document.addEventListener('coolconsent:updated', function (e) { e.detail.service, e.detail.allowed; });
```

Sans CoolConsent, `window.CoolConsent` n'existe pas et votre module garde son comportement habituel.

Un module qui gère lui-même le choix du visiteur (par exemple un outil de mesure qui fonctionne sans cookie avant l'accord) marque son script avec `data-cc-linked="cle"` : CoolConsent le laisse s'exécuter, garde le service dans la bannière et l'affiche « Branché par » le module dans l'onglet Services. C'est ce que fait [CoolTrack](https://github.com/zenmod40/cooltrack) pour Matomo.

```html
<script data-cc-linked="matomo">/* le module appelle CoolConsent.on('matomo', …) */</script>
```

Un lien `<a href="#coolconsent">` n'importe où dans la boutique rouvre les choix du visiteur.

## Limites connues

- CoolConsent voit les scripts présents dans la page. Un script qui en charge un autre ensuite (un chat, un widget) est repéré par son premier script : c'est celui-là qu'il faut classer.
- Un service refusé après avoir été accepté s'arrête au rechargement de la page. Ses cookies posés sur la boutique sont effacés tout de suite ; ceux qu'il a posés sur son propre domaine (facebook.com, youtube.com…) ne sont accessibles à aucune boutique, et ce qu'il garde dans le stockage local du navigateur n'est pas effacé.
- Les balises non Google placées dans Google Tag Manager doivent porter leur propre condition de consentement dans GTM.

## Confidentialité du module

CoolConsent vérifie périodiquement (au maximum 1×/jour) si une nouvelle version est disponible via l'**API publique de GitHub**, et récupère la liste des autres modules ZM40 depuis **zm40.com**. Ces requêtes sont **anonymes** : **aucune donnée de votre boutique n'est transmise** (seule l'adresse IP de votre serveur est visible, comme pour toute requête HTTP). Vous pouvez **tout désactiver** dans la configuration du module (onglet **Modules ZM40**).

Les choix des visiteurs restent dans la base de données de votre boutique.

## Support & services

CoolConsent est **offert à la communauté, sans support garanti**. Les issues GitHub sont les bienvenues pour les **bugs** et les **idées**.

Besoin d'aide à l'installation, d'une adaptation sur mesure, d'un connecteur (ERP, marketplace, API), de débogage ou de maintenance ? → **[zm40.com](https://zm40.com)** (c'est Nicolas qui répond).

## Contribuer

Les PR sont bienvenues. Merci de garder le style du code et d'ouvrir une issue avant les gros changements.

## Licence

**OSL 3.0** © 2026 Nicolas Michaud — ZM40 / Magic Garden · [zm40.com](https://zm40.com)

Inclut [tarteaucitron.js](https://github.com/AmauryCarrade/tarteaucitron.js) 1.38.0 (licence MIT, voir `views/lib/tarteaucitron/LICENSE`). Google, Meta et les autres noms cités sont des marques de leurs propriétaires ; CoolConsent est un module indépendant.

Voir [LICENSE](LICENSE) pour le texte complet.
