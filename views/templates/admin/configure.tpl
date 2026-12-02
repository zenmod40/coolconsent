{*
 * CoolConsent - Bannière cookies et consentement pour PrestaShop
 *
 * @author    ZM40 — Nicolas Michaud (Magic Garden)
 * @copyright 2026 Nicolas Michaud — ZM40 / Magic Garden
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 *}
<link rel="stylesheet" href="{$module_dir|escape:'html':'UTF-8'}views/css/zm40-common.css?v={$module_version|escape:'url'}">
<link rel="stylesheet" href="{$module_dir|escape:'html':'UTF-8'}views/css/coolconsent-admin.css?v={$module_version|escape:'url'}">

{* ===== En-tête de marque ===== *}
<div class="zm40-ah">
    <div class="zm40-ah-brand">
        <div>
            <h2>{$zm40_ah_name|escape:'html':'UTF-8'}</h2>
            <div class="zm40-ah-sub">{$zm40_ah_sub|escape:'html':'UTF-8'} &middot; v{$zm40_ah_version|escape:'html':'UTF-8'}</div>
        </div>
    </div>
    {if $zm40_ah_shop}<span class="zm40-ah-badge">{$zm40_ah_shop|escape:'html':'UTF-8'}</span>{/if}
</div>

{include file="module:coolconsent/views/templates/admin/_partials/zm40_update.tpl"}

{$cc_message nofilter}

<div class="cc-admin">
{assign var=s value=$cc_s}
<ul class="zm40-tabs" id="zm40-tabs">
    <li data-tab="banner"><i class="icon icon-comment"></i>{l s='Bannière' mod='coolconsent'}</li>
    <li data-tab="services"><i class="icon icon-list"></i>{l s='Services' mod='coolconsent'}</li>
    <li data-tab="scripts"><i class="icon icon-search"></i>{l s='Scripts détectés' mod='coolconsent'}</li>
    <li data-tab="proof"><i class="icon icon-file-text"></i>{l s='Preuves' mod='coolconsent'}</li>
    <li data-tab="guide"><i class="icon icon-book"></i>{l s='Guide' mod='coolconsent'}</li>
    <li data-tab="ecosystem"><i class="icon icon-th-large"></i>{l s='Modules ZM40' mod='coolconsent'}</li>
</ul>

