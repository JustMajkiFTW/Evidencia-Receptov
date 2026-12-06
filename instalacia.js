/* ========================================================================
   Inštalácia appky na plochu (verzia 3.8) — prihlasovacia stránka a Viac.

   Na telefóne otvorenom v prehliadači sa namiesto prihlásenia najprv ukáže
   „Nainštaluj si appku" (login.php, html.ukaz-instalaciu):
     - Android (Chrome, Edge, Samsung): tlačidlo Inštalovať — prehliadač ukáže
       svoje okno (udalosť beforeinstallprompt),
     - iPhone / iPad: Apple inštaláciu z webu nedovolí, preto návod
       Zdieľať → Pridať na plochu (v Safari aj v Chrome),
     - prehliadač vo Facebooku / Messengeri / Instagrame: návod, ako stránku
       otvoriť v normálnom prehliadači (tam sa inštalovať nedá),
     - iný prehliadač: návod cez jeho ponuku.
   Dole je vždy „Pokračovať v prehliadači" (zapamätá sa v zariadení).
   Na PC sa prihlásenie nemení — keď to prehliadač vie, pribudne pod ním
   menšie tlačidlo „Nainštalovať appku do počítača".
   V appke z plochy (standalone) sa nič z toho neukazuje.
   ======================================================================== */
