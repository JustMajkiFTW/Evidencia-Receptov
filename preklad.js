/* ========================================================================
   Preklad appky (verzia 3.8) — slovenčina / čeština.

   Appka je napísaná po slovensky. Keď má používateľ v Nastaveniach češtinu,
   index.php (includes/preklad.php) pridá do stránky slovník lang/cs.js
   (window.APP_PREKLAD) a tento skript preloží:
     - všetky texty a popisky na stránke (aj placeholder, title, aria-label),
     - texty, ktoré script.js doplní neskôr (okná, zoznamy, hlásenia) — sleduje
       zmeny stránky (MutationObserver),
     - potvrdenia (confirm, alert) a čo appka povie nahlas (window.preloz()).
   Prvky s translate="no" (aj s celým obsahom, napr. odpovede Varečky) sa vynechajú.

   Slovník: presne = celý text, vzory = text s číslom alebo menom:
     {n} číslo, {x} čokoľvek (ostane), {t} čokoľvek (preloží sa, ak to slovník pozná).
   Kým sa stránka nepreloží, je skrytá (html.preklada), aby neblikla slovensky.

   Údaje (recepty, suroviny, nákup, objednávky…) sa píšu po slovensky. Ich
   uložené preklady pošle index.php cez window.prekladData({…}). Text, ktorý
   preložený ešte nie je, si skript vypýta zo servera (akcia preklad_doplnit —
   uložený preklad alebo AI) a stránku preloží znova. Nabudúce je už uložený.
   ======================================================================== */