{* ===== Onglet 1 : BANNIÈRE ===== *}
<div class="zm40-tab-content" data-content="banner">
<form method="post" action="{$cc_action|escape:'html':'UTF-8'}" class="panel">
    <input type="hidden" name="cc_tab" value="banner">
    <div class="panel-heading"><i class="icon-comment"></i> {l s='La bannière sur la boutique' mod='coolconsent'}</div>
    {if $cc_no_services}
        <div class="cc-alert cc-alert--info"><strong>{l s='La bannière ne s\'affiche pas pour l\'instant.' mod='coolconsent'}</strong> {l s='Aucun service soumis au consentement n\'a été relevé sur la boutique : il n\'y a rien à faire accepter aux visiteurs. Elle apparaîtra d\'elle-même dès qu\'un service sera ajouté (statistiques, publicité, vidéo…).' mod='coolconsent'}</div>
    {/if}

    <div class="cc-line">
        <div class="cc-line__label">
            <label for="cc-enabled">{l s='Afficher la bannière' mod='coolconsent'}</label>
            <small>{l s='Coupée, aucun service soumis au consentement ne se charge.' mod='coolconsent'}</small>
        </div>
        <input type="hidden" name="COOLCONSENT_ENABLED" value="0">
        <label class="cc-switch"><input type="checkbox" id="cc-enabled" name="COOLCONSENT_ENABLED" value="1" {if $s.COOLCONSENT_ENABLED}checked{/if}><span></span></label>
    </div>

    <div class="cc-line cc-line--block">
        <div class="cc-line__label">
            <span class="cc-line__title">{l s='Placement' mod='coolconsent'}</span>
            <small>{l s='Où la bannière apparaît à la première visite. Sur téléphone, la carte et la barre deviennent un panneau en bas de l\'écran.' mod='coolconsent'}</small>
        </div>
        <div class="cc-places">
            {foreach ['popup', 'bottom', 'middle'] as $p}
                <label class="cc-place{if $s.COOLCONSENT_PLACEMENT == $p} is-on{/if}">
                    <span class="cc-place__screen"><span class="cc-place__shape cc-place__shape--{$p|escape:'html':'UTF-8'}"></span></span>
                    <span class="cc-place__name"><input type="radio" name="COOLCONSENT_PLACEMENT" value="{$p|escape:'html':'UTF-8'}" {if $s.COOLCONSENT_PLACEMENT == $p}checked{/if}>
                        {if $p == 'popup'}{l s='Carte flottante' mod='coolconsent'}{elseif $p == 'bottom'}{l s='Barre en bas' mod='coolconsent'}{else}{l s='Fenêtre au centre' mod='coolconsent'}{/if}</span>
                </label>
            {/foreach}
        </div>
    </div>

    <div class="cc-line">
        <div class="cc-line__label">
            <label for="cc-color">{l s='Couleur des boutons' mod='coolconsent'}</label>
            <small>{l s='« Tout refuser » et « Tout accepter » prennent la même couleur : la CNIL demande qu\'ils aient le même poids.' mod='coolconsent'}</small>
        </div>
        <div class="cc-color">
            <input type="color" value="{$s.COOLCONSENT_COLOR|escape:'html':'UTF-8'}" aria-label="{l s='Choisir la couleur' mod='coolconsent'}" onchange="document.getElementById('cc-color').value=this.value">
            <input type="text" id="cc-color" name="COOLCONSENT_COLOR" class="form-control cc-w-sm" value="{$s.COOLCONSENT_COLOR|escape:'html':'UTF-8'}" pattern="#[0-9a-fA-F]{literal}{6}{/literal}">
        </div>
    </div>

    <div class="cc-line cc-line--block">
        <div class="cc-line__label">
            <span class="cc-line__title">{l s='Titre et message' mod='coolconsent'}</span>
            <small>{l s='Un texte par langue de la boutique. Laissés vides, la bannière affiche le texte standard traduit de tarteaucitron, sans titre.' mod='coolconsent'}</small>
        </div>
        <div class="cc-texts">
            {foreach $cc_langs as $lang}
                <div class="cc-text">
                    <span class="cc-iso">{$lang.iso_code|upper|escape:'html':'UTF-8'}</span>
                    <div class="cc-text__fields">
                        <input type="text" class="form-control" name="COOLCONSENT_TITLE_{$lang.id_lang|intval}" value="{$s.title[$lang.id_lang]|escape:'html':'UTF-8'}" maxlength="120" aria-label="{l s='Titre' mod='coolconsent'} {$lang.name|escape:'html':'UTF-8'}" placeholder="{l s='Titre' mod='coolconsent'}">
                        <textarea class="form-control" rows="3" name="COOLCONSENT_MESSAGE_{$lang.id_lang|intval}" maxlength="1000" aria-label="{l s='Message' mod='coolconsent'} {$lang.name|escape:'html':'UTF-8'}" placeholder="{l s='Message' mod='coolconsent'}">{$s.message[$lang.id_lang]|escape:'html':'UTF-8'}</textarea>
                    </div>
                </div>
            {/foreach}
        </div>
    </div>

    <div class="cc-line">
        <div class="cc-line__label">
            <label for="cc-cms">{l s='Page de confidentialité' mod='coolconsent'}</label>
            <small>{l s='Le lien affiché dans la bannière.' mod='coolconsent'}</small>
        </div>
        <select id="cc-cms" name="COOLCONSENT_CMS" class="form-control cc-w-md">
            <option value="0">{l s='Aucun lien' mod='coolconsent'}</option>
            {foreach $cc_cms_pages as $page}
                <option value="{$page.id_cms|intval}"{if $s.COOLCONSENT_CMS == $page.id_cms} selected{/if}>{$page.meta_title|escape:'html':'UTF-8'}</option>
            {/foreach}
        </select>
    </div>

    <div class="cc-line">
        <div class="cc-line__label">
            <label for="cc-months">{l s='Durée du choix du visiteur' mod='coolconsent'}</label>
            <small>{l s='La bannière revient après ce délai. La CNIL recommande 6 mois, pour l\'accord comme pour le refus.' mod='coolconsent'}</small>
        </div>
        <span class="cc-unit cc-w-sm"><input type="number" id="cc-months" name="COOLCONSENT_MONTHS" min="1" max="12" value="{$s.COOLCONSENT_MONTHS|intval}"><span>{l s='mois' mod='coolconsent'}</span></span>
    </div>

    <div class="cc-line">
        <div class="cc-line__label">
            <label for="cc-icon">{l s='Icône pour revenir sur son choix' mod='coolconsent'}</label>
            <small>{l s='Une petite icône en bas de page rouvre les choix. La loi demande que retirer son accord soit aussi simple que le donner. Sans l\'icône, mettez un lien vers #coolconsent dans le pied de page (voir le Guide).' mod='coolconsent'}</small>
        </div>
        <input type="hidden" name="COOLCONSENT_ICON" value="0">
        <label class="cc-switch"><input type="checkbox" id="cc-icon" name="COOLCONSENT_ICON" value="1" {if $s.COOLCONSENT_ICON}checked{/if}><span></span></label>
    </div>

    <div class="cc-line">
        <div class="cc-line__label">
            <label for="cc-gcm">{l s='Transmettre le choix à Google' mod='coolconsent'}</label>
            <small>{l s='Google Ads, Google Analytics et Google Tag Manager respectent le choix du visiteur (Consent Mode v2). Rien à régler côté Google.' mod='coolconsent'}</small>
        </div>
        <input type="hidden" name="COOLCONSENT_GCM" value="0">
        <label class="cc-switch"><input type="checkbox" id="cc-gcm" name="COOLCONSENT_GCM" value="1" {if $s.COOLCONSENT_GCM}checked{/if}><span></span></label>
    </div>

    <div class="panel-footer">
        <button type="submit" name="submitCcBanner" class="btn btn-default pull-right"><i class="process-icon-save"></i> {l s='Enregistrer' mod='coolconsent'}</button>
    </div>
