# Changelog CoolConsent

Toutes les évolutions notables du module sont listées ici.
Format inspiré de [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versions [SemVer](https://semver.org/lang/fr/).

## [1.0.3] — 2026-12-07

### Corrigé

- **Retrait d'un accord** : les cookies que le service refusé a posés sur la boutique sont effacés (Google Analytics, Google Ads, pixel Meta, TikTok, Pinterest, Snapchat, LinkedIn, Microsoft Advertising, Criteo, Hotjar, Clarity, Matomo, Crisp, Tawk.to, Zendesk, Intercom), sur l'hôte comme sur le domaine parent. Le nettoyage repasse à chaque page tant que le service reste refusé.

### Ajouté

- **Hook `actionCoolConsentRegisterServices`** : champ facultatif `cookies` (noms exacts, ou début de nom suivi de `*`).

## [1.0.2] — 2026-12-02

### Ajouté

- **Scripts branchés** : un script marqué `data-cc-linked="cle"` n'est pas bloqué, son module gère lui-même le choix du visiteur ; le service reste dans la bannière et l'onglet Services indique « Branché par » le module. Utilisé par CoolTrack 1.1.0 pour mesurer sans cookie avant l'accord.

### Corrigé

- **API JavaScript** : un module inscrit par `coolconsentReady` avant le chargement de CoolConsent ne recevait pas le choix déjà enregistré du visiteur. Il le reçoit désormais dès le chargement.

## [1.0.1] — 2026-12-01

### Amélioré

- **Rien à accepter, rien d'affiché** : tant qu'aucun service soumis au consentement n'est relevé sur la boutique, le module n'ajoute rien aux pages (ni bannière, ni icône de rappel, ni fichiers). La bannière apparaît d'elle-même dès qu'un service est ajouté. L'onglet Bannière du back-office l'indique.

## [1.0.0] — 2026-12-01

Première publication open source.

### Ajouté

- **Bannière de consentement** basée sur tarteaucitron.js 1.38.0, en trois placements : carte flottante, barre en bas, fenêtre au centre. « Tout refuser » et « Tout accepter » ont le même poids, « Continuer sans accepter » vaut refus.
- **Blocage automatique** des scripts et des iframes des services connus (Google Analytics, Google Ads, pixel Meta, TikTok, Pinterest, Snapchat, LinkedIn, Bing, Criteo, Hotjar, Clarity, Matomo, YouTube, Vimeo, Google Maps, chats…), quel que soit le module ou le thème qui les ajoute. Ils ne se lancent qu'une fois le service autorisé.
- **Relevé des scripts tiers** au fil des visites, avec un classement par catégorie pour les scripts inconnus et un signalement des autres bandeaux de consentement présents.
- **Google Consent Mode v2** : refus par défaut, mise à jour selon le choix du visiteur. Google Tag Manager reste chargé et suit Consent Mode.
- **Preuves** : chaque changement de la bannière crée une version datée avec une empreinte de son code, téléchargeable en dossier de preuve. Les choix des visiteurs sont conservés sans adresse IP ni navigateur, puis effacés passé le délai réglé.
- **API pour les modules** : hook `actionCoolConsentRegisterServices` et `window.CoolConsent` (`has`, `on`, `open`).
- Composant commun ZM40 : notification de mise à jour, autres modules ZM40, opt-out réseau, charte pour une cybersécurité responsable.