(function () {
    'use strict';
    const ua = navigator.userAgent;
    const ios = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const android = /Android/i.test(ua);
    const vAppke = /FBAN|FBAV|FB_IAB|Instagram|Messenger|Line\//.test(ua); // prehliadač vo vnútri inej appky
    const chromeIos = ios && /CriOS/.test(ua);
    const nainstalovana = () => window.matchMedia('(display-mode: standalone)').matches
        || window.matchMedia('(display-mode: fullscreen)').matches || window.navigator.standalone === true;
    const mobil = ios || android || /Mobi/i.test(ua);
    const KLUC_PRESKOCENE = 'instalaciaPreskocena';

    let vyzva = null;              // beforeinstallprompt — prehliadač vie appku nainštalovať tlačidlom
    const posluchaci = new Set();  // obrazovky, ktoré treba prekresliť, keď výzva príde
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();         // vlastné tlačidlo namiesto lišty prehliadača
        vyzva = e;
        posluchaci.forEach((f) => f());
    });
    window.addEventListener('appinstalled', () => {
        vyzva = null;
        document.querySelectorAll('[data-instalacia]').forEach((el) => vykresli(el, 'hotovo'));
    });

    // Prihlasovacia stránka nemá script.js — service worker sa zaregistruje tu (bez neho by Android
    // nemusel appku ponúknuť na inštaláciu). Cesta je relatívna k tomuto skriptu.
    if ('serviceWorker' in navigator && document.currentScript) {
        const sw = new URL('sw.js', document.currentScript.src).href;
        window.addEventListener('load', () => navigator.serviceWorker.register(sw).catch(() => {}));
    }

    const ikona = (nazov) => '<i class="bi ' + nazov + '" aria-hidden="true"></i>';

    /** Návod podľa zariadenia (HTML). Text je slovensky, po česky ho preloží preklad.js. */
    function navod() {
        if (vAppke) {
            return '<p class="instalacia-uvod">Táto stránka je otvorená vo vnútri inej appky (napr. Messenger), tu sa nainštalovať nedá.</p>'
                + '<ol class="instalacia-kroky">'
                + '<li>' + ikona('bi-three-dots') + '<span>Ťukni na <b>tri bodky</b> hore alebo dole.</span></li>'
                + '<li>' + ikona('bi-box-arrow-up-right') + '<span>Vyber <b>Otvoriť v prehliadači</b> (Safari alebo Chrome).</span></li>'
                + '<li>' + ikona('bi-phone') + '<span>Tam sa ti ukáže, ako appku pridať na plochu.</span></li></ol>';
        }
        if (ios) {
            const zdielat = chromeIos
                ? '<li>' + ikona('bi-box-arrow-up') + '<span>Ťukni hore vedľa adresy na <b>Zdieľať</b> (štvorček so šípkou).</span></li>'
                : '<li>' + ikona('bi-box-arrow-up') + '<span>Ťukni dole na <b>Zdieľať</b> (štvorček so šípkou). V novšom iPhone je najprv pod tromi bodkami ⋯ vpravo dole.</span></li>';
            return '<ol class="instalacia-kroky">' + zdielat
                + '<li>' + ikona('bi-plus-square') + '<span>Posuň zoznam nižšie a vyber <b>Pridať na plochu</b>.</span></li>'
                + '<li>' + ikona('bi-check2-circle') + '<span>Vpravo hore ťukni na <b>Pridať</b>.</span></li>'
                + '<li>' + ikona('bi-house-door') + '<span>Zavri prehliadač a appku <b>Recepty</b> otváraj z ikony na ploche.</span></li></ol>';
        }
        if (vyzva) {
            return '<button type="button" class="btn btn-primary w-100 fw-semibold instalacia-tlacidlo" data-instalovat>'
                + ikona('bi-download') + ' Inštalovať appku</button>'
                + '<p class="instalacia-pozn">Prehliadač sa ešte opýta, či ju naozaj pridať — ťukni na <b>Inštalovať</b>.</p>';
        }
        return '<ol class="instalacia-kroky">'
            + '<li>' + ikona('bi-three-dots-vertical') + '<span>Ťukni na <b>ponuku prehliadača</b> (tri bodky ⋮ hore alebo dole).</span></li>'
            + '<li>' + ikona('bi-plus-square') + '<span>Vyber <b>Inštalovať aplikáciu</b> alebo <b>Pridať na plochu</b>.</span></li>'
            + '<li>' + ikona('bi-house-door') + '<span>Appku <b>Recepty</b> potom otváraj z ikony na ploche.</span></li></ol>';
    }

    /** Vykreslí obsah inštalácie do prvku s atribútom data-instalacia. */
    function vykresli(el, stav) {
        if (stav === 'hotovo') {
            el.innerHTML = '<div class="instalacia-hotovo">' + ikona('bi-check-circle-fill')
                + '<p><b>Hotovo, appka je na ploche.</b></p><p>Zavri prehliadač a otvor appku <b>Recepty</b> z ikony na ploche.</p></div>';
            return;
        }
        el.innerHTML = navod() + '<p class="instalacia-pozn">Ak už appku na ploche máš, otvor ju odtiaľ.</p>';
        el.querySelector('[data-instalovat]')?.addEventListener('click', async () => {
            if (!vyzva) return;
            const ta = vyzva;
            vyzva = null;
            ta.prompt();
            const { outcome } = await ta.userChoice.catch(() => ({ outcome: 'dismissed' }));
            if (outcome === 'accepted') vykresli(el, 'hotovo');
            else vykresli(el);
        });
    }

    /** Obrazovka inštalácie (prihlásenie aj okno vo Viac): prvok sa vykreslí a prekreslí, keď príde výzva. */
    function napoj(el) {
        el.setAttribute('data-instalacia', '');
        const prekresli = () => vykresli(el);
        posluchaci.add(prekresli);
        prekresli();
    }

    window.Instalacia = {
        nainstalovana,
        mobil,
        napoj,
        /** Má sa na prihlásení najprv ukázať inštalácia? (telefón v prehliadači, ešte nepreskočená) */
        ukazatNaPrihlaseni() {
            let preskocene = false;
            try { preskocene = localStorage.getItem(KLUC_PRESKOCENE) === '1'; } catch (e) { /* súkromné okno */ }
            return mobil && !nainstalovana() && !preskocene;
        },
        preskoc() {
            try { localStorage.setItem(KLUC_PRESKOCENE, '1'); } catch (e) { /* súkromné okno */ }
        },
        /** PC: tlačidlo „Nainštalovať appku do počítača", len keď to prehliadač vie. */
        ponukniNaPc(el) {
            if (mobil || nainstalovana()) return;
            const ukaz = () => {
                if (!vyzva) { el.hidden = true; return; }
                el.hidden = false;
                el.onclick = async () => {
                    const ta = vyzva;
                    vyzva = null;
                    el.hidden = true;
                    ta.prompt();
                };
            };
            posluchaci.add(ukaz);
            ukaz();
        },
    };
})();