</form>
</div>

{* ===== Onglet 2 : SERVICES ===== *}
<div class="zm40-tab-content" data-content="services">
<form method="post" action="{$cc_action|escape:'html':'UTF-8'}" class="panel">
    <input type="hidden" name="cc_tab" value="services">
    <div class="panel-heading"><i class="icon-list"></i> {l s='Services présentés au visiteur' mod='coolconsent'}</div>
    <p class="cc-intro">{l s='Ce que le visiteur voit en cliquant sur « Personnaliser » : chaque service, rangé par catégorie, qu\'il peut autoriser ou refuser. La liste se remplit seule avec les scripts trouvés sur la boutique et les modules compatibles.' mod='coolconsent'}</p>
    {if $cc_services|@count}
        <div class="cc-scroll">
        <table class="cc-table">
            <thead><tr>
                <th>{l s='Service' mod='coolconsent'}</th>
                <th>{l s='Catégorie' mod='coolconsent'}</th>
                <th>{l s='Origine' mod='coolconsent'}</th>
                <th>{l s='Confidentialité' mod='coolconsent'}</th>
            </tr></thead>
            <tbody>
            {foreach $cc_services as $row}
                <tr>
                    <td>
                        {if $row.custom}
                            <input type="text" class="form-control cc-w-sm" name="cc_name[{$row.key|escape:'html':'UTF-8'}]" value="{$row.name|escape:'html':'UTF-8'}" maxlength="128" aria-label="{l s='Nom affiché' mod='coolconsent'}">
                        {else}
                            <strong>{$row.name|escape:'html':'UTF-8'}</strong>
                        {/if}
                    </td>
                    <td>{$row.category|escape:'html':'UTF-8'}</td>
                    <td class="cc-muted">{$row.source|escape:'html':'UTF-8'}</td>
                    <td>{if $row.policy}<a href="{$row.policy|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Voir' mod='coolconsent'}</a>{else}<span class="cc-muted">&mdash;</span>{/if}</td>
                </tr>
            {/foreach}
            </tbody>
        </table>
        </div>
    {else}
        <p class="cc-empty">{l s='Aucun service pour le moment. Ouvrez quelques pages de la boutique : CoolConsent relève les scripts au fil des visites.' mod='coolconsent'}</p>
    {/if}
    <div class="panel-footer">
        <button type="submit" name="submitCcServices" class="btn btn-default pull-right"><i class="process-icon-save"></i> {l s='Enregistrer' mod='coolconsent'}</button>
    </div>