(function () {
    'use strict';
    const html = document.documentElement;
    const jazyk = html.getAttribute('data-jazyk') || 'sk';
    window.APP_JAZYK = jazyk;
    window.APP_JAZYK_KOD = jazyk === 'cs' ? 'cs-CZ' : 'sk-SK';
    window.PREKLAD_CHYBA = new Set(); // texty, ktoré slovník nepozná (na doplnenie slovníka)

    const data = jazyk !== 'sk' ? window.APP_PREKLAD : null;
    if (!data) {
        window.preloz = (text) => text;
        html.classList.remove('preklada');
        return;
    }

    const presne = new Map(Object.entries(data.presne || {}));
    const ceske = new Set(presne.values()); // už preložené texty (napr. sprievodca) sa znova neprekladajú
    const PISMENO = /[A-Za-zÀ-ž]/;
    const escapuj = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

    // Vzory: „Pred {n} dňami" → /^Pred (\d+…) dňami$/ + najdlhší pevný kúsok na rýchlu kontrolu
    const vzory = (data.vzory || []).map(([sk, preklad]) => {
        const casti = String(sk).split(/(\{[nxt]\})/);
        const typy = [];
        let regex = '';
        let kotva = '';
        casti.forEach((cast) => {
            if (cast === '{n}') { typy.push('n'); regex += '(\\d+(?:[.,]\\d+)?)'; }
            else if (cast === '{x}' || cast === '{t}') { typy.push(cast[1]); regex += '(.+?)'; }
            else {
                regex += escapuj(cast);
                if (cast.trim().length > kotva.length) kotva = cast.trim();
            }
        });
        return { regex: new RegExp('^' + regex + '$', 's'), preklad: String(preklad), typy, kotva };
    });

    function podlaVzoru(kluc) {
        for (const v of vzory) {
            if (v.kotva && !kluc.includes(v.kotva)) continue;
            const m = v.regex.exec(kluc);
            if (!m) continue;
            let i = 0;
            return v.preklad.replace(/\{[nxt]\}/g, () => {
                const hodnota = m[i + 1] ?? '';
                const typ = v.typy[i++];
                return typ === 't' ? (presne.get(hodnota) ?? podlaVzoru(hodnota) ?? hodnota) : hodnota;
            });
        }
        return undefined;
    }

    /** Preklad jedného textu (bez medzier okolo). undefined = slovník ho nepozná. */
    function prelozKluc(kluc) {
        const vysledok = presne.get(kluc);
        if (vysledok !== undefined) return vysledok;
        const zoVzoru = podlaVzoru(kluc);
        if (zoVzoru !== undefined) ceske.add(zoVzoru); // „4 porce" je už český text — znova sa neprekladá ani nevypytuje
        return zoVzoru;
    }

    /** Preloží text appky. Čo slovník nepozná, vráti nezmenené. */
    function preloz(text) {
        if (typeof text !== 'string' || !text || !PISMENO.test(text)) return text;
        const kluc = text.replace(/\s+/g, ' ').trim();
        if (ceske.has(kluc) && !presne.has(kluc)) return text;
        let vysledok = prelozKluc(kluc);
        if (vysledok === undefined && /[.!?]\s/.test(kluc)) {
            // Viac viet (hlásenia, sprievodca): po vetách — preložia sa tie, ktoré slovník pozná
            let nieco = false;
            const vety = kluc.split(/(?<=[.!?])\s+/).map((veta) => {
                const p = prelozKluc(veta);
                if (p !== undefined) nieco = true;
                return p !== undefined ? p : veta;
            });
            if (nieco) vysledok = vety.join(' ');
        }
        if (vysledok === undefined) {
            if (kluc.length > 1 && window.PREKLAD_CHYBA.size < 2000) window.PREKLAD_CHYBA.add(kluc);
            vypytaj(kluc);
            return text;
        }
        if (kluc === text) return vysledok;
        return text.match(/^\s*/)[0] + vysledok + text.match(/\s*$/)[0];
    }
    window.preloz = preloz;

    /* ---------- Údaje: uložené preklady a vypýtanie chýbajúcich ---------- */
    const normalizuj = (t) => String(t).replace(/\s+/g, ' ').trim();
    /** Preklady údajov od servera ({ slovensky: česky }). Volá ich index.php a odpoveď preklad_doplnit. */
    function pridajPreklady(mapa) {
        let nove = 0;
        Object.entries(mapa || {}).forEach(([sk, preklad]) => {
            const k = normalizuj(sk);
            if (!k || typeof preklad !== 'string' || presne.get(k) === preklad) return;
            presne.set(k, preklad);
            ceske.add(normalizuj(preklad));
            nove++;
        });
        return nove;
    }
    /**
     * Od index.php: uložené preklady údajov na stránke a texty, ktoré ešte preklad nemajú.
     * Tie sa vypýtajú hneď a stránka počká (najviac CAKAT_MS), aby sa neukázala najprv po slovensky.
     */
    const CAKAT_MS = 5000;
    let cakaNaUdaje = null;
    window.prekladData = (mapa, chybajuce) => {
        if (pridajPreklady(mapa) && hotovy) obnov();
        const texty = (chybajuce || []).map(normalizuj).filter((t) => t && !presne.has(t));
        if (texty.length && aiPovolene && navigator.onLine !== false && !html.hasAttribute('data-offline')) {
            texty.forEach((t) => vypytane.add(t));
            cakaNaUdaje = vypytajHned(texty);
        }
    };
    async function vypytajHned(texty) {
        const token = document.querySelector('input[name="csrf_token"]')?.value;
        if (!token) return;
        try {
            const data = new FormData();
            data.append('action', 'preklad_doplnit');
            data.append('csrf_token', token);
            data.append('texty', JSON.stringify(texty.slice(0, 120)));
            const odpoved = await fetch(adresa, { method: 'POST', body: data, credentials: 'same-origin' }).then((r) => r.json());
            if (odpoved && odpoved.success && pridajPreklady(odpoved.preklady) && hotovy) obnov();
        } catch (err) { /* ostane po slovensky, skúsi sa pri ďalšom otvorení */ }
    }

    const aiPovolene = html.getAttribute('data-preklad-ai') === '1';
    const skript = document.currentScript;
    const adresa = skript ? new URL('index.php', skript.src).href : 'index.php';
    const caka = new Set();      // texty na vypýtanie
    const vypytane = new Set();  // už raz vypýtané (aj keď sa nepreložili)
    let casovac = null;
    function vypytaj(kluc) {
        // len text so slovom aspoň zo 4 písmen (nie „15 min", „2 l"), nie príliš dlhý a ešte nevypýtaný
        if (!aiPovolene || vypytane.has(kluc) || kluc.length > 4000 || !/[A-Za-zÀ-ž]{4,}/.test(kluc)) return;
        vypytane.add(kluc);
        caka.add(kluc);
        clearTimeout(casovac);
        casovac = setTimeout(posli, 700);
    }
    async function posli() {
        const token = document.querySelector('input[name="csrf_token"]')?.value;
        if (!token || !caka.size || navigator.onLine === false || html.hasAttribute('data-offline')) return;
        const texty = Array.from(caka).slice(0, 80);
        texty.forEach((t) => caka.delete(t));
        try {
            const data = new FormData();
            data.append('action', 'preklad_doplnit');
            data.append('csrf_token', token);
            data.append('texty', JSON.stringify(texty));
            const odpoved = await fetch(adresa, { method: 'POST', body: data, credentials: 'same-origin' }).then((r) => r.json());
            if (odpoved && odpoved.success && pridajPreklady(odpoved.preklady)) obnov();
        } catch (err) { /* bez internetu alebo výpadok — ostane po slovensky */ }
        if (caka.size) casovac = setTimeout(posli, 700);
    }
    /** Pribudli preklady — stránka sa prejde znova (už preložené uzly sa pri novej generácii skontrolujú znova). */
    function obnov() {
        generacia++;
        prelozStrom(document.body);
    }

    /* ---------- Stránka ---------- */
    const ATRIBUTY = ['placeholder', 'title', 'aria-label', 'alt', 'data-bs-title'];
    const PRESKOC = new Set(['SCRIPT', 'STYLE', 'TEXTAREA', 'NOSCRIPT', 'TEMPLATE', 'CODE', 'svg']);
    let generacia = 0;                    // zvýši sa, keď pribudnú preklady zo servera — vtedy sa stránka prejde znova
    const hotoveTexty = new WeakMap();   // textový uzol → [text po preklade, generácia] (náš zápis sa znova neprekladá)
    const hotoveAtributy = new WeakMap(); // prvok → { atribút: hodnota po preklade, _g: generácia }

    const vynechany = (el) => !el || PRESKOC.has(el.tagName) || el.isContentEditable || !!el.closest('[translate="no"]');

    function prelozText(uzol) {
        const povodny = uzol.data;
        const hotove = hotoveTexty.get(uzol);
        // náš preklad (alebo text, ktorý sa pri tejto generácii nedal preložiť) sa znova neprekladá
        if ((hotove && hotove[0] === povodny && (hotove[2] || hotove[1] === generacia)) || !PISMENO.test(povodny)) return;
        const novy = preloz(povodny);
        hotoveTexty.set(uzol, [novy, generacia, novy !== povodny]);
        if (novy !== povodny) uzol.data = novy;
    }

    function prelozAtributy(el) {
        const hotove = hotoveAtributy.get(el) || {};
        hotoveAtributy.set(el, hotove);
        for (const nazov of ATRIBUTY) {
            const hodnota = el.getAttribute(nazov);
            const h = hotove[nazov];
            if (!hodnota || (h && h[0] === hodnota && (h[2] || h[1] === generacia))) continue;
            const novy = preloz(hodnota);
            hotove[nazov] = [novy, generacia, novy !== hodnota];
            if (novy !== hodnota) el.setAttribute(nazov, novy);
        }
        if (el.tagName === 'INPUT' && /^(button|submit|reset)$/i.test(el.type) && el.value) {
            const novy = preloz(el.value);
            if (novy !== el.value) el.value = novy;
        }
    }

    /** Celý strom: texty aj popisky, okrem translate="no", skriptov a polí na písanie. */
    function prelozStrom(koren) {
        if (koren.nodeType === Node.TEXT_NODE) {
            if (!vynechany(koren.parentElement)) prelozText(koren);
            return;
        }
        if (koren.nodeType !== Node.ELEMENT_NODE || vynechany(koren)) return;
        prelozAtributy(koren);
        const chodec = document.createTreeWalker(koren, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, {
            acceptNode(uzol) {
                if (uzol.nodeType === Node.TEXT_NODE) return NodeFilter.FILTER_ACCEPT;
                if (PRESKOC.has(uzol.tagName) || uzol.getAttribute('translate') === 'no' || uzol.isContentEditable) return NodeFilter.FILTER_REJECT;
                return NodeFilter.FILTER_ACCEPT;
            },
        });
        let uzol = chodec.nextNode();
        while (uzol) {
            if (uzol.nodeType === Node.TEXT_NODE) prelozText(uzol);
            else prelozAtributy(uzol);
            uzol = chodec.nextNode();
        }
    }
    window.prelozStrom = prelozStrom;

    function sleduj() {
        new MutationObserver((zmeny) => {
            for (const z of zmeny) {
                if (z.type === 'childList') {
                    z.addedNodes.forEach((uzol) => {
                        const rodic = uzol.nodeType === Node.TEXT_NODE ? uzol.parentElement : uzol.parentElement;
                        if (rodic && vynechany(rodic)) return;
                        prelozStrom(uzol);
                    });
                } else if (z.type === 'characterData') {
                    if (!vynechany(z.target.parentElement)) prelozText(z.target);
                } else if (z.type === 'attributes') {
                    if (!vynechany(z.target)) prelozAtributy(z.target);
                }
            }
        }).observe(document.documentElement, {
            childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATRIBUTY,
        });
    }

    // Potvrdenia a hlásenia prehliadača
    const povodneConfirm = window.confirm.bind(window);
    const povodnyAlert = window.alert.bind(window);
    const povodnyPrompt = window.prompt.bind(window);
    window.confirm = (sprava) => povodneConfirm(preloz(String(sprava ?? '')));
    window.alert = (sprava) => povodnyAlert(preloz(String(sprava ?? '')));
    window.prompt = (sprava, predvolene) => povodnyPrompt(preloz(String(sprava ?? '')), predvolene);

    let hotovy = false;
    const ukaz = () => html.classList.remove('preklada');
    function zaciatok() {
        hotovy = true;
        try {
            document.title = preloz(document.title);
            prelozStrom(document.body);
            sleduj();
        } finally {
            // Čakajú sa preklady nových údajov (napr. recept, ktorý práve pridal niekto iný) — stránka sa ukáže až s nimi
            if (cakaNaUdaje) Promise.race([cakaNaUdaje, new Promise((r) => setTimeout(r, CAKAT_MS))]).then(ukaz);
            else ukaz();
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', zaciatok);
    else zaciatok();
    // Poistka: stránka sa ukáže, aj keby preklad zlyhal
    setTimeout(ukaz, CAKAT_MS + 1500);
})();
