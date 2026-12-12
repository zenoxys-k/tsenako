<?php
/**
 * Styles et script communs ajoutés par ce gabarit (fil d'Ariane, filtres, graphique, notification,
 * double envoi). Le nonce CSP autorise ce bloc sans ouvrir la politique de sécurité.
 * @var string $nonce
 */
?>
<style nonce="<?= e($nonce) ?>">
.breadcrumb { margin: 0 0 1rem; font-size: .875rem; }
.breadcrumb ol { display: flex; flex-wrap: wrap; gap: .25rem; list-style: none; margin: 0; padding: 0; }
.breadcrumb li + li::before { content: "›"; margin-right: .25rem; opacity: .6; }
.breadcrumb [aria-current="page"] { font-weight: 600; }
.notice { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; margin: 0 0 1rem; padding: .625rem .875rem; border: 1px solid currentColor; border-radius: .5rem; }
.notice .icon { width: 1.25rem; height: 1.25rem; flex: none; }
.notice form { margin: 0; }
.filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .75rem 1rem; margin: 0 0 1rem; }
.filters .field { margin: 0; }
.filters input[type="search"] { min-width: 14rem; }
.filters .check { display: flex; align-items: center; gap: .375rem; padding-bottom: .5rem; }
.th-sort { color: inherit; text-decoration: none; white-space: nowrap; }
.th-sort:hover, .th-sort:focus-visible { text-decoration: underline; }
.sort-mark { margin-left: .25rem; }
.error-summary { margin: 0 0 1rem; padding: .75rem 1rem; border: 2px solid currentColor; border-radius: .5rem; }
.error-summary ul { margin: .25rem 0 0; padding-left: 1.25rem; }
.history { list-style: none; margin: 0; padding: 0; }
.history li { padding: .5rem 0; border-top: 1px solid rgba(128,128,128,.3); }
.history li:first-child { border-top: 0; }
.history small { display: block; opacity: .75; }
.chart { width: 100%; max-width: 36rem; height: auto; }
.chart text { fill: currentColor; font-size: 13px; }
.chart .bar-ok { fill: #2f855a; } .chart .bar-low { fill: #c27803; } .chart .bar-out { fill: #c53030; }
.period { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin: 0 0 1rem; }
.period a { padding: .25rem .75rem; border: 1px solid currentColor; border-radius: 2rem; text-decoration: none; }
.period a[aria-current="true"] { font-weight: 700; text-decoration: underline; }
.source { font-size: .8125rem; opacity: .8; }
/* Alertes : l'icône et le mot « Stock bas » / « Commandes en retard » portent le sens ; la bordure n'est qu'un renfort. */
.alerts { list-style: none; margin: 0 0 1.5rem; padding: 0; display: grid; gap: .5rem; }
.alert { padding: .5rem .75rem; border: 1px solid currentColor; border-left-width: .375rem; border-radius: .25rem; }
.alert-ok { opacity: .85; }
.btn[disabled], button[disabled] { opacity: .6; cursor: progress; }
[hidden] { display: none !important; }
/* Le sens d'un message est dit par une icône et un mot, pas seulement par la couleur (libellé dans la langue choisie). */
.flash-success::before { content: <?= json_encode(t('flash.success') . ' ', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>; font-weight: 700; }
.flash-error::before { content: <?= json_encode(t('flash.error') . ' ', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>; font-weight: 700; }
.flash-info::before { content: <?= json_encode(t('flash.info') . ' ', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>; font-weight: 700; }
.error::before, strong[role="alert"]::before { content: "⚠ "; }
.lines { border: 0; margin: 0 0 1rem; padding: 0; }
.lines legend { font-weight: 600; margin-bottom: .5rem; }
.line-row { display: flex; flex-wrap: wrap; gap: .75rem; align-items: flex-start; margin: 0 0 .75rem; padding-bottom: .75rem; border-bottom: 1px solid rgba(128,128,128,.3); }
.line-row .field { margin: 0; }
.line-row .field-product { flex: 1 1 18rem; }
.line-row .field-qty { flex: 0 1 9rem; }
.badge-cancelled { border: 1px solid currentColor; opacity: .85; }
.row-cancelled td, .row-cancelled th { opacity: .65; text-decoration: line-through; }
.row-cancelled td:last-child, .row-cancelled td:nth-last-child(2) { text-decoration: none; }
.trade-sum { margin: 0 0 1rem; }
.trade-sum span { display: block; font-size: .875rem; opacity: .8; }
.chart .axis { fill: currentColor; font-size: 11px; opacity: .75; }
.chart .bar-sales { fill: #2b6cb0; }
/* Étape 4 : perte de connexion. Icône + texte, jamais la couleur seule. */
.net-status { position: sticky; top: 0; z-index: 50; margin: 0; padding: .5rem 1rem; border-bottom: 2px solid currentColor; background: Canvas; color: CanvasText; font-weight: 600; }
.net-status::before { content: "⚠ "; }
.net-status[data-state="online"]::before { content: "✔ "; }
.net-error { margin: 0 0 1rem; padding: .75rem 1rem; border: 2px solid currentColor; border-radius: .5rem; }
.net-error p { margin: 0 0 .5rem; }
.net-error p::before { content: "⚠ "; }
.stock-alert { margin: .75rem 0 0; padding: .5rem .75rem; border: 1px solid currentColor; border-left-width: .375rem; border-radius: .25rem; font-size: .875rem; }
</style>
<script nonce="<?= e($nonce) ?>">
(function () {
    // Textes dans la langue de l'utilisateur (app/lang/*.php).
    var M = <?= json_encode([
        'offline' => t('net.offline'), 'online_again' => t('net.online_again'), 'failed' => t('net.failed'),
        'timeout' => t('net.timeout'), 'retry' => t('net.retry'), 'sending' => t('net.sending'),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var TIMEOUT_MS = 20000;
    var lastPath = location.pathname + location.search;
    var recoverTimer = null;

    // ---------- Étape 4 : état en ligne / hors ligne ----------
    function refreshBanner(recovered) {
        var banner = document.getElementById('net-status');
        if (!banner) { return; }
        clearTimeout(recoverTimer);
        if (!navigator.onLine) {
            banner.textContent = M.offline; banner.dataset.state = 'offline'; banner.hidden = false;
        } else if (recovered) {
            banner.textContent = M.online_again; banner.dataset.state = 'online'; banner.hidden = false;
            recoverTimer = setTimeout(function () { banner.hidden = true; }, 8000);
        } else {
            banner.hidden = true;
        }
    }
    window.addEventListener('offline', function () { refreshBanner(false); });
    window.addEventListener('online', function () {
        refreshBanner(true);
        // Les formulaires restés en échec : on dit qu'on peut réessayer (le nouvel essai reste un clic de l'utilisateur).
        document.querySelectorAll('.net-error p').forEach(function (p) { p.textContent = M.online_again; });
    });
    document.addEventListener('DOMContentLoaded', function () { refreshBanner(false); });

    // ---------- Envoi d'un formulaire POST ----------
    // Le navigateur remplace la page entière quand le réseau coupe : la saisie serait perdue. On envoie donc
    // avec fetch ; en cas d'échec la page (et la saisie) reste là, avec un message et « Réessayer ».
    // Le même identifiant de demande (_request_id) est renvoyé à chaque essai : le serveur évite les doublons.
    function setBusy(form, busy) {
        var label = form.dataset.loading || M.sending;
        form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (button) {
            if (busy) {
                button.setAttribute('aria-busy', 'true');
                if (!button.classList.contains('link')) { button.dataset.label = button.textContent; button.textContent = label; }
                button.disabled = true;
            } else {
                button.disabled = false; button.removeAttribute('aria-busy');
                if (button.dataset.label) { button.textContent = button.dataset.label; delete button.dataset.label; }
            }
        });
    }

    function fail(form, submitter, reason) {
        delete form.dataset.sent;
        setBusy(form, false);
        var box = form.querySelector('.net-error');
        if (!box) {
            box = document.createElement('div');
            box.className = 'net-error'; box.setAttribute('role', 'alert'); box.tabIndex = -1;
            form.insertBefore(box, form.firstChild);
        }
        box.textContent = '';
        var text = document.createElement('p');
        text.textContent = M[reason] || M.failed;
        var retry = document.createElement('button');
        retry.type = 'button'; retry.className = 'btn'; retry.textContent = M.retry;
        retry.addEventListener('click', function () { send(form, submitter); });
        box.appendChild(text); box.appendChild(retry);
        box.focus();
        refreshBanner(false);
    }

    function showPage(response, html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        if (!doc.body || !doc.body.firstElementChild) { throw new Error('empty page'); }
        document.title = doc.title;
        if (doc.documentElement.lang) { document.documentElement.lang = doc.documentElement.lang; }
        document.body.className = doc.body.className;
        document.body.innerHTML = doc.body.innerHTML;
        if (response.url && response.url !== location.href) { history.pushState(null, '', response.url); }
        lastPath = location.pathname + location.search;
        window.scrollTo(0, 0);
        refreshBanner(false);
        var target = document.querySelector('.error-summary, .error, [role="alert"], main h1');
        if (target) { target.tabIndex = -1; target.focus({ preventScroll: true }); }
    }

    function send(form, submitter) {
        var old = form.querySelector('.net-error');
        if (old) { old.remove(); }
        if (form.dataset.sent === '1') { return; }
        if (!navigator.onLine) { fail(form, submitter, 'offline'); return; }
        var data;
        try { data = new URLSearchParams(new FormData(form, submitter || undefined)); }
        catch (error) { data = new URLSearchParams(new FormData(form)); }
        form.dataset.sent = '1';
        setBusy(form, true);

        var controller = window.AbortController ? new AbortController() : null;
        var timedOut = false;
        var timer = setTimeout(function () { timedOut = true; if (controller) { controller.abort(); } }, TIMEOUT_MS);
        fetch(form.getAttribute('action') || location.href, {
            method: 'POST', body: data, credentials: 'same-origin', redirect: 'follow',
            headers: { 'X-Requested-With': 'fetch-form', 'Accept': 'text/html' },
            signal: controller ? controller.signal : undefined
        }).then(function (response) {
            return response.text().then(function (html) { return { response: response, html: html }; });
        }).then(function (result) {
            clearTimeout(timer);
            if ([502, 503, 504].indexOf(result.response.status) !== -1) { fail(form, submitter, 'failed'); return; }
            try { showPage(result.response, result.html); }
            catch (error) { window.location.assign(result.response.url || location.href); }
        }, function () {
            clearTimeout(timer);
            fail(form, submitter, timedOut ? 'timeout' : 'failed');
        });
    }

    document.addEventListener('submit', function (event) {
        if (event.defaultPrevented) { return; }
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') { return; }
        if (form.dataset.sent === '1') { event.preventDefault(); return; }
        if (!window.fetch || !window.URLSearchParams || !window.FormData) {
            // Très vieux navigateur : envoi classique, mais un seul clic.
            form.dataset.sent = '1';
            setTimeout(function () { setBusy(form, true); }, 0);
            return;
        }
        event.preventDefault();
        send(form, event.submitter || null);
    });
    // Retour/avance du navigateur après un envoi : on recharge la page réelle de cette adresse.
    window.addEventListener('popstate', function () {
        if (location.pathname + location.search !== lastPath) { location.reload(); }
    });

    // Vente / achat : « Ajouter une ligne » copie le gabarit (sans JavaScript, les lignes déjà affichées suffisent).
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-add-line]').forEach(function (button) { button.hidden = false; });
    });
    document.addEventListener('click', function (event) {
        var button = event.target instanceof Element ? event.target.closest('[data-add-line]') : null;
        var box = document.getElementById('lines');
        var template = document.getElementById('line-template');
        if (!button || !box || !template) { return; }
        var next = box.querySelectorAll('.line-row').length;
        var max = parseInt(box.dataset.max || '20', 10);
        if (next >= max) { button.hidden = true; return; }
        box.insertAdjacentHTML('beforeend', template.innerHTML.split('__INDEX__').join(String(next)));
        if (next + 1 >= max) { button.hidden = true; }
        var field = box.querySelector('.line-row:last-child select');
        if (field) { field.focus(); }
    });
    // Retour arrière du navigateur : on réactive les formulaires.
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) { return; }
        document.querySelectorAll('form[data-sent]').forEach(function (form) {
            delete form.dataset.sent;
            setBusy(form, false);
        });
        refreshBanner(false);
    });
})();
</script>