</form>
</div>

{* ===== Onglet 3 : SCRIPTS DÉTECTÉS ===== *}
<div class="zm40-tab-content" data-content="scripts">
    {if $cc_others|@count}
        <div class="cc-alert cc-alert--warn"><strong>{l s='Un autre bandeau de consentement est présent :' mod='coolconsent'} {foreach $cc_others as $o}{$o|escape:'html':'UTF-8'}{if !$o@last}, {/if}{/foreach}.</strong> {l s='Deux bannières à la fois perdent le visiteur : gardez-en une seule.' mod='coolconsent'}</div>
    {/if}
    {assign var=unknown value=0}
    {foreach $cc_rows as $row}{if !$row.category}{assign var=unknown value=$unknown+1}{/if}{/foreach}
    {if $unknown == 1}
        <div class="cc-alert cc-alert--warn"><strong>{l s='1 script n\'est pas classé.' mod='coolconsent'}</strong> {l s='Il se charge sans attendre l\'accord du visiteur. Choisissez sa catégorie.' mod='coolconsent'}</div>
    {elseif $unknown > 1}
        <div class="cc-alert cc-alert--warn"><strong>{l s='%d scripts ne sont pas classés.' sprintf=[$unknown] mod='coolconsent'}</strong> {l s='Ils se chargent sans attendre l\'accord du visiteur. Choisissez leur catégorie.' mod='coolconsent'}</div>
    {/if}

<form method="post" action="{$cc_action|escape:'html':'UTF-8'}" class="panel">
    <input type="hidden" name="cc_tab" value="scripts">
    <div class="panel-heading"><i class="icon-search"></i> {l s='Scripts tiers trouvés sur la boutique' mod='coolconsent'}</div>
    <p class="cc-intro">{l s='Relevés pendant la navigation des visiteurs : chaque script ou contenu chargé depuis un autre site que la boutique. Les services connus sont classés d\'office ; vous pouvez changer leur catégorie.' mod='coolconsent'}</p>
    {if $cc_rows|@count}
        <div class="cc-scroll">
        <table class="cc-table">
            <thead><tr>
                <th>{l s='Service' mod='coolconsent'}</th>
                <th>{l s='Ajouté par' mod='coolconsent'}</th>
                <th class="cc-col-cat">{l s='Catégorie' mod='coolconsent'}</th>
                <th class="cc-col-effect">{l s='Effet sur la vitrine' mod='coolconsent'}</th>
            </tr></thead>
            <tbody>
            {foreach $cc_rows as $row}
                <tr>
                    <td><strong>{$row.name|escape:'html':'UTF-8'}</strong><div class="cc-muted cc-small">{$row.host|escape:'html':'UTF-8'}</div></td>
                    <td>{$row.by|escape:'html':'UTF-8'}</td>
                    <td>
                        <select name="cc_cat[{$row.host|escape:'html':'UTF-8'}]" class="form-control{if !$row.category} cc-select--warn{/if}" aria-label="{l s='Catégorie' mod='coolconsent'} {$row.host|escape:'html':'UTF-8'}">
                            <option value="">{l s='À classer' mod='coolconsent'}</option>
                            {foreach $cc_categories as $key => $label}
                                <option value="{$key|escape:'html':'UTF-8'}"{if $row.category == $key} selected{/if}>{$label|escape:'html':'UTF-8'}</option>
                            {/foreach}
                        </select>
                    </td>
                    <td><span class="cc-effect cc-effect--{$row.effect[0]|escape:'html':'UTF-8'}">{$row.effect[1]|escape:'html':'UTF-8'}</span></td>
                </tr>
            {/foreach}
            </tbody>
        </table>
        </div>
        <p class="cc-muted cc-small">{l s='Les modules qui savent parler à CoolConsent déclarent eux-mêmes leurs services : rien à faire pour eux.' mod='coolconsent'}</p>
    {else}
        <p class="cc-empty">{l s='Aucun script tiers relevé pour l\'instant. Ouvrez la page d\'accueil, une catégorie et une fiche produit de la boutique, puis revenez ici.' mod='coolconsent'}</p>
    {/if}
    <div class="panel-footer">
        <button type="submit" name="submitCcScripts" class="btn btn-default pull-right"><i class="process-icon-save"></i> {l s='Enregistrer' mod='coolconsent'}</button>
        <button type="submit" name="submitCcClearSeen" class="btn btn-default" onclick="return confirm('{l s='Vider le relevé ? Les classements que vous avez faits sont conservés.' mod='coolconsent' js=1}');"><i class="process-icon-eraser"></i> {l s='Vider le relevé' mod='coolconsent'}</button>
    </div>
