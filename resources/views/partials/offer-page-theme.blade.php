{{--
    Habillage des fiches « offre réservable » (activité de loisirs, offre de transport) : préfixe ox-.
    À inclure après partials.booking-page-theme. Présentation seulement : les formulaires tp-* restent tels quels.
    Comportements (script en bas) :
      - onglets de sections [data-ox-tabs] qui suivent le défilement ;
      - barre mobile [data-ox-bar] (prix + Réserver) masquée quand le module #reserver est à l'écran.
--}}
<style>
    /* En-tête */
    .ox-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin-bottom: 20px; }
    .ox-head .hx-title { margin-bottom: 0; }
    .ox-where { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 16px; margin: 10px 0 0; font-size: 14.5px; color: #333333; }
    .ox-where a, .ox-where span { display: inline-flex; align-items: center; gap: 7px; }
    .ox-where a { color: #111111; font-weight: 600; text-decoration: underline; text-decoration-color: #8AA99B; text-underline-offset: 3px; }
    .ox-where a:hover { color: #B85600; }
    .ox-where i { color: #EB6E00; font-size: 15px; }
    .ox-head__side { display: flex; gap: 8px; flex: none; }

    /* Bande d'informations clés */
    .ox-keys { display: grid; grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr); margin: 0 0 8px; padding: 0; list-style: none; background: #fff; border: 1px solid #C3DACD; border-radius: 22px; }
    .ox-keys li { display: flex; align-items: center; gap: 12px; min-width: 0; padding: 16px 18px; }
    .ox-keys li + li { border-left: 1px solid #C3DACD; }
    .ox-keys i { flex: none; width: 42px; height: 42px; border-radius: 13px; background: #E6F0EA; color: #EB6E00; display: inline-flex; align-items: center; justify-content: center; font-size: 18px; }
    .ox-keys small { display: block; font-size: 11.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #557466; }
    .ox-keys b { display: block; font-size: 14.5px; font-weight: 700; line-height: 1.35; color: #111111; }
    .ox-keys li.is-ok i { background: #E6F0EA; color: #006B3F; }
    .ox-keys li.is-ok b { color: #006B3F; }

    /* Onglets de sections */
    .ox-tabs { position: sticky; top: 76px; z-index: 15; display: flex; gap: 4px; margin: 26px 0 0; padding: 6px 0; overflow-x: auto; scrollbar-width: none; background: #E6F0EA; border-bottom: 1px solid #C3DACD; }
    .ox-tabs::-webkit-scrollbar { display: none; }
    .ox-tabs a { flex: none; padding: 9px 14px; border-radius: 10px; font-size: 14px; font-weight: 600; color: #557466; text-decoration: none; white-space: nowrap; transition: background .15s ease, color .15s ease; }
    .ox-tabs a:hover { background: #C3DACD; color: #111111; }
    .ox-tabs a.is-active { color: #111111; background: #fff; box-shadow: inset 0 -2px 0 #EB6E00; }
    .ox-tabs a:focus-visible { outline: 3px solid #EB6E00; outline-offset: 1px; }
    .ox-sec { scroll-margin-top: 140px; }

    /* ── Drapeau ivoirien ──────────────────────────────────────────────
       Bande d'infos : la carte blanche est la bande centrale, orange à gauche, vert à droite ;
       pastilles d'icônes dans l'ordre du drapeau (orange, blanc, vert).
       Onglets : barre blanche avec petit drapeau, onglet actif souligné aux trois couleurs. */
    /* Bande d'infos : une tuile par info, colorées dans l'ordre du drapeau — orange, blanc, vert, puis orange… */
    .ox-keys { gap: 12px; background: transparent; border: 0; border-radius: 0; }
    .ox-keys li, .ox-keys li + li { border: 0 !important; border-radius: 20px; padding: 18px 18px; }
    .ox-keys li:nth-child(3n+1) { background: #EB6E00; }
    .ox-keys li:nth-child(3n+2) { background: #fff; box-shadow: inset 0 0 0 1.5px #C3DACD; }
    .ox-keys li:nth-child(3n) { background: #006B3F; }
    .ox-keys li:nth-child(3n+1) small, .ox-keys li:nth-child(3n) small { color: rgba(255,255,255,.8); }
    .ox-keys li:nth-child(3n+1) b, .ox-keys li:nth-child(3n) b { color: #fff; }
    .ox-keys li:nth-child(3n+1) i, .ox-keys li:nth-child(3n) i { background: rgba(255,255,255,.18); color: #fff; }
    .ox-keys li:nth-child(3n+2) i { background: #E6F0EA; color: #006B3F; }
    .ox-keys li.is-ok:nth-child(3n+2) b { color: #006B3F; }
    .ox-tabs { align-items: center; gap: 4px; margin-top: 18px; padding: 6px 8px; background: #fff; border: 1px solid #C3DACD; border-radius: 16px; box-shadow: 0 10px 24px -20px rgba(14,59,42,.5); }
    .ox-tabs::before { content: ''; flex: none; width: 24px; height: 16px; margin: 0 8px 0 6px; border-radius: 4px; background: linear-gradient(90deg, #EB6E00 0 33.33%, #fff 33.33% 66.66%, #006B3F 66.66% 100%); box-shadow: 0 0 0 1px rgba(14,59,42,.18); }
    .ox-tabs a { position: relative; padding: 10px 16px; }
    .ox-tabs a:hover { background: #E6F0EA; }
    .ox-tabs a.is-active { color: #111111; background: #E6F0EA; box-shadow: none; }
    .ox-tabs a.is-active::after { content: ''; position: absolute; left: 14px; right: 14px; bottom: 4px; height: 3px; border-radius: 3px; background: linear-gradient(90deg, #EB6E00 0 33.33%, #fff 33.33% 66.66%, #006B3F 66.66% 100%); box-shadow: 0 0 0 1px rgba(14,59,42,.12); }
    @media (max-width: 640px) {
        .ox-tabs::before { width: 20px; height: 14px; margin-left: 2px; }
    }

    /* Points forts */
    .ox-hl { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 24px; margin: 18px 0 0; padding: 0; list-style: none; }
    .ox-hl li { display: flex; align-items: flex-start; gap: 12px; font-size: 14.5px; line-height: 1.5; color: #333333; }
    .ox-hl i { flex: none; width: 36px; height: 36px; border-radius: 11px; background: #E6F0EA; color: #EB6E00; display: inline-flex; align-items: center; justify-content: center; font-size: 17px; }
    .ox-hl b { display: block; color: #111111; }

    /* Boîtes « conditions / à prévoir », formules, cartes */
    .ox-sec .tp-box { border-radius: 18px; }
    .ox-sec .lx-pk a, .ox-sec .lx-pass { border-radius: 18px; transition: border-color .15s ease, box-shadow .2s ease; }
    .ox-sec .lx-pk a:hover { border-color: #8AA99B; box-shadow: 0 14px 30px -24px rgba(14,59,42,.45); }

    /* Tarifs par zone (transferts) */
    .ox-route { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; padding: 14px 16px; border-radius: 18px; background: #0E3B2A; color: #fff; }
    .ox-route i { width: 38px; height: 38px; border-radius: 12px; background: rgba(255,255,255,.12); display: inline-flex; align-items: center; justify-content: center; }
    .ox-route b { font-size: 15px; } .ox-route small { display: block; font-size: 12px; color: rgba(255,255,255,.7); }
    .ox-zones { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin: 0; padding: 0; list-style: none; }
    .ox-zone { display: flex; align-items: center; justify-content: space-between; gap: 10px; width: 100%; padding: 13px 14px; border-radius: 16px; background: #fff; border: 1px solid #C3DACD; text-align: left; font: inherit; color: inherit; cursor: pointer; transition: border-color .15s ease, background .15s ease; }
    .ox-zone:hover { border-color: #EB6E00; }
    .ox-zone.is-on { border-color: #EB6E00; background: #E6F0EA; }
    .ox-zone span { min-width: 0; font-size: 14px; font-weight: 600; color: #111111; }
    .ox-zone b { flex: none; font-size: 14px; font-weight: 800; color: #B85600; white-space: nowrap; }
    .ox-zone:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
    .ox-opts { margin: 0; padding: 0; list-style: none; border-radius: 18px; background: #fff; border: 1px solid #C3DACD; }
    .ox-opts li { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 13px 16px; font-size: 14px; }
    .ox-opts li + li { border-top: 1px solid #E6F0EA; }
    .ox-opts b { white-space: nowrap; } .ox-opts small { font-weight: 500; color: #557466; }

    /* Module de réservation */
    .ox-card.tp-card { top: 140px; padding: 0; overflow: hidden; border-radius: 24px; background: #fff; border: 1px solid #C3DACD; box-shadow: none; }
    .ox-card__head { padding: 20px 22px 16px; border-bottom: 1px solid #E6F0EA; }
    .ox-card__head .tp-card__price { font-size: 13.5px; }
    .ox-card__head .tp-card__price b { font-size: 30px; letter-spacing: -.01em; }
    .ox-card__badges { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
    .ox-card__badges span { display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; border-radius: 999px; background: #E6F0EA; color: #006B3F; font-size: 12px; font-weight: 700; }
    .ox-card__badges span.is-neutral { background: #E6F0EA; color: #333333; }
    .ox-card__body { padding: 4px 22px 22px; }
    .ox-card .tp-submit { border-radius: 999px; padding: 15px; }

    /* Barre de réservation mobile */
    .ox-bar { position: fixed; left: 12px; right: 12px; bottom: 84px; z-index: 40; display: none; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 10px 10px 18px; border-radius: 999px; background: #0E3B2A; color: #fff; transition: transform .25s ease, opacity .25s ease; }
    .ox-bar small { display: block; font-size: 11.5px; color: rgba(255,255,255,.7); }
    .ox-bar b { font-size: 17px; font-variant-numeric: tabular-nums; }
    .ox-bar a { display: inline-flex; align-items: center; gap: 8px; height: 44px; padding: 0 20px; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 14.5px; font-weight: 700; text-decoration: none; }
    .ox-bar.is-away { transform: translateY(140%); opacity: 0; pointer-events: none; }

    @media (max-width: 1023px) {
        .ox-card.tp-card { top: auto; }
        .ox-bar { display: flex; }
        .ox-keys { grid-auto-flow: row; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ox-keys li:nth-child(odd) { border-left: 0; }
        .ox-keys li:nth-child(n+3) { border-top: 1px solid #C3DACD; }
    }
    @media (min-width: 768px) and (max-width: 1023px) { .ox-bar { bottom: 20px; left: 50%; right: auto; width: 520px; transform: translateX(-50%); } .ox-bar.is-away { transform: translate(-50%, 140%); } }
    .hx-back + .ox-head { margin-top: 14px; }
    @media (max-width: 1023px) {
        .ox-keys li:last-child:nth-child(odd) { grid-column: 1 / -1; }
    }
    @media (max-width: 767px) {
        .ox-head { position: relative; display: block; }
        .ox-head .hx-pills { padding-right: 56px; }
        .ox-head__side { position: absolute; top: 0; right: 0; }
        /* Laisse la place au bouton « Assistant » en bas à droite. */
        .ox-bar { right: 76px; }
        .ox-tabs { top: 64px; margin-left: -16px; margin-right: -16px; padding-left: 12px; padding-right: 12px; }
        .ox-hl, .ox-zones { grid-template-columns: 1fr; }
        .ox-keys li { padding: 13px 12px; gap: 10px; }
        .ox-keys i { width: 34px; height: 34px; font-size: 13px; }
        .ox-keys b { font-size: 13.5px; }
    }
    @media (prefers-reduced-motion: reduce) { .ox-bar { transition: none; } }

    /* Barre de réservation mobile aux couleurs de la marque. */
    .ox-bar { background: #EB6E00; }
    .ox-bar small { color: rgba(255,255,255,.8); }
    .ox-bar a { background: #fff; color: #B85600; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Onglets : catégorie active selon le défilement.
    const tabs = document.querySelector('[data-ox-tabs]');
    if (tabs) {
        const links = Array.from(tabs.querySelectorAll('a[href^="#"]'));
        const secs = links.map(a => document.getElementById(a.getAttribute('href').slice(1))).filter(Boolean);
        const setActive = id => links.forEach(a => {
            const on = a.getAttribute('href') === '#' + id;
            a.classList.toggle('is-active', on);
            if (on) { a.setAttribute('aria-current', 'true'); tabs.scrollTo({ left: a.offsetLeft - 12, behavior: 'smooth' }); } else a.removeAttribute('aria-current');
        });
        // Mode « panneaux » (data-ox-tabs="panels") : un clic affiche la section choisie et masque les autres.
        if (tabs.dataset.oxTabs === 'panels' && secs.length) {
            const show = (id, scroll) => {
                if (!secs.some(s => s.id === id)) return false;
                secs.forEach(s => { s.hidden = s.id !== id; });
                setActive(id);
                history.replaceState(null, '', '#' + id);
                if (scroll && tabs.getBoundingClientRect().top < 0) tabs.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return true;
            };
            // Onglets et tous les liens internes de la page vers une section (ex. boutons du haut).
            document.addEventListener('click', e => {
                const a = e.target.closest('a[href^="#"]');
                if (a && show(a.getAttribute('href').slice(1), true)) {
                    e.preventDefault();
                    if (!tabs.contains(a)) tabs.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
            const fromHash = location.hash.slice(1);
            show(secs.some(s => s.id === fromHash) ? fromHash : secs[0].id, false);
            // Ancre changée sans rechargement (lien partagé, bouton Précédent) : on suit.
            window.addEventListener('hashchange', () => show(location.hash.slice(1), true));
        } else if ('IntersectionObserver' in window && secs.length) {
            const seen = new Map();
            const io = new IntersectionObserver(es => {
                es.forEach(e => seen.set(e.target, e.isIntersecting));
                const first = secs.find(s => seen.get(s));
                if (first) setActive(first.id);
            }, { rootMargin: '-35% 0px -55% 0px' });
            secs.forEach(s => io.observe(s));
        }
        if (secs[0] && tabs.dataset.oxTabs !== 'panels') setActive(secs[0].id);
    }
    // Barre mobile : cachée quand le module de réservation est visible.
    const bar = document.querySelector('[data-ox-bar]'), box = document.getElementById('reserver');
    if (bar && box && 'IntersectionObserver' in window) {
        new IntersectionObserver(es => es.forEach(e => bar.classList.toggle('is-away', e.isIntersecting)), { threshold: .05 }).observe(box);
    }
});
</script>
