/**
 * CoolConsent - Bannière cookies et consentement pour PrestaShop
 *
 * Branche tarteaucitron.js sur la page réécrite par le module : chaque service autorisé
 * relance ses scripts et iframes mis en attente, met à jour Google Consent Mode, et le
 * choix du visiteur est enregistré comme preuve.
 *
 * API pour les autres modules :
 *   (window.coolconsentReady = window.coolconsentReady || []).push(function (CoolConsent) {
 *       CoolConsent.on('cle', function () { démarrer(); }, function () { arrêter(); });
 *   });
 *   CoolConsent.has('cle')  -> true (autorisé), false (refusé), null (pas encore choisi)
 *   CoolConsent.open()      -> ouvre le panneau des choix
 *   document.addEventListener('coolconsent:updated', function (e) { e.detail.service, e.detail.allowed });
 *
 * @author    ZM40 — Nicolas Michaud (Magic Garden)
 * @copyright 2026 Nicolas Michaud — ZM40 / Magic Garden
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */
(function () {
    'use strict';

    var cfg = window.CoolConsentConfig;
    var tac = window.tarteaucitron;
    if (!cfg || !tac) {
        return;
    }

    var byKey = {};
    var current = {};
    var listeners = {};
    var SIGNALS = ['ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage'];
    var lastSignals = '';

    cfg.services.forEach(function (s) {
        byKey[s.k] = s;
    });

    function esc(text) {
        var d = document.createElement('div');
        d.textContent = text;
        return d.innerHTML;
    }

    /** État d'un service d'après le cookie de la bannière : true, false ou null (lisible avant l'ouverture de la bannière). */
    function stored(key) {
        var c = (document.cookie.match(/(?:^|;\s*)coolconsent=([^;]*)/) || [])[1] || '';
        if (c.indexOf('!' + key + '=true') > -1) {
            return true;
        }
        if (c.indexOf('!' + key + '=false') > -1) {
            return false;
        }
        return null;
    }

    function allowedAll(list) {
        return list.split(/\s+/).every(function (k) {
            return current[k] === true;
        });
    }

    /** Relance les scripts et iframes dont tous les services sont autorisés. */
    function release() {
        var scripts = document.querySelectorAll('script[type="text/plain"][data-cc-service]');
        Array.prototype.forEach.call(scripts, function (old) {
            if (!allowedAll(old.getAttribute('data-cc-service'))) {
                return;
            }
            var s = document.createElement('script');
            Array.prototype.forEach.call(old.attributes, function (a) {
                if (a.name !== 'type' && a.name.indexOf('data-cc-') !== 0) {
                    s.setAttribute(a.name, a.value);
                }
            });
            if (old.getAttribute('data-cc-type') === 'module') {
                s.type = 'module';
            }
            if (old.src) {
                // ponytail: ordre d'exécution garanti entre scripts externes relancés seulement ; les marqueurs (gtag, fbq…) tolèrent le décalage
                s.async = old.hasAttribute('async');
            } else {
                s.text = old.text;
            }
            old.parentNode.replaceChild(s, old);
        });

        var frames = document.querySelectorAll('iframe[data-cc-src]');
        Array.prototype.forEach.call(frames, function (f) {
            if (!allowedAll(f.getAttribute('data-cc-service'))) {
                return;
            }
            var box = f.previousElementSibling;
            if (box && box.className === 'cc-frame') {
                box.parentNode.removeChild(box);
            }
            f.style.display = '';
            f.setAttribute('src', f.getAttribute('data-cc-src'));
            f.removeAttribute('data-cc-src');
        });
    }

    /** Aperçu à la place d'une iframe en attente (vidéo, carte). */
    function placeholders() {
        var frames = document.querySelectorAll('iframe[data-cc-src]');
        Array.prototype.forEach.call(frames, function (f) {
            if (allowedAll(f.getAttribute('data-cc-service')) || (f.previousElementSibling && f.previousElementSibling.className === 'cc-frame')) {
                return;
            }
            var keys = f.getAttribute('data-cc-service').split(/\s+/);
            var names = keys.map(function (k) {
                return byKey[k] ? byKey[k].n : k;
            }).join(', ');
            var box = document.createElement('div');
            box.className = 'cc-frame';
            var w = f.getAttribute('width');
            var h = f.getAttribute('height');
            if (w) {
                box.style.width = /^\d+$/.test(w) ? w + 'px' : w;
            }
            if (h) {
                box.style.height = /^\d+$/.test(h) ? h + 'px' : h;
            }
            var p = document.createElement('p');
            p.textContent = cfg.text.frame.replace('%s', names);
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = cfg.text.allow;
            b.addEventListener('click', function () {
                keys.forEach(function (k) {
                    tac.setConsent(k, true);
                });
            });
            box.appendChild(p);
            box.appendChild(b);
            f.style.display = 'none';
            f.parentNode.insertBefore(box, f);
        });
    }

    /**
     * Efface les cookies d'un service refusé, posés sur le domaine de la boutique. « _ga_* » couvre
     * tout nom qui commence par « _ga_ ». Le domaine d'un cookie n'est pas lisible : on l'efface
     * pour l'hôte et pour chaque domaine parent (le navigateur ignore les suffixes publics).
     */
    function purge(key) {
        var names = byKey[key] && byKey[key].c;
        if (!names || !names.length) {
            return;
        }
        var host = location.hostname.split('.');
        document.cookie.split(';').forEach(function (pair) {
            var name = pair.split('=')[0].trim();
            var hit = names.some(function (n) {
                return n.charAt(n.length - 1) === '*' ? name.indexOf(n.slice(0, -1)) === 0 : name === n;
            });
            if (!hit) {
                return;
            }
            var gone = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
            document.cookie = gone;
            for (var i = 0; i < host.length - 1; i++) {
                document.cookie = gone + '; domain=.' + host.slice(i).join('.');
            }
        });
    }

    function gcmUpdate() {
        if (!cfg.gcm || typeof window.gtag !== 'function') {
            return;
        }
        var granted = {};
        cfg.services.forEach(function (s) {
            if (current[s.k] === true) {
                (s.g || []).forEach(function (sig) {
                    granted[sig] = true;
                });
            }
        });
        var update = {};
        SIGNALS.forEach(function (sig) {
            update[sig] = granted[sig] ? 'granted' : 'denied';
        });
        var json = JSON.stringify(update);
        if (json !== lastSignals) {
            lastSignals = json;
            window.gtag('consent', 'update', update);
        }
    }

    /** Relit l'état de tous les services ; prévient les modules dont un service a changé. */
    function refresh() {
        var changed = [];
        cfg.services.forEach(function (s) {
            var st = stored(s.k);
            if (st !== current[s.k]) {
                current[s.k] = st;
                changed.push(s.k);
            }
        });
        if (!changed.length) {
            return;
        }
        gcmUpdate();
        release();
        changed.forEach(function (k) {
            if (current[k] === false) {
                purge(k);
            }
            (listeners[k] || []).forEach(function (l) {
                call(current[k] === true ? l[0] : (current[k] === false ? l[1] : null));
            });
            document.dispatchEvent(new CustomEvent('coolconsent:updated', {detail: {service: k, allowed: current[k]}}));
        });
    }

    function call(fn) {
        if (typeof fn === 'function') {
            try {
                fn();
            } catch (e) {
                if (window.console) {
                    window.console.error(e);
                }
            }
        }
    }

    // -- Preuve : un identifiant aléatoire par visiteur, le choix envoyé après chaque décision
    function uid() {
        var m = document.cookie.match(/(?:^|;\s*)coolconsent_uid=([a-f0-9]{32})/);
        if (m) {
            return m[1];
        }
        var bytes = new Uint8Array(16);
        (window.crypto || window.msCrypto).getRandomValues(bytes);
        var id = Array.prototype.map.call(bytes, function (b) {
            return ('0' + b.toString(16)).slice(-2);
        }).join('');
        document.cookie = 'coolconsent_uid=' + id + '; max-age=' + (cfg.days * 86400) + '; path=/; samesite=lax' + (location.protocol === 'https:' ? '; secure' : '');
        return id;
    }

    var sendTimer = null;

    function send() {
        var allowed = [];
        var denied = [];
        cfg.services.forEach(function (s) {
            var st = stored(s.k);
            if (st === true) {
                allowed.push(s.k);
            } else if (st === false) {
                denied.push(s.k);
            }
        });
        if (!allowed.length && !denied.length) {
            return;
        }
        var body = JSON.stringify({uid: uid(), version: cfg.version, allowed: allowed, denied: denied});
        try {
            fetch(cfg.endpoint, {method: 'POST', credentials: 'same-origin', keepalive: true, headers: {'Content-Type': 'application/json'}, body: body});
        } catch (e) {
            // la preuve principale reste l'historique des versions de la bannière
        }
    }

    // tarteaucitron écrit son cookie service par service : on regroupe en un seul envoi
    document.addEventListener('tac.consent_updated', function () {
        refresh();
        clearTimeout(sendTimer);
        sendTimer = setTimeout(send, 400);
    });

    // -- Services déclarés à tarteaucitron
    cfg.services.forEach(function (s) {
        tac.services[s.k] = {
            key: s.k,
            type: s.t,
            name: esc(s.n),
            uri: s.u || '',
            needConsent: true,
            cookies: [],
            js: refresh,
            fallback: refresh
        };
        (tac.job = tac.job || []).push(s.k);
    });

    // « Continuer sans accepter » : vaut refus de tout (CNIL), et non simple fermeture
    window.addEventListener('tac.root_available', function () {
        var alert = document.getElementById('tarteaucitronAlertBig');
        if (alert && !document.getElementById('ccContinue')) {
            var b = document.createElement('button');
            b.type = 'button';
            b.id = 'ccContinue';
            b.textContent = cfg.text.close;
            b.addEventListener('click', function () {
                var deny = document.getElementById('tarteaucitronAllDenied2');
                if (deny) {
                    deny.click();
                } else {
                    tac.userInterface.respondAll(false);
                }
            });
            alert.insertBefore(b, alert.firstChild);
        }
        refresh();
    });

    // Un lien vers #coolconsent (pied de page, page de confidentialité) rouvre les choix
    document.addEventListener('click', function (e) {
        var a = e.target && e.target.closest ? e.target.closest('a[href$="#coolconsent"]') : null;
        if (a) {
            e.preventDefault();
            tac.userInterface.openPanel();
        }
    });

    // -- API publique
    var api = {
        has: function (key) {
            return stored(key);
        },
        on: function (key, allow, deny) {
            (listeners[key] = listeners[key] || []).push([allow, deny]);
            if (current[key] === true) {
                call(allow);
            } else if (current[key] === false) {
                call(deny);
            }
        },
        open: function () {
            tac.userInterface.openPanel();
        }
    };
    window.CoolConsent = api;

    // Dès le chargement : ce que le visiteur a déjà autorisé repart sans attendre l'affichage de la bannière
    // Un script resté actif après un retrait d'accord a pu réécrire ses cookies : on repasse au chargement
    cfg.services.forEach(function (s) {
        current[s.k] = stored(s.k);
        if (current[s.k] === false) {
            purge(s.k);
        }
    });
    gcmUpdate();
    release();
    placeholders();

    // Les modules inscrits avant ce script reçoivent le choix déjà enregistré (état lu juste au-dessus)
    var queue = Array.isArray(window.coolconsentReady) ? window.coolconsentReady : [];
    window.coolconsentReady = {push: function (fn) {
        call(function () {
            fn(api);
        });
    }};
    queue.forEach(window.coolconsentReady.push);

    if (!cfg.banner) {
        // Bannière coupée : rien ne s'affiche, et rien de ce qui attend un accord ne se charge.
        return;
    }

    tac.init({
        privacyUrl: cfg.privacyUrl,
        bodyPosition: 'top',
        hashtag: '#coolconsent',
        cookieName: 'coolconsent',
        orientation: cfg.orientation,
        groupServices: true,
        showDetailsOnClick: true,
        serviceDefaultState: 'wait',
        showAlertSmall: false,
        cookieslist: false,
        closePopup: false,
        showIcon: cfg.icon,
        iconPosition: 'BottomLeft',
        adblocker: false,
        DenyAllCta: true,
        AcceptAllCta: true,
        highPrivacy: true,
        alwaysNeedConsent: false,
        handleBrowserDNTRequest: false,
        removeCredit: false,
        moreInfoLink: true,
        useExternalCss: true,
        useExternalJs: true,
        mandatory: true,
        mandatoryCta: false,
        googleConsentMode: false,
        bingConsentMode: false,
        pianoConsentMode: false,
        piwikConsentMode: false,
        softConsentMode: false,
        dataLayer: false,
        serverSide: false,
        partnersList: false
    });
})();