</form>
</div>

{* ===== Onglet 4 : PREUVES ===== *}
<div class="zm40-tab-content" data-content="proof">
    <div class="cc-tiles">
        <div class="cc-tile"><span>{l s='Choix enregistrés' mod='coolconsent'}</span><strong>{$cc_stats.total|intval}</strong><small>{l s='30 derniers jours' mod='coolconsent'}</small></div>
        <div class="cc-tile"><span>{l s='Tout accepté' mod='coolconsent'}</span><strong>{if $cc_stats.total}{$cc_stats.accept|intval} %{else}&mdash;{/if}</strong><small>{l s='30 derniers jours' mod='coolconsent'}</small></div>
        <div class="cc-tile"><span>{l s='Tout refusé' mod='coolconsent'}</span><strong>{if $cc_stats.total}{$cc_stats.deny|intval} %{else}&mdash;{/if}</strong><small>{l s='30 derniers jours' mod='coolconsent'}</small></div>
        <div class="cc-tile"><span>{l s='Choix personnalisé' mod='coolconsent'}</span><strong>{if $cc_stats.total}{$cc_stats.partial|intval} %{else}&mdash;{/if}</strong><small>{l s='30 derniers jours' mod='coolconsent'}</small></div>
    </div>

    <form method="post" action="{$cc_action|escape:'html':'UTF-8'}" class="panel">
        <input type="hidden" name="cc_tab" value="proof">
        <div class="panel-heading"><i class="icon-file-text"></i> {l s='Versions de la bannière' mod='coolconsent'}</div>
        <div class="cc-head-row">
            <p class="cc-intro">{l s='Chaque changement de la bannière crée une version datée, avec une empreinte de son code. C\'est ce que la CNIL demande de pouvoir montrer en cas de contrôle.' mod='coolconsent'}</p>
            <div class="cc-buttons">
                <button type="submit" name="ccDownloadProof" class="btn btn-default"><i class="icon-download"></i> {l s='Télécharger le dossier de preuve' mod='coolconsent'}</button>
                <button type="submit" name="ccDownloadChoices" class="btn btn-default"><i class="icon-download"></i> {l s='Exporter les choix (CSV)' mod='coolconsent'}</button>
            </div>
        </div>
        <div class="cc-scroll">
        <table class="cc-table">
            <thead><tr>
                <th class="cc-col-num">{l s='Version' mod='coolconsent'}</th>
                <th class="cc-col-date">{l s='Mise en ligne' mod='coolconsent'}</th>
                <th class="cc-col-who">{l s='Par' mod='coolconsent'}</th>
                <th>{l s='Ce qui a changé' mod='coolconsent'}</th>
            </tr></thead>
            <tbody>
            {foreach $cc_versions as $v}
                <tr>
                    <td><strong>{$v.id_version|intval}</strong></td>
                    <td>{$v.date_add|date_format:'%d/%m/%Y %H:%M'|escape:'html':'UTF-8'}</td>
                    <td>{$v.author|escape:'html':'UTF-8'}</td>
                    <td>{foreach $v.changes as $c}{$c|escape:'html':'UTF-8'}{if !$c@last}<br>{/if}{/foreach}</td>
                </tr>
            {/foreach}
            </tbody>
        </table>
        </div>
    </form>

    <form method="post" action="{$cc_action|escape:'html':'UTF-8'}" class="panel">
        <input type="hidden" name="cc_tab" value="proof">
        <div class="cc-line">
            <div class="cc-line__label">
                <label for="cc-keep">{l s='Conserver les choix des visiteurs' mod='coolconsent'}</label>
                <small>{l s='Une ligne par visiteur : un identifiant aléatoire, la date, la version de la bannière, les services acceptés. Ni adresse IP, ni navigateur. Effacée passé ce délai.' mod='coolconsent'}</small>
            </div>
            <span class="cc-unit cc-w-sm"><input type="number" id="cc-keep" name="COOLCONSENT_KEEP" min="1" max="36" value="{$s.COOLCONSENT_KEEP|intval}"><span>{l s='mois' mod='coolconsent'}</span></span>
        </div>
        <div class="panel-footer">
            <button type="submit" name="submitCcProof" class="btn btn-default pull-right"><i class="process-icon-save"></i> {l s='Enregistrer' mod='coolconsent'}</button>
        </div>
    </form>
    <p class="cc-muted cc-later">{l s='À venir : conservation des preuves chez un tiers (ZM40) et contrôle automatique des traceurs posés avant l\'accord.' mod='coolconsent'}</p>
