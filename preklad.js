/* ========================================================================
   Preklad appky (verzia 3.8) — slovenčina / čeština.

   Appka je napísaná po slovensky. Keď má používateľ v Nastaveniach češtinu,
   index.php (includes/preklad.php) pridá do stránky slovník lang/cs.js
   (window.APP_PREKLAD) a tento skript preloží:
     - všetky texty a popisky na stránke (aj placeholder, title, aria-label),
     - texty, ktoré script.js doplní neskôr (okná, zoznamy, hlásenia) — sleduje
       zmeny stránky (MutationObserver),
     - potvrdenia (confirm, alert) a čo appka povie nahlas (window.preloz()).
   Text, ktorý slovník nepozná, ostane po slovensky. Recepty, suroviny a mená
   sa neprekladajú — prvky s translate="no" (aj s celým obsahom) sa vynechajú.

   Slovník: presne = celý text, vzory = text s číslom alebo menom:
     {n} číslo, {x} čokoľvek (ostane), {t} čokoľvek (preloží sa, ak to slovník pozná).
   Kým sa stránka nepreloží, je skrytá (html.preklada), aby neblikla slovensky.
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
        return vysledok !== undefined ? vysledok : podlaVzoru(kluc);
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
            return text;
        }
        if (kluc === text) return vysledok;
        return text.match(/^\s*/)[0] + vysledok + text.match(/\s*$/)[0];
    }
    window.preloz = preloz;

    /* ---------- Stránka ---------- */
    const ATRIBUTY = ['placeholder', 'title', 'aria-label', 'alt', 'data-bs-title'];
    const PRESKOC = new Set(['SCRIPT', 'STYLE', 'TEXTAREA', 'NOSCRIPT', 'TEMPLATE', 'CODE', 'svg']);
    const hotoveTexty = new WeakMap();   // textový uzol → text po preklade (náš zápis sa znova neprekladá)
    const hotoveAtributy = new WeakMap(); // prvok → { atribút: hodnota po preklade }

    const vynechany = (el) => !el || PRESKOC.has(el.tagName) || el.isContentEditable || !!el.closest('[translate="no"]');

    function prelozText(uzol) {
        const povodny = uzol.data;
        if (hotoveTexty.get(uzol) === povodny || !PISMENO.test(povodny)) return;
        const novy = preloz(povodny);
        hotoveTexty.set(uzol, novy);
        if (novy !== povodny) uzol.data = novy;
    }

    function prelozAtributy(el) {
        let hotove = hotoveAtributy.get(el);
        for (const nazov of ATRIBUTY) {
            const hodnota = el.getAttribute(nazov);
            if (!hodnota || (hotove && hotove[nazov] === hodnota)) continue;
            const novy = preloz(hodnota);
            if (!hotove) { hotove = {}; hotoveAtributy.set(el, hotove); }
            hotove[nazov] = novy;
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

    function zaciatok() {
        try {
            document.title = preloz(document.title);
            prelozStrom(document.body);
            sleduj();
        } finally {
            html.classList.remove('preklada');
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', zaciatok);
    else zaciatok();
    // Poistka: stránka sa ukáže, aj keby preklad zlyhal
    setTimeout(() => html.classList.remove('preklada'), 3000);
})();