</div>

{* ===== Onglet 5 : GUIDE ===== *}
<div class="zm40-tab-content" data-content="guide">
    <div class="panel cc-guide">
        <h3><i class="icon icon-book"></i> {l s='Guide' mod='coolconsent'} <small>CoolConsent v{$module_version|escape:'html':'UTF-8'}</small></h3>

        <h4>{l s='Ce que fait CoolConsent' mod='coolconsent'}</h4>
        <p>{l s='Avant que la page parte vers le visiteur, CoolConsent repère les scripts et les contenus des services qui déposent des cookies (Google Analytics, pixel Meta, TikTok, vidéos YouTube…), quel que soit le module ou le thème qui les a ajoutés. Il les met en attente et ne les lance qu\'une fois le service autorisé par le visiteur. Les paiements, la sécurité et le fonctionnement de la boutique ne sont jamais bloqués.' mod='coolconsent'}</p>
        <p>{l s='La bannière repose sur tarteaucitron.js, une bibliothèque française libre, avec un habillage conforme aux règles de la CNIL : refuser est aussi simple qu\'accepter, « Continuer sans accepter » vaut refus, et le choix est gardé le temps que vous réglez.' mod='coolconsent'}</p>

        <h4>{l s='Mise en route' mod='coolconsent'}</h4>
        <ol>
            <li>{l s='Ouvrez quelques pages de la boutique (accueil, catégorie, fiche produit, panier) pour que CoolConsent relève les scripts.' mod='coolconsent'}</li>
            <li>{l s='Dans l\'onglet Scripts détectés, classez les scripts marqués « À classer ». Un script non classé se charge sans attendre.' mod='coolconsent'}</li>
            <li>{l s='Si un autre bandeau de consentement est signalé, désactivez-le : deux bannières à la fois perdent le visiteur.' mod='coolconsent'}</li>
            <li>{l s='Choisissez la page de confidentialité dans l\'onglet Bannière.' mod='coolconsent'}</li>
        </ol>

        <h4>{l s='Laisser le visiteur revenir sur son choix' mod='coolconsent'}</h4>
        <p>{l s='L\'icône en bas de page rouvre les choix. Vous pouvez aussi ajouter un lien n\'importe où, par exemple dans le pied de page ou la page de confidentialité :' mod='coolconsent'} <code>&lt;a href="#coolconsent"&gt;{l s='Gérer mes cookies' mod='coolconsent'}&lt;/a&gt;</code></p>

        <h4>{l s='Google Tag Manager et Consent Mode' mod='coolconsent'}</h4>
        <p>{l s='Google Tag Manager se charge tout de suite : ce sont les balises à l\'intérieur qui obéissent au choix du visiteur, grâce à Consent Mode v2. Dans GTM, vérifiez que vos balises non Google (pixel Meta, TikTok…) ont bien une condition de consentement, sinon elles partent sans attendre.' mod='coolconsent'}</p>

        <h4>{l s='Limites à connaître' mod='coolconsent'}</h4>
        <ul>
            <li>{l s='CoolConsent voit les scripts présents dans la page. Un script qui en charge un autre plus tard (un chat, un widget) n\'est repéré que par son premier script : classez celui-ci.' mod='coolconsent'}</li>
            <li>{l s='Un service refusé après avoir été accepté s\'arrête au rechargement de la page.' mod='coolconsent'}</li>
        </ul>

        <h4>{l s='Pour les développeurs de modules' mod='coolconsent'}</h4>
        <p>{l s='Un module peut déclarer ses services avec le hook actionCoolConsentRegisterServices et attendre l\'accord du visiteur dans le navigateur :' mod='coolconsent'}</p>
<pre>public function hookActionCoolConsentRegisterServices()
{
    return [['key' => 'monmodule', 'name' => 'Mon service', 'category' => 'analytics',
        'policy_url' => 'https://exemple.fr/confidentialite']];
}

&lt;script type="text/plain" data-cc-service="monmodule"&gt;demarrer();&lt;/script&gt;

(window.coolconsentReady = window.coolconsentReady || []).push(function (CoolConsent) {
    CoolConsent.on('monmodule', demarrer, arreter);
});</pre>
        <p class="cc-muted">{l s='Catégories possibles : analytics, ads, social, media, support, necessary. Sans CoolConsent, window.CoolConsent n\'existe pas : votre module garde son comportement habituel.' mod='coolconsent'}</p>
        <p class="cc-muted">{l s='Un script marqué data-cc-linked="cle" n\'est pas bloqué : le module gère lui-même le choix du visiteur avec CoolConsent.on, et le service reste dans la bannière.' mod='coolconsent'}</p>
    </div>
</div>

{* ===== Onglet 6 : MODULES ZM40 ===== *}
<div class="zm40-tab-content" data-content="ecosystem">
    {include file="module:coolconsent/views/templates/admin/_partials/zm40_modules.tpl"}
    {if !isset($zm40_modules) || !$zm40_modules|@count}<div class="panel"><p style="margin:0">{l s='Aucun module à afficher pour le moment.' mod='coolconsent'}</p></div>{/if}
    <form method="post" action="{$cc_action|escape:'html':'UTF-8'}" class="panel">
        <input type="hidden" name="cc_tab" value="ecosystem">
        <div class="cc-line">
            <div class="cc-line__label">
                <label for="cc-net">{l s='Vérifier les mises à jour et actualiser la liste des modules ZM40' mod='coolconsent'}</label>
                <small>{l s='Une fois par jour au plus, une requête anonyme vers zm40.com met la liste à jour et GitHub donne la dernière version. Désactivé, la liste reste affichée telle quelle. Aucune donnée de la boutique n\'est transmise.' mod='coolconsent'}</small>
            </div>
            <input type="hidden" name="ZM40_NET_ENABLED" value="0">
            <label class="cc-switch"><input type="checkbox" id="cc-net" name="ZM40_NET_ENABLED" value="1" {if $zm40_net_enabled}checked{/if}><span></span></label>
        </div>
        <div class="panel-footer">
            <button type="submit" name="submitCcNet" class="btn btn-default pull-right"><i class="process-icon-save"></i> {l s='Enregistrer' mod='coolconsent'}</button>
        </div>
    </form>
</div>
</div>

{include file="module:coolconsent/views/templates/admin/_partials/zm40_panel.tpl"}
{include file="module:coolconsent/views/templates/admin/_partials/zm40_footer.tpl"}

<script>
(function () {
    var tabs = document.querySelectorAll('#zm40-tabs li');
    var contents = document.querySelectorAll('.zm40-tab-content');
    function ouvrir(cible) {
        var li = document.querySelector('#zm40-tabs li[data-tab="' + cible + '"]');
        var pane = document.querySelector('.zm40-tab-content[data-content="' + cible + '"]');
        if (!li || !pane) { return false; }
        tabs.forEach(function (x) { x.classList.remove('is-active'); });
        contents.forEach(function (x) { x.classList.remove('is-active'); });
        li.classList.add('is-active');
        pane.classList.add('is-active');
        try { sessionStorage.setItem('zm40_coolconsent_tab', cible); } catch (e) {}
        return true;
    }
    tabs.forEach(function (li) {
        li.addEventListener('click', function () { ouvrir(li.getAttribute('data-tab')); });
    });
    var garde = '';
    try { garde = sessionStorage.getItem('zm40_coolconsent_tab') || ''; } catch (e) {}
    ouvrir('{$cc_tab|escape:'javascript':'UTF-8'}' || garde || 'banner') || ouvrir('banner');

    document.querySelectorAll('.cc-place input').forEach(function (r) {
        r.addEventListener('change', function () {
            document.querySelectorAll('.cc-place').forEach(function (p) { p.classList.toggle('is-on', p.contains(r) && r.checked); });
        });
    });
})();
</script>
