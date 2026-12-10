/**
 * script.js — prepínanie svetlej/tmavej témy a klientská logika okolo
 * modalu (pridanie AJ úprava receptu), "uvarené dnes" a mazania.
 */

/* ========================================================================
   PWA — registrácia service workera (viď sw.js). Cesta je relatívna,
   nech appka funguje aj keď nebeží priamo v koreni domény.
   ======================================================================== */
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('sw.js').catch(() => {
            // Ticho ignorujeme — appka funguje aj bez service workera,
            // len nepôjde nainštalovať ako PWA / offline fallback nebude dostupný.
        });
    });
    // Nový service worker (prvá návšteva alebo aktualizácia appky) prevzal stránku:
    // požiadame ho, nech si hneď uloží kópiu receptov pre offline režim.
    navigator.serviceWorker.addEventListener('controllerchange', () => {
        if (!document.documentElement.dataset.offline) {
            navigator.serviceWorker.controller?.postMessage('uloz-stranku');
        }
    });
}

/* ========================================================================
   Push notifikácie — požiadanie o súhlas a registrácia subscription.
   Zavolaj enablePushNotifications() z tlačidla "Povoliť notifikácie".
   ======================================================================== */
// Verejný VAPID kľúč dodáva index.php z includes/.env (window.APP_VAPID_PUBLIC_KEY),
// takže pri výmene kľúčov sa mení len .env, nie tento súbor.
const VAPID_PUBLIC_KEY = window.APP_VAPID_PUBLIC_KEY || '';

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    return Uint8Array.from([...rawData].map(char => char.charCodeAt(0)));
}

function isIOS() {
    return /iPad|iPhone|iPod/.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1); // iPad s "desktop" režimom
}

function isStandalonePWA() {
    return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
}

async function isBrave() {
    try { return !!(navigator.brave && await navigator.brave.isBrave()); } catch (e) { return false; }
}

/** Zobrazí vysvetlenie v modálnom okne (dlhší text sa do toastu nezmestí). */
function showPushHelp(title, html) {
    const modalEl = document.getElementById('pushHelpModal');
    if (!modalEl) { alert(title + '\n\n' + html.replace(/<[^>]+>/g, '')); return; }
    document.getElementById('pushHelpTitle').textContent = title;
    document.getElementById('pushHelpBody').innerHTML = html;
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
}

async function enablePushNotifications() {
    try {
        const hasPushApi = ('serviceWorker' in navigator) && ('PushManager' in window) && ('Notification' in window);

        if (!hasPushApi) {
            if (isIOS() && !isStandalonePWA() && document.getElementById('instalaciaModal')) {
                otvorInstalaciu(); // 3.8: rovnaký návod na inštaláciu ako na prihlásení
            } else if (isIOS() && !isStandalonePWA()) {
                showPushHelp('Najprv pridaj appku na plochu',
                    '<p>Na iPhone a iPade fungujú notifikácie <b>len v appke pridanej na plochu</b> (iOS 16.4 alebo novší), nie v bežnej karte prehliadača.</p>' +
                    '<ol class="mb-2"><li>V Safari klikni dole na tlačidlo <b>Zdieľať</b> <i class="bi bi-box-arrow-up"></i>.</li>' +
                    '<li>Zvoľ <b>Pridať na plochu</b>.</li>' +
                    '<li>Appku otvor z ikony na ploche a klikni znova na <b>Notifikácie</b>.</li></ol>' +
                    '<p class="small text-secondary mb-0">Ak máš iOS starší než 16.4, notifikácie na tomto zariadení nie sú dostupné.</p>');
            } else if (isIOS()) {
                showPushHelp('Notifikácie nie sú dostupné',
                    '<p>Tento iPhone/iPad web notifikácie nepodporuje. Potrebný je <b>iOS 16.4 alebo novší</b> — skontroluj aktualizácie v Nastavenia → Všeobecné → Aktualizácia softvéru.</p>');
            } else {
                showToast('Tvoj prehliadač nepodporuje push notifikácie.', true);
            }
            return;
        }

        if (!VAPID_PUBLIC_KEY) {
            showToast('Chýba verejný VAPID kľúč (includes/.env).', true);
            return;
        }

        // Na iOS musí byť requestPermission() zavolané priamo z kliknutia — je to prvý await.
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            if (permission === 'denied') {
                showPushHelp('Notifikácie sú zablokované',
                    '<p>Notifikácie pre túto stránku si v minulosti zamietol, takže sa prehliadač už nepýta znova.</p>' +
                    '<p class="mb-0"><b>PC:</b> klikni na zámok vedľa adresy → Notifikácie → Povoliť, a stránku obnov.<br>' +
                    '<b>iPhone:</b> Nastavenia → Notifikácie → Recepty → Povoliť notifikácie.</p>');
            } else {
                showToast('Notifikácie neboli povolené.', true);
            }
            return;
        }

        const registration = await navigator.serviceWorker.ready;
        let subscription;
        try {
            subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY),
            });
        } catch (subErr) {
            if (await isBrave()) {
                showPushHelp('V Brave treba zapnúť push',
                    '<p>Brave má push notifikácie v predvolenom nastavení vypnuté.</p>' +
                    '<ol class="mb-2"><li>Do adresného riadku napíš <code>brave://settings/privacy</code>.</li>' +
                    '<li>Zapni <b>Use Google services for push messaging</b> (Používať služby Google na push správy).</li>' +
                    '<li>Reštartuj Brave a klikni znova na <b>Notifikácie</b>.</li></ol>');
                return;
            }
            throw subErr;
        }

        const csrfToken = document.querySelector('input[name="csrf_token"]')?.value || '';
        const formData = new FormData();
        formData.append('action', 'save_push_subscription');
        formData.append('subscription', JSON.stringify(subscription));
        formData.append('csrf_token', csrfToken);

        const res = await fetch('index.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (data.success) {
            showToast('Notifikácie boli povolené!');
            document.dispatchEvent(new Event('upozornenia-zapnute')); // skryje pásik „Upozornenia máš vypnuté" (3.3)
        } else {
            showToast(data.error || 'Nepodarilo sa uložiť notifikácie.', true);
        }
    } catch (err) {
        console.error(err);
        showPushHelp('Notifikácie sa nepodarilo zapnúť',
            '<p class="mb-0">Chyba: <code>' + String(err.name || '') + ' — ' + String(err.message || err).replace(/</g, '&lt;') + '</code></p>');
    }
}

/* ========================================================================
   Pásik „Upozornenia máš vypnuté" (3.3). Keď ich má niekto v telefóne vypnuté,
   appka ich zapnúť sama nevie (nedá sa to obísť) — tak aspoň výrazne poprosí.
   „Teraz nie" ho skryje na 14 dní.
   ======================================================================== */
(async function pasikUpozornenia() {
    const pasik = document.getElementById('upozorneniaPasik');
    if (!pasik || !VAPID_PUBLIC_KEY) return;
    try {
        if (Number(localStorage.getItem('upozorneniaPasikSkryty') || 0) > Date.now()) return;
    } catch (e) { /* súkromný režim — pásik sa ukáže */ }

    const maPush = ('serviceWorker' in navigator) && ('PushManager' in window) && ('Notification' in window);
    const iosBezPlochy = isIOS() && !isStandalonePWA();
    if (!maPush && !iosBezPlochy) return; // prehliadač upozornenia nevie, nie je čo zapnúť
    if (maPush && Notification.permission === 'granted') {
        // Povolené — ale je toto zariadenie naozaj prihlásené na odber? (po vymazaní dát býva povolenie bez odberu)
        const odber = await Promise.race([
            navigator.serviceWorker.ready.then((reg) => reg.pushManager.getSubscription()).catch(() => 'nevie'),
            new Promise((hotovo) => setTimeout(() => hotovo('nevie'), 4000)),
        ]);
        if (odber) return; // má odber, alebo sa to nedá zistiť — radšej nič neukazovať
    }

    const nadpis = document.getElementById('upozorneniaPasikNadpis');
    const popis = document.getElementById('upozorneniaPasikPopis');
    const tlacidloText = document.getElementById('upozorneniaPasikTlacidloText');
    if (iosBezPlochy) {
        nadpis.textContent = 'Upozornenia nefungujú v prehliadači';
        popis.textContent = 'Na iPhone pridaj appku na plochu a otvor ju odtiaľ — potom pôjdu zapnúť.';
        tlacidloText.textContent = 'Ako na to';
    } else if (Notification.permission === 'denied') {
        nadpis.textContent = 'Upozornenia sú v telefóne zablokované';
        popis.textContent = 'Appka ich sama zapnúť nemôže. Povoľ ich v nastaveniach — ukážem ti kde.';
        tlacidloText.textContent = 'Ako ich povoliť';
    }
    pasik.classList.remove('d-none');

    document.getElementById('upozorneniaPasikZapnut').addEventListener('click', () => enablePushNotifications());
    document.getElementById('upozorneniaPasikZavriet').addEventListener('click', () => {
        pasik.classList.add('d-none');
        try { localStorage.setItem('upozorneniaPasikSkryty', String(Date.now() + 14 * 24 * 3600 * 1000)); } catch (e) { /* nič */ }
    });
    document.addEventListener('upozornenia-zapnute', () => pasik.classList.add('d-none'));
})();

/* Prepínanie témy (dark/light) je v theme.js — spoločné pre všetky stránky. */

/* ========================================================================
   Malý toast helper (Bootstrap Toast) na spätnú väzbu po AJAX akciách.
   ======================================================================== */
function showToast(message, isError = false, action = null) {
    const toastEl = document.getElementById('appToast');
    const bodyEl = document.getElementById('appToastBody');
    if (!toastEl || !bodyEl) { alert(message); return; }

    bodyEl.textContent = message;
    toastEl.classList.remove('text-bg-success', 'text-bg-danger');
    toastEl.classList.add(isError ? 'text-bg-danger' : 'text-bg-success');

    // Staré oznámenie zahodíme, aby sa nové zobrazilo s vlastným časom.
    bootstrap.Toast.getInstance(toastEl)?.dispose();
    // 3.22: chyba ostane, kým ju človek nezavrie krížikom; ostatné dlhšie (3,5 s bolo na prečítanie málo)
    const toast = new bootstrap.Toast(toastEl, { autohide: !isError, delay: action ? 12000 : 8000 });

    // Voliteľné tlačidlo priamo v oznámení: action = { label, onClick }
    if (action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-light btn-sm fw-semibold toast-action';
        button.textContent = action.label;
        button.addEventListener('click', () => {
            toast.hide();
            action.onClick();
        });
        bodyEl.appendChild(button);
    }

    toast.show();
}

/* ========================================================================
   Offline režim — recepty sa dajú pozerať aj bez internetu.

   sw.js pri výpadku servera ukáže uloženú kópiu stránky a označí ju
   <html data-offline="kopia" data-offline-ulozene="čas uloženia">. Keď sa
   pripojenie stratí počas používania, nastavíme data-offline="bez-siete".
   V oboch prípadoch tlačidlá s atribútom data-vyzaduje-siet (pridanie,
   úprava, Uvarené, hodnotenie, nákup…) namiesto akcie ukážu vysvetlenie.
   V uloženej kópii ostanú zablokované aj po návrate internetu, kým sa
   stránka nenačíta znova — jej bezpečnostný token (CSRF) môže byť neplatný.
   ======================================================================== */
const OfflineRezim = (() => {
    const html = document.documentElement;
    const jeKopia = () => html.dataset.offline === 'kopia';
    const jeAktivny = () => Boolean(html.dataset.offline);
    let internetSpat = false; // v kópii: prišla udalosť 'online', stránku treba načítať znova

    // Náhrada za fotku, ktorá nie je uložená v zariadení (priehľadná, ladí s oboma motívmi).
    const NAHRADA_FOTKY = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300">' +
        '<g fill="none" stroke="#d97706" stroke-width="10" stroke-linecap="round" stroke-linejoin="round">' +
        '<rect x="150" y="80" width="100" height="78" rx="12"/><circle cx="200" cy="119" r="20"/>' +
        '<path d="M138 70l124 98"/></g>' +
        '<text x="200" y="215" text-anchor="middle" font-family="system-ui,-apple-system,Segoe UI,sans-serif" ' +
        'font-size="22" font-weight="600" fill="#d97706">' + escapeHtml(preloz('Fotka nie je uložená v zariadení')) + '</text></svg>');

    /** Kedy bola kópia uložená: „dnes o 21:30", „včera o 8:05", „12. 10. o 18:00". */
    function casUlozenia() {
        const datum = new Date(html.dataset.offlineUlozene || '');
        if (isNaN(datum.getTime())) return '';
        const cas = datum.getHours() + ':' + String(datum.getMinutes()).padStart(2, '0');
        const den = new Date(datum);
        den.setHours(0, 0, 0, 0);
        const dnes = new Date();
        dnes.setHours(0, 0, 0, 0);
        const dniDozadu = Math.round((dnes - den) / 86400000);
        if (dniDozadu === 0) return 'dnes o ' + cas;
        if (dniDozadu === 1) return 'včera o ' + cas;
        const rok = datum.getFullYear() !== dnes.getFullYear() ? ' ' + datum.getFullYear() : '';
        return datum.getDate() + '. ' + (datum.getMonth() + 1) + '.' + rok + ' o ' + cas;
    }

    function aktualizujPasik() {
        const pasik = document.getElementById('offlinePasik');
        if (!pasik || !jeAktivny()) return;
        const nadpis = document.getElementById('offlinePasikNadpis');
        const popis = document.getElementById('offlinePasikPopis');
        const tlacidloText = document.getElementById('offlinePasikTlacidloText');
        const ikona = pasik.querySelector('.offline-pasik-ikona');
        const spat = jeKopia() && internetSpat;

        pasik.classList.toggle('je-online', spat);
        ikona?.classList.toggle('bi-wifi-off', !spat);
        ikona?.classList.toggle('bi-wifi', spat);

        if (spat) {
            nadpis.textContent = 'Internet je späť';
            popis.textContent = 'Načítaj aktuálne recepty, potom môžeš znova pridávať a upravovať.';
            tlacidloText.textContent = 'Načítať aktuálne recepty';
        } else if (jeKopia()) {
            const kedy = casUlozenia();
            nadpis.textContent = 'Bez pripojenia';
            popis.textContent = 'Pozeráš recepty uložené v zariadení' + (kedy ? ' (' + kedy + ')' : '') +
                '. Pridávať a upravovať sa dá, až keď bude internet.';
            tlacidloText.textContent = 'Skúsiť znova';
        } else {
            nadpis.textContent = 'Bez pripojenia';
            popis.textContent = 'Recepty si môžeš pozerať ďalej. Pridávať a upravovať sa dá, až keď sa pripojenie vráti.';
        }
    }

    // Klik na tlačidlo, ktoré potrebuje server, zachytíme ešte pred jeho vlastnou akciou
    // (fáza capture na dokumente). Formuláre offline neodošleme vôbec.
    function zablokuj(event) {
        if (!jeAktivny()) return;
        if (event.type === 'click') {
            if (!(event.target instanceof Element) || !event.target.closest('[data-vyzaduje-siet]')) return;
        }
        event.preventDefault();
        event.stopPropagation();
        showToast(jeKopia() && internetSpat
            ? 'Internet je späť. Najprv ťukni hore na „Načítať aktuálne recepty“.'
            : 'Bez internetu sa to nedá. Recepty si teraz môžeš len pozerať.', true);
    }
    document.addEventListener('click', zablokuj, true);
    document.addEventListener('submit', zablokuj, true);

    function nahradFotku(img) {
        if (!jeAktivny() || img.dataset.offlineNahrada || !img.getAttribute('src')) return;
        img.dataset.offlineNahrada = '1';
        img.removeAttribute('srcset');
        img.src = NAHRADA_FOTKY;
        img.alt = 'Fotka nie je uložená v zariadení';
    }
    document.addEventListener('error', (event) => {
        if (event.target instanceof HTMLImageElement) nahradFotku(event.target);
    }, true);
    // Fotky, ktoré zlyhali skôr, než sa načítal tento skript (zachytil ich skript v hlavičke index.php).
    (window.APP_CHYBNE_FOTKY || []).forEach(nahradFotku);

    window.addEventListener('online', () => {
        if (html.dataset.offline === 'bez-siete') {
            delete html.dataset.offline;
            showToast('Pripojenie je späť.');
        } else if (jeKopia()) {
            internetSpat = true;
        }
        aktualizujPasik();
    });
    window.addEventListener('offline', () => {
        internetSpat = false;
        if (!jeKopia()) html.dataset.offline = 'bez-siete';
        aktualizujPasik();
    });

    document.getElementById('offlinePasikTlacidlo')?.addEventListener('click', () => location.reload());
    aktualizujPasik();

    // Pri obnovení stránky prehliadač vráti pozíciu podľa hornej lišty, takže pásik
    // (ktorý online stránka nemala) ostane nad okrajom obrazovky. Kto bol hore,
    // vráti sa hore, aby pásik videl. Hlbšie odscrollovanú pozíciu ani vlastné
    // posúvanie používateľa nemeníme. Sledujeme len chvíľu po načítaní.
    if (jeKopia()) {
        let posuvalPouzivatel = false;
        ['wheel', 'touchstart', 'keydown', 'pointerdown'].forEach((typ) =>
            window.addEventListener(typ, () => { posuvalPouzivatel = true; }, { once: true, passive: true }));
        const ukazPasik = () => {
            const pasik = document.getElementById('offlinePasik');
            if (posuvalPouzivatel || !pasik) return;
            // Pásik je (aspoň čiastočne) nad obrazovkou, ale stránka nie je posunutá oveľa ďalej.
            const r = pasik.getBoundingClientRect();
            if (r.top < 0 && r.bottom > -60) {
                window.scrollTo(0, 0);
            }
        };
        window.addEventListener('scroll', ukazPasik, { passive: true });
        window.addEventListener('load', () => {
            ukazPasik();
            setTimeout(() => window.removeEventListener('scroll', ukazPasik), 1500);
        });
    }

    return { jeAktivny, jeKopia };
})();

/* ========================================================================
   Drobné spoločné pomôcky: dátumy, escapovanie, odoslanie akcie na server.
   ======================================================================== */

/** Dnešný dátum v tvare 2026-10-05 (pre polia typu date). */
function todayISO() {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}

/** 2026-10-05 → „5. 10. 2026". */
function formatSkDate(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
    return m ? Number(m[3]) + '. ' + Number(m[2]) + '. ' + m[1] : '';
}

function escapeHtml(text) {
    return String(text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function csrfToken() {
    return document.querySelector('input[name="csrf_token"]')?.value || '';
}

/** POST akcia na index.php s CSRF tokenom, vráti JSON odpoveď. */
async function appPost(action, params) {
    const formData = new FormData();
    formData.append('action', action);
    formData.append('csrf_token', csrfToken());
    Object.entries(params || {}).forEach(([key, value]) => formData.append(key, value));
    const res = await fetch('index.php', { method: 'POST', body: formData });
    return res.json();
}

/**
 * Výber fotky s náhľadom a tlačidlom na zrušenie výberu (formulár receptu
 * aj okno „Uvarené"). onChange(hasFile) sa volá pri každej zmene.
 */
function bindPhotoPicker({ input, wrap, img, clearBtn, onChange }) {
    let objectUrl = null;

    function show(file) {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
        if (file) {
            objectUrl = URL.createObjectURL(file);
            img.src = objectUrl;
        } else {
            img.removeAttribute('src');
        }
        wrap.classList.toggle('d-none', !file);
        if (onChange) onChange(!!file);
    }

    input.addEventListener('change', () => show(input.files && input.files[0] ? input.files[0] : null));
    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            input.value = '';
            show(null);
            input.focus();
        });
    }

    return {
        reset() {
            input.value = '';
            show(null);
        },
        file: () => (input.files && input.files[0]) || null,
    };
}

/** Fotky receptu od najnovšej. Bez galérie (stará databáza) aspoň titulná fotka bez dátumu. */
function recipePhotoList(data) {
    if (data && Array.isArray(data.photos) && data.photos.length) return data.photos;
    return data && data.imagePath ? [{ id: null, path: data.imagePath, date: null, by: '' }] : [];
}

/** Telefón (rozloženie pod 768 px) — podľa toho istého zlomu ako CSS. */
function jeTelefon() {
    return window.matchMedia('(max-width: 767.98px)').matches;
}

/* ========================================================================
   Suroviny vo formulári receptu — vyhľadávacie pole pridáva riadky do
   zoznamu; každý riadok má nepovinné množstvo, jednotku a poznámku.
   Pri odoslaní sa zoznam zapíše ako JSON do skrytého poľa suroviny_json.
   Na telefóne (verzia 1.9) je riadok zbalený na názov a množstvo, polia
   sa ukážu ceruzkou (Upraviť) a zbalia tlačidlom Hotovo.
   ======================================================================== */
const surovinyPicker = (function initSurovinyPicker() {
    const field = document.getElementById('surovinyField');
    if (!field || !window.Suroviny) return null;

    const S = window.Suroviny;
    const input = document.getElementById('surovinaSearch');
    const list = document.getElementById('surovinyList');
    const hidden = field.querySelector('input[name="suroviny_json"]');
    const jednotky = window.APP_JEDNOTKY || [];

    function rowElements() {
        return Array.from(list.querySelectorAll('.surovina-row'));
    }

    function hasKey(key) {
        return rowElements().some((el) => el.dataset.key === key);
    }

    function ikonaTlacidlo(trieda, ikona, popis) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = trieda;
        btn.setAttribute('aria-label', popis);
        btn.innerHTML = '<i class="bi ' + ikona + '" aria-hidden="true"></i>';
        return btn;
    }

    /** Zbalený riadok na telefóne: „300 g · nastrúhané", alebo „bez množstva". */
    function suhrnRiadka(el) {
        const polia = S.readDetailFields(el);
        return [S.formatDavka(polia), polia.poznamka].filter(Boolean).join(' · ') || 'bez množstva';
    }

    function zbalRiadky(okrem) {
        rowElements().forEach((el) => {
            if (el !== okrem && el.classList.contains('je-upravovana')) zbal(el);
        });
    }

    function zbal(el) {
        el.classList.remove('je-upravovana');
        el.querySelector('.surovina-row-suhrn').textContent = suhrnRiadka(el);
        el.querySelector('.surovina-row-upravit').setAttribute('aria-expanded', 'false');
    }

    function rozbal(el) {
        zbalRiadky(el);
        el.classList.add('je-upravovana');
        el.querySelector('.surovina-row-upravit').setAttribute('aria-expanded', 'true');
        el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        el.querySelector('.sur-mnozstvo').focus({ preventScroll: true });
    }

    function vytvorRiadok(row) {
        const nazov = S.displayName(row.nazov);
        const key = S.normKey(nazov);

        const el = document.createElement('div');
        el.className = 'surovina-row' + (row.id ? '' : ' je-nova');
        el.dataset.id = row.id || '';
        el.dataset.nazov = nazov;
        el.dataset.key = key;

        const head = document.createElement('div');
        head.className = 'surovina-row-head';

        const name = document.createElement('span');
        name.className = 'surovina-row-name';
        name.textContent = nazov;
        head.appendChild(name);

        if (!row.id) {
            const badge = document.createElement('span');
            badge.className = 'badge text-bg-warning';
            badge.textContent = 'nová';
            head.appendChild(badge);
        }

        // Ceruzka len na telefóne (na PC sú polia stále viditeľné).
        const upravit = ikonaTlacidlo('surovina-row-upravit d-md-none', 'bi-pencil', 'Upraviť množstvo: ' + nazov);
        upravit.setAttribute('aria-expanded', 'false');
        upravit.addEventListener('click', () => (el.classList.contains('je-upravovana') ? zbal(el) : rozbal(el)));
        head.appendChild(upravit);

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-sm surovina-row-remove';
        remove.setAttribute('aria-label', 'Odstrániť surovinu ' + nazov);
        remove.title = 'Odstrániť';
        remove.innerHTML = '<i class="bi bi-x-lg"></i>';
        remove.addEventListener('click', () => {
            el.remove();
            // Na telefóne by fokus vyskočil klávesnicu, preto len na PC.
            if (!jeTelefon()) input.focus();
        });
        head.appendChild(remove);
        el.appendChild(head);

        const suhrn = document.createElement('div');
        suhrn.className = 'surovina-row-suhrn d-md-none';
        el.appendChild(suhrn);

        // Recept z fotky (AI): surovina nie je v číselníku, ale podobná áno.
        if (row.navrh && row.navrh.nazov) {
            const navrh = document.createElement('button');
            navrh.type = 'button';
            navrh.className = 'surovina-row-navrh';
            navrh.textContent = 'Nemysleli ste ' + row.navrh.nazov + '?';
            navrh.addEventListener('click', () => {
                const novy = Object.assign({}, row, S.readDetailFields(el), { id: row.navrh.id, nazov: row.navrh.nazov, navrh: null });
                // Ak už rovnaká surovina v zozname je, druhú netreba.
                const novyKluc = S.normKey(S.displayName(novy.nazov));
                rowElements().forEach((ine) => { if (ine !== el && ine.dataset.key === novyKluc) ine.remove(); });
                el.replaceWith(vytvorRiadok(novy));
            });
            el.appendChild(navrh);
        }

        const polia = S.createDetailFields(row, jednotky, nazov);
        const hotovo = document.createElement('button');
        hotovo.type = 'button';
        hotovo.className = 'btn btn-primary surovina-row-hotovo d-md-none';
        hotovo.textContent = 'Hotovo';
        hotovo.addEventListener('click', () => {
            zbal(el);
            upravit.focus({ preventScroll: true });
        });
        polia.appendChild(hotovo);
        polia.addEventListener('input', () => { suhrn.textContent = suhrnRiadka(el); });
        polia.addEventListener('change', () => { suhrn.textContent = suhrnRiadka(el); });
        // Enter v poli množstva/poznámky na telefóne = Hotovo (nie odoslanie formulára).
        polia.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && jeTelefon() && e.target.tagName === 'INPUT') {
                e.preventDefault();
                hotovo.click();
            }
        });
        el.appendChild(polia);
        suhrn.textContent = suhrnRiadka(el);
        return el;
    }

    function addRow(row) {
        const key = S.normKey(S.displayName(row.nazov));
        if (!key || hasKey(key)) return null;
        const el = vytvorRiadok(row);
        list.appendChild(el);
        return el;
    }

    function getRows() {
        return rowElements().map((el) => Object.assign(
            { id: el.dataset.id ? Number(el.dataset.id) : null, nazov: el.dataset.nazov },
            S.readDetailFields(el)
        ));
    }

    S.attachCombobox(input, {
        items: window.APP_SUROVINY || [],
        isTaken: (item) => hasKey(item.key),
        onPick: (item) => {
            const el = addRow({ id: item.id, nazov: item.nazov });
            input.value = '';
            // Telefón: nová surovina sa rovno otvorí na zadanie množstva; PC: pokračuje sa v hľadaní.
            if (el && jeTelefon()) rozbal(el);
            else input.focus();
        },
    });

    return {
        setRows(rows) {
            list.replaceChildren();
            input.value = '';
            (rows || []).forEach(addRow);
        },
        getRows,
        /** Text rozpísaný vo vyhľadávacom poli, ktorý ešte nebol pridaný do zoznamu. */
        pendingText: () => input.value.trim(),
        focusSearch: () => input.focus(),
        sync() { hidden.value = JSON.stringify(getRows()); },
    };
})();

/* ========================================================================
   Nákupný zoznam — spoločný pre všetkých používateľov. Zoznam sa načíta zo
   servera pri každom otvorení a každá akcia vráti jeho čerstvý stav.
   ======================================================================== */
const shopping = (function initShopping() {
    const modalEl = document.getElementById('shoppingModal');
    if (!modalEl || !window.Suroviny) return null;

    const S = window.Suroviny;
    const listEl = document.getElementById('shoppingList');
    const countEl = document.getElementById('shoppingCount');
    const input = document.getElementById('shoppingAddInput');
    const pridatMnozstvo = document.getElementById('shoppingAddMnozstvo');
    const pridatJednotka = document.getElementById('shoppingAddJednotka');
    const JEDNOTKY_NAKUP = ['ks', 'g', 'kg', 'ml', 'dl', 'l', 'balenie', 'PL', 'ČL', 'plátok', 'strúčik'];
    let items = [];
    let upravuje = null; // id položky, pri ktorej je otvorená úprava množstva (3.7)
    // Ukážková položka zo sprievodcu (3.7): je len v tomto zariadení, na server nejde,
    // ostatní ju neuvidia. Zmizne, keď sa okno Nákup zavrie.
    let ukazka = null;

    // Obnovovanie zoznamu, aby bolo vidno aj zmeny z iných zariadení (napr. dvaja
    // nakupujú naraz). Kým je okno Nákup otvorené a appka na obrazovke, zoznam sa
    // stiahne každých OBNOVA_MS. Pri návrate do appky alebo internetu hneď.
    // Na pozadí sa nerobí nič, nemíňa to batériu ani dáta.
    const OBNOVA_MS = 5000;
    let casovac = null;
    let poradie = 0;        // poradové číslo každej požiadavky
    let aplikovane = 0;     // poradie poslednej odpovede, ktorá sa ukázala
    let generacia = 0;      // zvýši sa pri každej zmene od používateľa (odškrtnutie, pridanie…)
    let akcieBezia = 0;     // zmeny, na ktorých odpoveď sa ešte čaká
    let prihlasenieVyprsalo = false;
    // Stav okna podľa udalostí Bootstrapu — trieda 'show' pribudne až po animácii,
    // čiže často neskôr, než príde prvá odpoveď zo servera.
    let otvorene = false;

    const oknoOtvorene = () => otvorene;
    const mozeObnovovat = () => !prihlasenieVyprsalo && document.visibilityState === 'visible'
        && navigator.onLine !== false && !OfflineRezim.jeAktivny();

    function naplanujObnovu() {
        clearTimeout(casovac);
        casovac = null;
        if (oknoOtvorene() && mozeObnovovat()) {
            casovac = setTimeout(async () => {
                await obnov();
                naplanujObnovu();
            }, OBNOVA_MS);
        }
    }

    /** Tiché načítanie zoznamu zo servera (bez hlásenia chýb pripojenia). */
    function obnov() {
        if (!mozeObnovovat()) return Promise.resolve();
        return call('shopping_get', null, { ticho: true });
    }

    // Návrat do appky (prepnutie z inej appky, odomknutie telefónu) alebo návrat internetu:
    // obnovíme hneď, aj odznak s počtom, keď okno nie je otvorené.
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            obnov().then(naplanujObnovu);
        } else {
            naplanujObnovu(); // zastaví obnovovanie
        }
    });
    window.addEventListener('online', () => setTimeout(() => obnov().then(naplanujObnovu), 500));
    modalEl.addEventListener('show.bs.modal', () => { otvorene = true; });
    modalEl.addEventListener('hidden.bs.modal', () => {
        otvorene = false;
        naplanujObnovu();
        if (ukazka) {
            ukazka = null;
            render();
        }
    });

    /** Sprievodca (3.7): „2 l mlieko" → položka ako naozajstná, ale len na obrazovke. */
    function pridajUkazku(text) {
        const bezDiakritiky = (s) => String(s).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
        const m = /^\s*(\d+(?:[.,]\d+)?)\s*(ks|kg|g|ml|dl|l)\.?\s+(.+)$/i.exec(text);
        const hladane = bezDiakritiky(m ? m[3] : text);
        const zoznam = window.APP_SUROVINY || [];
        const surovina = zoznam.find((s) => bezDiakritiky(s.nazov) === hladane)
            || zoznam.find((s) => bezDiakritiky(s.nazov).startsWith(hladane + ' '));
        const nazov = surovina ? surovina.nazov : (m ? m[3] : text).trim().replace(/^./, (c) => c.toUpperCase());
        ukazka = {
            id: 'ukazka', ukazka: true, nazov, kategoria: surovina?.kategoria || '',
            mnozstvo: m ? Number(m[1].replace(',', '.')) : null, jednotka: m ? m[2].toLowerCase() : '',
            zdroj: '', kupene: false,
        };
        render();
    }

    function openModal() {
        const show = () => {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            call('shopping_get').then(naplanujObnovu);
            window.letakyApi?.nacitaj(); // 3.6: akcie z letákov pri položkách
        };
        // Ak je otvorené iné okno (napr. náhľad receptu), najprv ho zavrieme —
        // dve okná naraz Bootstrap nezvláda.
        const other = Array.from(document.querySelectorAll('.modal.show')).find((el) => el !== modalEl);
        if (other) {
            other.addEventListener('hidden.bs.modal', show, { once: true });
            bootstrap.Modal.getInstance(other)?.hide();
        } else {
            show();
        }
    }

    /**
     * Odoslanie akcie na server. Každá odpoveď obsahuje celý aktuálny zoznam.
     * Odpoveď sa ukáže, len ak je novšia než posledná ukázaná. Obnova (shopping_get),
     * počas ktorej používateľ niečo zmenil, sa zahodí — inak by napr. práve
     * odškrtnutá položka na chvíľu skočila späť.
     * opts.ticho: pri obnove nehlásime chyby pripojenia (skúsi sa o chvíľu znova).
     */
    async function call(action, params, opts = {}) {
        const jeObnova = action === 'shopping_get';
        const moje = ++poradie;
        const gen = jeObnova ? generacia : ++generacia;
        if (!jeObnova) akcieBezia++;

        const formData = new FormData();
        formData.append('action', action);
        formData.append('csrf_token', document.querySelector('input[name="csrf_token"]')?.value || '');
        Object.entries(params || {}).forEach(([key, value]) => formData.append(key, value));
        try {
            const res = await fetch('index.php', { method: 'POST', body: formData });
            // Vypršané prihlásenie: server presmeruje na prihlasovaciu stránku namiesto JSON.
            const jeJson = (res.headers.get('Content-Type') || '').includes('application/json');
            if ((res.redirected && /login\.php/.test(res.url)) || !jeJson) {
                vyprsaloPrihlasenie(opts.ticho);
                return { success: false };
            }
            const data = await res.json();
            if (res.status === 403 && jeObnova) {
                // Neplatný bezpečnostný token (napr. prihlásenie v inom okne) — stránku treba obnoviť.
                vyprsaloPrihlasenie(opts.ticho);
                return data;
            }
            const aktualna = moje > aplikovane && (!jeObnova || (gen === generacia && akcieBezia === (jeObnova ? 0 : 1)));
            if (data.items && aktualna) {
                aplikovane = moje;
                nastavPolozky(data.items);
            }
            if (!data.success && !(jeObnova && opts.ticho)) showToast(data.error || 'Akcia zlyhala.', true);
            return data;
        } catch (err) {
            if (!opts.ticho) showToast('Chyba pripojenia k serveru.', true);
            return { success: false };
        } finally {
            if (!jeObnova) akcieBezia--;
        }
    }

    /** Prekreslí zoznam, len ak sa naozaj zmenil (inak by blikal pri každej obnove). */
    function nastavPolozky(nove) {
        if (JSON.stringify(nove) === JSON.stringify(items) && listEl.childElementCount) return;
        items = nove;
        render();
    }

    /** Automatická obnova to oznámi len raz, akcia používateľa (ťuknutie) vždy. */
    function vyprsaloPrihlasenie(ticho) {
        if (prihlasenieVyprsalo && ticho) return;
        prihlasenieVyprsalo = true;
        naplanujObnovu();
        showToast('Prihlásenie vypršalo. Obnov stránku, aby sa nákupný zoznam znova aktualizoval.', true,
            { label: 'Obnoviť stránku', onClick: () => location.reload() });
    }

    /**
     * „1,5 kg Múka hladká", „1½ ČL Soľ" — množstvo v najvhodnejšej jednotke
     * (Suroviny.prevedDavku). Kusy sa zaokrúhľujú nahor, aby sa nekúpilo menej.
     */
    function itemLabel(item) {
        const davka = S.prevedDavku(item.mnozstvo, item.jednotka, { nakup: true }).text;
        return { davka, text: (davka ? davka + ' ' : '') + item.nazov };
    }

    function itemRow(item) {
        const row = document.createElement('div');
        row.className = 'shopping-item' + (item.kupene ? ' is-bought' : '');
        row.dataset.itemId = item.id;

        const label = document.createElement('label');
        label.className = 'shopping-item-label';
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.className = 'form-check-input shopping-check';
        checkbox.checked = item.kupene;
        checkbox.disabled = !!window.APP_POZERATEL; // pozerateľ (3.8) zoznam len vidí
        checkbox.addEventListener('change', () => {
            row.classList.toggle('is-bought', checkbox.checked);
            if (item.ukazka) { // sprievodca: len na obrazovke, server nič nedostane
                ukazka.kupene = checkbox.checked;
                render();
                return;
            }
            call('shopping_toggle', { item_id: item.id, kupene: checkbox.checked ? 1 : 0 });
        });

        const text = document.createElement('span');
        text.className = 'shopping-item-text';
        const { davka } = itemLabel(item);
        if (davka) {
            const qty = document.createElement('span');
            qty.className = 'shopping-item-qty';
            qty.textContent = davka + ' ';
            text.appendChild(qty);
        }
        text.appendChild(document.createTextNode(item.nazov)); // po česky ho preloží preklad.js (3.8)
        if (item.zdroj && !item.kupene) {
            const zdroj = document.createElement('span');
            zdroj.className = 'shopping-item-zdroj';
            zdroj.textContent = item.zdroj;
            text.appendChild(zdroj);
        }
        // 3.6: najlacnejšia akcia v letákoch („v akcii v Lidli 1,49 €")
        const akcia = !item.kupene && window.letakyApi ? window.letakyApi.najlacnejsia(item.nazov) : null;
        if (akcia) {
            const znacka = document.createElement('span');
            znacka.className = 'shopping-item-akcia';
            znacka.textContent = 'v akcii ' + akcia.v + ' ' + akcia.cenaText + (akcia.podmienka ? ' (' + akcia.podmienka + ')' : '');
            text.appendChild(znacka);
        }
        if (item.ukazka) {
            row.classList.add('je-ukazka');
            const pozn = document.createElement('span');
            pozn.className = 'shopping-item-zdroj';
            pozn.textContent = 'ukážka, vidíš ju len ty';
            text.appendChild(pozn);
        }
        label.append(checkbox, text);

        // Úprava množstva (3.7): ťuknutie na tlačidlo s množstvom otvorí v riadku veľké − / + a jednotku
        const qtyBtn = document.createElement('button');
        qtyBtn.type = 'button';
        qtyBtn.className = 'btn shopping-item-uprav' + (davka ? '' : ' je-prazdne');
        qtyBtn.setAttribute('aria-label', 'Upraviť množstvo: ' + item.nazov + (davka ? ', teraz ' + davka : ''));
        qtyBtn.innerHTML = davka ? '<i class="bi bi-pencil" aria-hidden="true"></i>' : '<i class="bi bi-plus-slash-minus" aria-hidden="true"></i>';
        qtyBtn.hidden = !!item.kupene;
        qtyBtn.addEventListener('click', () => {
            if (item.ukazka) return; // ukážka zo sprievodcu: ceruzka sa len ukazuje
            upravuje = item.id;
            render();
            listEl.querySelector('[data-item-id="' + item.id + '"] .shopping-uprava-cislo')?.focus();
        });

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-sm surovina-row-remove';
        remove.title = 'Odstrániť zo zoznamu';
        remove.setAttribute('aria-label', 'Odstrániť zo zoznamu: ' + item.nazov);
        remove.innerHTML = '<i class="bi bi-x-lg"></i>';
        remove.addEventListener('click', () => {
            if (item.ukazka) {
                ukazka = null;
                render();
                return;
            }
            call('shopping_delete', { item_id: item.id });
        });

        row.append(label, qtyBtn, remove);
        if (upravuje === item.id && !item.kupene) row.append(upravaMnozstva(item));
        return row;
    }

    /** Riadok úpravy množstva: [−] [číslo] [+] [jednotka] [Uložiť] [Zrušiť]. Prázdne číslo = bez množstva. */
    function upravaMnozstva(item) {
        const pekne = S.prevedDavku(item.mnozstvo, item.jednotka, { nakup: true });
        const el = document.createElement('div');
        el.className = 'shopping-uprava';
        el.innerHTML = '<button type="button" class="btn shopping-uprava-krok" data-krok="-1" aria-label="Menej"><i class="bi bi-dash-lg"></i></button>'
            + '<input type="text" inputmode="decimal" class="form-control shopping-uprava-cislo" maxlength="8" aria-label="Množstvo">'
            + '<button type="button" class="btn shopping-uprava-krok" data-krok="1" aria-label="Viac"><i class="bi bi-plus-lg"></i></button>'
            + '<select class="form-select shopping-uprava-jednotka" aria-label="Jednotka"></select>'
            + '<button type="button" class="btn btn-primary shopping-uprava-ulozit">Uložiť</button>'
            + '<button type="button" class="btn shopping-uprava-zrusit" aria-label="Zrušiť"><i class="bi bi-x-lg"></i></button>';
        const cislo = el.querySelector('.shopping-uprava-cislo');
        const jednotka = el.querySelector('.shopping-uprava-jednotka');
        JEDNOTKY_NAKUP.forEach((j) => jednotka.add(new Option(j, j)));
        cislo.value = pekne.mnozstvo ? String(pekne.mnozstvo).replace('.', ',') : '';
        jednotka.value = JEDNOTKY_NAKUP.includes(pekne.jednotka) ? pekne.jednotka : 'ks';
        const hodnota = () => Number(String(cislo.value).replace(',', '.')) || 0;
        const krok = () => ({ g: 100, ml: 100, kg: 0.5, l: 0.5, dl: 1 }[jednotka.value] || 1);
        el.querySelectorAll('.shopping-uprava-krok').forEach((btn) => btn.addEventListener('click', () => {
            const nove = Math.max(0, Math.round((hodnota() + Number(btn.dataset.krok) * krok()) * 100) / 100);
            cislo.value = nove ? String(nove).replace('.', ',') : '';
        }));
        const zavri = () => { upravuje = null; render(); };
        el.querySelector('.shopping-uprava-zrusit').addEventListener('click', zavri);
        const uloz = () => {
            const m = hodnota();
            upravuje = null;
            call('shopping_set_qty', { item_id: item.id, mnozstvo: m > 0 ? m : '', jednotka: m > 0 ? jednotka.value : '' });
        };
        el.querySelector('.shopping-uprava-ulozit').addEventListener('click', uloz);
        cislo.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); uloz(); }
            if (e.key === 'Escape') { e.preventDefault(); zavri(); }
        });
        return el;
    }

    function groupHeading(text) {
        const heading = document.createElement('div');
        heading.className = 'shopping-group';
        heading.textContent = text;
        return heading;
    }

    function render() {
        const open = items.filter((item) => !item.kupene);
        const bought = items.filter((item) => item.kupene);

        // Odznak pri Nákupnom zozname v bočnej ponuke (PC).
        if (countEl) {
            countEl.textContent = open.length;
            countEl.setAttribute('aria-label', 'Položiek na kúpenie: ' + open.length);
            countEl.classList.toggle('d-none', open.length === 0);
        }
        // Odznak pri Nákupe v spodnej lište (telefón).
        const listaPocetEl = document.getElementById('spodnaListaPocet');
        if (listaPocetEl) {
            listaPocetEl.textContent = open.length;
            listaPocetEl.classList.toggle('d-none', open.length === 0);
        }

        // Pri prekreslení (aj pri obnove z iného zariadenia) zachováme posun okna
        // a fokus na políčku tej istej položky.
        // Posúva sa celé okno (.modal), na menších dialógoch môže aj jeho telo.
        const posuvne = [modalEl, listEl.closest('.modal-body')].filter(Boolean);
        const posuny = posuvne.map((el) => el.scrollTop);
        const fokusId = listEl.contains(document.activeElement)
            ? document.activeElement.closest('[data-item-id]')?.dataset.itemId : null;
        const fokusTrieda = fokusId && document.activeElement.classList.contains('shopping-check') ? '.shopping-check' : 'button';
        // Ukážka zo sprievodcu: medzi nekúpené k svojej kategórii (bez nej navrch), do odznaku sa nepočíta
        const naVykreslenie = [open.slice(), bought.slice()];
        if (ukazka && ukazka.kupene) {
            naVykreslenie[1].unshift(ukazka);
        } else if (ukazka) {
            // bez kategórie na koniec (ako Ostatné zo servera), inak za poslednú položku tej istej kategórie
            const pozicia = !ukazka.kategoria ? open.length : open.map((i) => i.kategoria).lastIndexOf(ukazka.kategoria) + 1;
            naVykreslenie[0].splice(pozicia, 0, ukazka);
        }
        try {
            vykresliZoznam(...naVykreslenie);
        } finally {
            posuvne.forEach((el, i) => { el.scrollTop = posuny[i]; });
            if (fokusId) listEl.querySelector('[data-item-id="' + fokusId + '"] ' + fokusTrieda)?.focus({ preventScroll: true });
        }
    }

    function vykresliZoznam(open, bought) {
        listEl.replaceChildren();
        if (!open.length && !bought.length) {
            const empty = document.createElement('p');
            empty.className = 'text-secondary small mb-0';
            empty.textContent = 'Zoznam je prázdny. Suroviny pridáš tlačidlom s košíkom pri recepte, alebo napíš položku do poľa hore.';
            listEl.appendChild(empty);
            return;
        }

        // Nekúpené podľa kategórie (poradie určuje server), aby sa v obchode išlo po oddeleniach.
        let lastGroup = null;
        open.forEach((item) => {
            const group = item.kategoria || 'Ostatné';
            if (group !== lastGroup) {
                listEl.appendChild(groupHeading(group));
                lastGroup = group;
            }
            listEl.appendChild(itemRow(item));
        });

        if (bought.length) {
            listEl.appendChild(groupHeading('Kúpené (' + bought.length + ')'));
            bought.forEach((item) => listEl.appendChild(itemRow(item)));
        }
    }

    S.attachCombobox(input, {
        items: window.APP_SUROVINY || [],
        newLabel: (nazov) => 'Pridať „' + nazov + '“ na zoznam',
        onPick: (item) => {
            const text = input.value;
            const mnozstvo = (pridatMnozstvo?.value || '').trim().replace(',', '.');
            input.value = '';
            if (pridatMnozstvo) pridatMnozstvo.value = '';
            input.focus();
            // 3.7: množstvo z polí, inak ho server rozpozná z napísaného textu („2 l mlieko")
            call('shopping_add_item', { surovina_id: item.id || '', nazov: item.nazov, text,
                mnozstvo: Number(mnozstvo) > 0 ? mnozstvo : '', jednotka: Number(mnozstvo) > 0 ? (pridatJednotka?.value || 'ks') : '' });
            if (pridatJednotka) pridatJednotka.value = 'ks';
        },
    });

    /**
     * Názov poznámky v Keepe = recepty, z ktorých zoznam vznikol („Lievance, Chlieb").
     * Pri viac než troch receptoch sa zvyšok skráti; bez receptov ostáva „Nákupný zoznam".
     */
    function shareTitle(open) {
        const names = [];
        open.forEach((item) => (item.zdroj || '').split(',').forEach((part) => {
            const name = part.trim();
            if (name && !names.includes(name)) names.push(name);
        }));
        if (!names.length) return 'Nákupný zoznam';
        return names.length > 3
            ? names.slice(0, 3).join(', ') + ' a ďalšie (' + (names.length - 3) + ')'
            : names.join(', ');
    }

    document.getElementById('shoppingClearBought').addEventListener('click', () => call('shopping_clear', { mode: 'bought' }));
    document.getElementById('shoppingClearAll').addEventListener('click', () => {
        if (confirm('Naozaj vymazať celý nákupný zoznam?')) call('shopping_clear', { mode: 'all' });
    });

    // Zdieľanie: jedna položka na riadok bez odrážok — Google Keep z toho po zapnutí
    // začiarkavacích políčok spraví odškrtávací zoznam.
    document.getElementById('shoppingShareBtn').addEventListener('click', async () => {
        const open = items.filter((item) => !item.kupene);
        if (!open.length) {
            showToast('Na zozname nie je nič na kúpenie.', true);
            return;
        }
        const text = open.map((item) => itemLabel(item).text).join('\n');
        const title = shareTitle(open);
        if (navigator.share) {
            try {
                await navigator.share({ title, text });
            } catch (err) {
                if (err.name !== 'AbortError') showToast('Zdieľanie sa nepodarilo.', true);
            }
            return;
        }
        try {
            await navigator.clipboard.writeText(text);
            showToast('Zoznam je skopírovaný do schránky, vlož ho do Keepu.');
        } catch (err) {
            showToast('Zdieľanie nie je v tomto prehliadači podporované.', true);
        }
    });

    // 3.6: keď sa načítajú akcie z letákov, prekreslí sa zoznam (značky „v akcii")
    window.addEventListener('letaky-nacitane', () => { if (items.length) render(); });

    return {
        open: openModal,
        obnov: () => call('shopping_get', null, { ticho: true }), // 3.6: po pridaní tipu z letákov (odznak s počtom)
        ukazka: pridajUkazku, // 3.7: sprievodca — položka len na obrazovke
        async addRecipe(recipeId, servings, button) {
            if (button) button.disabled = true;
            const data = await call('shopping_add_recipe', servings ? { recipe_id: recipeId, servings } : { recipe_id: recipeId });
            if (button) button.disabled = false;
            if (data.success) {
                showToast('Pridané do nákupu (' + data.added + ').', false, { label: 'Zobraziť zoznam', onClick: openModal });
            }
        },
    };
})();

function openShoppingModal() {
    if (shopping) shopping.open();
}

/* ========================================================================
   Objednané jedlo (verzia 2.2) — Wolt, Bolt Food… zvlášť od receptov.
   Od verzie 2.3 je to samostatná stránka na celú obrazovku namiesto receptov
   (#strankaObjednane), nie okno. Na stránke sú dve časti: zoznam a formulár.

   Ktorá stránka a časť sa ukazuje, určuje adresa:
     index.php                       → Recepty
     index.php#objednane             → Objednané jedlo, zoznam
     index.php#objednane-formular    → Objednané jedlo, formulár (pridať / upraviť)
     index.php#objednane-12          → náhľad objednávky č. 12 (od 2.5, ako náhľad receptu)
   Každý prechod pridá záznam do histórie prehliadača, takže tlačidlo Späť
   (aj systémové na Androide) vráti z formulára na zoznam a zo zoznamu na recepty.
   V history.state.hlbka je, koľko takých záznamov je nad receptami.

   Zoznam je priamo v stránke (window.APP_OBJEDNAVKY), takže sa dá pozrieť
   aj bez internetu. Pri príchode na stránku sa potichu stiahne čerstvý zo
   servera a každá akcia (uloženie, zmazanie) vráti celý aktuálny zoznam.
   ======================================================================== */
const objednavky = (function initObjednavky() {
    const strankaEl = document.getElementById('strankaObjednane');
    if (!strankaEl) return null;

    const SLUZBY = window.APP_OBJEDNAVKY_SLUZBY || {};
    const ZNAKY = window.APP_OBJEDNAVKY_ZNAKY || {};
    const MESIACE = ['Január', 'Február', 'Marec', 'Apríl', 'Máj', 'Jún', 'Júl', 'August', 'September', 'Október', 'November', 'December'];
    const DNI = ['nedeľa', 'pondelok', 'utorok', 'streda', 'štvrtok', 'piatok', 'sobota'];

    const $ = (id) => document.getElementById(id);
    const zoznamEl = $('objednavkyZoznam');
    const naposledyEl = $('objednavkyNaposledy');
    const hladajEl = $('objednavkyHladaj');
    const cipy = Array.from(strankaEl.querySelectorAll('.objednavky-cip'));
    const form = $('objednavkaForm');
    const chybaEl = $('objednavkaChyba');
    const tipyEl = $('objednavkaTipy');
    const zmazatBtn = $('objednavkaZmazat');

    let polozky = Array.isArray(window.APP_OBJEDNAVKY) ? window.APP_OBJEDNAVKY : [];
    let filterSluzba = '';
    let upravovana = null; // objednávka vo formulári (null = nová)
    let formularPripraveny = false; // formulár bol v tejto návšteve otvorený (inak #objednane-formular = zoznam)
    let strankaTeraz = 'recepty';
    let nahladId = 0;               // objednávka v náhľade (#objednane-ID), 0 = náhľad nie je otvorený
    let vybranaFotka = null;        // nová fotka z formulára (File), odošle sa ako 'foto' (verzia 2.4)
    let nahladUrl = null;           // dočasná adresa náhľadu vybranej fotky (URL.createObjectURL)

    /* ── Pomôcky na text a dátumy ── */
    const normalizuj = (text) => (window.Suroviny ? window.Suroviny.normKey(text) : String(text || '').toLowerCase());

    /** Počet dní medzi dvoma dátumami Y-m-d (bez vplyvu časového pásma). */
    function dniMedzi(od, po) {
        const utc = (iso) => {
            const [r, m, d] = iso.split('-').map(Number);
            return Date.UTC(r, m - 1, d);
        };
        return Math.round((utc(po) - utc(od)) / 86400000);
    }

    /** „dnes", „včera", „pred 5 dňami", „pred 3 mesiacmi", „pred rokom". */
    function predKolko(iso) {
        const dni = dniMedzi(iso, todayISO());
        if (dni <= 0) return 'dnes';
        if (dni === 1) return 'včera';
        if (dni <= 60) return 'pred ' + dni + ' dňami';
        if (dni < 365) return 'pred ' + Math.round(dni / 30) + ' mesiacmi';
        const roky = Math.floor(dni / 365);
        return roky === 1 ? 'pred rokom' : 'pred ' + roky + ' rokmi';
    }

    /** „sobota 7. 11." (rok len pri inom než tomto roku). */
    function denADatum(iso) {
        const [r, m, d] = iso.split('-').map(Number);
        const den = DNI[new Date(Date.UTC(r, m - 1, d)).getUTCDay()];
        return den + ' ' + d + '. ' + m + '.' + (r !== new Date().getFullYear() ? ' ' + r : '');
    }

    const formatCena = (cena) => cena.toFixed(2).replace('.', ',') + ' €';
    const pocetObjednavok = (n) => n + ' ' + (n === 1 ? 'objednávka' : (n >= 2 && n <= 4 ? 'objednávky' : 'objednávok'));
    const nazovSluzby = (kluc) => SLUZBY[kluc] || SLUZBY.ine || 'Iné';

    /** Farebný krúžok služby: „W", „B", „Bi" (OBJEDNAVKY_ZNAKY), pri Iné ikona obchodu. */
    function znak(sluzba) {
        const el = document.createElement('span');
        el.className = 'objednavka-znak';
        el.dataset.sluzba = SLUZBY[sluzba] ? sluzba : 'ine';
        el.setAttribute('aria-hidden', 'true');
        if (ZNAKY[sluzba]) el.textContent = ZNAKY[sluzba];
        else el.innerHTML = '<i class="bi bi-shop"></i>';
        return el;
    }

    /** <img> fotky objednávky (lazy; bez internetu ju OfflineRezim nahradí obrázkom „nie je uložená"). */
    function obrazok(cesta) {
        const img = document.createElement('img');
        img.src = cesta;
        img.alt = '';
        img.loading = 'lazy';
        return img;
    }

    /** Riadok zoznamu: „★ 4,5"; náhľad: „priemer 4,5 ★ z 2 hodnotení". Bez hodnotení '' / „Zatiaľ bez hodnotenia". */
    function suhrnHodnotenia(o, kratko = false) {
        const h = o.hodnotenie || { priemer: 0, pocet: 0 };
        if (!h.pocet) return kratko ? '' : 'Zatiaľ bez hodnotenia';
        const priemer = h.priemer.toFixed(1).replace('.', ',');
        if (kratko) return '★ ' + priemer;
        return 'priemer ' + priemer + ' ★ z ' + h.pocet + ' ' + (h.pocet === 1 ? 'hodnotenia' : 'hodnotení');
    }

    /** Hlavný názov objednávky: reštaurácia, inak prvý riadok toho, čo sme mali. */
    const nadpisPolozky = (o) => o.restauracia || (o.jedlo || '').split('\n')[0];

    /* ── Komunikácia so serverom ── */
    async function call(action, params, opts = {}) {
        const formData = params instanceof FormData ? params : new FormData();
        if (!(params instanceof FormData)) Object.entries(params || {}).forEach(([k, v]) => formData.append(k, v));
        formData.set('action', action);
        formData.set('csrf_token', csrfToken());
        try {
            const res = await fetch('index.php', { method: 'POST', body: formData });
            // Vypršané prihlásenie: server presmeruje na prihlasovaciu stránku namiesto JSON.
            if (!(res.headers.get('Content-Type') || '').includes('application/json')) {
                if (!opts.ticho) {
                    showToast('Prihlásenie vypršalo. Obnov stránku a skús to znova.', true,
                        { label: 'Obnoviť stránku', onClick: () => location.reload() });
                }
                return { success: false, error: '' };
            }
            const data = await res.json();
            if (Array.isArray(data.polozky)) {
                polozky = data.polozky;
                vykresli();
            }
            return data;
        } catch (err) {
            if (!opts.ticho) showToast('Chyba pripojenia k serveru.', true);
            return { success: false, error: '' };
        }
    }

    /* ── Zoznam ── */
    function vyfiltrovane() {
        const hladane = normalizuj(hladajEl.value).trim();
        return polozky.filter((o) => (!filterSluzba || o.sluzba === filterSluzba)
            && (!hladane || normalizuj(o.restauracia + ' ' + o.jedlo).includes(hladane)));
    }

    function vykresliNaposledy(zobrazene) {
        const hladane = hladajEl.value.trim();
        if (!polozky.length) {
            naposledyEl.classList.add('d-none');
            return;
        }
        naposledyEl.classList.remove('d-none');
        naposledyEl.replaceChildren();

        const ikona = document.createElement('span');
        ikona.className = 'objednavky-naposledy-ikona';
        ikona.setAttribute('aria-hidden', 'true');
        ikona.innerHTML = '<i class="bi bi-clock-history"></i>';
        if (zobrazene[0]?.foto) {
            // Ak má posledná objednávka fotku, ukáže sa namiesto hodín (verzia 2.4).
            ikona.classList.add('ma-fotku');
            ikona.replaceChildren(obrazok(zobrazene[0].foto));
        }
        const text = document.createElement('div');
        text.className = 'min-w-0';
        const popis = document.createElement('div');
        popis.className = 'objednavky-naposledy-popis';
        popis.textContent = hladane ? 'Naposledy „' + hladane + '“'
            : filterSluzba ? 'Naposledy cez ' + nazovSluzby(filterSluzba) : 'Naposledy objednané';
        const kedy = document.createElement('div');
        kedy.className = 'objednavky-naposledy-kedy';
        const co = document.createElement('div');
        co.className = 'objednavky-naposledy-co';

        const prva = zobrazene[0];
        if (prva) {
            kedy.textContent = predKolko(prva.datum);
            co.textContent = [nadpisPolozky(prva), nazovSluzby(prva.sluzba), denADatum(prva.datum)].filter(Boolean).join(' · ');
        } else {
            kedy.textContent = 'Nič sme nenašli';
            co.textContent = 'Skús iné slovo alebo ťukni na Všetko.';
        }
        text.append(popis, kedy, co);
        naposledyEl.append(ikona, text);
    }

    function riadok(o) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'objednavka';
        btn.dataset.id = o.id;

        const text = document.createElement('span');
        text.className = 'objednavka-text';
        const nazov = document.createElement('span');
        nazov.className = 'objednavka-nazov';
        nazov.textContent = nadpisPolozky(o);
        text.appendChild(nazov);

        // Čo sme mali (ak nie je už v nadpise namiesto reštaurácie)
        if (o.restauracia && o.jedlo) {
            const jedlo = document.createElement('span');
            jedlo.className = 'objednavka-jedlo';
            jedlo.textContent = o.jedlo;
            text.appendChild(jedlo);
        }

        const meta = document.createElement('span');
        meta.className = 'objednavka-meta';
        meta.textContent = [denADatum(o.datum), predKolko(o.datum), nazovSluzby(o.sluzba),
            o.cena !== null ? formatCena(o.cena) : '', suhrnHodnotenia(o, true), o.pridal].filter(Boolean).join(' · ');
        text.appendChild(meta);

        const sipka = document.createElement('i');
        sipka.className = 'bi bi-chevron-right objednavka-sipka';
        sipka.setAttribute('aria-hidden', 'true');

        if (o.foto) {
            // Miniatúra fotky, v rohu malý krúžok služby (verzia 2.4).
            const miniatura = document.createElement('span');
            miniatura.className = 'objednavka-foto';
            const maly = znak(o.sluzba);
            maly.classList.add('je-maly');
            miniatura.append(obrazok(o.foto), maly);
            btn.append(miniatura, text, sipka);
        } else {
            btn.append(znak(o.sluzba), text, sipka);
        }
        btn.setAttribute('aria-label', 'Zobraziť: ' + meta.textContent.split(' · ')[0] + ', ' + nazov.textContent);
        // Klik otvorí náhľad (od 2.5), upraviť sa dá až z neho. Náhľad ide aj bez internetu.
        btn.addEventListener('click', () => otvorNahlad(o));
        return btn;
    }

    function vykresli() {
        if (nahladId) vykresliNahlad();
        const zobrazene = vyfiltrovane();
        vykresliNaposledy(zobrazene);
        zoznamEl.replaceChildren();

        if (!polozky.length) {
            const prazdne = document.createElement('div');
            prazdne.className = 'objednavky-prazdne';
            prazdne.innerHTML = '<i class="bi bi-bag" aria-hidden="true"></i>' +
                '<p>Zatiaľ tu nič nie je.<br>Keď si niečo objednáte, zapíš to tlačidlom <b>Pridať objednávku</b>.</p>';
            zoznamEl.appendChild(prazdne);
            return;
        }

        // Po mesiacoch, pri mesiaci počet objednávok a súčet cien (ak sú zapísané).
        const mesiace = [];
        zobrazene.forEach((o) => {
            const kluc = o.datum.slice(0, 7);
            let mesiac = mesiace[mesiace.length - 1];
            if (!mesiac || mesiac.kluc !== kluc) {
                mesiac = { kluc, polozky: [] };
                mesiace.push(mesiac);
            }
            mesiac.polozky.push(o);
        });
        mesiace.forEach((mesiac) => {
            const [rok, m] = mesiac.kluc.split('-').map(Number);
            const sucet = mesiac.polozky.reduce((s, o) => s + (o.cena || 0), 0);
            const nadpis = document.createElement('div');
            nadpis.className = 'objednavky-mesiac';
            nadpis.textContent = MESIACE[m - 1] + ' ' + rok + ' · ' + pocetObjednavok(mesiac.polozky.length)
                + (sucet > 0 ? ' · ' + formatCena(sucet) : '');
            zoznamEl.appendChild(nadpis);
            mesiac.polozky.forEach((o) => zoznamEl.appendChild(riadok(o)));
        });
    }

    hladajEl.addEventListener('input', vykresli);
    cipy.forEach((cip) => cip.addEventListener('click', () => {
        filterSluzba = cip.dataset.sluzba;
        cipy.forEach((c) => {
            const aktivny = c === cip;
            c.classList.toggle('is-active', aktivny);
            c.setAttribute('aria-pressed', aktivny ? 'true' : 'false');
        });
        vykresli();
    }));

    /* ── Stránky a časti podľa adresy (pozri popis vyššie) ── */
    const hlbka = () => (history.state && history.state.hlbka) || 0;
    const adresaReceptov = () => location.pathname + location.search;

    function zobraz() {
        let stranka = 'recepty';
        let cast = 'zoznam';
        const nahladZAdresy = /^#objednane-(\d+)$/.exec(location.hash);
        nahladId = 0;
        if (location.hash === '#objednane-formular' && formularPripraveny) {
            stranka = 'objednane';
            cast = 'formular';
        } else if (nahladZAdresy && najdi(Number(nahladZAdresy[1]))) {
            stranka = 'objednane';
            cast = 'nahlad';
            nahladId = Number(nahladZAdresy[1]);
            vykresliNahlad();
        } else if (location.hash === '#letaky' && document.getElementById('strankaLetaky')) {
            stranka = 'letaky'; // 3.6: Letáky sú samostatná stránka ako Objednané jedlo
        } else if (location.hash.startsWith('#objednane')) {
            stranka = 'objednane';
            // Formulár po obnovení stránky alebo zmazaná objednávka nemá čo ukázať — adresa sa vráti na zoznam.
            if (location.hash !== '#objednane') history.replaceState(history.state, '', '#objednane');
        }
        if (cast !== 'formular') {
            formularPripraveny = false;
            upravovana = null;
        }

        const prisiel = stranka === 'objednane' && strankaTeraz !== 'objednane';
        strankaTeraz = stranka;
        document.querySelectorAll('.stranka[data-stranka]').forEach((el) => { el.hidden = el.dataset.stranka !== stranka; });
        strankaEl.querySelectorAll('.objednavky-cast').forEach((el) => { el.hidden = el.dataset.cast !== cast; });
        // Bočná ponuka na PC: svieti stránka, na ktorej si.
        document.querySelectorAll('.app-bocna-polozka[data-stranka]').forEach((btn) => {
            const aktivna = btn.dataset.stranka === stranka;
            btn.classList.toggle('is-active', aktivna);
            if (aktivna) btn.setAttribute('aria-current', 'page');
            else btn.removeAttribute('aria-current');
        });
        document.dispatchEvent(new CustomEvent('stranka-zmenena', { detail: { stranka } }));
        window.scrollTo(0, 0);

        if (prisiel) {
            vykresli();
            // Čerstvý zoznam zo servera (zmeny od ostatných). Bez internetu ostane ten zo stránky.
            if (!OfflineRezim.jeAktivny() && navigator.onLine !== false) call('objednavky_get', null, { ticho: true });
        }
        if (cast === 'formular') {
            // Na PC rovno do poľa reštaurácie; na telefóne nie, klávesnica by zakryla polovicu obrazovky.
            if (jeTelefon()) $('objednavkaNadpis').focus({ preventScroll: true });
            else form.restauracia.focus({ preventScroll: true });
        } else if (cast === 'nahlad') {
            $('nahladNazov').focus({ preventScroll: true });
        }
    }
    window.addEventListener('popstate', zobraz);

    /** Prejde na stránku 'recepty', 'objednane' alebo 'letaky' (bočná ponuka, spodná lišta, Viac). */
    function prejdi(stranka) {
        if (stranka === 'letaky') {
            if (location.hash === '#letaky') {
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            history.pushState({ hlbka: hlbka() + 1 }, '', '#letaky');
        } else if (stranka === 'objednane') {
            if (location.hash.startsWith('#objednane-')) {
                // Z náhľadu alebo formulára späť na zoznam (zoznam je v histórii na úrovni 1).
                if (hlbka() > 1) history.go(-(hlbka() - 1));
                else {
                    history.replaceState(history.state, '', '#objednane');
                    zobraz();
                }
                return;
            }
            if (location.hash !== '#objednane') {
                history.pushState({ hlbka: hlbka() + 1 }, '', '#objednane');
            } else {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        } else {
            if (!location.hash.startsWith('#objednane') && location.hash !== '#letaky') {
                window.scrollTo({ top: 0, behavior: 'smooth' }); // už si na receptoch
                return;
            }
            if (hlbka() > 0) {
                history.go(-hlbka()); // späť na recepty bez zbytočných záznamov v histórii
                return;
            }
            history.pushState({ hlbka: 0 }, '', adresaReceptov());
        }
        zobraz();
    }

    function otvorFormular(o = null) {
        upravovana = o;
        form.reset();
        chybaEl.classList.add('d-none');
        form.objednavka_id.value = o ? o.id : '';
        $('objednavkaNadpis').textContent = o ? 'Upraviť objednávku' : 'Nová objednávka';
        // Nová objednávka: služba podľa poslednej objednávky (väčšinou sa objednáva z tej istej).
        const sluzba = o ? o.sluzba : (polozky[0]?.sluzba || 'wolt');
        const radio = form.querySelector('input[name="sluzba"][value="' + sluzba + '"]')
            || form.querySelector('input[name="sluzba"][value="ine"]');
        if (radio) radio.checked = true;
        form.restauracia.value = o ? o.restauracia : '';
        form.jedlo.value = o ? o.jedlo : '';
        form.datum.value = o ? o.datum : todayISO();
        form.datum.max = todayISO();
        form.cena.value = o && o.cena !== null ? o.cena.toFixed(2).replace('.', ',') : '';
        zmazatBtn.classList.toggle('d-none', !(o && o.mozeZmazat));
        nastavFotku(null, o && o.foto ? o.foto : '');
        vykresliTipy();
        formularPripraveny = true;
        history.pushState({ hlbka: hlbka() + 1 }, '', '#objednane-formular');
        zobraz();
    }

    /**
     * Späť, Zrušiť a po uložení: o krok späť ako tlačidlo Späť v prehliadači — z formulára
     * na náhľad alebo zoznam (odkiaľ prišiel), z náhľadu na zoznam.
     */
    function spatNaZoznam() {
        if (location.hash.startsWith('#objednane-') && hlbka() > 0) {
            history.back();
        } else {
            history.replaceState(history.state, '', '#objednane');
            zobraz();
        }
    }

    /* ── Náhľad objednávky (verzia 2.5) ── */
    const najdi = (id) => polozky.find((o) => o.id === id) || null;

    function otvorNahlad(o) {
        history.pushState({ hlbka: hlbka() + 1 }, '', '#objednane-' + o.id);
        zobraz();
    }

    function vykresliNahlad() {
        const o = najdi(nahladId);
        if (!o) return;
        const fotoEl = $('nahladFoto');
        fotoEl.classList.toggle('d-none', !o.foto);
        if (o.foto && $('nahladFotoImg').getAttribute('src') !== o.foto) $('nahladFotoImg').src = o.foto;
        strankaEl.querySelector('.objednavka-nahlad').classList.toggle('bez-fotky', !o.foto);

        const sluzbaEl = $('nahladSluzba');
        sluzbaEl.replaceChildren(znak(o.sluzba), document.createTextNode(nazovSluzby(o.sluzba)));
        $('nahladNazov').textContent = nadpisPolozky(o);

        // Údaje ako odznaky v náhľade receptu: kedy, pred koľkými dňami, cena.
        const udaje = $('nahladUdaje');
        udaje.replaceChildren(...[
            ['bi-calendar3', denADatum(o.datum)],
            ['bi-clock-history', predKolko(o.datum)],
            o.cena !== null ? ['bi-cash-coin', formatCena(o.cena)] : null,
        ].filter(Boolean).map(([ikona, text]) => {
            const el = document.createElement('span');
            el.className = 'objednavka-nahlad-udaj';
            el.innerHTML = '<i class="bi ' + ikona + '" aria-hidden="true"></i>';
            el.appendChild(document.createTextNode(text));
            return el;
        }));

        const hodnotenieEl = $('nahladHodnotenie');
        if (hodnotenieEl) {
            hodnotenieEl.dataset.moje = o.mojeHodnotenie || 0;
            vyfarbiHviezdy(o.mojeHodnotenie || 0);
            const suhrn = suhrnHodnotenia(o);
            $('nahladHodnotenieSuhrn').textContent = o.mojeHodnotenie
                ? 'Tvoje ' + o.mojeHodnotenie + ' ★ · ' + suhrn
                : (o.hodnotenie && o.hodnotenie.pocet ? suhrn.charAt(0).toUpperCase() + suhrn.slice(1) + ' · ťukni na hviezdičku' : 'Zatiaľ bez hodnotenia · ťukni na hviezdičku');
        }

        // Jedlo, ak nie je už v nadpise namiesto reštaurácie.
        const jedlo = o.restauracia ? o.jedlo : (o.jedlo || '').split('\n').slice(1).join('\n').trim();
        $('nahladJedloBlok').classList.toggle('d-none', !jedlo);
        $('nahladJedlo').textContent = jedlo;
        $('nahladAutor').textContent = o.pridal ? 'Zapísal(a): ' + o.pridal : '';
        $('nahladZmazat').classList.toggle('d-none', !o.mozeZmazat);
    }

    /* Hviezdičky: klik uloží, prejdenie myšou ukáže náhľad (ako pri receptoch). */
    const hviezdy = () => Array.from(strankaEl.querySelectorAll('#nahladHodnotenie .rating-star'));
    function vyfarbiHviezdy(pocet) {
        hviezdy().forEach((h) => {
            const hodnota = Number(h.dataset.value);
            h.classList.toggle('bi-star-fill', hodnota <= pocet);
            h.classList.toggle('bi-star', hodnota > pocet);
        });
    }
    let hodnotiSa = false;
    async function ohodnot(hodnota) {
        if (!nahladId || hodnotiSa || window.APP_POZERATEL) return;
        hodnotiSa = true;
        vyfarbiHviezdy(hodnota);
        const data = await call('objednavka_hodnotit', { objednavka_id: nahladId, hodnotenie: hodnota });
        hodnotiSa = false;
        if (data.success) showToast('Vďaka za hodnotenie!');
        else {
            if (data.error) showToast(data.error, true);
            vykresliNahlad();
        }
    }
    hviezdy().forEach((h) => {
        h.addEventListener('click', () => ohodnot(Number(h.dataset.value)));
        h.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            e.preventDefault();
            h.click();
        });
        h.addEventListener('mouseenter', () => { if (!OfflineRezim.jeAktivny()) vyfarbiHviezdy(Number(h.dataset.value)); });
        h.addEventListener('mouseleave', () => vyfarbiHviezdy(Number($('nahladHodnotenie').dataset.moje) || 0));
    });

    $('nahladSpat').addEventListener('click', spatNaZoznam);
    $('nahladUpravit').addEventListener('click', () => { const o = najdi(nahladId); if (o) otvorFormular(o); });
    $('nahladZmazat').addEventListener('click', async () => {
        const o = najdi(nahladId);
        if (!o || !confirm('Naozaj zmazať túto objednávku?')) return;
        const data = await call('objednavka_zmazat', { objednavka_id: o.id });
        if (data.success) {
            spatNaZoznam();
            showToast('Objednávka je zmazaná.');
        } else if (data.error) {
            showToast(data.error, true);
        }
    });

    /* ── Fotka vo formulári (verzia 2.4) ──
       Odfotiť (fotoaparát na telefóne) alebo Z galérie / Vybrať fotku. Vybraný súbor si
       pamätáme v premennej a pred odoslaním ho zmenšíme (downscaleImageFile), aby
       neprekročil limit servera. Krížik odstráni novú aj doterajšiu fotku. */
    const fotoPole = $('objednavkaFotoPole');
    const fotoNahlad = $('objednavkaFotoNahlad');
    const fotoImg = $('objednavkaFotoImg');

    /** subor = nová fotka (File) alebo null; doterajsia = cesta k fotke pri úprave ('' = žiadna). */
    function nastavFotku(subor, doterajsia = '') {
        if (!fotoPole) return;
        if (nahladUrl) URL.revokeObjectURL(nahladUrl);
        nahladUrl = subor ? URL.createObjectURL(subor) : null;
        vybranaFotka = subor;
        form.odstranit_foto.value = '';
        const zdroj = nahladUrl || doterajsia;
        fotoImg.src = zdroj || '';
        fotoNahlad.classList.toggle('d-none', !zdroj);
    }

    if (fotoPole) {
        ['objednavkaFotoKamera', 'objednavkaFotoGaleria'].forEach((id) => $(id).addEventListener('change', (e) => {
            const subor = e.target.files && e.target.files[0];
            e.target.value = ''; // rovnakú fotku sa dá vybrať znova
            if (!subor) return;
            if (!/^image\//.test(subor.type)) {
                showToast('Vyber fotku (JPG, PNG alebo WEBP).', true);
                return;
            }
            nastavFotku(subor);
        }));
        $('objednavkaFotoZrusit').addEventListener('click', () => {
            const malaDoterajsiu = !vybranaFotka && upravovana && upravovana.foto;
            nastavFotku(null);
            // Pri úprave: doterajšia fotka sa zmaže až po Uložiť.
            if (malaDoterajsiu) form.odstranit_foto.value = '1';
        });
    }

    /** Reštaurácie, z ktorých sa už objednávalo (najnovšie prvé), zúžené podľa napísaného textu. */
    function vykresliTipy() {
        const napisane = normalizuj(form.restauracia.value).trim();
        const videne = new Set();
        const tipy = [];
        for (const o of polozky) {
            const kluc = normalizuj(o.restauracia);
            if (!kluc || videne.has(kluc)) continue;
            videne.add(kluc);
            if (kluc === napisane || (napisane && !kluc.includes(napisane))) continue;
            tipy.push(o);
            if (tipy.length === 6) break;
        }
        tipyEl.replaceChildren(...tipy.map((o) => {
            const tip = document.createElement('button');
            tip.type = 'button';
            tip.className = 'objednavky-tip';
            tip.append(znak(o.sluzba), document.createTextNode(o.restauracia));
            tip.addEventListener('click', () => {
                form.restauracia.value = o.restauracia;
                const radio = form.querySelector('input[name="sluzba"][value="' + o.sluzba + '"]');
                if (radio) radio.checked = true;
                vykresliTipy();
                if (!form.jedlo.value) form.jedlo.focus();
            });
            return tip;
        }));
        tipyEl.classList.toggle('d-none', tipy.length === 0);
    }
    form.restauracia.addEventListener('input', vykresliTipy);

    /** Chyba je na začiatku formulára — posunieme sa hore, aby ju bolo vidno. */
    function ukazChybu(text, pole = null) {
        chybaEl.textContent = text;
        chybaEl.classList.remove('d-none');
        window.scrollTo(0, 0);
        if (pole) pole.focus({ preventScroll: true });
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        chybaEl.classList.add('d-none');
        if (!form.restauracia.value.trim() && !form.jedlo.value.trim()) {
            ukazChybu('Napíš reštauráciu alebo čo ste mali.', form.restauracia);
            return;
        }
        if (!form.datum.value) {
            ukazChybu('Vyber, kedy ste jedlo mali.', form.datum);
            return;
        }
        const ulozitBtn = $('objednavkaUlozit');
        ulozitBtn.disabled = true;
        const nova = !upravovana;
        const udaje = new FormData(form);
        if (vybranaFotka) {
            const zmensena = await downscaleImageFile(vybranaFotka);
            udaje.append('foto', zmensena, zmensena.name || 'foto.jpg');
        }
        const data = await call('objednavka_ulozit', udaje);
        ulozitBtn.disabled = false;
        if (data.success) {
            spatNaZoznam();
            showToast(nova ? 'Objednávka je zapísaná.' : 'Objednávka je upravená.');
        } else if (data.error) {
            ukazChybu(data.error);
        }
    });

    zmazatBtn.addEventListener('click', async () => {
        if (!upravovana || !confirm('Naozaj zmazať túto objednávku?')) return;
        zmazatBtn.disabled = true;
        const data = await call('objednavka_zmazat', { objednavka_id: upravovana.id });
        zmazatBtn.disabled = false;
        if (data.success) {
            spatNaZoznam();
            showToast('Objednávka je zmazaná.');
        } else if (data.error) {
            ukazChybu(data.error);
        }
    });

    $('objednavkaSpat').addEventListener('click', spatNaZoznam);
    $('objednavkaZrusit').addEventListener('click', spatNaZoznam);
    strankaEl.querySelectorAll('[data-objednavka-pridat]').forEach((btn) => btn.addEventListener('click', () => otvorFormular()));
    // Bočná ponuka na PC: Recepty / Objednané jedlo
    document.querySelectorAll('.app-bocna-polozka[data-stranka]').forEach((btn) =>
        btn.addEventListener('click', () => prejdi(btn.dataset.stranka)));

    vykresli();
    const zUpozornenia = Number(window.APP_OPEN_OBJEDNAVKA) || 0;
    if (zUpozornenia > 0) {
        // Príchod z upozornenia (index.php?objednavka=ID): história Recepty → Objednané → náhľad,
        // aby tlačidlo Späť viedlo na zoznam a potom na recepty. Zmazaná objednávka = zoznam.
        history.replaceState({ hlbka: 0 }, '', location.pathname);
        history.pushState({ hlbka: 1 }, '', '#objednane');
        if (najdi(zUpozornenia)) history.pushState({ hlbka: 2 }, '', '#objednane-' + zUpozornenia);
        else showToast('Táto objednávka už neexistuje.', true);
    }
    zobraz(); // príchod s adresou index.php#objednane… (obnovenie stránky, upozornenie)
    return { prejdi, aktualna: () => strankaTeraz };
})();

/* Bez Objednaného jedla (pred migráciou 2.2) je Recepty v bočnej ponuke len posun hore. */
if (!objednavky) {
    document.querySelectorAll('.app-bocna-polozka[data-stranka="recepty"]').forEach((btn) =>
        btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' })));
}

/* ========================================================================
   Fotky vo formulári receptu (galéria) — doterajšie fotky ako miniatúry,
   admin ich môže jednotlivo mazať; nová fotka sa pri uložení pridá
   k ostatným s dátumom z poľa „Dátum novej fotky".
   ======================================================================== */
const recipePhotosForm = (function initRecipePhotosForm() {
    const field = document.getElementById('recipePhotosField');
    if (!field) return null;

    const form = document.getElementById('recipeForm');
    const modalEl = document.getElementById('recipeModal');
    const list = document.getElementById('recipePhotosList');
    const dateWrap = document.getElementById('recipePhotoDateWrap');
    const dateInput = document.getElementById('recipePhotoDate');
    let photos = [];
    let isNewRecipe = true;
    let deletedSomething = false; // fotka zmazaná → po zavretí okna treba obnoviť stránku

    const picker = bindPhotoPicker({
        input: document.getElementById('recipeImageInput'),
        wrap: document.getElementById('recipeImagePickWrap'),
        img: document.getElementById('recipeImagePick'),
        clearBtn: document.getElementById('recipeImagePickClear'),
        onChange(hasFile) {
            dateWrap.classList.toggle('d-none', !hasFile);
            if (hasFile && !dateInput.value) {
                // Pri novom recepte fotka zvyčajne patrí k „naposledy varené", inak je z dneška.
                const lastMade = form.querySelector('[name="last_made_date"]').value;
                dateInput.value = (isNewRecipe && lastMade) || todayISO();
            }
        },
    });

    async function removePhoto(photo, button) {
        if (!confirm('Naozaj natrvalo zmazať fotku z ' + formatSkDate(photo.date) + '?')) return;
        button.disabled = true;
        try {
            const data = await appPost('delete_photo', { photo_id: photo.id });
            if (data.success) {
                photos = data.photos || [];
                deletedSomething = true;
                render();
                showToast('Fotka bola zmazaná.');
            } else {
                showToast(data.error || 'Fotku sa nepodarilo zmazať.', true);
                button.disabled = false;
            }
        } catch (err) {
            showToast('Chyba pripojenia k serveru.', true);
            button.disabled = false;
        }
    }

    function render() {
        list.replaceChildren(...photos.map((photo) => {
            const label = photo.date ? formatSkDate(photo.date) : 'pôvodná fotka';
            const tile = document.createElement('div');
            tile.className = 'photo-thumb';

            const img = document.createElement('img');
            img.src = photo.path;
            img.alt = 'Fotka: ' + label;
            img.loading = 'lazy';

            const date = document.createElement('span');
            date.className = 'photo-thumb-date';
            date.textContent = label;
            tile.append(img, date);

            if (window.APP_IS_ADMIN && photo.id) {
                const del = document.createElement('button');
                del.type = 'button';
                del.className = 'photo-thumb-delete';
                del.title = 'Zmazať fotku';
                del.setAttribute('aria-label', 'Zmazať fotku z ' + label);
                del.innerHTML = '<i class="bi bi-trash"></i>';
                del.addEventListener('click', () => removePhoto(photo, del));
                tile.appendChild(del);
            }
            return tile;
        }));
    }

    modalEl.addEventListener('hidden.bs.modal', () => {
        if (deletedSomething) location.reload();
    });

    return {
        /** Pripraví pole pre nový recept (data = null) alebo úpravu existujúceho. */
        reset(data) {
            photos = recipePhotoList(data);
            isNewRecipe = !data;
            deletedSomething = false;
            dateInput.value = '';
            dateInput.max = todayISO();
            picker.reset();
            render();
        },
        /** Recept sa uložil — stránka sa obnoví sama, netreba to robiť pri zavretí okna. */
        saved() {
            deletedSomething = false;
        },
    };
})();

/* ========================================================================
   Galéria v náhľade receptu — fotky od najnovšej, listovanie šípkami,
   posúvaním prstom alebo klikom na miniatúru; pod fotkou dátum a autor.
   ======================================================================== */
const recipeGallery = (function initRecipeGallery() {
    const root = document.getElementById('viewRecipeGallery');
    if (!root) return null;

    const carouselEl = document.getElementById('viewRecipeCarousel');
    const slides = document.getElementById('viewRecipeSlides');
    const caption = document.getElementById('viewRecipePhotoCaption');
    const thumbs = document.getElementById('viewRecipeThumbs');
    let photos = [];

    function span(className, text) {
        const el = document.createElement('span');
        el.className = className;
        el.textContent = text;
        return el;
    }

    function select(index) {
        const photo = photos[index];
        caption.replaceChildren();
        if (!photo) return;

        if (photo.date) {
            const date = span('gallery-date', formatSkDate(photo.date));
            const icon = document.createElement('i');
            icon.className = 'bi bi-calendar3 me-1';
            date.prepend(icon);
            const left = document.createElement('span');
            left.append(date);
            if (photo.by) left.append(' ', span('gallery-by', '· pridal(a) ' + photo.by));
            caption.append(left);
        }
        if (photos.length > 1) {
            caption.append(span('gallery-index', (index + 1) + ' / ' + photos.length + (index === 0 ? ' · najnovšia' : '')));
        }

        root.classList.toggle('at-start', index === 0);
        root.classList.toggle('at-end', index === photos.length - 1);

        thumbs.querySelectorAll('.gallery-thumb').forEach((thumb, i) => {
            const active = i === index;
            thumb.classList.toggle('is-active', active);
            thumb.setAttribute('aria-pressed', active ? 'true' : 'false');
            if (active) {
                // Posunúť len pásik miniatúr, nie celé okno.
                thumbs.scrollTo({ left: thumb.offsetLeft - (thumbs.clientWidth - thumb.clientWidth) / 2, behavior: 'smooth' });
            }
        });
    }

    carouselEl.addEventListener('slid.bs.carousel', (event) => select(event.to));

    return {
        show(data) {
            photos = recipePhotoList(data);
            bootstrap.Carousel.getInstance(carouselEl)?.dispose();

            root.classList.toggle('d-none', photos.length === 0);
            root.classList.toggle('is-single', photos.length < 2);

            slides.replaceChildren(...photos.map((photo, i) => {
                const item = document.createElement('div');
                item.className = 'carousel-item' + (i === 0 ? ' active' : '');
                const img = document.createElement('img');
                img.src = photo.path;
                img.alt = (data.name || 'Recept') + (photo.date ? ' — ' + formatSkDate(photo.date) : '');
                item.appendChild(img);
                return item;
            }));

            thumbs.replaceChildren(...(photos.length < 2 ? [] : photos.map((photo, i) => {
                const thumb = document.createElement('button');
                thumb.type = 'button';
                thumb.className = 'gallery-thumb';
                thumb.setAttribute('aria-label', 'Fotka ' + (photo.date ? 'z ' + formatSkDate(photo.date) : (i + 1)));
                const img = document.createElement('img');
                img.src = photo.path;
                img.alt = '';
                img.loading = 'lazy';
                thumb.append(img, span('', photo.date ? formatSkDate(photo.date) : 'pôvodná'));
                thumb.addEventListener('click', () => bootstrap.Carousel.getInstance(carouselEl)?.to(i));
                return thumb;
            })));

            if (photos.length > 1) {
                bootstrap.Carousel.getOrCreateInstance(carouselEl, { interval: false, ride: false, touch: true, wrap: false });
            }
            select(0);
        },
    };
})();

/* ========================================================================
   Okno „Uvarené" — deň varenia (predvolene dnes) a nepovinná fotka, ktorá
   sa pridá do galérie receptu s týmto dátumom.
   ======================================================================== */
const madeDialog = (function initMadeDialog() {
    const modalEl = document.getElementById('madeModal');
    const form = document.getElementById('madeForm');
    if (!modalEl || !form) return null;

    const nameEl = document.getElementById('madeRecipeName');
    const dateInput = document.getElementById('madeDate');
    const errorBox = document.getElementById('madeFormError');
    const submitBtn = document.getElementById('madeFormSubmit');
    const fileInput = document.getElementById('madeImageInput');
    const picker = fileInput ? bindPhotoPicker({
        input: fileInput,
        wrap: document.getElementById('madeImagePickWrap'),
        img: document.getElementById('madeImagePick'),
        clearBtn: document.getElementById('madeImagePickClear'),
    }) : null;

    function showError(message) {
        errorBox.textContent = message;
        errorBox.classList.remove('d-none');
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorBox.classList.add('d-none');

        const today = todayISO();
        if (!dateInput.value || dateInput.value > today) {
            showError('Vyber deň, kedy sa varilo (nie v budúcnosti).');
            dateInput.focus();
            return;
        }

        const formData = new FormData(form);
        formData.append('action', 'mark_made');
        formData.append('csrf_token', csrfToken());

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Ukladám…';

        const file = picker ? picker.file() : null;
        formData.delete('recipe_image');
        if (file) {
            try {
                formData.set('recipe_image', await downscaleImageFile(file));
            } catch (err) {
                formData.set('recipe_image', file); // zmenšenie zlyhalo — server si poradí sám
            }
        }

        try {
            const res = await fetch('index.php', { method: 'POST', body: formData });
            const data = await res.json().catch(() => null);
            if (data && data.success) {
                bootstrap.Modal.getInstance(modalEl)?.hide();
                showToast(file ? 'Uložené aj s fotkou. Chuť do jedla! 🍽️' : 'Skvelé, chuť do jedla! 🍽️');
                setTimeout(() => location.reload(), 600);
                return;
            }
            showError((data && data.error) || 'Uloženie sa nepodarilo (stav ' + res.status + '). Skús to znova.');
        } catch (err) {
            showError('Chyba pripojenia k serveru. Skús to znova.');
        }
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="bi bi-check2 me-1"></i>Uložiť';
    });

    return {
        open(recipeId, recipeName) {
            form.reset();
            form.querySelector('[name="recipe_id"]').value = recipeId;
            nameEl.textContent = recipeName || '';
            const today = todayISO();
            dateInput.value = today;
            dateInput.max = today;
            errorBox.classList.add('d-none');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-check2 me-1"></i>Uložiť';
            if (picker) picker.reset();
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        },
    };
})();

/* ========================================================================
   „Naposledy varené" vo formulári receptu (verzia 2.5.1).
   Safari na iPhone ukazuje v prázdnom dátumovom poli dnešný dátum, hoci
   v ňom nič nie je — recept sa potom uložil ako ešte nevarený. Preto:
   tlačidlá Dnes / Včera / vymazať, ktoré dátum nastavia naisto, a pod poľom
   text, čo sa naozaj uloží. Najvyšší dátum (dnes) sa nastaví pri každom
   otvorení formulára — appka môže byť v telefóne otvorená aj niekoľko dní.
   ======================================================================== */
const naposledyVarene = (function initNaposledyVarene() {
    const pole = document.getElementById('recipeLastMade');
    const stav = document.getElementById('recipeLastMadeStav');
    if (!pole || !stav) return null;
    const tlacidla = Array.from(document.querySelectorAll('.datum-rychle-tlacidlo'));

    function vcera() {
        const d = new Date();
        d.setDate(d.getDate() - 1);
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    function datumTlacidla(btn) {
        if (btn.dataset.datum === 'dnes') return todayISO();
        if (btn.dataset.datum === 'vcera') return vcera();
        return '';
    }

    function obnov() {
        const dnes = todayISO();
        pole.max = dnes;
        const hodnota = pole.value;
        tlacidla.forEach((btn) => {
            const aktivne = !!btn.dataset.datum && datumTlacidla(btn) === hodnota;
            btn.classList.toggle('is-active', aktivne);
            btn.setAttribute('aria-pressed', aktivne ? 'true' : 'false');
            if (!btn.dataset.datum) btn.disabled = !hodnota; // Vymazať len keď je čo
        });
        stav.classList.remove('je-chyba', 'je-vyplnene');
        if (!hodnota) {
            stav.textContent = 'Nevyplnené — recept sa uloží ako ešte nevarený.';
        } else if (hodnota > dnes) {
            stav.textContent = 'Dátum nemôže byť v budúcnosti.';
            stav.classList.add('je-chyba');
        } else {
            const kedy = hodnota === dnes ? ' (dnes)' : hodnota === vcera() ? ' (včera)' : '';
            stav.textContent = 'Uloží sa: ' + formatSkDate(hodnota) + kedy;
            stav.classList.add('je-vyplnene');
        }
    }

    tlacidla.forEach((btn) => btn.addEventListener('click', () => {
        pole.value = datumTlacidla(btn);
        pole.dispatchEvent(new Event('change', { bubbles: true }));
    }));
    pole.addEventListener('input', obnov);
    pole.addEventListener('change', obnov);

    return { obnov };
})();

/* ========================================================================
   Modal "Pridať / upraviť recept" — jeden modal pre obe akcie.
   Volaj openRecipeModal() bez parametra pre pridanie nového receptu,
   alebo openRecipeModal({...}) s dátami existujúceho receptu pre úpravu.
   ======================================================================== */
function openRecipeModal(data = null) {
    if (window.APP_POZERATEL) return; // pozerateľ (3.8) recepty nepridáva ani neupravuje
    const form = document.getElementById('recipeForm');
    const errorBox = document.getElementById('recipeFormError');
    const title = document.getElementById('recipeModalTitle');
    const previewWrap = document.getElementById('recipeImagePreviewWrap');
    const previewImg = document.getElementById('recipeImagePreview');
    const removeCheckbox = document.getElementById('recipeImageRemove');

    form.reset();
    form.classList.remove('was-validated');
    errorBox.classList.add('d-none');
    errorBox.textContent = '';

    // Fotky: s galériou miniatúry + výber novej fotky (recipePhotosForm),
    // bez nej (stará databáza) pôvodný náhľad jednej fotky s „Odstrániť fotku".
    if (recipePhotosForm) {
        recipePhotosForm.reset(data);
    } else if (previewWrap) {
        previewWrap.classList.add('d-none');
        previewImg.src = '';
        if (removeCheckbox) removeCheckbox.checked = false;
    }

    const recipeIdField = form.querySelector('input[name="recipe_id"]');

    if (surovinyPicker) surovinyPicker.setRows(data && data.suroviny ? data.suroviny : []);

    if (data) {
        title.innerHTML = '<i class="bi bi-pencil-square me-2"></i>Upraviť recept';
        recipeIdField.value = data.id;
        form.querySelector('[name="name"]').value = data.name || '';
        form.querySelector('[name="last_made_date"]').value = data.lastMadeDate || '';
        
        // NOVÉ POLIA pre úpravu:
        form.querySelector('[name="category"]').value = data.category || '';
        form.querySelector('[name="prep_time"]').value = data.prep_time || '';
        const servingsField = form.querySelector('[name="servings"]');
        if (servingsField) servingsField.value = data.servings || '';
        form.querySelector('[name="url"]').value = data.url || '';
        form.querySelector('[name="ingredients"]').value = data.ingredients || '';

        if (!recipePhotosForm && previewWrap && data.imagePath) {
            previewImg.src = data.imagePath;
            previewWrap.classList.remove('d-none');
        }
    } else {
        title.innerHTML = '<i class="bi bi-journal-plus me-2"></i>Pridať recept';
        recipeIdField.value = '';
    }

    // Recept z fotky (verzia 1.8): tlačidlo „Vyplniť z fotky" len pri novom recepte, banner preč.
    if (window.aiRecept) window.aiRecept.pripravFormular(!data);

    // „Naposledy varené" (verzia 2.5.1): aktuálny dnešok ako najvyšší dátum a popis pod poľom.
    // Musí byť pred formularKroky.reset — ten podľa vyplneného dátumu otvorí „Viac možností".
    if (naposledyVarene) naposledyVarene.obnov();

    // Telefón (verzia 1.9): sprievodca začína krokom 1; pri úprave sa dá uložiť z každého kroku.
    if (formularKroky) formularKroky.reset(!!data);

    bootstrap.Modal.getOrCreateInstance(document.getElementById('recipeModal')).show();
}

/* ========================================================================
   Modal "Náhľad receptu" — zobrazí detail po kliknutí na názov receptu.
   Z náhľadu sa dá jedným klikom prejsť rovno do editácie.
   ======================================================================== */
function openRecipeViewModal(data) {
    // Názov je pod fotkou (telefón) alebo vpravo vedľa fotiek (PC), v hlavičke sú tlačidlá.
    const nazovMobil = document.getElementById('viewRecipeNameMobil');
    if (nazovMobil) nazovMobil.textContent = data.name || '';

    if (recipeGallery) recipeGallery.show(data);
    // PC: recept bez fotky má užšie okno v jednom stĺpci (verzia 2.0).
    const galeria = document.getElementById('viewRecipeGallery');
    document.querySelector('#recipeViewModal .recipe-view-dialog')
        ?.classList.toggle('bez-fotky', !galeria || galeria.classList.contains('d-none'));

    const categoryBadge = document.getElementById('viewRecipeCategory');
    if (data.category) {
        categoryBadge.textContent = data.categoryLabel || data.category;
        categoryBadge.classList.remove('d-none');
    } else {
        categoryBadge.classList.add('d-none');
    }

    const prepBadge = document.getElementById('viewRecipePrepTime');
    if (data.prep_time) {
        prepBadge.innerHTML = `<i class="bi bi-clock me-1"></i>${data.prep_time} min`;
        prepBadge.classList.remove('d-none');
    } else {
        prepBadge.classList.add('d-none');
    }

    const lastMadeBadge = document.getElementById('viewRecipeLastMade');
    lastMadeBadge.textContent = data.badgeText || '';
    lastMadeBadge.className = 'badge ' + (data.badgeClass || 'text-bg-secondary');

    const urlLink = document.getElementById('viewRecipeUrl');
    // 3.21: len http/https — starý odkaz javascript: sa neotvorí
    if (data.url && /^https?:\/\//i.test(data.url)) {
        urlLink.href = data.url;
        urlLink.classList.remove('d-none');
    } else {
        urlLink.classList.add('d-none');
    }

    const servingsBadge = document.getElementById('viewRecipeServings');
    if (servingsBadge) {
        if (data.servings) {
            servingsBadge.innerHTML = '<i class="bi bi-people me-1"></i>';
            servingsBadge.append(porcieLabel(data.servings));
        }
        servingsBadge.classList.toggle('d-none', !data.servings);
    }

    const suroviny = data.suroviny || [];
    const surovinyWrap = document.getElementById('viewRecipeSurovinyWrap');
    if (surovinyWrap) {
        surovinyWrap.classList.toggle('d-none', suroviny.length === 0);
        // Náhľad sa vždy otvára s pôvodným počtom porcií.
        renderViewSuroviny(data, data.servings || null);
    }

    renderVyziva(data.vyziva);
    window.letakyApi?.receptAkcie(data); // 3.6: suroviny receptu v akcii v letákoch

    // Kým recept nemá suroviny vybrané zo zoznamu, sú stále len v tomto texte.
    const ingredientsLabel = document.getElementById('viewRecipeIngredientsLabel');
    if (ingredientsLabel) {
        ingredientsLabel.textContent = suroviny.length ? 'Poznámky / postup' : 'Suroviny / Poznámky';
    }

    const ingredientsEl = document.getElementById('viewRecipeIngredients');
    const ingredientsWrap = document.getElementById('viewRecipeIngredientsWrap');
    if (data.ingredients) {
        ingredientsEl.textContent = data.ingredients;
        ingredientsWrap.classList.remove('d-none');
    } else {
        ingredientsWrap.classList.add('d-none');
    }

    document.getElementById('viewRecipeCreatedBy').textContent = data.createdBy ? `Pridal(a): ${data.createdBy}` : '';

    mobilneNahlad(data);

    bootstrap.Modal.getOrCreateInstance(document.getElementById('recipeViewModal')).show();
}

/**
 * Tlačidlá náhľadu receptu a hodnotenie hviezdičkami pod názvom.
 * Telefón (verzia 1.7): Uvarené dole, Zdieľať / Upraviť / … hore.
 * PC (verzia 2.0): Upraviť, História, Zdieľať, Zmazať hore a Uvarené pod hodnotením.
 * Obe sady volajú to isté, v stránke je vždy viditeľná len jedna.
 */
function mobilneNahlad(data) {
    const modalEl = document.getElementById('recipeViewModal');
    // Najprv zavrieť náhľad, potom otvoriť ďalšie okno — dve okná naraz Bootstrap nezvláda.
    const poZavreti = (akcia) => () => {
        modalEl.addEventListener('hidden.bs.modal', akcia, { once: true });
        bootstrap.Modal.getInstance(modalEl)?.hide();
    };
    const nastav = (id, onclick) => {
        const el = document.getElementById(id);
        if (el) el.onclick = onclick;
    };

    const zdielat = () => shareRecipe(data);
    const upravit = poZavreti(() => openRecipeModal(data));
    const uvarene = poZavreti(() => madeDialog && madeDialog.open(data.id, data.name));
    const historia = poZavreti(() => openHistoryModal(data.id, data.name));
    // Zmazanie použije tlačidlo na karte receptu (rovnaké potvrdenie aj odstránenie karty).
    const zmazat = poZavreti(() => {
        document.querySelector('.recipe-row[data-recipe-id="' + data.id + '"] .btn-delete-recipe')?.click();
    });
    nastav('viewMobilZdielat', zdielat);
    nastav('viewMobilUpravit', upravit);
    nastav('viewMobilUvarene', uvarene);
    nastav('viewMobilHistoria', historia);
    nastav('viewMobilZmazat', zmazat);
    nastav('viewPcZdielat', zdielat);
    nastav('viewPcUpravit', upravit);
    nastav('viewPcUvarene', uvarene);
    nastav('viewPcHistoria', historia);
    nastav('viewPcZmazat', zmazat);

    const hodnotenie = document.getElementById('viewRecipeRating');
    if (hodnotenie && typeof hodnotenieReceptov !== 'undefined') {
        hodnotenie.classList.toggle('d-none', !hodnotenieReceptov.skopirujStav(data.id, hodnotenie));
    }
}

/**
 * Výživové hodnoty v náhľade receptu (verzia 3.0): štyri hlavné hodnoty ako dlaždice,
 * ostatné riadkom pod nimi a poznámka, zo koľkých surovín je odhad. Počíta server
 * (vyziva_receptu v includes/vyziva.php), na porciu — prepočet porcií ich nemení.
 */
function renderVyziva(vyziva) {
    const sekcia = document.getElementById('viewRecipeVyziva');
    if (!sekcia) return;
    sekcia.classList.toggle('d-none', !vyziva);
    if (!vyziva) return;
    const h = vyziva.hodnoty;
    const cislo = (n) => String(n).replace('.', ',');
    document.getElementById('viewRecipeVyzivaNadpis').textContent =
        vyziva.na === 'porciu' ? 'Výživové hodnoty na porciu' : 'Výživové hodnoty celého receptu';
    const hlavne = document.getElementById('viewRecipeVyzivaHlavne');
    hlavne.replaceChildren(...[
        ['kcal', cislo(h.kcal), 'kcal'],
        ['bielkoviny', cislo(h.bielkoviny) + ' g', 'bielkoviny'],
        ['sacharidy', cislo(h.sacharidy) + ' g', 'sacharidy'],
        ['tuky', cislo(h.tuky) + ' g', 'tuky'],
    ].map(([trieda, hodnota, popis]) => {
        const el = document.createElement('div');
        el.className = 'vyziva-dlazdica je-' + trieda;
        const b = document.createElement('strong');
        b.textContent = hodnota;
        const s = document.createElement('span');
        s.textContent = popis;
        el.append(b, s);
        return el;
    }));
    document.getElementById('viewRecipeVyzivaDalsie').textContent =
        'z toho cukry ' + cislo(h.cukry) + ' g · nasýtené tuky ' + cislo(h.nasytene) + ' g · vláknina ' + cislo(h.vlaknina) + ' g · soľ ' + cislo(h.sol) + ' g';
    const chyba = [...(vyziva.bez_mnozstva || []), ...(vyziva.bez_hodnot || [])];
    document.getElementById('viewRecipeVyzivaPoznamka').textContent = chyba.length
        ? 'Všeobecný odhad. Nezarátané (bez množstva alebo hodnôt): ' + chyba.join(', ') + '.'
        : 'Všeobecný odhad zo všetkých surovín.';
}

/** „200 g" / „2" / „" — množstvo s jednotkou pre náhľad a zdieľanie. */
function formatSurovinaDavka(row) {
    return window.Suroviny ? window.Suroviny.formatDavka(row) : '';
}

/** 1 porcia, 2–4 porcie, 5 a viac porcií. */
function porcieLabel(count) {
    const word = count === 1 ? 'porcia' : (count >= 2 && count <= 4 ? 'porcie' : 'porcií');
    return count + ' ' + word;
}

/**
 * Dávka suroviny pre zvolený počet porcií. Pri pôvodnom počte presne tak, ako je
 * zapísaná v recepte; po prepočte prevedená na jednotku, ktorá sa dá odmerať
 * (2000 g → 2 kg, 0,5 PL → 1½ ČL, 0,13 l → 125 ml), pozri Suroviny.prevedDavku.
 */
function prepocitanaDavka(row, factor) {
    if (factor === 1 || !row.mnozstvo || !window.Suroviny) return formatSurovinaDavka(row);
    return window.Suroviny.prevedDavku(Number(row.mnozstvo) * factor, row.jednotka).text;
}

/* ========================================================================
   Suroviny v náhľade receptu + prepočet porcií. Prepočet je len zobrazenie:
   v databáze ostávajú množstvá pre pôvodný počet porcií (data.servings).
   ======================================================================== */
function renderViewSuroviny(data, targetServings) {
    const list = document.getElementById('viewRecipeSuroviny');
    if (!list) return;

    const suroviny = data.suroviny || [];
    const base = data.servings || null;
    const hasQuantities = suroviny.some((row) => row.mnozstvo);
    const canScale = !!base && hasQuantities;
    const target = canScale ? Math.min(99, Math.max(1, targetServings || base)) : base;
    const factor = canScale ? target / base : 1;

    list.replaceChildren(...suroviny.map((row) => {
        const li = document.createElement('li');
        const davka = prepocitanaDavka(row, factor);
        if (davka) {
            const qty = document.createElement('span');
            qty.className = 'suroviny-view-qty';
            qty.textContent = davka + ' ';
            li.appendChild(qty);
        }
        li.appendChild(document.createTextNode(row.nazov));
        li.dataset.surovina = row.nazov; // 3.7: štítok „v akcii" (letakyApi.stitkyAkcii)
        if (row.poznamka) {
            const note = document.createElement('span');
            note.className = 'suroviny-view-note';
            note.textContent = ' — ' + row.poznamka;
            li.appendChild(note);
        }
        return li;
    }));
    window.letakyApi?.stitkyAkcii(list); // po prepočte porcií znova

    // „Do nákupu" pridá suroviny pre práve zobrazený počet porcií (pätička na telefóne, tlačidlo pod hodnotením na PC).
    ['viewRecipeShoppingBtn', 'viewPcNakup'].forEach((id) => {
        const shoppingBtn = document.getElementById(id);
        if (!shoppingBtn) return;
        shoppingBtn.classList.toggle('d-none', suroviny.length === 0);
        shoppingBtn.onclick = () => shopping && shopping.addRecipe(data.id, canScale ? target : null, shoppingBtn);
    });

    const stepper = document.getElementById('viewServings');
    const note = document.getElementById('viewServingsNote');
    if (!stepper || !note) return;

    stepper.classList.toggle('d-none', !canScale);
    note.replaceChildren();
    note.classList.add('d-none');

    if (canScale) {
        const minus = document.getElementById('viewServingsMinus');
        const plus = document.getElementById('viewServingsPlus');
        document.getElementById('viewServingsValue').textContent = porcieLabel(target);
        minus.disabled = target <= 1;
        plus.disabled = target >= 99;
        minus.onclick = () => renderViewSuroviny(data, target - 1);
        plus.onclick = () => renderViewSuroviny(data, target + 1);

        if (target !== base) {
            const reset = document.createElement('button');
            reset.type = 'button';
            reset.className = 'btn btn-link btn-sm p-0 align-baseline';
            reset.textContent = 'Vrátiť';
            reset.onclick = () => renderViewSuroviny(data, base);
            note.append('Pôvodne: ' + porcieLabel(base) + '. ', reset);
            note.classList.remove('d-none');
        }
    } else if (hasQuantities && !base && document.getElementById('recipeServings')) {
        note.textContent = 'Na prepočet porcií doplň pri recepte počet porcií (Upraviť recept).';
        note.classList.remove('d-none');
    }
}

/**
 * Zdieľanie receptu (názov, kategória, čas, suroviny, odkaz + fotka, ak je k
 * dispozícii) cez natívne systémové menu (WhatsApp, mail, SMS, sociálne
 * siete...). Na prehliadačoch bez podpory Web Share API to skopíruje text
 * do schránky ako náhradné riešenie.
 */
async function shareRecipe(data) {
    // 3.8: popisky v jazyku appky (recept samotný ostáva tak, ako je napísaný)
    const lines = [`🍽️ ${data.name || 'Recept'}`];
    if (data.category) lines.push(`${preloz('Kategória:')} ${preloz(data.categoryLabel || data.category)}`);
    if (data.prep_time) lines.push(`${preloz('Čas prípravy:')} ${data.prep_time} min`);
    if (data.servings) lines.push(`${preloz('Porcie:')} ${data.servings}`);
    const suroviny = data.suroviny || [];
    if (suroviny.length) {
        lines.push('\n' + preloz('Suroviny:'));
        suroviny.forEach((row) => {
            const davka = formatSurovinaDavka(row);
            lines.push('• ' + (davka ? davka + ' ' : '') + row.nazov + (row.poznamka ? ` (${row.poznamka})` : ''));
        });
    }
    if (data.ingredients) lines.push(`\n${preloz(suroviny.length ? 'Poznámky' : 'Suroviny / Poznámky')}:\n${data.ingredients}`);
    if (data.url) lines.push(`\n${preloz('Odkaz na recept:')} ${data.url}`);

    const shareText = lines.join('\n');
    const shareData = {
        title: data.name || 'Recept',
        text: shareText,
    };

    // Skúsime priložiť aj fotku receptu, ak ju prehliadač vie zdieľať ako súbor
    try {
        if (data.imagePath && navigator.canShare) {
            const response = await fetch(data.imagePath);
            const blob = await response.blob();
            const file = new File([blob], 'recept.jpg', { type: blob.type || 'image/jpeg' });
            if (navigator.canShare({ files: [file] })) {
                shareData.files = [file];
            }
        }
    } catch (err) {
        // Fotku sa nepodarilo pripraviť — zdieľame aspoň text, nič sa nedeje
    }

    if (navigator.share) {
        try {
            await navigator.share(shareData);
        } catch (err) {
            // AbortError = používateľ dialóg jednoducho zavrel, to nehlásime ako chybu
            if (err.name !== 'AbortError') {
                showToast('Zdieľanie sa nepodarilo.', true);
            }
        }
        return;
    }

    // Prehliadač nepodporuje Web Share API (typicky staršie desktopové prehliadače)
    try {
        await navigator.clipboard.writeText(shareText);
        showToast('Prehliadač nepodporuje priame zdieľanie — recept bol skopírovaný do schránky.');
    } catch (err) {
        showToast('Zdieľanie nie je v tomto prehliadači podporované.', true);
    }
}

/**
 * Zmenší a skomprimuje obrázok v prehliadači ešte pred odoslaním na server.
 * Mobilné fotky (najmä z iPhonu) bývajú niekoľko MB / vysoké rozlíšenie a
 * ľahko presiahnu 'post_max_size' na hostingu — to spôsobovalo "Chyba
 * pripojenia k serveru". Server aj tak obrázok zmenšuje na max 1200×800,
 * takže odoslanie väčšieho rozlíšenia je zbytočné.
 */
async function downscaleImageFile(file, maxDim = 1600, quality = 0.82) {
    if (!file || !file.type.startsWith('image/')) return file;

    const bitmap = await createImageBitmap(file).catch(() => null);
    if (!bitmap) return file; // fallback — pošleme originál, server to skúsi spracovať sám

    const scale = Math.min(1, maxDim / Math.max(bitmap.width, bitmap.height));
    const w = Math.max(1, Math.round(bitmap.width * scale));
    const h = Math.max(1, Math.round(bitmap.height * scale));

    const canvas = document.createElement('canvas');
    canvas.width = w;
    canvas.height = h;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(bitmap, 0, 0, w, h);

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
    if (!blob) return file;

    return new File([blob], (file.name || 'photo').replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
}

/* ========================================================================
   Formulár receptu na telefóne (verzia 1.9) — sprievodca v troch krokoch:
   Základ → Suroviny → Postup a fotka. Stále je to ten istý formulár
   #recipeForm; krok sa len zapíše do form[data-krok] a CSS pre telefón
   ukáže iba jeho .formular-krok. Na PC sú všetky polia naraz ako doteraz.
   ======================================================================== */
const formularKroky = (function initFormularKroky() {
    const form = document.getElementById('recipeForm');
    const modalEl = document.getElementById('recipeModal');
    if (!form || !modalEl) return null;

    const $ = (id) => document.getElementById(id);
    const kroky = Array.from(form.querySelectorAll('.formular-krok[data-nadpis]'))
        .sort((a, b) => Number(a.dataset.krok) - Number(b.dataset.krok));
    const pocet = kroky.length;
    if (!pocet) return null;

    const telo = form.querySelector('.modal-body');
    const spat = $('recipeKrokSpat');
    const spatIkona = spat.querySelector('i');
    const nazovPole = form.querySelector('[name="name"]');
    const kategoria = form.querySelector('[name="category"]');
    const cipy = Array.from(form.querySelectorAll('.formular-cip'));
    const dieliky = Array.from(form.querySelectorAll('.formular-postup-dielik'));
    const viacBtn = $('recipeViacPrepinac');
    const zoznamSurovin = $('surovinyList');
    let aktualny = 1;

    const sklonuj = (n, jedna, dve, pat) => (n === 1 ? jedna : (n >= 2 && n <= 4 ? dve : pat));

    function popisKroku(n) {
        const popis = kroky[n - 1].dataset.popis || '';
        if (popis !== 'pocet-surovin') return popis;
        const m = zoznamSurovin ? zoznamSurovin.querySelectorAll('.surovina-row').length : 0;
        return m ? 'Pridané: ' + m + ' ' + sklonuj(m, 'surovina', 'suroviny', 'surovín') : 'Začni písať a vyber zo zoznamu';
    }

    function nastav(n, opts = {}) {
        aktualny = Math.min(Math.max(1, n), pocet);
        form.dataset.krok = String(aktualny);
        $('recipeKrokCislo').textContent = 'Krok ' + aktualny + ' z ' + pocet;
        $('recipeKrokNadpis').textContent = kroky[aktualny - 1].dataset.nadpis;
        $('recipeKrokPopis').textContent = popisKroku(aktualny);

        // Hlavička: v prvom kroku Zrušiť, ďalej návrat na predchádzajúci krok.
        if (aktualny === 1) {
            spatIkona.className = 'bi bi-x-lg';
            $('recipeKrokSpatText').textContent = 'Zrušiť';
            spat.setAttribute('aria-label', 'Zrušiť a zavrieť');
        } else {
            const predosly = kroky[aktualny - 2].dataset.nadpis;
            spatIkona.className = 'bi bi-chevron-left';
            $('recipeKrokSpatText').textContent = predosly;
            spat.setAttribute('aria-label', 'Späť na krok ' + predosly);
        }
        if (aktualny < pocet) {
            // Vedľa tlačidla Uložiť sa dlhý text nezmestí, preto kratší (ak ho krok má).
            const dalsi = kroky[aktualny].dataset;
            $('recipeKrokDalejText').textContent = form.classList.contains('moze-ulozit') && dalsi.dalejKratko
                ? dalsi.dalejKratko : dalsi.dalej;
        }
        dieliky.forEach((d, i) => {
            d.classList.toggle('je-hotovy', i < aktualny);
            if (i === aktualny - 1) d.setAttribute('aria-current', 'step');
            else d.removeAttribute('aria-current');
        });

        if (opts.hore !== false) telo.scrollTop = 0;
        if (opts.fokus && jeTelefon()) $('recipeKrokNadpis').focus({ preventScroll: true });
    }

    /** Prechod na iný krok. Z prvého kroku ďalej len s vyplneným názvom. */
    function chodNa(ciel) {
        if (ciel > aktualny && aktualny === 1 && !nazovPole.value.trim()) {
            nazovPole.value = '';
            nazovPole.classList.add('is-invalid');
            nazovPole.setAttribute('aria-invalid', 'true'); // 3.22: čítačka povie, že pole je zle
            nazovPole.focus();
            return;
        }
        nastav(ciel, { fokus: true });
    }
    nazovPole.addEventListener('input', () => { nazovPole.classList.remove('is-invalid'); nazovPole.removeAttribute('aria-invalid'); });

    function krokPola(el) {
        const obal = el && el.closest('.formular-krok');
        return obal ? Number(obal.dataset.krok) : aktualny;
    }

    function nastavViac(otvorene) {
        form.classList.toggle('viac-otvorene', otvorene);
        if (!viacBtn) return;
        viacBtn.setAttribute('aria-expanded', otvorene ? 'true' : 'false');
        $('recipeViacNazov').textContent = otvorene ? 'Menej možností' : 'Viac možností';
    }

    function oznacCipy() {
        cipy.forEach((cip) => {
            const aktivny = cip.dataset.kategoria === kategoria.value;
            cip.classList.toggle('is-active', aktivny);
            cip.setAttribute('aria-pressed', aktivny ? 'true' : 'false');
        });
    }

    $('recipeKrokDalej').addEventListener('click', () => chodNa(aktualny + 1));
    spat.addEventListener('click', () => {
        if (aktualny === 1) bootstrap.Modal.getInstance(modalEl)?.hide();
        else nastav(aktualny - 1, { fokus: true });
    });
    dieliky.forEach((d) => d.addEventListener('click', () => chodNa(Number(d.dataset.ciel))));
    viacBtn?.addEventListener('click', () => nastavViac(!form.classList.contains('viac-otvorene')));

    // Enter v poli na telefóne = Ďalej (do posledného kroku), nie uloženie receptu.
    form.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' || e.defaultPrevented || !jeTelefon() || aktualny >= pocet) return;
        const t = e.target;
        if (t.tagName !== 'INPUT' || ['checkbox', 'radio', 'file', 'button', 'submit'].includes(t.type)) return;
        e.preventDefault();
        chodNa(aktualny + 1);
    });

    // Kategória ako tlačidlá — opätovné ťuknutie na vybranú kategóriu ju zruší.
    cipy.forEach((cip) => cip.addEventListener('click', () => {
        kategoria.value = kategoria.value === cip.dataset.kategoria ? '' : cip.dataset.kategoria;
        kategoria.dispatchEvent(new Event('change', { bubbles: true }));
    }));
    kategoria.addEventListener('change', oznacCipy);

    // Porcie a čas prípravy: − a +. Prázdne pole prvým + dostane bežnú hodnotu,
    // pod najmenšiu hodnotu sa pole vyprázdni (= nevyplnené).
    form.addEventListener('click', (e) => {
        const btn = e.target.closest('.krokovac-tlacidlo');
        if (!btn) return;
        const obal = btn.closest('.krokovac');
        const pole = obal.querySelector('input');
        const krok = Number(obal.dataset.krokO) || 1;
        const min = Number(pole.min) || 1;
        const max = Number(pole.max) || 999;
        const smer = Number(btn.dataset.smer);
        const teraz = parseInt(pole.value, 10);
        let nova;
        if (isNaN(teraz)) {
            if (smer < 0) return;
            nova = Number(obal.dataset.predvolene) || min;
        } else {
            nova = smer > 0 ? Math.floor(teraz / krok) * krok + krok : Math.ceil(teraz / krok) * krok - krok;
        }
        pole.value = nova < min ? '' : String(Math.min(nova, max));
        pole.dispatchEvent(new Event('input', { bubbles: true }));
    });

    // Počet surovín v podnadpise kroku 2 sa mení s riadkami zoznamu.
    if (zoznamSurovin) {
        new MutationObserver(() => {
            $('recipeKrokPopis').textContent = popisKroku(aktualny);
        }).observe(zoznamSurovin, { childList: true });
    }

    // Fotka z fotoaparátu: samostatné pole s capture, súbor sa presunie do recipe_image,
    // aby ho spracoval ten istý náhľad aj ukladanie. Bez DataTransfer ostane len galéria.
    const kamera = $('recipeImageKamera');
    const obrazok = $('recipeImageInput');
    if (kamera && obrazok) {
        let mozeKamera = false;
        try {
            mozeKamera = typeof DataTransfer === 'function' && !!new DataTransfer().items;
        } catch (err) {
            mozeKamera = false;
        }
        if (!mozeKamera) {
            $('recipeKameraDlazdica')?.remove();
            kamera.remove();
            $('recipeFotoDlazdice')?.classList.add('len-galeria');
            const text = $('recipeGaleriaDlazdica')?.querySelector('span');
            if (text) text.textContent = 'Pridať fotku';
        } else {
            kamera.addEventListener('change', () => {
                const subor = kamera.files && kamera.files[0];
                kamera.value = '';
                if (!subor) return;
                const prenos = new DataTransfer();
                prenos.items.add(subor);
                obrazok.files = prenos.files;
                obrazok.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }
    }

    return {
        /** Pri každom otvorení formulára (openRecipeModal). */
        reset(jeUprava) {
            nazovPole.classList.remove('is-invalid');
            nazovPole.removeAttribute('aria-invalid');
            form.classList.toggle('moze-ulozit', jeUprava);
            $('recipeKrokRezim').textContent = jeUprava ? 'Úprava receptu' : 'Nový recept';
            nastavViac(!!(form.querySelector('[name="url"]').value || form.querySelector('[name="last_made_date"]').value));
            $('recipeOdhad')?.classList.add('d-none');
            oznacCipy();
            nastav(1);
        },
        /** Formulár sa predvyplnil z fotky (AI) — uložiť sa dá hneď z každého kroku. */
        poVyplneni(odhad) {
            form.classList.add('moze-ulozit');
            $('recipeKrokRezim').textContent = 'Nový recept z fotky';
            $('recipeOdhad')?.classList.toggle('d-none', !odhad);
            oznacCipy();
            nastav(aktualny, { hore: false });
        },
        /** Neplatný formulár pri uložení: ukáže krok s prvým chybným poľom. */
        ukazChybu() {
            const pole = form.querySelector(':invalid');
            if (!pole) return;
            if (pole.closest('.formular-viac')) nastavViac(true);
            nastav(krokPola(pole));
            pole.focus();
        },
        /** Ukáže krok, v ktorom je dané pole. */
        ukazPole(el) {
            nastav(krokPola(el));
        },
        /** Chybové hlásenie je pod poliami — na telefóne sa k nemu posunie. */
        ukazHlasenie() {
            $('recipeFormError').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        },
    };
})();

(function initRecipeForm() {
    const form = document.getElementById('recipeForm');
    if (!form) return;

    const modalEl = document.getElementById('recipeModal');
    const submitBtn = document.getElementById('recipeFormSubmit');
    const errorBox = document.getElementById('recipeFormError');
    const recipeIdField = form.querySelector('input[name="recipe_id"]');
    const imageInput = form.querySelector('input[name="recipe_image"]');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorBox.classList.add('d-none');

        if (!form.checkValidity()) {
            form.classList.add('was-validated');
            if (formularKroky) formularKroky.ukazChybu();
            return;
        }

        if (surovinyPicker) {
            // Rozpísaná, ale nepotvrdená surovina by sa inak potichu stratila.
            const pending = surovinyPicker.pendingText();
            if (pending) {
                errorBox.textContent = 'Surovinu „' + pending + '“ ešte potvrď výberom zo zoznamu, alebo pole vymaž.';
                errorBox.classList.remove('d-none');
                if (formularKroky) formularKroky.ukazPole(document.getElementById('surovinaSearch'));
                surovinyPicker.focusSearch();
                return;
            }
            surovinyPicker.sync();
        }

        const isEdit = !!recipeIdField.value;
        const formData = new FormData(form);
        formData.append('action', isEdit ? 'update_recipe' : 'add_recipe');

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Ukladám…';

        // Ak je priložená fotka, zmenšíme ju pred odoslaním (viď downscaleImageFile vyššie).
        if (imageInput && imageInput.files && imageInput.files[0]) {
            try {
                const smaller = await downscaleImageFile(imageInput.files[0]);
                formData.set('recipe_image', smaller);
            } catch (err) {
                // Zmenšenie zlyhalo (napr. veľmi starý prehliadač) — pošleme originál,
                // server má vlastnú kontrolu veľkosti a formátu.
            }
        } else if (window.aiRecept && window.aiRecept.fotkaNaUlozenie()) {
            // Fotka, z ktorej sa recept vyplnil (políčko „Pridať fotku k receptu"). Je už zmenšená.
            formData.set('recipe_image', window.aiRecept.fotkaNaUlozenie());
        }

        try {
            const res = await fetch('index.php', { method: 'POST', body: formData });
            const rawText = await res.text();

            let data;
            try {
                data = JSON.parse(rawText);
            } catch (parseErr) {
                // Odpoveď nebola platný JSON — zobrazíme aspoň jej začiatok,
                // nech vidíme, čo server skutočne poslal (DOČASNÉ LADENIE).
                errorBox.textContent = 'Neplatná odpoveď servera (status ' + res.status + '): '
                    + rawText.slice(0, 300);
                errorBox.classList.remove('d-none');
                if (formularKroky) formularKroky.ukazHlasenie();
                return;
            }

            if (data.success) {
                if (recipePhotosForm) recipePhotosForm.saved();
                bootstrap.Modal.getInstance(modalEl).hide();
                showToast(isEdit ? 'Recept bol upravený.' : 'Recept bol pridaný.');
                // Najjednoduchší spoľahlivý spôsob ako zobraziť správne
                // zoradenú/aktualizovanú tabuľku je znova načítať stránku.
                setTimeout(() => location.reload(), 400);
            } else {
                errorBox.textContent = data.error || 'Niečo sa pokazilo, skús to znova.';
                errorBox.classList.remove('d-none');
                if (formularKroky) formularKroky.ukazHlasenie();
            }
        } catch (err) {
            errorBox.textContent = 'Chyba pripojenia k serveru (' + (err.message || err) + '). Skús to znova.';
            errorBox.classList.remove('d-none');
            if (formularKroky) formularKroky.ukazHlasenie();
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-check2 me-1"></i>Uložiť<span class="ulozit-slovo-recept"> recept</span>';
        }
    });
})();

/* ========================================================================
   Tabuľka receptov — "Uvariť dnes" a "Zmazať" (event delegation).
   ======================================================================== */
(function initRecipeTableActions() {
    const table = document.getElementById('recipesTable');
    if (!table) return;

    const csrfToken = document.querySelector('#recipeForm input[name="csrf_token"]')?.value || '';

    async function postAction(action, recipeId) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('recipe_id', recipeId);
        formData.append('csrf_token', csrfToken);

        const res = await fetch('index.php', { method: 'POST', body: formData });
        return res.json();
    }

    table.addEventListener('click', async (e) => {
        if (window.APP_POZERATEL && e.target.closest('.btn-add-shopping, .btn-mark-made, .btn-delete-recipe, .btn-upravit')) return;
        const shoppingBtn = e.target.closest('.btn-add-shopping');
        if (shoppingBtn && shopping) {
            shopping.addRecipe(shoppingBtn.dataset.id, null, shoppingBtn);
            return;
        }

        const madeBtn = e.target.closest('.btn-mark-made');
        const deleteBtn = e.target.closest('.btn-delete-recipe');

        if (madeBtn) {
            // Okno „Uvarené": deň varenia + nepovinná fotka do galérie.
            if (madeDialog) madeDialog.open(madeBtn.dataset.id, madeBtn.dataset.name);
            return;
        }

        if (deleteBtn) {
            const name = deleteBtn.dataset.name || 'tento recept';
            if (!confirm(`Naozaj natrvalo vymazať „${name}“?`)) return;

            deleteBtn.disabled = true;
            try {
                const data = await postAction('delete_recipe', deleteBtn.dataset.id);
                if (data.success) {
                    showToast('Recept bol vymazaný.');
                    deleteBtn.closest('.recipe-row')?.remove();
                } else {
                    showToast(data.error || 'Mazanie zlyhalo.', true);
                    deleteBtn.disabled = false;
                }
            } catch (err) {
                showToast('Chyba pripojenia k serveru.', true);
                deleteBtn.disabled = false;
            }
        }
    });
})();	
/* ========================================================================
   Hviezdičkové hodnotenie receptov — každý používateľ má vlastný hlas,
   v tabuľke sa zobrazuje priemer + počet hodnotení.
   ======================================================================== */
/* Hviezdičky sú na karte receptu (PC) aj v náhľade receptu (telefón, verzia 1.7).
   Po hodnotení sa prekreslia všetky miesta s tým istým receptom, preto stav
   (data-user-rating) a súhrn nesie každý prvok .recipe-rating sám. */
const hodnotenieReceptov = (function initRecipeRatings() {
    const csrfToken = document.querySelector('#recipeForm input[name="csrf_token"]')?.value || '';
    const odosiela = new Set(); // recepty, ktorých hodnotenie sa práve ukladá

    async function postRating(recipeId, rating) {
        const formData = new FormData();
        formData.append('action', 'rate_recipe');
        formData.append('recipe_id', recipeId);
        formData.append('rating', rating);
        formData.append('csrf_token', csrfToken);

        const res = await fetch('index.php', { method: 'POST', body: formData });
        return res.json();
    }

    function paintStars(starsEl, count) {
        starsEl.querySelectorAll('.rating-star').forEach(starEl => {
            const value = parseInt(starEl.dataset.value, 10);
            starEl.classList.toggle('bi-star-fill', value <= count);
            starEl.classList.toggle('bi-star', value > count);
            starEl.setAttribute('aria-pressed', value <= count ? 'true' : 'false'); // 3.22: čítačka vie, koľko je vybraných
        });
    }

    const ulozene = (widget) => parseInt(widget.dataset.userRating, 10) || 0;
    const widgetyReceptu = (recipeId) =>
        document.querySelectorAll('.recipe-rating[data-recipe-id="' + CSS.escape(String(recipeId)) + '"]');

    async function ohodnot(recipeId, value) {
        if (!recipeId || odosiela.has(recipeId)) return;
        odosiela.add(recipeId);
        try {
            const data = await postRating(recipeId, value);
            if (data.success) {
                const suhrn = `${data.average.toFixed(1).replace('.', ',')} ★ (${data.count})`;
                widgetyReceptu(recipeId).forEach(widget => {
                    widget.dataset.userRating = data.yourRating;
                    widget.dataset.summary = suhrn;
                    paintStars(widget.querySelector('.rating-stars'), data.yourRating);
                    const summaryEl = widget.querySelector('.rating-summary');
                    if (summaryEl) summaryEl.textContent = suhrn;
                });
                showToast('Vďaka za hodnotenie!');
            } else {
                showToast(data.error || 'Hodnotenie sa nepodarilo uložiť.', true);
            }
        } catch (err) {
            showToast('Chyba pripojenia k serveru.', true);
        } finally {
            odosiela.delete(recipeId);
        }
    }

    // Offline klik zachytí OfflineRezim ešte predtým (hviezdičky majú data-vyzaduje-siet).
    document.addEventListener('click', (e) => {
        const star = e.target.closest('.recipe-rating .rating-star');
        if (!star || window.APP_POZERATEL) return; // pozerateľ (3.8) hodnotenie len vidí
        ohodnot(star.closest('.recipe-rating').dataset.recipeId, parseInt(star.dataset.value, 10));
    });
    // Hviezdičky v náhľade sa dajú vybrať aj klávesnicou (Enter / medzerník).
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        const star = e.target.closest?.('.recipe-rating .rating-star');
        if (!star) return;
        e.preventDefault();
        star.click();
    });

    // Náhľad pri prejdení myšou, po odídení sa vráti na uložené hodnotenie.
    // Offline sa hodnotiť nedá, preto ani náhľad neukazujeme.
    document.addEventListener('mouseover', (e) => {
        const star = e.target.closest('.recipe-rating .rating-star');
        if (!star || OfflineRezim.jeAktivny() || window.APP_POZERATEL) return;
        paintStars(star.closest('.rating-stars'), parseInt(star.dataset.value, 10));
    });
    document.addEventListener('mouseout', (e) => {
        const star = e.target.closest('.recipe-rating .rating-star');
        if (!star) return;
        paintStars(star.closest('.rating-stars'), ulozene(star.closest('.recipe-rating')));
    });

    return {
        /** Prenesie hodnotenie z karty receptu do iného prvku (náhľad receptu). */
        skopirujStav(recipeId, ciel) {
            const karta = document.querySelector('.recipe-card .recipe-rating[data-recipe-id="' + CSS.escape(String(recipeId)) + '"]');
            if (!karta || !ciel) return false;
            ciel.dataset.recipeId = recipeId;
            ciel.dataset.userRating = ulozene(karta);
            paintStars(ciel.querySelector('.rating-stars'), ulozene(karta));
            const suhrn = karta.dataset.summary || karta.querySelector('.rating-summary')?.textContent.trim() || '';
            const summaryEl = ciel.querySelector('.rating-summary');
            if (summaryEl) summaryEl.textContent = suhrn;
            return true;
        },
    };
})();

/* ========================================================================
   Vyhľadávanie + filter podľa kategórie + zoradenie tabuľky.
   Hľadanie a filter kategórie sa kombinujú (riadok sa zobrazí, len ak
   vyhovuje obom), zoradenie iba prehadzuje poradie riadkov v DOM.
   ======================================================================== */
(function initFilterAndSort() {
    const searchInput = document.getElementById('recipeSearch');
    const categorySelect = document.getElementById('recipeCategoryFilter');
    const sortSelect = document.getElementById('recipeSortSelect');
    const tbody = document.getElementById('recipeTableBody');
    if (!tbody) return;

    function getRows() {
        return Array.from(tbody.querySelectorAll('.recipe-row'));
    }

    /* Hľadanie so skloňovaním (2.9): „kuraciu cigánsku" nájde „Kuracia cigánska".
       Rovnaké pravidlá ako hladanie_zhoda() v includes/functions.php — koncovky musia sedieť. */
    const KONCOVKY = ['ieho', 'iemu', 'iach', 'ovia', 'ami', 'ach', 'ych', 'ymi', 'ymu', 'eho', 'emu', 'ich', 'imi', 'iam', 'ovi', 'ove',
        'ov', 'om', 'ou', 'ej', 'ym', 'im', 'mi', 'ia', 'ie', 'iu', 'ii', 'a', 'e', 'i', 'o', 'u', 'y'];
    const kmen = (slovo) => {
        const k = KONCOVKY.find((c) => slovo.length - c.length >= 3 && slovo.endsWith(c));
        return k ? slovo.slice(0, -k.length) : slovo;
    };
    const slovaTextu = (text) => text.split(/[^a-z0-9]+/).filter(Boolean);
    function levenshtein(a, b) {
        let predosly = Array.from({ length: b.length + 1 }, (_, i) => i);
        for (let i = 1; i <= a.length; i++) {
            const riadok = [i];
            for (let j = 1; j <= b.length; j++) {
                riadok[j] = Math.min(predosly[j] + 1, riadok[j - 1] + 1, predosly[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
            }
            predosly = riadok;
        }
        return predosly[b.length];
    }
    function slovoSedi(slovo, slova, podobne) {
        const k = kmen(slovo);
        const kratky = k.length < 4; // „mak|u" nesmie nájsť „makaróny"
        return slova.some((w) => {
            if (w.startsWith(slovo)) return true;
            if (w.startsWith(k) && (!kratky || w.length <= k.length + 3)) return true;
            if (podobne && k.length >= 4) {
                const povolene = k.length >= 7 ? 2 : 1;
                const kw = kmen(w);
                return Math.abs(kw.length - k.length) <= povolene && levenshtein(k, kw) <= povolene;
            }
            return false;
        });
    }
    /** query aj text sú už bez diakritiky (normKey). */
    function sedi(query, text, podobne) {
        if (!query || text.includes(query)) return true;
        const slova = slovaTextu(text);
        const celyText = ' ' + slova.join(' ') + ' ';
        return slovaTextu(query).every((slovo) => (slovo.length < 3
            ? celyText.includes(slovo)
            : celyText.includes(slovo) || slovoSedi(slovo, slova, podobne)));
    }

    /** Český názov a suroviny receptu na hľadanie (bez diakritiky), raz pre každý recept. */
    function ceskyText(row) {
        if (row._cesky) return row._cesky;
        let r = {};
        try { r = JSON.parse(row.dataset.payload || '{}'); } catch (err) { /* poškodené údaje karty */ }
        const kluc = (t) => (window.Suroviny ? window.Suroviny.normKey(t) : String(t).toLowerCase());
        const nazov = kluc(preloz(String(r.name || '')));
        const suroviny = (r.suroviny || []).map((x) => kluc(preloz(String(x.nazov || '')))).join(' ');
        // preklad ešte nemusí byť načítaný — ulož až keď sa názov naozaj preložil
        if (nazov !== kluc(String(r.name || ''))) row._cesky = { nazov, suroviny };
        return { nazov, suroviny };
    }

    function applyFilters() {
        // Bez diakritiky a veľkých písmen — rovnako sú pripravené aj data-search-* atribúty.
        const rawQuery = searchInput?.value || '';
        const query = window.Suroviny ? window.Suroviny.normKey(rawQuery) : rawQuery.toLowerCase().trim();
        const category = categorySelect ? categorySelect.value : '';

        const vyhovuje = (row, podobne) => {
            // S preklepom len v názve — v dlhom postupe by „podobné" sedelo na všeličo.
            // 3.8: po česky sa hľadá aj v českom názve a surovinách („kuřecí" nájde „Kuracie soté")
            const cesky = window.APP_JAZYK && window.APP_JAZYK !== 'sk' ? ceskyText(row) : null;
            const text = (row.dataset.searchName || '') + (cesky ? ' ' + cesky.nazov : '')
                + (podobne ? '' : ' ' + (row.dataset.searchIngredients || '') + (cesky ? ' ' + cesky.suroviny : ''));
            return (!category || (row.dataset.category || '') === category) && sedi(query, text, podobne);
        };
        const rows = getRows();
        // Keď nič nesedí, skúsi sa ešte s preklepom („rezne" → „Vyprážaný rezeň").
        const podobne = !!query && !rows.some((row) => vyhovuje(row, false));
        rows.forEach((row) => row.classList.toggle('d-none', !vyhovuje(row, podobne)));
        ukazPocet();
    }

    // PC (verzia 2.0): „6 receptov · klikni na recept…", po hľadaní „Nájdené: 2 z 6 receptov".
    function ukazPocet() {
        const pocetEl = document.getElementById('receptyPocet');
        if (!pocetEl) return;
        const rows = getRows();
        const vidno = rows.filter((row) => !row.classList.contains('d-none')).length;
        const slovo = (n) => (n === 1 ? 'recept' : (n >= 2 && n <= 4 ? 'recepty' : 'receptov'));
        if (!rows.length) {
            pocetEl.textContent = 'Zatiaľ žiadne recepty';
        } else if (vidno === rows.length) {
            pocetEl.textContent = rows.length + ' ' + slovo(rows.length) + ' · klikni na recept pre postup, suroviny a fotky';
        } else {
            pocetEl.textContent = 'Nájdené: ' + vidno + ' z ' + rows.length + ' ' + slovo(rows.length)
                + (vidno ? '' : ' — skús iné slovo alebo kategóriu Všetko');
        }
    }

    function applySort() {
        // „default" je to isté poradie, v akom stránku posiela server (naposledy
        // varené prvé). Triedime ho aj tu, aby sa dalo vrátiť z iného zoradenia.
        const selected = sortSelect ? sortSelect.value : 'default';
        const sortBy = selected === 'default' ? 'last_made_desc' : selected;

        const rows = getRows();
        const newestFirst = (a, b) => Number(b.dataset.recipeId) - Number(a.dataset.recipeId);

        rows.sort((a, b) => {
            switch (sortBy) {
                case 'prep_time_asc': {
                    // Recepty bez uvedeného času prípravy pôjdu na koniec
                    const pa = parseInt(a.dataset.prepTime, 10);
                    const pb = parseInt(b.dataset.prepTime, 10);
                    const va = isNaN(pa) ? Infinity : pa;
                    const vb = isNaN(pb) ? Infinity : pb;
                    return va - vb;
                }
                case 'added_desc':
                    // Od najnovšie pridaného receptu (číslo receptu rastie s časom pridania)
                    return newestFirst(a, b);
                case 'last_made_desc': {
                    // Od najnovšie uvarených; nikdy neuvarené pôjdu na koniec
                    const da = a.dataset.lastMade || '';
                    const db = b.dataset.lastMade || '';
                    if (!da && !db) return newestFirst(a, b);
                    if (!da) return 1;
                    if (!db) return -1;
                    return db.localeCompare(da) || newestFirst(a, b);
                }
                case 'last_made_asc': {
                    // Od najdávnejšie uvarených; nikdy neuvarené pôjdu navrch (najviac "staré")
                    const da = a.dataset.lastMade || '';
                    const db = b.dataset.lastMade || '';
                    if (!da && !db) return 0;
                    if (!da) return -1;
                    if (!db) return 1;
                    return da.localeCompare(db);
                }
                default:
                    return 0;
            }
        });

        rows.forEach(row => tbody.appendChild(row));
    }

    searchInput?.addEventListener('input', applyFilters);
    categorySelect?.addEventListener('change', applyFilters);
    sortSelect?.addEventListener('change', applySort);
    // Zmazaný recept zmizne zo zoznamu — počet receptov sa prepočíta.
    new MutationObserver(ukazPocet).observe(tbody, { childList: true });
})();
/* ========================================================================
   Modal "História receptu" — načítanie logov cez AJAX
   ======================================================================== */
async function openHistoryModal(recipeId, recipeName) {
    // Nastavíme názov receptu a vyčistíme modal
    document.getElementById('historyRecipeName').textContent = recipeName;
    const bodyEl = document.getElementById('historyModalBody');
    bodyEl.innerHTML = '<div class="text-center text-secondary py-3"><span class="spinner-border spinner-border-sm me-2"></span>Načítavam dáta z databázy...</div>';

    // Zobrazíme modal
    bootstrap.Modal.getOrCreateInstance(document.getElementById('historyModal')).show();

    // Pripravíme dáta na odoslanie
    const formData = new FormData();
    formData.append('action', 'get_logs');
    formData.append('recipe_id', recipeId);
    
    // Zoberieme CSRF token z hlavného formulára kvôli bezpečnosti
    const csrfToken = document.querySelector('input[name="csrf_token"]')?.value || '';
    formData.append('csrf_token', csrfToken);

    try {
        const res = await fetch('index.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (data.success) {
            if (data.logs.length === 0) {
                bodyEl.innerHTML = '<div class="text-center text-secondary py-4"><i class="bi bi-clipboard-x fs-3 d-block mb-2"></i>Pre tento recept zatiaľ neexistuje žiadna história.</div>';
                return;
            }

            // Vygenerujeme krásny zoznam z logov
            let html = '<ul class="list-group list-group-flush">';
            data.logs.forEach(log => {
                let actionText = log.action;
                let icon = 'bi-record-circle';
                let color = 'text-secondary';

                // Preklad akcií do slovenčiny a nastavenie farieb
                if (log.action === 'created') { actionText = 'Pridal(a) recept'; icon = 'bi-plus-circle-fill'; color = 'text-success'; }
                else if (log.action === 'updated') { actionText = 'Upravil(a) recept'; icon = 'bi-pencil-fill'; color = 'text-primary'; }
                else if (log.action === 'made') { actionText = 'Uvarené'; icon = 'bi-check-circle-fill'; color = 'text-warning'; }
                else if (log.action === 'rated') { actionText = 'Ohodnotil(a) recept'; icon = 'bi-star-fill'; color = 'text-warning'; }
                else if (log.action === 'photo') { actionText = 'Pridal(a) fotku'; icon = 'bi-camera-fill'; color = 'text-info'; }
                else if (log.action === 'photo_deleted') { actionText = 'Zmazal(a) fotku'; icon = 'bi-camera'; color = 'text-danger'; }
                
                const dateObj = new Date(log.created_at);
                const dateStr = dateObj.toLocaleDateString(window.APP_JAZYK_KOD || 'sk-SK') + ' ' + dateObj.toLocaleTimeString(window.APP_JAZYK_KOD || 'sk-SK', {hour: '2-digit', minute:'2-digit'});
                const noteHtml = log.note ? `<div class="small text-muted mt-1 fst-italic px-3 py-1 border-start border-2 border-secondary-subtle">"${escapeHtml(log.note)}"</div>` : '';

                html += `
                    <li class="list-group-item bg-transparent px-0 py-3">
                        <div class="d-flex w-100 justify-content-between align-items-start">
                            <div>
                                <i class="bi ${icon} ${color} me-2"></i>
                                <strong>${escapeHtml(log.username || 'Neznámy')}</strong> <span class="text-secondary">${actionText}</span>
                                ${noteHtml}
                            </div>
                            <small class="text-secondary ms-3 text-end text-nowrap">${dateStr}</small>
                        </div>
                    </li>
                `;
            });
            html += '</ul>';
            bodyEl.innerHTML = html;
        } else {
            bodyEl.innerHTML = `<div class="alert alert-danger m-3">${escapeHtml(data.error || 'Chyba načítania.')}</div>`;
        }
    } catch (err) {
        bodyEl.innerHTML = '<div class="alert alert-danger m-3">Chyba pripojenia k serveru.</div>';
    }
}

/* ========================================================================
   Klikateľný riadok tabuľky — klik kdekoľvek v riadku otvorí náhľad
   receptu. Tlačidlá (Uvarené, História, Upraviť, Zmazať), odkaz na
   pôvodný recept aj hviezdičkové hodnotenie zostávajú plne funkčné —
   klik na ne náhľad neotvára.
   ======================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const tableBody = document.getElementById('recipeTableBody');
    if (!tableBody) return;

    // Príchod z upozornenia (index.php?recept=12): otvoríme náhľad daného receptu
    // a parameter z adresy odstránime, aby sa pri obnovení stránky neotváral znova.
    // V uloženej kópii (offline) je APP_OPEN_RECIPE z času uloženia, preto číslo berieme z adresy.
    const openRecipeId = OfflineRezim.jeKopia()
        ? (parseInt(new URLSearchParams(location.search).get('recept') || '', 10) || 0)
        : window.APP_OPEN_RECIPE;
    if (openRecipeId) {
        const card = tableBody.querySelector('.recipe-row[data-recipe-id="' + openRecipeId + '"]');
        if (card) {
            try {
                card.scrollIntoView({ block: 'center' });
                openRecipeViewModal(JSON.parse(card.getAttribute('data-payload')));
            } catch (e) {
                console.error('Recept z upozornenia sa nepodarilo otvoriť:', e);
            }
        } else {
            showToast('Recept z upozornenia už neexistuje.', true);
        }
        history.replaceState(null, '', location.pathname);
    }

    tableBody.addEventListener('click', (event) => {
        const row = event.target.closest('.recipe-row');
        if (!row) return;

        // Klik na tlačidlo, odkaz alebo hviezdičku hodnotenia necháme
        // fungovať podľa seba a náhľad neotvárame.
        if (event.target.closest('button, a, .rating-star, .recipe-rating')) {
            return;
        }

        const payloadJson = row.getAttribute('data-payload');
        if (!payloadJson) return;

        try {
            const recipeData = JSON.parse(payloadJson);
            openRecipeViewModal(recipeData);
        } catch (e) {
            console.error('Chyba pri spracovaní dát receptu:', e);
        }
    });

    // 3.22: názov receptu sa dá otvoriť aj klávesnicou (Enter / medzerník) — karta je div, nie tlačidlo
    tableBody.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        const nazov = event.target.closest('.recipe-card-title');
        if (!nazov) return;
        event.preventDefault();
        nazov.click();
    });
});

/* 3.22: po zatvorení okna vrátiť fokus tam, odkiaľ sa otvorilo (okná sa otvárajú
   z JS cez Modal.show(), takže Bootstrap ho sám nevráti a čítačka skočí na začiatok stránky). */
(function () {
    const odkial = new WeakMap();
    document.addEventListener('show.bs.modal', (e) => {
        const a = document.activeElement;
        if (a && a !== document.body && !e.target.contains(a)) odkial.set(e.target, a);
    });
    document.addEventListener('hidden.bs.modal', (e) => {
        const a = odkial.get(e.target);
        odkial.delete(e.target);
        if (!a || !a.isConnected || document.querySelector('.modal.show')) return;
        // pole formulára nie — na telefóne by vyskočila klávesnica
        if (a.matches('input, textarea, select, [contenteditable="true"]')) return;
        const teraz = document.activeElement;
        if (teraz && teraz !== document.body && !e.target.contains(teraz)) return; // fokus už presunulo niečo iné
        a.focus({ preventScroll: true });
    });
})();
/* ========================================================================
   Recept z fotky cez AI (verzia 1.8). Server (akcia ai_rozpoznaj, includes/ai.php)
   pošle fotku AI a vráti návrh receptu. Na telefóne okno #aiModal (výber fotky →
   rozpoznanie) a potom formulár receptu v troch krokoch, už predvyplnený
   (od verzie 1.9 bez samostatnej kontroly surovín); na PC tlačidlo „Vyplniť
   z fotky" priamo vo formulári. Uloží sa až tlačidlom Uložiť recept.
   ======================================================================== */
window.aiRecept = (function initAiRecept() {
    if (!window.APP_AI || !window.Suroviny) return null;

    const S = window.Suroviny;
    const modalEl = document.getElementById('aiModal');
    const $ = (id) => document.getElementById(id);

    let fotkaFormulara = null;  // fotka, z ktorej sa vyplnil formulár (môže ísť do galérie)
    let ziadost = null;         // AbortController bežiaceho rozpoznania
    const url = { sprievodca: null, banner: null };

    function nastavUrl(kluc, subor) {
        if (url[kluc]) URL.revokeObjectURL(url[kluc]);
        url[kluc] = subor ? URL.createObjectURL(subor) : null;
        return url[kluc] || '';
    }

    const sklonuj = (n, jedna, dve, pat) => n === 1 ? jedna : (n >= 2 && n <= 4 ? dve : pat);

    /** Pošle fotku na server. Vráti odpoveď so .vysledok, inak vyhodí chybu so zrozumiteľným textom. */
    async function rozpoznaj(subor, signal) {
        let mala = subor;
        try {
            mala = await downscaleImageFile(subor, 1600, 0.85);
        } catch (err) {
            // starý prehliadač — server si fotku zmenší sám
        }
        const formData = new FormData();
        formData.append('action', 'ai_rozpoznaj');
        formData.append('csrf_token', csrfToken());
        formData.append('fotka', mala);

        const res = await fetch('index.php', { method: 'POST', body: formData, signal });
        if (!(res.headers.get('Content-Type') || '').includes('application/json')) {
            throw new Error(res.redirected && /login\.php/.test(res.url)
                ? 'Prihlásenie vypršalo. Obnov stránku a skús to znova.'
                : 'Server odpovedal neočakávane (stav ' + res.status + '). Skús to znova.');
        }
        const data = await res.json();
        if (data.zostava !== undefined) ukazZostava(data.zostava);
        if (!data.success) {
            const chyba = new Error(data.error || 'Fotku sa nepodarilo rozpoznať.');
            chyba.detail = data.detail || '';
            throw chyba;
        }
        if (data.vysledok.typ === 'ine') {
            throw new Error('Na fotke som nenašiel jedlo ani recept. Skús inú fotku, alebo vyplň recept ručne.');
        }
        data.fotka = mala;
        return data;
    }

    function ukazZostava(zostava) {
        const el = $('aiZostava');
        if (!el) return;
        if (zostava === null || zostava === '' || zostava === undefined) {
            el.textContent = '';
        } else if (Number(zostava) <= 0) {
            el.textContent = 'Dnešný počet fotiek je minutý, zajtra to pôjde znova. Recept zatiaľ vyplň ručne.';
        } else if (Number(zostava) <= 5) {
            const n = Number(zostava);
            el.textContent = 'Dnes môžeš poslať ešte ' + n + ' ' + sklonuj(n, 'fotku', 'fotky', 'fotiek') + '.';
        } else {
            el.textContent = '';
        }
    }

    /* ---------- Formulár receptu ---------- */

    /** Vyplní formulár návrhom od AI. opts.dopln = nechať, čo už je vyplnené (PC, formulár je otvorený). */
    function vyplnFormular(navrh, subor, opts = {}) {
        const form = $('recipeForm');
        const nastav = (meno, hodnota) => {
            const el = form.querySelector('[name="' + meno + '"]');
            if (!el || hodnota === null || hodnota === undefined || hodnota === '') return;
            if (opts.dopln && el.value.trim()) return;
            el.value = hodnota;
        };
        nastav('name', navrh.nazov);
        nastav('category', navrh.kategoria);
        nastav('prep_time', navrh.cas_pripravy);
        nastav('servings', navrh.porcie);

        // navrh = podobná surovina z číselníka („Nemysleli ste…?" v riadku suroviny).
        const suroviny = (navrh.suroviny || []).map((r) => ({
            id: r.id || null, nazov: r.nazov, mnozstvo: r.mnozstvo, jednotka: r.jednotka || '', poznamka: r.poznamka || '',
            navrh: r.navrh || null,
        }));
        if (surovinyPicker) {
            surovinyPicker.setRows(opts.dopln ? surovinyPicker.getRows().concat(suroviny) : suroviny);
            nastav('ingredients', navrh.postup);
        } else {
            // Stará databáza bez číselníka surovín: suroviny idú do textu spolu s postupom.
            const text = suroviny.map((r) => [S.formatDavka(r), r.nazov].filter(Boolean).join(' ')).join('\n');
            nastav('ingredients', [text, navrh.postup].filter(Boolean).join('\n\n'));
        }

        fotkaFormulara = subor || null;
        const jeRecept = navrh.typ === 'recept';
        $('aiBannerFoto').src = nastavUrl('banner', fotkaFormulara);
        $('aiBannerNadpis').textContent = jeRecept ? 'Vyplnené z fotky receptu' : 'Vyplnené z fotky jedla';
        $('aiBannerPopis').textContent = jeRecept
            ? 'Skontroluj, či sa všetko prepísalo správne.'
            : 'Suroviny a množstvá sú odhad, skontroluj ich a uprav.';
        // Fotka jedla patrí do galérie, strana z kuchárky predvolene nie.
        $('aiBannerUlozitFotku').checked = !jeRecept;
        $('aiBanner').classList.toggle('d-none', !fotkaFormulara);
        $('aiVyplnitWrap')?.classList.toggle('d-none', !!fotkaFormulara);
        // Telefón: uložiť sa dá z každého kroku, v kroku Suroviny upozornenie na odhad.
        if (formularKroky) formularKroky.poVyplneni(!jeRecept);
    }

    // PC: „Vyplniť z fotky" vo formulári (na telefóne je skryté, tam fotka ide cez okno Nový recept).
    const vstupFormular = $('aiFotkaFormular');
    vstupFormular?.addEventListener('change', async () => {
        const subor = vstupFormular.files && vstupFormular.files[0];
        vstupFormular.value = '';
        if (!subor) return;
        const errorBox = $('recipeFormError');
        errorBox.classList.add('d-none');
        $('aiVyplnitWrap').classList.add('d-none');
        $('aiStavFormular').classList.remove('d-none');
        try {
            const data = await rozpoznaj(subor);
            // Preklep v názve suroviny opravíme rovno, inú podobnú surovinu ponúkne riadok.
            data.vysledok.suroviny.forEach((r) => {
                if (r.navrh && r.navrh.druh === 'preklep') Object.assign(r, { id: r.navrh.id, nazov: r.navrh.nazov, navrh: null });
            });
            vyplnFormular(data.vysledok, data.fotka, { dopln: true });
        } catch (err) {
            errorBox.textContent = err.message + (err.detail ? ' (' + err.detail + ')' : '');
            errorBox.classList.remove('d-none');
            $('aiVyplnitWrap').classList.remove('d-none');
        } finally {
            $('aiStavFormular').classList.add('d-none');
        }
    });

    /* ---------- Okno Nový recept na telefóne ---------- */

    function krok(nazov) {
        modalEl.querySelectorAll('.ai-krok').forEach((el) => el.classList.toggle('d-none', el.dataset.krok !== nazov));
        modalEl.querySelector('.ai-krok[data-krok="' + nazov + '"] .modal-body')?.scrollTo(0, 0);
    }

    /** Zavrie okno a otvorí formulár receptu (prázdny, alebo vyplnený návrhom od AI). */
    function doFormulara(navrh, subor) {
        modalEl.addEventListener('hidden.bs.modal', () => {
            openRecipeModal();
            if (navrh) vyplnFormular(navrh, subor);
        }, { once: true });
        bootstrap.Modal.getInstance(modalEl)?.hide();
    }

    async function spustiRozpoznanie(subor) {
        $('aiNahlad').src = nastavUrl('sprievodca', subor);
        krok('rozpoznavam');
        ziadost = new AbortController();
        try {
            const data = await rozpoznaj(subor, ziadost.signal);
            doFormulara(data.vysledok, data.fotka);
        } catch (err) {
            if (err.name === 'AbortError') {
                krok('vyber');
                return;
            }
            $('aiChybaText').textContent = err.message;
            $('aiChybaDetail').textContent = err.detail || '';
            $('aiChybaDetail').classList.toggle('d-none', !err.detail);
            krok('chyba');
        } finally {
            ziadost = null;
        }
    }

    if (modalEl) {
        ['aiFotkaKamera', 'aiFotkaGaleria'].forEach((id) => {
            const vstup = $(id);
            vstup?.addEventListener('change', () => {
                const subor = vstup.files && vstup.files[0];
                vstup.value = '';
                if (subor) spustiRozpoznanie(subor);
            });
        });
        $('aiRucne').addEventListener('click', () => doFormulara(null));
        $('aiChybaRucne').addEventListener('click', () => doFormulara(null));
        $('aiChybaZnova').addEventListener('click', () => krok('vyber'));
        $('aiZrusit').addEventListener('click', () => {
            if (ziadost) ziadost.abort();
            krok('vyber');
        });
        modalEl.addEventListener('hidden.bs.modal', () => {
            if (ziadost) ziadost.abort();
        });
        ukazZostava($('aiZostava')?.dataset.zostava);
    }

    return {
        /** Pridať v spodnej lište: sprievodca od výberu fotky. */
        otvor() {
            if (window.APP_POZERATEL) return;
            krok('vyber');
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        },
        /** Pri každom otvorení formulára receptu (openRecipeModal). */
        pripravFormular(jeNovy) {
            fotkaFormulara = null;
            $('aiBanner').classList.add('d-none');
            $('aiBannerFoto').src = nastavUrl('banner', null);
            $('aiVyplnitWrap')?.classList.toggle('d-none', !jeNovy);
            $('aiStavFormular')?.classList.add('d-none');
        },
        /** Fotka, ktorá sa má pri uložení pridať do galérie receptu (alebo null). */
        fotkaNaUlozenie: () => (fotkaFormulara && $('aiBannerUlozitFotku').checked ? fotkaFormulara : null),
        /** 3.9: Uložiť do appky — recept z kuchárskeho webu do formulára (odkaz na pôvodný recept do poľa Odkaz). */
        vyplnZWebu(navrh, adresa) {
            openRecipeModal();
            vyplnFormular(navrh, null);
            const odkaz = $('recipeForm').querySelector('[name="url"]');
            if (odkaz && adresa) odkaz.value = adresa;
        },
    };
})();

/* ========================================================================
   Recepty z kuchárskych webov (3.9): tlačidlo Uložiť do appky pri tipe z Varecha.sk,
   Recepty.sk alebo Dobrú chuť. Server recept otvorí a AI ho prepíše do formulára receptu
   (suroviny zo zoznamu appky, postup so zdrojom). Uloží sa až tlačidlom Uložiť recept.
   ======================================================================== */
window.webRecept = {
    async uloz(adresa, btn) {
        if (!window.aiRecept || !adresa) return;
        const povodne = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Prepisujem recept…';
        }
        try {
            const formData = new FormData();
            formData.append('action', 'web_recept');
            formData.append('csrf_token', csrfToken());
            formData.append('url', adresa);
            const res = await fetch('index.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (!data.success) {
                showToast(data.error || 'Recept sa nepodarilo prepísať.', true);
                return;
            }
            window.aiRecept.vyplnZWebu(data.vysledok, data.url);
            showToast('Recept z ' + (data.zdroj || 'webu') + ' je vo formulári. Skontroluj ho a ťukni na Uložiť recept.');
        } catch (err) {
            showToast('Recept sa teraz nepodarilo načítať. Skús to znova.', true);
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = povodne;
            }
        }
    },
};

/* ========================================================================
   Rozloženie pre telefón (verzia 1.7): spodná lišta, okno Viac a zoradenie
   v hlavičke (na PC skryté, d-md-none). Kategórie ako tlačidlá a stav
   prepínača motívu sú od verzie 2.0 spoločné pre telefón aj PC.
   ======================================================================== */
(function initMobilneRozlozenie() {
    const lista = document.getElementById('spodnaLista');
    if (!lista) return;

    const viacEl = document.getElementById('viacModal');
    const shoppingEl = document.getElementById('shoppingModal');

    /** Zavrie otvorené okno (ak nejaké je) a až potom spustí akciu. */
    function poZatvoreniOkien(akcia) {
        const otvorene = Array.from(document.querySelectorAll('.modal.show'));
        if (!otvorene.length) {
            akcia();
            return;
        }
        otvorene[0].addEventListener('hidden.bs.modal', () => poZatvoreniOkien(akcia), { once: true });
        bootstrap.Modal.getInstance(otvorene[0])?.hide();
    }

    // ── Ktorá položka lišty svieti a kedy sa lišta skryje ──
    // Nákup a Viac sú „záložky" (lišta ostane), ostatné okná lištu zakryjú.
    // Bez otvoreného okna svieti stránka, na ktorej si: Recepty alebo Objednané (2.3).
    function oznacPolozku(nazov) {
        lista.querySelectorAll('.spodna-lista-polozka').forEach((btn) => {
            const aktivna = btn.dataset.lista === nazov;
            btn.classList.toggle('is-active', aktivna);
            if (aktivna) btn.setAttribute('aria-current', 'page');
            else btn.removeAttribute('aria-current');
        });
    }
    function aktualizujListu() {
        const otvorene = Array.from(document.querySelectorAll('.modal.show, .modal.je-otvarane'));
        document.body.classList.toggle('lista-skryta', otvorene.some((el) => !el.classList.contains('modal-s-listou')));
        const zalozka = otvorene.find((el) => el.classList.contains('modal-s-listou'));
        oznacPolozku(zalozka === shoppingEl ? 'nakup' : zalozka === viacEl ? 'viac'
            : (objednavky ? objednavky.aktualna() : 'recepty'));
    }
    document.addEventListener('show.bs.modal', (e) => {
        e.target.classList.add('je-otvarane');
        aktualizujListu();
    });
    document.addEventListener('shown.bs.modal', (e) => e.target.classList.remove('je-otvarane'));
    document.addEventListener('hidden.bs.modal', (e) => {
        e.target.classList.remove('je-otvarane');
        aktualizujListu();
    });
    document.addEventListener('stranka-zmenena', aktualizujListu);
    aktualizujListu(); // príchod rovno na index.php#objednane

    // ── Akcie položiek lišty ──
    lista.addEventListener('click', (e) => {
        const btn = e.target.closest('.spodna-lista-polozka');
        if (!btn) return;
        akciaListy(btn.dataset.lista);
    });

    /** Akcia položky lišty; volá ju aj horná lišta na telefóne (Pridať, Viac). */
    function akciaListy(nazov) {
        switch (nazov) {
            case 'letaky':
                openLetaky(); // sám zavrie otvorené okno a prepne stránku
                break;
            case 'recepty':
            case 'objednane': {
                // Otvorené okno (Nákup, Viac) najprv zavrieme, potom stránka (alebo posun hore, ak už na nej si).
                const stranka = nazov;
                if (document.querySelector('.modal.show')) {
                    poZatvoreniOkien(() => { if (objednavky && objednavky.aktualna() !== stranka) objednavky.prejdi(stranka); });
                } else if (objednavky) {
                    objednavky.prejdi(stranka);
                } else {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
                break;
            }
            case 'pridat':
                poZatvoreniOkien(() => (window.aiRecept ? window.aiRecept.otvor() : openRecipeModal()));
                break;
            case 'nakup':
                if (!shoppingEl?.classList.contains('show')) openShoppingModal(); // sám zavrie iné okno
                break;
            case 'viac':
                if (viacEl && !viacEl.classList.contains('show')) {
                    poZatvoreniOkien(() => bootstrap.Modal.getOrCreateInstance(viacEl).show());
                }
                break;
            case 'hlas':
                poZatvoreniOkien(() => openAsistent());
                break;
        }
    }

    // ── Horná lišta na telefóne (3.7): meno otvorí Viac, Pridať ako v lište, prepínač motívu ──
    document.querySelectorAll('.horna-lista [data-otvor]').forEach((btn) => btn.addEventListener('click', () => {
        if (!btn.disabled) akciaListy(btn.dataset.otvor);
    }));
    const temaHore = document.getElementById('horna-lista-tema');
    if (temaHore) {
        const ikona = () => {
            const tmavy = document.documentElement.getAttribute('data-bs-theme') === 'dark';
            temaHore.querySelector('.bi').className = 'bi ' + (tmavy ? 'bi-sun' : 'bi-moon-stars');
            temaHore.setAttribute('aria-label', tmavy ? 'Prepnúť na svetlý režim' : 'Prepnúť na tmavý režim');
        };
        ikona();
        temaHore.addEventListener('click', () => {
            document.getElementById('themeToggle')?.click(); // to isté tlačidlo ako v bočnej ponuke (theme.js)
            setTimeout(ikona);
        });
    }

    // ── Okno Viac: prepínač motívu ovláda to isté tlačidlo ako bočná ponuka na PC (theme.js) ──
    const temaPrepinac = document.getElementById('viacTemaPrepinac');
    const temaTlacidlo = document.getElementById('themeToggle');
    const nastavPrepinac = () => {
        const tmavy = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        if (temaPrepinac) temaPrepinac.checked = tmavy;
        temaTlacidlo?.setAttribute('aria-pressed', tmavy ? 'true' : 'false');
    };
    nastavPrepinac();
    // theme.js prepne motív vo vlastnom poslucháčovi, stav prepínača sa nastaví až po ňom.
    temaTlacidlo?.addEventListener('click', () => setTimeout(nastavPrepinac));
    viacEl?.addEventListener('show.bs.modal', nastavPrepinac);
    temaPrepinac?.addEventListener('change', () => {
        document.getElementById('themeToggle')?.click();
        nastavPrepinac();
    });

    // ── Kategórie ako tlačidlá: nastavia výber kategórie a spustia ten istý filter ──
    const kategoriaSelect = document.getElementById('recipeCategoryFilter');
    const cipy = Array.from(document.querySelectorAll('.kategoria-cip'));
    function oznacCip(hodnota) {
        cipy.forEach((cip) => {
            const aktivny = cip.dataset.kategoria === hodnota;
            cip.classList.toggle('is-active', aktivny);
            cip.setAttribute('aria-pressed', aktivny ? 'true' : 'false');
        });
    }
    cipy.forEach((cip) => cip.addEventListener('click', () => {
        if (!kategoriaSelect) return;
        kategoriaSelect.value = cip.dataset.kategoria;
        kategoriaSelect.dispatchEvent(new Event('change'));
    }));
    kategoriaSelect?.addEventListener('change', () => oznacCip(kategoriaSelect.value));

    // ── Zoradenie v hlavičke telefónu = ten istý výber ako na PC ──
    const zoradenie = document.getElementById('recipeSortSelect');
    const zoradenieMobil = document.getElementById('recipeSortMobil');
    if (zoradenie && zoradenieMobil) {
        zoradenieMobil.value = zoradenie.value;
        zoradenieMobil.addEventListener('change', () => {
            zoradenie.value = zoradenieMobil.value;
            zoradenie.dispatchEvent(new Event('change'));
        });
        zoradenie.addEventListener('change', () => { zoradenieMobil.value = zoradenie.value; });
    }

    // ── Príchod zo Správy (verzia 2.1): spodná lišta a bočná ponuka v admin/ vedú na
    //    index.php?otvor=pridat | nakup | viac a tu sa otvorí to isté okno ako z lišty.
    //    ?otvor=objednavky prejde na stránku Objednané jedlo (2.3, predtým okno). ──
    function otvorZAdresy() {
        const otvor = new URLSearchParams(location.search).get('otvor');
        if (!otvor) return;
        history.replaceState(null, '', location.pathname);
        // Bez internetu (uložená kópia stránky) sa pridať ani nakupovať nedá (objednávky si pozrieť dá).
        if (document.documentElement.hasAttribute('data-offline') && otvor !== 'viac' && otvor !== 'objednavky') return;
        const telefon = window.matchMedia('(max-width: 767.98px)').matches;
        if (otvor === 'pridat') {
            // Na telefóne ako tlačidlo Pridať v lište (recept z fotky, ak je zapnutý), na PC formulár.
            if (telefon && window.aiRecept) window.aiRecept.otvor();
            else openRecipeModal();
        } else if (otvor === 'nakup' && shoppingEl) {
            openShoppingModal();
        } else if (otvor === 'viac' && telefon && viacEl) {
            bootstrap.Modal.getOrCreateInstance(viacEl).show();
        } else if (otvor === 'objednavky' && objednavky) {
            objednavky.prejdi('objednane');
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', otvorZAdresy);
    else otvorZAdresy();
})();

/* ========================================================================
   Šípka hore (verzia 2.5.2) — ukáže sa, keď je stránka posunutá aspoň
   o jednu obrazovku nižšie (min. 400 px), ťuknutie vráti na začiatok.
   ======================================================================== */
(function initHoreTlacidlo() {
    const btn = document.getElementById('horeTlacidlo');
    if (!btn) return;

    let caka = false;
    function aktualizuj() {
        caka = false;
        btn.classList.toggle('je-videt', window.scrollY > Math.max(400, window.innerHeight));
    }
    function naPosun() {
        if (caka) return;
        caka = true;
        requestAnimationFrame(aktualizuj);
    }
    window.addEventListener('scroll', naPosun, { passive: true });
    window.addEventListener('resize', naPosun, { passive: true });

    btn.addEventListener('click', () => {
        const bezPohybu = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: bezPohybu ? 'auto' : 'smooth' });
        btn.blur();
    });
    aktualizuj(); // obnovenie stránky v strede zoznamu
})();

/* ========================================================================
   AI asistent (verzia 2.6) — súkromná adresa pre Claude (MCP, mcp.php).
   Vytvorenie adresy (ukáže sa len raz), kopírovanie a zrušenie pripojení.
   Otvára sa z Nastavení na PC a z okna Viac na telefóne.
   ======================================================================== */
const aiAsistent = (function initAiAsistent() {
    const modalEl = document.getElementById('aiAsistentModal');
    if (!modalEl) return null;
    const $ = (id) => document.getElementById(id);
    const zoznamEl = $('aiAsistentZoznam');
    const chybaEl = $('aiAsistentChyba');
    const vytvorBtn = $('aiAsistentVytvor');

    function ukazChybu(text) {
        chybaEl.textContent = text || '';
        chybaEl.classList.toggle('d-none', !text);
    }

    /** „2026-11-15 12:03:00" → „15. 11. 2026" */
    const datum = (hodnota) => formatSkDate(String(hodnota || '').slice(0, 10));

    function vykresli(pripojenia) {
        zoznamEl.replaceChildren();
        if (!pripojenia.length) {
            const prazdne = document.createElement('p');
            prazdne.className = 'ai-asistent-pozn mb-0';
            prazdne.textContent = 'Zatiaľ žiadne. Vytvor si adresu v kroku 1.';
            zoznamEl.append(prazdne);
            return;
        }
        pripojenia.forEach((p) => {
            const riadok = document.createElement('div');
            riadok.className = 'ai-asistent-pripojenie';
            const text = document.createElement('div');
            text.className = 'ai-asistent-pripojenie-text';
            const nazov = document.createElement('strong');
            nazov.textContent = p.nazov;
            const info = document.createElement('small');
            info.textContent = 'vytvorené ' + datum(p.vytvorene) + ' · '
                + (p.pouzite ? 'naposledy použité ' + datum(p.pouzite) : 'ešte nepoužité');
            text.append(nazov, info);
            const zrus = document.createElement('button');
            zrus.type = 'button';
            zrus.className = 'btn btn-outline-danger fw-semibold';
            zrus.textContent = 'Zrušiť';
            zrus.setAttribute('aria-label', 'Zrušiť pripojenie ' + p.nazov);
            zrus.addEventListener('click', () => zrusit(p, zrus));
            riadok.append(text, zrus);
            zoznamEl.append(riadok);
        });
    }

    async function nacitaj() {
        zoznamEl.innerHTML = '<div class="text-secondary small py-2"><span class="spinner-border spinner-border-sm me-2"></span>Načítavam…</div>';
        try {
            const data = await appPost('ai_pripojenia_get');
            if (data.success) vykresli(data.pripojenia || []);
            else ukazChybu(data.error || 'Pripojenia sa nepodarilo načítať.');
        } catch (err) {
            ukazChybu('Chyba pripojenia k serveru.');
        }
    }

    async function zrusit(p, btn) {
        if (!confirm('Zrušiť pripojenie „' + p.nazov + '"? Asistent s touto adresou sa už do appky nedostane.')) return;
        btn.disabled = true;
        ukazChybu('');
        try {
            const data = await appPost('ai_pripojenie_zrus', { pripojenie_id: p.id });
            if (data.success) {
                vykresli(data.pripojenia || []);
                showToast('Pripojenie je zrušené.');
            } else {
                ukazChybu(data.error || 'Pripojenie sa nepodarilo zrušiť.');
                btn.disabled = false;
            }
        } catch (err) {
            ukazChybu('Chyba pripojenia k serveru.');
            btn.disabled = false;
        }
    }

    vytvorBtn.addEventListener('click', async () => {
        vytvorBtn.disabled = true;
        ukazChybu('');
        try {
            const data = await appPost('ai_pripojenie_vytvor', { nazov: $('aiAsistentNazov').value });
            if (data.success) {
                $('aiAsistentAdresa').value = data.adresa;
                $('aiAsistentAdresaWrap').classList.remove('d-none');
                $('aiAsistentNova').classList.add('d-none');
                vykresli(data.pripojenia || []);
            } else {
                ukazChybu(data.error || 'Adresu sa nepodarilo vytvoriť.');
            }
        } catch (err) {
            ukazChybu('Chyba pripojenia k serveru.');
        } finally {
            vytvorBtn.disabled = false;
        }
    });

    $('aiAsistentKopiruj').addEventListener('click', async () => {
        const pole = $('aiAsistentAdresa');
        try {
            await navigator.clipboard.writeText(pole.value);
        } catch (err) {
            // Starší prehliadač alebo bez povolenia: označíme text, nech sa dá skopírovať ručne.
            pole.focus();
            pole.select();
            if (!document.execCommand || !document.execCommand('copy')) {
                showToast('Adresu podrž prstom a skopíruj ručne.', true);
                return;
            }
        }
        showToast('Adresa je skopírovaná.');
    });
    $('aiAsistentAdresa').addEventListener('focus', (e) => e.target.select());

    // Po zatvorení okna sa adresa zabudne — pri ďalšom otvorení sa už neukáže.
    modalEl.addEventListener('hidden.bs.modal', () => {
        $('aiAsistentAdresa').value = '';
        $('aiAsistentAdresaWrap').classList.add('d-none');
        $('aiAsistentNova').classList.remove('d-none');
        ukazChybu('');
    });

    return {
        otvor() {
            const ukaz = () => {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
                nacitaj();
            };
            // Z okna Viac (telefón): najprv ho zavrieť, dve okná naraz Bootstrap nezvláda.
            const otvorene = document.querySelector('.modal.show');
            if (otvorene && otvorene !== modalEl) {
                otvorene.addEventListener('hidden.bs.modal', ukaz, { once: true });
                bootstrap.Modal.getInstance(otvorene)?.hide();
            } else {
                ukaz();
            }
        },
    };
})();

/** Nastavenia → AI asistent (PC aj okno Viac na telefóne). */
function openAiAsistent() {
    if (aiAsistent) aiAsistent.otvor();
}

/* ========================================================================
   AI asistent v appke (verzia 2.7). Mikrofón → rozpoznanie reči
   v prehliadači (sk-SK); kde nefunguje (niektoré prehliadače, appka z plochy
   bez povolenia), ostáva pole na písanie s diktovaním z klávesnice.
   Text ide na server (akcia 'asistent', includes/asistent.php), odpoveď
   prečíta telefón svojím slovenským hlasom (na iPhone Laura).
   ======================================================================== */
const asistent = (function initAsistent() {
    const modalEl = document.getElementById('asistentModal');
    if (!modalEl) return null;
    const $ = (id) => document.getElementById(id);
    const rozhovorEl = $('asistentRozhovor');
    const stavEl = $('asistentStav');
    const mikrofon = $('asistentMikrofon');
    const textEl = $('asistentText');
    // AI hlas (3.5): zvuk zo servera cez <audio> — znie prirodzenejšie a iPhone ho prehrá aj v tichom režime
    // (hlas telefónu speechSynthesis tichý režim stlmí). Keď nejde, číta hlas telefónu.
    const aiHlas = modalEl.dataset.hlas === '1';
    const prehravac = aiHlas ? new Audio() : null;
    if (prehravac) prehravac.setAttribute('playsinline', '');

    const Rozpoznavanie = window.SpeechRecognition || window.webkitSpeechRecognition;
    const mozeHovorit = 'speechSynthesis' in window && typeof window.SpeechSynthesisUtterance === 'function';
    const vieCitat = mozeHovorit || aiHlas;
    // iPhone (2.8): rozpoznávanie reči v Safari po prvom prečítaní odpovede nahlas zamrzne (chyba WebKitu),
    // preto sa tam zvuk nahrá a prepíše na serveri. Inde (Android, PC) rozpoznáva reč priamo prehliadač.
    const jeIOS = /iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const mozeNahravat = modalEl.dataset.prepis === '1' && typeof window.MediaRecorder === 'function'
        && !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
    // Brave má SpeechRecognition, ale bez Google servera hneď skončí chybou „network“ → nahrávať a prepísať na serveri.
    const jeBrave = !!navigator.brave;
    let rezim = (jeIOS || jeBrave || !Rozpoznavanie) && mozeNahravat ? 'nahravanie' : (Rozpoznavanie ? 'rozpoznavanie' : 'klavesnica');
    let rozpoznavanie = null;
    let nahravanie = null; // { stop(), zrus() } počas nahrávania
    let stav = 'caka'; // caka | pocuva | premysla | hovori
    let historia = [];
    let zmeny = false;      // asistent niečo zapísal → po zatvorení obnoviť stránku
    let odomknute = false;  // iOS: prvé čítanie nahlas musí začať priamo po ťuknutí

    // Čítanie nahlas (3.7, bez prepínača): každú odpoveď povie nahlas — aj na napísanú otázku.
    // Kto nechce počuť, stlmí telefón. Pri každej odpovedi je aj 🔊 na zopakovanie.
    const citatNahlas = true;

    // Ktorý hlas (3.5): AI hlas alebo hlas telefónu — zapamätané v tomto zariadení. Prepínač len keď sú oba.
    let volbaHlasu = aiHlas ? 'ai' : 'telefon';
    if (aiHlas && mozeHovorit) {
        try { if (localStorage.getItem('asistentHlas') === 'telefon') volbaHlasu = 'telefon'; } catch (err) { /* súkromný režim */ }
        $('asistentHlasWrap').classList.remove('d-none');
        $(volbaHlasu === 'ai' ? 'asistentHlasAi' : 'asistentHlasTelefon').checked = true;
        modalEl.querySelectorAll('input[name="asistentHlas"]').forEach((volba) => volba.addEventListener('change', () => {
            if (!volba.checked) return;
            volbaHlasu = volba.value;
            try { localStorage.setItem('asistentHlas', volbaHlasu); } catch (err) { /* nič */ }
            prestanHovorit();
        }));
    }

    const POPIS = {
        caka: () => rezim === 'klavesnica'
            ? 'Ťukni do poľa nižšie a nadiktuj to mikrofónom na klávesnici.'
            : 'Ťukni na mikrofón a hovor.',
        pocuva: () => 'Počúvam… ťukni znova, keď skončíš.',
        premysla: () => 'Chvíľku, premýšľam…',
        // 3.23: AI hlas je umelo vytvorený — povedať to (AI Act čl. 50)
        hovori: () => ($('asistentHlasAi')?.checked ? 'Hovorím AI hlasom… ' : 'Hovorím… ') + 'ťukni na mikrofón, ak chceš hovoriť ty.',
    };
    // 3.7: aj keď Varečka hovorí, je na tlačidle mikrofón — ťuknutie ju preruší a hneď počúva (predtým reproduktor)
    const IKONA = { caka: 'bi-mic-fill', pocuva: 'bi-stop-fill', premysla: 'bi-hourglass-split', hovori: 'bi-mic-fill' };
    const POPIS_TLACIDLA = { caka: 'Hovoriť', pocuva: 'Skončiť a poslať', premysla: 'Asistent premýšľa', hovori: 'Prerušiť a hovoriť' };

    let casovac = null; // počas premýšľania ukazuje ubehnuté sekundy, nech je vidno, že sa niečo deje
    function nastavStav(novy, sprava) {
        clearInterval(casovac);
        if (novy === 'premysla') {
            const zaciatok = Date.now();
            casovac = setInterval(() => {
                const sekundy = Math.round((Date.now() - zaciatok) / 1000);
                if (stav === 'premysla' && sekundy >= 2) stavEl.textContent = 'Chvíľku, premýšľam… ' + sekundy + ' s';
            }, 1000);
        }
        stav = novy;
        modalEl.dataset.stav = novy;
        mikrofon.querySelector('i').className = 'bi ' + IKONA[novy];
        mikrofon.setAttribute('aria-label', POPIS_TLACIDLA[novy]);
        mikrofon.disabled = novy === 'premysla';
        stavEl.textContent = sprava || POPIS[novy]();
    }

    /** Tlačidlo „Uložiť do poznámok": zdieľanie telefónu (Poznámky, Google Keep…), inak kopírovanie. */
    function tlacidloExportu(exportData) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'asistent-export';
        btn.innerHTML = '<i class="bi bi-journal-arrow-down" aria-hidden="true"></i>Uložiť do poznámok';
        btn.addEventListener('click', async () => {
            const text = exportData.nazov + '\n\n' + exportData.text;
            if (navigator.share) {
                try {
                    await navigator.share({ title: exportData.nazov, text });
                    return;
                } catch (err) {
                    if (err && err.name === 'AbortError') return; // zavrel ponuku zdieľania
                }
            }
            try {
                await navigator.clipboard.writeText(text);
                showToast('Skopírované. Otvor Poznámky alebo Google Keep a vlož to.');
            } catch (err) {
                showToast('Zdieľanie tu nejde. Text je v odpovedi, podrž na ňom prst a skopíruj ho.', true);
            }
        });
        return btn;
    }

    /**
     * Fotka do nákupu (3.1): po nástroji odfot_na_nakup tlačidlá Odfotiť a Z galérie.
     * Fotoaparát smie otvoriť len ťuknutie (iPhone ani Android ho stránke samy neotvoria).
     */
    function tlacidlaFotky() {
        const wrap = document.createElement('div');
        wrap.className = 'asistent-fotka';
        [
            ['bi-camera-fill', 'Odfotiť', true],
            ['bi-images', 'Z galérie', false],
        ].forEach(([ikona, popis, fotoaparat]) => {
            const label = document.createElement('label');
            label.className = 'asistent-fotka-tlacidlo';
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            if (fotoaparat) input.setAttribute('capture', 'environment');
            input.className = 'visually-hidden';
            input.addEventListener('change', () => {
                const subor = input.files && input.files[0];
                input.value = '';
                if (subor) posliFotku(subor);
            });
            label.innerHTML = '<i class="bi ' + ikona + '" aria-hidden="true"></i>';
            label.append(popis, input);
            wrap.append(label);
        });
        return wrap;
    }

    async function posliFotku(subor) {
        if (stav === 'premysla') return;
        prestanHovorit();
        bublina('pouzivatel', 'Fotka na nákup');
        const nahlad = document.createElement('img');
        nahlad.className = 'asistent-fotka-nahlad';
        nahlad.alt = '';
        nahlad.src = URL.createObjectURL(subor);
        rozhovorEl.lastElementChild.append(nahlad);
        rozhovorEl.scrollTop = rozhovorEl.scrollHeight;
        nastavStav('premysla', 'Pozerám fotku a hľadám, čo kúpiť…');
        const formData = new FormData();
        formData.append('fotka', await downscaleImageFile(subor), 'fotka.jpg');
        formData.append('ucel', 'nakup');
        await spytajSa(formData, 'Pridaj do nákupu suroviny z fotky.', null);
    }

    /**
     * 3.9: odkazy na recepty z kuchárskych webov (od 3.10 tie zo Správy → Kuchárske weby) v podrobnostiach sa dajú ťuknúť.
     * Iné adresy ostanú obyčajný text.
     */
    function textSOdkazmiNaWeby(text) {
        const weby = (window.APP_WEBY_DOMENY || []).concat(['varecha.sk']); // 3.10: weby zo Správy → Kuchárske weby
        const casti = [];
        let posledny = 0;
        for (const m of text.matchAll(/https:\/\/[^\s<>"')\]]+/g)) {
            let host = '';
            try { host = new URL(m[0]).hostname; } catch (e) { continue; }
            if (!weby.some((w) => host === w || host.endsWith('.' + w))) continue;
            casti.push(document.createTextNode(text.slice(posledny, m.index)));
            const a = document.createElement('a');
            a.href = m[0];
            a.target = '_blank';
            a.rel = 'noopener noreferrer';
            a.textContent = m[0];
            casti.push(a);
            posledny = m.index + m[0].length;
        }
        casti.push(document.createTextNode(text.slice(posledny)));
        return casti;
    }

    /** $podrobnosti (3.3): celý recept, postup, zoznam — len na obrazovke, nahlas sa číta krátka časť. */
    function bublina(rola, text, chyba = false, podrobnosti = null) {
        $('asistentUvod')?.querySelector('.asistent-navrhy')?.classList.add('d-none'); // pozdrav ostane, návrhy zmiznú
        $('asistentUvod')?.querySelector('.asistent-pozn')?.classList.add('d-none');
        const el = document.createElement('div');
        el.className = 'asistent-bublina je-' + rola + (chyba ? ' je-chyba' : '');
        const obsah = document.createElement('span');
        obsah.textContent = text;
        // 3.8: odpoveď AI už je v jazyku používateľa a otázku napísal sám — neprekladať (hlásenia appky áno)
        if (!chyba) obsah.setAttribute('translate', 'no');
        el.append(obsah);
        if (podrobnosti) {
            const detail = document.createElement('div');
            detail.setAttribute('translate', 'no');
            detail.className = 'asistent-podrobnosti';
            detail.append(...textSOdkazmiNaWeby(podrobnosti));
            el.append(detail);
            el.classList.add('ma-podrobnosti');
        }
        // Pri odpovedi tlačidlo „prečítať" — ťuknutie spustí čítanie vždy (aj keď ho iPhone sám nepustil).
        if (rola === 'asistent' && vieCitat) {
            const citaj = document.createElement('button');
            citaj.type = 'button';
            citaj.className = 'asistent-precitaj';
            citaj.setAttribute('aria-label', 'Prečítať nahlas');
            citaj.innerHTML = '<i class="bi bi-volume-up-fill" aria-hidden="true"></i>';
            citaj.addEventListener('click', () => {
                if (stav === 'hovori') {
                    prestanHovorit();
                    return;
                }
                odomkniHlas();
                hovor(podrobnosti ? text + '\n' + podrobnosti : text, true); // ťuknutie prečíta aj podrobnosti
            });
            el.append(citaj);
        }
        rozhovorEl.append(el);
        rozhovorEl.scrollTop = rozhovorEl.scrollHeight;
    }

    /* ---------- Čítanie nahlas (slovenský hlas telefónu) ---------- */
    let hlas = null;
    function vyberHlas() {
        // 3.8: hlas jazyka appky — po česky český (na iPhone Zuzana), inak slovenský (Laura)
        const cesky = window.APP_JAZYK === 'cs';
        const hlasy = speechSynthesis.getVoices().filter((v) => (cesky ? /^cs([-_]|$)/i : /^sk([-_]|$)/i).test(v.lang));
        const lepsi = (v) => /(enhanced|premium|vylepšen|natural|neural)/i.test(v.name);
        const meno = cesky ? /zuzana/i : /laura/i;
        hlas = hlasy.find((v) => meno.test(v.name) && lepsi(v)) || hlasy.find(lepsi)
            || hlasy.find((v) => meno.test(v.name)) || hlasy[0] || null;
    }
    if (mozeHovorit) {
        vyberHlas();
        speechSynthesis.addEventListener?.('voiceschanged', vyberHlas);
    }

    /** Text na čítanie: bez odkazov, značiek markdownu a čísel receptov. */
    function naCitanie(text) {
        return String(text || '')
            .replace(/https?:\/\/\S+/g, '')
            .replace(/#\d+/g, '')
            .replace(/[*_#`>|]+/g, '')
            .replace(/\s+/g, ' ')
            .trim();
    }

    /** Dlhý text po vetách — niektoré prehliadače dlhé čítanie samy utnú. */
    function poVetach(text) {
        const vety = text.match(/[^.!?…]+[.!?…]*\s*/g) || [text];
        const casti = [];
        let cast = '';
        vety.forEach((veta) => {
            if ((cast + veta).length > 220 && cast) {
                casti.push(cast.trim());
                cast = '';
            }
            cast += veta;
        });
        if (cast.trim()) casti.push(cast.trim());
        return casti;
    }

    // Safari zahodí čítanie spustené hneď po cancel() — po zastavení sa chvíľu počká.
    let poslednyCancel = 0;
    let poslednaRec = 0; // kedy naposledy dočítal — iPhone potom chvíľu drží zvuk pre seba
    let kontrolaStartu = null;

    /**
     * $rucne = ťuknutie na „prečítať" (číta sa aj pri vypnutom čítaní nahlas).
     * $bezZalohy (3.7): pozdrav a sprievodca — keď AI hlas nejde, radšej ticho ako robotický hlas telefónu.
     */
    function hovor(text, rucne = false, bezZalohy = false) {
        text = preloz(text); // 3.8: hlásenia appky po česky (odpovede AI už sú v jazyku používateľa)
        if (!vieCitat || (!citatNahlas && !rucne)) {
            zapisHlasu('čítanie nejde alebo je vypnuté');
            dohovoril(false);
            return;
        }
        const cisty = naCitanie(text);
        if (aiHlas && volbaHlasu === 'ai' && cisty.length <= 2000) {
            zapisHlasu('AI hlas');
            hovorAi(cisty, text, rucne, bezZalohy);
            return;
        }
        zapisHlasu('hlas telefónu', hlas ? hlas.name : '(predvolený)');
        hovorTelefonom(text, rucne);
    }

    /* ---------- AI hlas (3.5) ---------- */
    let ziadostHlasu = null; // požiadavka na zvuk, ktorá práve beží (AbortController)
    let adresaZvuku = '';

    async function hovorAi(cisty, text, rucne, bezZalohy = false) {
        if (!cisty) {
            dohovoril(false);
            return;
        }
        if (ziadostHlasu) ziadostHlasu.abort();
        const ziadost = new AbortController();
        ziadostHlasu = ziadost;
        if (mozeHovorit && (speechSynthesis.speaking || speechSynthesis.pending)) {
            speechSynthesis.cancel();
            poslednyCancel = Date.now();
        }
        // tiché „odomknutie" z ťuknutia (data:…) nechať dohrať — po jeho prerušení by ďalší zvuk iPhone nepustil
        if (!tichyZvuk || prehravac.src !== tichyZvuk) prehravac.pause();
        nastavStav('hovori', 'Chystám hlas…');
        const zacalo = performance.now();
        const plati = () => ziadostHlasu === ziadost && !ziadost.signal.aborted && stav === 'hovori';
        try {
            const formData = new FormData();
            formData.append('action', 'asistent_hlas');
            formData.append('csrf_token', csrfToken());
            formData.append('text', cisty);
            const odpoved = await fetch('index.php', { method: 'POST', body: formData, signal: ziadost.signal });
            if (!odpoved.ok || !(odpoved.headers.get('Content-Type') || '').startsWith('audio/')) throw new Error('AI hlas nejde');
            const zvuk = await odpoved.blob();
            if (!plati()) return;
            if (odomykanie) { // počkať, kým dohrá tiché odomknutie (najviac 0,6 s)
                await Promise.race([odomykanie, new Promise((hotovo) => setTimeout(hotovo, 600))]);
                odomykanie = null;
                if (!plati()) return;
            }
            if (adresaZvuku) URL.revokeObjectURL(adresaZvuku);
            adresaZvuku = URL.createObjectURL(zvuk);
            const mojZvuk = adresaZvuku;
            prehravac.src = mojZvuk;
            prehravac.onended = () => {
                if (prehravac.src !== mojZvuk) return; // koniec iného zvuku (ticho na odomknutie)
                poslednaRec = Date.now();
                uvolniPrehravac();
                if (ziadostHlasu === ziadost && stav === 'hovori') nastavStav('caka');
                dohovoril(true);
            };
            zapisHlasu('AI hlas načítaný za', Math.round(performance.now() - zacalo), 'ms');
            try {
                await prehravac.play();
            } catch (err) {
                // 3.19: iPhone prvé play() občas odmietne (ešte dohráva tiché odomknutie), zvuk sa však rozbehne
                // o chvíľu sám — alebo ho pustí druhý pokus. Predtým to sprievodca vzal ako „hlas nejde"
                // a išiel ďalej, kým Varečka ešte hovorila.
                zapisHlasu('play() zlyhalo:', err && err.name);
                if (!plati()) return;
                await new Promise((hotovo) => setTimeout(hotovo, 350));
                if (!plati()) return;
                if (prehravac.src === mojZvuk && !prehravac.paused) {
                    zapisHlasu('hrá aj tak');
                } else {
                    await prehravac.play(); // keď zlyhá aj teraz, rieši to catch nižšie
                    zapisHlasu('druhý pokus hrá');
                }
            }
            if (plati()) stavEl.textContent = POPIS.hovori();
        } catch (err) {
            zapisHlasu('AI hlas nejde:', err && err.name, err && err.message);
            if (!plati()) return;
            uvolniPrehravac();
            if (err && err.name === 'NotAllowedError') {
                // iPhone nepustil zvuk bez ťuknutia
                nastavStav('caka', 'Ťukni na reproduktor pri odpovedi a prečítam ju.');
                dohovoril(false);
                return;
            }
            // AI hlas nejde (limit, výpadok) → hlas telefónu; pozdrav a sprievodca radšej ticho
            if (bezZalohy) {
                nastavStav('caka', 'AI hlas teraz nejde, ťukni na reproduktor o chvíľu.');
                dohovoril(false);
                return;
            }
            nastavStav('caka');
            if (mozeHovorit) hovorTelefonom(text, rucne);
        }
    }

    /** Hlas telefónu (speechSynthesis). */
    function hovorTelefonom(text, rucne = false) {
        if (!mozeHovorit || (!citatNahlas && !rucne)) {
            dohovoril(false);
            return;
        }
        const casti = poVetach(naCitanie(text));
        if (!casti.length) {
            dohovoril(false);
            return;
        }
        nastavStav('hovori');
        let zacalo = false;
        const koniec = () => {
            poslednaRec = Date.now();
            if (stav === 'hovori') nastavStav('caka');
            dohovoril(true);
        };
        const spusti = () => {
            casti.forEach((cast, i) => {
                const u = new SpeechSynthesisUtterance(cast);
                u.lang = window.APP_JAZYK_KOD || 'sk-SK';
                if (hlas) u.voice = hlas;
                u.rate = 0.95; // o kúsok pomalšie, aby sa to dobre počúvalo
                if (i === 0) u.onstart = () => { zacalo = true; };
                if (i === casti.length - 1) {
                    u.onend = koniec;
                    u.onerror = koniec;
                }
                speechSynthesis.speak(u);
            });
            // iPhone čítanie bez ťuknutia niekedy potichu zahodí (alebo je zapnutý tichý režim) — povieme, čo robiť.
            clearTimeout(kontrolaStartu);
            kontrolaStartu = setTimeout(() => {
                if (!zacalo && !speechSynthesis.speaking && stav === 'hovori') {
                    nastavStav('caka', 'Odpoveď sa neprečítala. Ťukni na reproduktor pri odpovedi a skontroluj, či nie je zapnutý tichý režim.');
                    dohovoril(false);
                }
            }, 2500);
        };
        const odZastavenia = Date.now() - poslednyCancel;
        if (speechSynthesis.speaking || speechSynthesis.pending) {
            speechSynthesis.cancel();
            poslednyCancel = Date.now();
            setTimeout(spusti, 300);
        } else if (odZastavenia < 300) {
            setTimeout(spusti, 300 - odZastavenia);
        } else {
            spusti(); // hneď — pri ťuknutí na „prečítať" ešte v rámci ťuknutia
        }
    }

    /** Sprievodca (3.7): čo spraviť, keď Varečka dohovorí (true) alebo keď sa zvuk nepustil (false). */
    let poHovore = null;
    // 3.19: záznam ladenia sprievodcu — ktorý hlas išiel, ako dlho sa načítaval, prečo nehral
    const bezZapisu = () => {};
    let zapisHlasu = bezZapisu;
    function dohovoril(ok) {
        const f = poHovore;
        poHovore = null;
        if (f) f(ok);
    }

    function prestanHovorit() {
        poHovore = null; // zastavené zvonka — sprievodca už ide inam
        zapisHlasu = bezZapisu;
        clearTimeout(kontrolaStartu);
        if (ziadostHlasu) {
            ziadostHlasu.abort();
            ziadostHlasu = null;
        }
        if (prehravac && !prehravac.paused) {
            prehravac.pause();
            poslednyCancel = Date.now();
        }
        uvolniPrehravac();
        if (mozeHovorit && (speechSynthesis.speaking || speechSynthesis.pending)) {
            speechSynthesis.cancel();
            poslednyCancel = Date.now();
        }
        if (stav === 'hovori') nastavStav('caka');
    }

    /**
     * 3.20: iPhone po dohratí (aj po chybe alebo zastavení) ukazoval na zamknutej obrazovke a v ovládacom centre
     * prehrávač „Evidencia receptov" s tlačidlom ▶ — kým má prehrávač v sebe zvuk, berie ho ako rozohrané médium.
     * Zastavený prehrávač sa vyprázdni. Odomknutie ťuknutím mu ostáva (iPhone si ho pamätá pre prehrávač, nie pre zvuk).
     */
    function uvolniPrehravac() {
        if (!prehravac || !prehravac.paused || !prehravac.getAttribute('src')) return;
        prehravac.onended = null;
        prehravac.removeAttribute('src');
        prehravac.load();
        if ('mediaSession' in navigator) {
            try {
                navigator.mediaSession.metadata = null;
                navigator.mediaSession.playbackState = 'none';
            } catch (e) { /* starší prehliadač */ }
        }
    }

    /** iPhone: prvé čítanie musí začať priamo pri ťuknutí, potom už ide aj samo. Tiché „odomknutie" sa neruší. */
    let prehravacOdomknuty = false;
    let odomykanie = null; // Promise — tiché odomknutie ešte hrá
    let tichyZvuk = '';
    /** 0,1 s ticha ako WAV (8 kHz, 16 bit, mono) — na odomknutie prehrávača ťuknutím. */
    function tichoAdresa() {
        if (tichyZvuk) return tichyZvuk;
        const vzorky = 800;
        const buf = new ArrayBuffer(44 + vzorky * 2);
        const v = new DataView(buf);
        const pis = (od, text) => { for (let i = 0; i < text.length; i++) v.setUint8(od + i, text.charCodeAt(i)); };
        pis(0, 'RIFF'); v.setUint32(4, 36 + vzorky * 2, true); pis(8, 'WAVE'); pis(12, 'fmt ');
        v.setUint32(16, 16, true); v.setUint16(20, 1, true); v.setUint16(22, 1, true); v.setUint32(24, 8000, true);
        v.setUint32(28, 16000, true); v.setUint16(32, 2, true); v.setUint16(34, 16, true); pis(36, 'data'); v.setUint32(40, vzorky * 2, true);
        tichyZvuk = URL.createObjectURL(new Blob([buf], { type: 'audio/wav' }));
        return tichyZvuk;
    }
    function odomkniHlas() {
        // AI hlas: iPhone dovolí prehrať zvuk neskôr (po odpovedi, keď AI hlas vyrábala aj pár sekúnd) len v prehrávači,
        // ktorý raz pustilo ťuknutie. 3.7: naozajstné ticho 0,1 s — prázdny WAV (0 vzoriek) iPhone neprehral,
        // takže sa prehrávač neodomkol a pomalší AI hlas hral až po ťuknutí na reproduktor.
        if (prehravac && !prehravacOdomknuty) {
            prehravacOdomknuty = true;
            prehravac.onended = () => { if (prehravac.src === tichyZvuk) uvolniPrehravac(); }; // 3.20
            prehravac.src = tichoAdresa();
            const pokus = prehravac.play();
            // 3.7: ticho musí dohrať, kým sa do prehrávača dá naozajstný zvuk — inak ho iPhone preruší
            // (ďalší zvuk potom nepustí bez ťuknutia) a jeho „koniec" vyzeral ako koniec reči
            odomykanie = pokus && pokus.then
                ? pokus.then(() => new Promise((hotovo) => setTimeout(hotovo, 180))).catch(() => { prehravacOdomknuty = false; })
                : null;
        }
        if (!mozeHovorit || odomknute) return;
        odomknute = true;
        const u = new SpeechSynthesisUtterance(' ');
        u.volume = 0;
        u.lang = window.APP_JAZYK_KOD || 'sk-SK';
        u.onend = () => { poslednaRec = Date.now(); };
        speechSynthesis.speak(u);
    }

    /** iPhone (2.8.1): čítanie nahlas stlmí mikrofón (chyba WebKitu 218815) — pred nahrávaním
     *  sa čítanie zastaví a chvíľu sa počká, kým telefón prepne zvuk späť na mikrofón. */
    async function pockajNaKoniecReci() {
        if (ziadostHlasu) {
            ziadostHlasu.abort();
            ziadostHlasu = null;
        }
        if (prehravac && !prehravac.paused) { // AI hlas (3.5)
            prehravac.pause();
            poslednyCancel = Date.now();
        }
        uvolniPrehravac();
        if (mozeHovorit && (speechSynthesis.speaking || speechSynthesis.pending)) {
            speechSynthesis.cancel();
            poslednyCancel = Date.now();
        }
        const odReci = Date.now() - Math.max(poslednyCancel, poslednaRec);
        if (odReci < 500) await new Promise((hotovo) => setTimeout(hotovo, 500 - odReci));
    }

    /* ---------- Rozpoznanie reči ---------- */
    function rozpoznavanieNefunguje(sprava) {
        // Keď nejde rozpoznávanie v prehliadači, skúsi sa nahrávanie s prepisom na serveri, až potom klávesnica.
        if (rezim === 'rozpoznavanie' && mozeNahravat) {
            rezim = 'nahravanie';
            nastavStav('caka', 'Skúsim to inak — ťukni na mikrofón ešte raz a hovor.');
            return;
        }
        rezim = 'klavesnica';
        mikrofon.classList.add('bez-rozpoznavania');
        nastavStav('caka', sprava);
    }

    /* ---------- Nahrávanie (iPhone): zvuk sa prepíše na serveri ---------- */
    let ticho = null; // sledovanie ticha: po 1,5 s ticha (keď už hovoril) sa nahrávanie samo ukončí

    /**
     * Meria hlasitosť nahrávky. Vráti { zastav(), vysledok() } alebo null.
     * Ticho sa vyhodnocuje len vtedy, keď meranie naozaj beží — na iPhone býva zvuk v prehliadači
     * najprv „uspaný" a bez resume() by meranie ukazovalo stále nulu a nahrávku utlo po 8 s.
     */
    function sledujTicho(stream, priTichu) {
        let kontext;
        try {
            const Kontext = window.AudioContext || window.webkitAudioContext;
            kontext = new Kontext();
            if (kontext.state === 'suspended' && kontext.resume) kontext.resume().catch(() => { /* ostane bez merania */ });
            const analyzer = kontext.createAnalyser();
            analyzer.fftSize = 1024;
            kontext.createMediaStreamSource(stream).connect(analyzer);
            const vzorky = new Uint8Array(analyzer.fftSize);
            let zaciatok = 0;  // od kedy meranie beží
            let hovoril = false;
            let hovoriOd = 0;  // 3.3: kto hovorí dlhšie (diktuje recept), tomu nahrávanie znesie dlhšiu pauzu
            let tichoOd = 0;
            let najviac = 0;
            let meralo = false;
            const interval = setInterval(() => {
                if (kontext.state !== 'running') return;
                const teraz = Date.now();
                if (!meralo) {
                    meralo = true;
                    zaciatok = tichoOd = teraz;
                }
                analyzer.getByteTimeDomainData(vzorky);
                let sucet = 0;
                for (const v of vzorky) sucet += ((v - 128) / 128) ** 2;
                const hlasitost = Math.sqrt(sucet / vzorky.length);
                if (hlasitost > najviac) najviac = hlasitost;
                if (hlasitost > 0.035) {
                    if (!hovoril) hovoriOd = teraz;
                    hovoril = true;
                    tichoOd = teraz;
                } else if ((hovoril && teraz - tichoOd > (teraz - hovoriOd > 6000 ? 2800 : 1500)) || (!hovoril && teraz - zaciatok > 8000)) {
                    priTichu();
                }
            }, 100);
            return {
                zastav() { clearInterval(interval); try { kontext.close(); } catch (err) { /* nič */ } },
                vysledok: () => ({ meralo, najviac, stavZvuku: kontext.state }),
            };
        } catch (err) {
            try { kontext && kontext.close(); } catch (e) { /* nič */ }
            return null; // bez sledovania ticha: ukončí sa ťuknutím alebo po 30 s
        }
    }

    /** Pre admina: čo sa nahralo (dĺžka, veľkosť, hlasitosť) — pomôže, keď prepis nevychádza. */
    function popisNahravky(diag) {
        const casti = [
            (diag.sekundy).toFixed(1).replace('.', ',') + ' s',
            Math.round(diag.bajty / 1024) + ' kB',
            diag.typ || '?',
            diag.meralo ? 'hlasitosť max ' + diag.najviac.toFixed(3) : 'hlasitosť sa nedala zmerať (' + diag.stavZvuku + ')',
        ];
        if (diag.stlmeny) casti.push('mikrofón bol stlmený');
        return 'Nahrávka: ' + casti.join(', ');
    }

    function adminNahravka(blob, diag) {
        if (!window.APP_IS_ADMIN) return;
        const el = document.createElement('div');
        el.className = 'asistent-meta';
        el.textContent = popisNahravky(diag);
        const prehraj = document.createElement('audio');
        prehraj.controls = true;
        prehraj.preload = 'none';
        prehraj.src = URL.createObjectURL(blob);
        prehraj.className = 'd-block w-100 mt-1';
        el.append(prehraj);
        rozhovorEl.append(el);
        rozhovorEl.scrollTop = rozhovorEl.scrollHeight;
    }

    async function nahravaj() {
        nastavStav('pocuva', 'Zapínam mikrofón…');
        await pockajNaKoniecReci();
        let stream;
        try {
            stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } });
        } catch (err) {
            rezim = 'klavesnica';
            mikrofon.classList.add('bez-rozpoznavania');
            nastavStav('caka', 'Mikrofón nie je povolený. Povoľ ho pri ďalšom ťuknutí, alebo to nadiktuj do poľa mikrofónom na klávesnici.');
            return;
        }
        if (!modalEl.classList.contains('show')) { // okno medzitým zavrel
            stream.getTracks().forEach((t) => t.stop());
            return;
        }
        const stopa = stream.getAudioTracks()[0];
        let stlmeny = !!(stopa && stopa.muted);
        if (stopa) stopa.addEventListener('mute', () => { stlmeny = true; });
        const typ = ['audio/mp4', 'audio/webm;codecs=opus', 'audio/webm', 'audio/ogg'].find((t) => MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(t)) || '';
        let zaznam;
        try {
            zaznam = new MediaRecorder(stream, typ ? { mimeType: typ } : undefined);
        } catch (err) {
            stream.getTracks().forEach((t) => t.stop());
            rozpoznavanieNefunguje();
            return;
        }
        const kusy = [];
        const zaciatok = Date.now();
        let zrusene = false;
        const maxCas = setTimeout(() => nahravanie && nahravanie.stop(), 150000); // 3.3: aj celý nadiktovaný recept
        zaznam.ondataavailable = (e) => { if (e.data && e.data.size) kusy.push(e.data); };
        zaznam.onstop = () => {
            clearTimeout(maxCas);
            const meranie = ticho ? ticho.vysledok() : { meralo: false, najviac: 0, stavZvuku: 'nie je' };
            if (ticho) ticho.zastav();
            ticho = null;
            nahravanie = null;
            // Mikrofón hneď uvoľniť — inak iPhone ostane v režime hovoru a odpoveď prečíta potichu.
            stream.getTracks().forEach((t) => t.stop());
            if (zrusene) return;
            const blob = new Blob(kusy, { type: (zaznam.mimeType || typ || 'audio/mp4').split(';')[0] });
            const diag = { sekundy: (Date.now() - zaciatok) / 1000, bajty: blob.size, typ: blob.type, stlmeny, ...meranie };
            adminNahravka(blob, diag);
            if (Date.now() - zaciatok < 700 || blob.size < 1500) {
                nastavStav('caka', 'Nič som nepočul. Ťukni na mikrofón a skús to znova.');
                return;
            }
            // Meranie bežalo a nezachytilo ani šepot → mikrofón dával ticho (napr. stlmený po čítaní nahlas).
            // Takú nahrávku neposielame — AI by z ticha „prepísala" len bodky.
            if (stlmeny || (meranie.meralo && meranie.najviac < 0.01)) {
                nastavStav('caka', 'Mikrofón nič nezachytil. Ťukni naň a skús to znova. Ak to nepomôže, zavri asistenta a otvor ho znova.');
                return;
            }
            posliZvuk(blob);
        };
        nahravanie = {
            stop() { if (zaznam.state !== 'inactive') zaznam.stop(); },
            zrus() { zrusene = true; this.stop(); },
        };
        zaznam.start();
        nastavStav('pocuva');
        ticho = sledujTicho(stream, () => nahravanie && nahravanie.stop());
    }

    function pocuvaj() {
        if (rezim === 'nahravanie') {
            nahravaj();
            return;
        }
        if (rezim === 'klavesnica') {
            textEl.focus();
            nastavStav('caka');
            return;
        }
        let finalny = '';
        let posledny = '';
        let chyba = '';
        try {
            rozpoznavanie = new Rozpoznavanie();
        } catch (err) {
            rozpoznavanieNefunguje();
            return;
        }
        rozpoznavanie.lang = window.APP_JAZYK_KOD || 'sk-SK';
        rozpoznavanie.interimResults = true;
        rozpoznavanie.continuous = false;
        rozpoznavanie.maxAlternatives = 1;
        rozpoznavanie.onresult = (e) => {
            let docasny = '';
            for (let i = e.resultIndex; i < e.results.length; i++) {
                if (e.results[i].isFinal) finalny += e.results[i][0].transcript;
                else docasny += e.results[i][0].transcript;
            }
            posledny = (finalny + docasny).trim();
            if (posledny) stavEl.textContent = '„' + posledny + '“';
        };
        rozpoznavanie.onerror = (e) => {
            if (['not-allowed', 'service-not-allowed', 'audio-capture', 'network', 'language-not-supported'].includes(e.error)) {
                chyba = 'nejde';
            } else if (e.error === 'no-speech') {
                chyba = 'Nič som nepočul. Ťukni na mikrofón a skús znova.';
            } else if (e.error !== 'aborted') {
                chyba = 'Nerozumel som. Skús to znova alebo to napíš.';
            }
        };
        rozpoznavanie.onend = () => {
            rozpoznavanie = null;
            // Niektoré prehliadače (iPhone) výsledok neoznačia ako konečný — vezmeme posledný.
            const text = (finalny.trim() || posledny).trim();
            if (chyba === 'nejde') {
                rozpoznavanieNefunguje('Mikrofón tu appka použiť nemôže. Ťukni do poľa nižšie a nadiktuj to mikrofónom na klávesnici.');
            } else if (text) {
                posli(text);
            } else if (stav === 'pocuva') {
                nastavStav('caka', chyba || undefined);
            }
        };
        try {
            rozpoznavanie.start();
            nastavStav('pocuva');
        } catch (err) {
            rozpoznavanie = null;
            rozpoznavanieNefunguje();
        }
    }

    // 3.22: Zastaviť = len stíšiť reč (mikrofón počas reči robí „Prerušiť a hovoriť")
    $('asistentZastavit')?.addEventListener('click', () => {
        prestanHovorit();
        mikrofon.focus({ preventScroll: true });
    });

    mikrofon.addEventListener('click', () => {
        // Pri nahrávaní (iPhone) sa hlas neodomyká tu — tiché čítanie tesne pred zapnutím mikrofónu
        // ho stlmí a nahrá sa ticho. Odomkne sa už pri otvorení asistenta.
        if (rezim !== 'nahravanie') odomkniHlas();
        if (stav === 'pocuva') {
            if (nahravanie) nahravanie.stop(); // dokončí sa v onstop a pošle
            else rozpoznavanie?.stop(); // dokončí sa v onend a pošle
        } else if (stav === 'hovori') {
            prestanHovorit(); // a hneď počúvať (pocuvaj počká, kým reč naozaj stíchne)
            pocuvaj();
        } else if (stav === 'caka') {
            pocuvaj();
        }
    });

    /* ---------- Rozhovor so serverom ---------- */
    async function posli(text) {
        text = String(text || '').trim();
        if (!text || stav === 'premysla') return;
        prestanHovorit();
        bublina('pouzivatel', text);
        nastavStav('premysla');
        const formData = new FormData();
        formData.append('text', text);
        await spytajSa(formData, text, null);
    }

    /** Nahrávka (iPhone): otázka sa ukáže, až keď ju server prepíše. */
    async function posliZvuk(blob) {
        prestanHovorit();
        bublina('pouzivatel', '…');
        const bublinaOtazky = rozhovorEl.lastElementChild;
        nastavStav('premysla', 'Chvíľku, počúvam nahrávku…');
        const pripona = { 'audio/mp4': 'm4a', 'audio/webm': 'webm', 'audio/ogg': 'ogg' }[blob.type] || 'm4a';
        const formData = new FormData();
        formData.append('zvuk', blob, 'nahravka.' + pripona);
        await spytajSa(formData, null, bublinaOtazky);
    }

    /** Len pre admina: ktorá AI odpovedala, koľko trvali kroky, prípadne prečo zlyhala. */
    function ukazMeta(text) {
        if (!text) return;
        const meta = document.createElement('div');
        meta.className = 'asistent-meta';
        meta.textContent = text;
        rozhovorEl.append(meta);
        rozhovorEl.scrollTop = rozhovorEl.scrollHeight;
    }

    async function spytajSa(formData, text, bublinaOtazky) {
        formData.append('action', 'asistent');
        formData.append('csrf_token', csrfToken());
        formData.append('historia', JSON.stringify(historia));
        try {
            const data = await (await fetch('index.php', { method: 'POST', body: formData })).json();
            if (data.zmeny) zmeny = true;
            if (bublinaOtazky) {
                // Čo appka z nahrávky počula; prázdne = nič, bublina zmizne.
                if (data.prepis) {
                    bublinaOtazky.querySelector('span').textContent = data.prepis;
                    text = data.prepis;
                } else {
                    bublinaOtazky.remove();
                }
            }
            if (data.success) {
                // Do rozhovoru aj podrobnosti — „áno, ulož" potom uloží presne ten recept, ktorý bol na obrazovke.
                historia.push({ rola: 'pouzivatel', text },
                    { rola: 'asistent', text: data.odpoved + (data.podrobnosti ? '\n===\n' + data.podrobnosti : '') });
                historia = historia.slice(-12);
                bublina('asistent', data.odpoved, false, data.podrobnosti || null);
                if (data.export && data.export.text) {
                    rozhovorEl.append(tlacidloExportu(data.export));
                    rozhovorEl.scrollTop = rozhovorEl.scrollHeight;
                }
                if (data.fotka === 'nakup') {
                    rozhovorEl.append(tlacidlaFotky());
                    rozhovorEl.scrollTop = rozhovorEl.scrollHeight;
                }
                ukazMeta(data.meta || data.detail);
                nastavStav('caka');
                hovor(data.odpoved);
            } else {
                const sprava = data.error || 'Niečo sa pokazilo, skús to znova.';
                bublina('asistent', sprava, true);
                ukazMeta(data.meta || data.detail); // admin vidí aj pri chybe, čo zlyhalo (2.9.1)
                nastavStav('caka');
                hovor(sprava);
            }
        } catch (err) {
            if (bublinaOtazky && bublinaOtazky.textContent.startsWith('…')) bublinaOtazky.remove();
            bublina('asistent', 'Chyba pripojenia k serveru. Skús to znova.', true);
            nastavStav('caka');
        }
    }

    $('asistentFormular').addEventListener('submit', (e) => {
        e.preventDefault();
        odomkniHlas();
        const text = textEl.value;
        textEl.value = '';
        textEl.blur(); // na telefóne skryť klávesnicu, nech je vidno odpoveď
        posli(text);
    });
    modalEl.querySelectorAll('.asistent-navrh').forEach((btn) => btn.addEventListener('click', () => {
        odomkniHlas();
        posli(btn.dataset.text);
    }));

    modalEl.addEventListener('shown.bs.modal', () => nastavStav('caka'));
    modalEl.addEventListener('hidden.bs.modal', () => {
        if (rozpoznavanie) {
            rozpoznavanie.onend = null;
            rozpoznavanie.abort();
            rozpoznavanie = null;
        }
        if (nahravanie) nahravanie.zrus(); // uvoľní mikrofón, nič sa nepošle
        prestanHovorit();
        nastavStav('caka');
        // Nový recept, varenie či nákup od asistenta — zoznam na stránke treba obnoviť.
        if (zmeny) location.reload();
    });

    if (rezim === 'klavesnica') mikrofon.classList.add('bez-rozpoznavania');
    nastavStav('caka');

    return {
        /** $bezTuknutia: otvorené skratkou z ikony appky — hlas sa odomkne až prvým ťuknutím na mikrofón. */
        otvor(bezTuknutia = false, pozdrav = true) {
            if (!bezTuknutia) odomkniHlas(); // ťuknutie na otvorenie: iPhone potom dovolí čítať odpovede aj samé
            // Pozdrav menom nahlas (3.7) — len na začiatku rozhovoru a po ťuknutí (bez neho iPhone zvuk nepustí)
            if (pozdrav && !bezTuknutia && !historia.length && vieCitat && !document.body.classList.contains('prehliadka-bezi')) {
                modalEl.addEventListener('shown.bs.modal', () => {
                    const text = $('asistentPozdrav')?.textContent || '';
                    if (text && stav === 'caka') hovor(text, true, true);
                }, { once: true });
            }
            const otvorene = document.querySelector('.modal.show');
            const ukaz = () => bootstrap.Modal.getOrCreateInstance(modalEl).show();
            if (otvorene && otvorene !== modalEl) {
                otvorene.addEventListener('hidden.bs.modal', ukaz, { once: true });
                bootstrap.Modal.getInstance(otvorene)?.hide();
            } else {
                ukaz();
            }
        },
        /** Sprievodca appkou (3.7): povie text AI hlasom (inak hlasom telefónu), aj keď okno asistenta nie je otvorené. */
        povedz(text, naKoniec = null, zapis = null) {
            odomkniHlas();
            poHovore = naKoniec;
            zapisHlasu = zapis || bezZapisu;
            hovor(text, true, true);
        },
        /**
         * Pevné vety (pozdrav, sprievodca) vopred AI hlasom na pozadí (3.7, akcia hlas_priprav) — pri prehratí
         * sa už len načítajú, neminú limit a nikdy ich nečíta robotický hlas telefónu.
         */
        pripravHlas(texty) {
            if (!aiHlas || !texty.length) return;
            const formData = new FormData();
            formData.append('action', 'hlas_priprav');
            formData.append('csrf_token', csrfToken());
            formData.append('texty', JSON.stringify(texty.map(naCitanie).filter(Boolean)));
            fetch('index.php', { method: 'POST', body: formData }).catch(() => { /* skúsi sa pri ďalšom otvorení */ });
        },
        prestan() {
            prestanHovorit();
        },
        /** Otvorí asistenta a rovno sa ho opýta (tip z kuchárky na úvode: „Ukáž mi recept…"). */
        opytaj(text) {
            if (modalEl.classList.contains('show')) {
                posli(text);
                return;
            }
            // až po otvorení okna (pri otvorení sa stav nastaví na „čaká" a prepísal by „premýšľa")
            modalEl.addEventListener('shown.bs.modal', () => posli(text), { once: true });
            this.otvor(false, false); // otázka ide hneď, bez pozdravu nahlas
        },
    };
})();

/** AI asistent (bočná ponuka na PC, hlavička a okno Viac na telefóne). */
function openAsistent() {
    if (asistent) asistent.otvor();
}

/* Skratka „AI asistent" (3.3): podržanie ikony appky na Androide a v Chrome/Edge na PC
   (manifest.json → shortcuts) otvorí appku s ?asistent=hlas a rovno okno asistenta.
   Mikrofón sa zapne až ťuknutím — bez neho by telefón odpoveď nahlas neprečítal. */
(function asistentZoSkratky() {
    const parametre = new URLSearchParams(location.search);
    if (parametre.get('asistent') !== 'hlas') return;
    parametre.delete('asistent');
    history.replaceState(null, '', location.pathname + (parametre.toString() ? '?' + parametre : '') + location.hash);
    if (asistent) asistent.otvor(true);
})();

/* ========================================================================
   Letáky (verzia 3.6) — Kaufland, Tesco, Lidl, Billa.
   Stránka Letáky (index.php#letaky, ako Objednané jedlo; prepína ju objednavky.prejdi): dlaždice obchodov (ťuknutie otvorí aktuálny leták z webu obchodu —
   do vlastnej stránky ho obchody vložiť nedovolia, v appke z plochy sa otvorí
   v okne nad appkou), recepty, na ktoré sú v jednom obchode v akcii aspoň tri
   suroviny, a zoznam akcií. Akcie z letákov sa ukazujú aj pri položkách nákupu
   a v náhľade receptu. Údaje dáva akcia letaky_get (includes/letaky.php).
   ======================================================================== */
const letaky = (function initLetaky() {
    const strankaEl = document.getElementById('strankaLetaky');
    if (!strankaEl) return null;
    const S = window.Suroviny;
    const $ = (id) => document.getElementById(id);
    let data = null;
    let nacitane = 0;
    let nacitava = null;
    let mapa = null; // kľúč suroviny → akcie od najlacnejšej

    const DNI = ['ne', 'po', 'ut', 'st', 'št', 'pi', 'so'];
    const den = (d) => {
        if (!d) return '';
        const x = new Date(d + 'T12:00:00');
        return DNI[x.getDay()] + ' ' + x.getDate() + '. ' + (x.getMonth() + 1) + '.';
    };
    const cena = (c) => (c === null || c === undefined) ? ''
        : c.toLocaleString(window.APP_JAZYK_KOD || 'sk-SK', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
    const obchod = (kluc) => (data && data.obchody.find((o) => o.kluc === kluc)) || { nazov: kluc, v: '' };
    const dnes = () => new Date().toISOString().slice(0, 10);

    /* Ktoré letáky už človek videl (značka NOVÝ) — v tomto zariadení. */
    function videne() {
        try {
            const ulozene = localStorage.getItem('letakyVidene');
            return ulozene === null ? null : JSON.parse(ulozene);
        } catch (err) { return []; }
    }
    function oznacVidene(ids) {
        try {
            localStorage.setItem('letakyVidene', JSON.stringify([...new Set([...(videne() || []), ...ids])].slice(-80)));
        } catch (err) { /* súkromný režim */ }
    }

    async function nacitaj(nanovo = false) {
        if (data && !nanovo && Date.now() - nacitane < 10 * 60 * 1000) return data;
        if (nacitava) return nacitava;
        const formData = new FormData();
        formData.append('action', 'letaky_get');
        formData.append('csrf_token', csrfToken());
        nacitava = fetch('index.php', { method: 'POST', body: formData })
            .then((odpoved) => odpoved.json())
            .then((json) => {
                if (json && json.success) {
                    data = json;
                    data.obchody.forEach((o) => { o.v = { kaufland: 'v Kauflande', tesco: 'v Tescu', lidl: 'v Lidli', billa: 'v Bille' }[o.kluc] || ''; });
                    nacitane = Date.now();
                    mapa = null;
                    if (videne() === null) oznacVidene(data.obchody.flatMap((o) => o.letak ? [o.letak.id] : [])); // prvé otvorenie bez „NOVÝ"
                    window.dispatchEvent(new Event('letaky-nacitane'));
                }
                return data;
            })
            .catch(() => data)
            .finally(() => { nacitava = null; });
        return nacitava;
    }

    /** Akcie podľa suroviny (kľúč bez diakritiky), najlacnejšia prvá. */
    function akcieSuroviny(nazov) {
        if (!data) return [];
        if (!mapa) {
            mapa = {};
            data.akcie.forEach((a) => {
                if (!a.surovina) return;
                (mapa[S.normKey(a.surovina)] ||= []).push(a);
            });
            Object.values(mapa).forEach((zoznam) => zoznam.sort((a, b) => (a.cena ?? 1e9) - (b.cena ?? 1e9)));
        }
        return mapa[S.normKey(nazov)] || [];
    }

    function najlacnejsia(nazov) {
        const a = akcieSuroviny(nazov)[0];
        return a ? { ...a, v: obchod(a.obchod).v, cenaText: cena(a.cena) } : null;
    }

    /* ---------- Okno Letáky ---------- */
    /**
     * Karta obchodu (3.7): biela karta v štýle appky — farebný pásik a písmeno obchodu, platnosť, počet akcií,
     * tlačidlá Otvoriť leták a Akcie (rozbalí akcie toho obchodu nižšie na stránke).
     */
    function dlazdica(o, nove) {
        const wrap = document.createElement('div');
        wrap.className = 'letak-obal letak-karta';
        wrap.style.setProperty('--obchod-farba', o.farba);
        wrap.style.setProperty('--obchod-text', o.text);
        const l = o.letak;
        const novy = l && nove.includes(l.id);
        const platnost = l && l.platne_do
            ? (l.platne_od && l.platne_od > dnes() ? 'od ' + den(l.platne_od) : 'do ' + den(l.platne_do)) : 'aktuálny leták';
        // Akcie (len so zapnutým čítaním cez AI, LETAKY_AKCIE=1); inak či sa otvorí PDF
        const akcie = !l ? 'leták na webe obchodu' : !data.ai ? (l.pdf ? 'leták v PDF' : 'leták na webe obchodu')
            : l.pocet_akcii ? l.pocet_akcii + ' ' + (l.pocet_akcii === 1 ? 'potravina' : l.pocet_akcii <= 4 ? 'potraviny' : 'potravín') + ' v akcii'
            : l.stav === 'chyba' ? 'akcie sa nenačítali' : 'akcie sa čítajú…';
        wrap.innerHTML = '<div class="letak-hlava"><span class="letak-logo" aria-hidden="true"></span>'
            + '<span class="letak-mena"><span class="letak-obchod"></span><span class="letak-platnost"></span></span></div>'
            + '<span class="letak-pocet"></span><div class="letak-tlacidla"></div>';
        wrap.querySelector('.letak-logo').textContent = o.nazov.charAt(0);
        wrap.querySelector('.letak-obchod').textContent = o.nazov;
        wrap.querySelector('.letak-platnost').textContent = platnost;
        wrap.querySelector('.letak-pocet').textContent = akcie;
        if (novy) {
            const znacka = document.createElement('span');
            znacka.className = 'letak-novy';
            znacka.textContent = 'NOVÝ';
            wrap.querySelector('.letak-hlava').append(znacka);
        }
        const tlacidla = wrap.querySelector('.letak-tlacidla');
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn letak-otvorit';
        btn.innerHTML = '<i class="bi ' + (l && l.pdf ? 'bi-file-earmark-pdf' : 'bi-box-arrow-up-right') + '" aria-hidden="true"></i><span>Leták</span>';
        btn.setAttribute('aria-label', 'Otvoriť leták ' + o.nazov + ', ' + platnost + (novy ? ', nový' : ''));
        btn.addEventListener('click', () => {
            if (l) oznacVidene([l.id]);
            otvorWeb(l ? l.adresa : o.stranka);
            wrap.querySelector('.letak-novy')?.remove();
        });
        tlacidla.append(btn);
        if (l && l.pocet_akcii && data.akcie.some((a) => a.obchod === o.kluc)) {
            const vAkcii = document.createElement('button');
            vAkcii.type = 'button';
            vAkcii.className = 'btn letak-akcie-tlacidlo';
            vAkcii.innerHTML = '<i class="bi bi-tag" aria-hidden="true"></i><span>Akcie</span>';
            vAkcii.setAttribute('aria-label', 'Čo je v akcii ' + o.v);
            vAkcii.addEventListener('click', () => ukazAkcieObchodu(o.kluc));
            tlacidla.append(vAkcii);
        }
        // PDF je veľké (Lidl aj 100 MB) — leták sa dá pozrieť aj v prehliadači obchodu
        if (l && l.pdf && l.web && l.web !== l.adresa) {
            const web = document.createElement('button');
            web.type = 'button';
            web.className = 'letak-dalsi';
            web.textContent = 'Na webe obchodu ›';
            web.addEventListener('click', () => { oznacVidene([l.id]); otvorWeb(l.web); });
            wrap.append(web);
        }
        // Admin: prečo sa akcie neprečítali a tlačidlo na nový pokus hneď
        if (data.ai && l && l.stav === 'chyba' && l.chyba !== undefined) {
            const dovod = document.createElement('div');
            dovod.className = 'letak-chyba';
            dovod.textContent = l.chyba || 'Neznámy dôvod.';
            wrap.append(dovod);
            if (!l.nahraty) {
                const znova = document.createElement('button');
                znova.type = 'button';
                znova.className = 'btn btn-outline-primary btn-sm letak-znova';
                znova.innerHTML = '<i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Skúsiť znova';
                znova.addEventListener('click', async () => {
                    znova.disabled = true;
                    dovod.textContent = 'AI číta leták… (aj minútu, môžeš zatiaľ robiť niečo iné)';
                    const formData = new FormData();
                    formData.append('action', 'letak_precitaj');
                    formData.append('csrf_token', csrfToken());
                    formData.append('letak_id', l.id);
                    try {
                        const json = await (await fetch('index.php', { method: 'POST', body: formData })).json();
                        showToast(json.message || json.error || 'Hotovo.', !json.success);
                    } catch (err) {
                        showToast('Spojenie sa prerušilo, AI leták možno ešte číta. O chvíľu obnov Letáky.');
                    }
                    await nacitaj(true);
                    if (!strankaEl.hidden) render();
                });
                wrap.append(znova);
            }
        }
        // Ďalší leták toho istého obchodu (napr. Lidl od pondelka)
        (o.dalsie || []).filter((d) => d.adresa !== (l && l.adresa)).slice(0, 2).forEach((d) => {
            const odkaz = document.createElement('button');
            odkaz.type = 'button';
            odkaz.className = 'letak-dalsi';
            odkaz.textContent = (d.platne_od ? 'Leták od ' + den(d.platne_od) : d.nazov) + ' ›';
            odkaz.addEventListener('click', () => { oznacVidene([d.id]); otvorWeb(d.adresa); });
            wrap.append(odkaz);
        });
        return wrap;
    }

    /**
     * Leták z webu obchodu v samostatnom okne: na PC vyskakovacie okno vedľa appky, na telefóne
     * okno nad appkou (iPhone: Safari s tlačidlom Hotovo, Android: Chrome). Bez 'noopener' vo window.open —
     * s ním prehliadač nevráti okno a appka by si myslela, že sa neotvorilo.
     */
    function otvorWeb(adresa) {
        const telefon = window.matchMedia('(pointer: coarse)').matches || window.innerWidth < 768;
        let okno = null;
        if (telefon) {
            okno = window.open(adresa, '_blank');
        } else {
            const sirka = Math.min(1200, screen.availWidth - 80);
            const vyska = Math.min(950, screen.availHeight - 80);
            const vlavo = Math.max(0, Math.round((screen.availWidth - sirka) / 2));
            const hore = Math.max(0, Math.round((screen.availHeight - vyska) / 2));
            okno = window.open(adresa, 'letak', 'popup=yes,width=' + sirka + ',height=' + vyska + ',left=' + vlavo + ',top=' + hore);
        }
        if (okno) {
            try { okno.opener = null; } catch (err) { /* iný pôvod */ }
            okno.focus?.();
        } else {
            showToast('Prehliadač nedovolil otvoriť okno s letákom.', true, { label: 'Otvoriť tu', onClick: () => { location.href = adresa; } });
        }
    }

    function riadokAkcie(a, sObchodom = false) {
        const el = document.createElement('div');
        el.className = 'letaky-akcia';
        const nazov = document.createElement('span');
        nazov.className = 'letaky-akcia-nazov';
        nazov.textContent = (sObchodom ? obchod(a.obchod).nazov + ': ' : '') + a.produkt + (a.mnozstvo ? ', ' + a.mnozstvo : '');
        if (a.podmienka || a.platne_do) {
            const pozn = document.createElement('small');
            pozn.textContent = [a.podmienka, a.platne_do ? 'do ' + den(a.platne_do) : ''].filter(Boolean).join(' · ');
            nazov.append(pozn);
        }
        const c = document.createElement('span');
        c.className = 'letaky-akcia-cena';
        c.textContent = cena(a.cena);
        if (a.povodna_cena) {
            const povodna = document.createElement('s');
            povodna.textContent = cena(a.povodna_cena);
            c.append(povodna);
        }
        el.append(nazov, c);
        return el;
    }

    /** Tip „suroviny sú v akcii": recept (z appky alebo kuchárky), suroviny s cenou a tlačidlo Pridať do nákupu. */
    function kartaTipu(t) {
        const karta = document.createElement('div');
        karta.className = 'letaky-tip';
        karta.style.setProperty('--obchod-farba', obchod(t.obchod).farba || '#6c757d');
        // 3.9: tip z kuchárskeho webu — hlavička je odkaz na pôvodný recept (zdroj je vždy vidno)
        const hlava = document.createElement(t.recept_id ? 'button' : (t.web_url ? 'a' : 'div'));
        hlava.className = 'letaky-tip-hlava';
        if (t.recept_id) {
            hlava.type = 'button';
            hlava.addEventListener('click', () => otvorRecept(t.recept_id));
        } else if (t.web_url) {
            hlava.href = t.web_url;
            hlava.target = '_blank';
            hlava.rel = 'noopener';
        }
        const nazov = document.createElement('span');
        nazov.className = 'letaky-tip-nazov';
        nazov.textContent = t.nazov;
        const odkial = document.createElement('span');
        odkial.className = 'letaky-tip-odkial';
        odkial.textContent = (t.kucharka ? '📖 ' + t.kucharka + (t.strana ? ', strana ' + t.strana : '')
            : (t.web_url ? '🌐 Zdroj: ' + (t.web || 'web') + ' ›' : 'Recept z appky ›'))
            + ' · ' + obchod(t.obchod).nazov;
        hlava.append(nazov, odkial);
        const zoznam = document.createElement('ul');
        zoznam.className = 'letaky-tip-suroviny';
        t.suroviny.forEach((s) => {
            const li = document.createElement('li');
            const meno = document.createElement('span');
            meno.textContent = s.nazov + (s.mnozstvo ? ' (' + String(s.mnozstvo).replace('.', ',') + ' ' + (s.jednotka || '') + ')' : '');
            const c = document.createElement('strong');
            c.textContent = cena(s.cena);
            li.append(meno, c);
            zoznam.append(li);
        });
        const pridat = document.createElement('button');
        pridat.type = 'button';
        pridat.className = 'btn btn-primary btn-lg w-100 fw-semibold';
        const vNakupe = () => {
            pridat.disabled = true;
            pridat.className = 'btn btn-outline-success btn-lg w-100 fw-semibold';
            pridat.innerHTML = '<i class="bi bi-check-lg me-1" aria-hidden="true"></i>Už je v nákupe';
        };
        if (t.pridane) vNakupe();
        else pridat.innerHTML = '<i class="bi bi-cart-plus me-1" aria-hidden="true"></i>Pridať do nákupu';
        pridat.addEventListener('click', async () => {
            const json = await doNakupu('letak_tip_do_nakupu', { tip_id: t.id }, pridat);
            if (json && json.success) {
                t.pridane = true;
                vNakupe();
            }
        });
        if (t.web_url && window.APP_AI && !window.APP_POZERATEL) {
            // 3.9: recept z webu sa dá uložiť do appky (prepíše sa do formulára receptu)
            const tlacidla = document.createElement('div');
            tlacidla.className = 'letaky-tip-tlacidla';
            const ulozit = document.createElement('button');
            ulozit.type = 'button';
            ulozit.className = 'btn btn-outline-primary btn-lg w-100 fw-semibold';
            ulozit.dataset.webUlozit = '1';
            ulozit.innerHTML = '<i class="bi bi-download me-1" aria-hidden="true"></i>Uložiť do appky';
            ulozit.addEventListener('click', () => window.webRecept.uloz(t.web_url, ulozit));
            tlacidla.append(pridat, ulozit);
            karta.append(hlava, zoznam, tlacidla);
            return karta;
        }
        karta.append(hlava, zoznam, pridat);
        return karta;
    }

    /** Suroviny v akcii do nákupu (tip alebo recept zo zoznamu), hlásenie s tlačidlom Zobraziť zoznam. */
    async function doNakupu(akcia, parametre, tlacidlo) {
        const formData = new FormData();
        formData.append('action', akcia);
        formData.append('csrf_token', csrfToken());
        Object.entries(parametre).forEach(([k, v]) => formData.append(k, v));
        if (tlacidlo) tlacidlo.disabled = true;
        let json = null;
        try {
            json = await (await fetch('index.php', { method: 'POST', body: formData })).json();
            showToast(json.message || json.error || 'Hotovo.', !json.success,
                json.success && shopping ? { label: 'Zobraziť zoznam', onClick: () => shopping.open() } : undefined);
            if (json.success) shopping?.obnov();
        } catch (err) {
            showToast('Do nákupu sa to nepodarilo pridať. Skús to znova.', true);
        } finally {
            if (tlacidlo && !(json && json.success && akcia === 'letak_tip_do_nakupu')) tlacidlo.disabled = false;
        }
        return json;
    }

    /**
     * Príchod z upozornenia na tip (index.php?tip=ID): suroviny sa hneď pridajú do nákupu
     * a otvorí sa stránka Letáky s tipom. Adresa sa vyčistí, aby obnovenie stránky nepridávalo znova.
     */
    const tipZUpozornenia = Number(window.APP_OPEN_TIP) || 0;
    if (tipZUpozornenia > 0) {
        history.replaceState(history.state, '', location.pathname);
        setTimeout(() => {
            doNakupu('letak_tip_do_nakupu', { tip_id: tipZUpozornenia }).then(() => open());
        }, 300);
    }

    function otvorRecept(id) {
        const karta = document.querySelector('.recipe-row[data-recipe-id="' + id + '"]');
        if (karta) openRecipeViewModal(JSON.parse(karta.getAttribute('data-payload')));
    }

    function renderAkcie() {
        const zoznam = $('letakyAkcieZoznam');
        const hladane = S.normKey($('letakyHladaj').value);
        // 3.14: „alkohol", „liehoviny" ukáže všetko pivo, víno a liehoviny (server ich označí v a.alkohol)
        const alkohol = /(^|[^a-z0-9])(alkohol|liehovin|chlast)/.test(hladane);
        zoznam.replaceChildren();
        let pocet = 0;
        data.obchody.forEach((o) => {
            const akcie = data.akcie.filter((a) => a.obchod === o.kluc
                && (!hladane || (alkohol ? !!a.alkohol : S.normKey(a.produkt + ' ' + (a.surovina || '')).includes(hladane))));
            if (!akcie.length) return;
            const skupina = document.createElement('details');
            skupina.className = 'letaky-skupina';
            skupina.dataset.obchod = o.kluc;
            skupina.open = !!hladane;
            const nadpis = document.createElement('summary');
            nadpis.textContent = o.nazov + ' (' + akcie.length + ')';
            skupina.append(nadpis);
            akcie.slice(0, hladane ? 100 : 300).forEach((a) => skupina.append(riadokAkcie(a)));
            zoznam.append(skupina);
            pocet += akcie.length;
        });
        if (!pocet) {
            const prazdne = document.createElement('p');
            prazdne.className = 'text-secondary small';
            prazdne.textContent = hladane ? 'Nič také teraz v akcii nie je.' : 'Akcie z letákov zatiaľ nie sú načítané.';
            zoznam.append(prazdne);
        }
    }

    function render() {
        if (!data) return;
        const nove = data.obchody.flatMap((o) => o.letak ? [o.letak.id] : []).filter((id) => !(videne() || []).includes(id));
        $('letakyDlazdice').replaceChildren(...data.obchody.map((o) => dlazdica(o, nove)));

        const tipy = data.tipy || [];
        $('letakyTipyZoznam').replaceChildren(...tipy.map(kartaTipu));
        $('letakyTipy').hidden = !tipy.length;

        const recepty = $('letakyReceptyZoznam');
        recepty.replaceChildren(...data.recepty.map((r) => {
            const riadok = document.createElement('div');
            riadok.className = 'letaky-recept-riadok';
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'letaky-recept';
            const nazov = document.createElement('span');
            nazov.className = 'letaky-recept-nazov';
            nazov.textContent = r.nazov;
            const kde = document.createElement('span');
            kde.className = 'letaky-recept-obchod';
            kde.textContent = obchod(r.obchod).v + ': ' + r.suroviny.map((s) => s.nazov.toLowerCase() + ' ' + cena(s.cena)).join(', ');
            btn.append(nazov, kde);
            btn.addEventListener('click', () => otvorRecept(r.id));
            const pridat = document.createElement('button');
            pridat.type = 'button';
            pridat.className = 'btn btn-outline-primary letaky-do-nakupu';
            pridat.setAttribute('aria-label', 'Suroviny v akcii ' + obchod(r.obchod).v + ' do nákupu: ' + r.nazov);
            pridat.innerHTML = '<i class="bi bi-cart-plus" aria-hidden="true"></i><span>Do nákupu</span>';
            pridat.addEventListener('click', () => doNakupu('letak_recept_do_nakupu', { recipe_id: r.id, obchod: r.obchod }, pridat));
            riadok.append(btn, pridat);
            return riadok;
        }));
        $('letakyRecepty').hidden = !data.recepty.length;
        $('letakyAkcie').hidden = !data.akcie.length;
        if (data.akcie.length) renderAkcie();
    }

    $('letakyHladaj')?.addEventListener('input', () => data && renderAkcie());

    /** Tlačidlo Akcie na karte obchodu: rozbalí akcie toho obchodu a posunie stránku k nim. */
    function ukazAkcieObchodu(kluc) {
        if ($('letakyHladaj').value) {
            $('letakyHladaj').value = '';
            renderAkcie();
        }
        const skupina = document.querySelector('#letakyAkcieZoznam .letaky-skupina[data-obchod="' + kluc + '"]');
        if (!skupina) return;
        skupina.open = true;
        skupina.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Admin: nahratie letáka (PDF alebo fotka), AI ho prečíta po odpovedi.
    $('letakyNahratForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.currentTarget;
        const tlacidlo = form.querySelector('button[type="submit"]');
        const formData = new FormData(form);
        formData.append('action', 'letak_nahraj');
        formData.append('csrf_token', csrfToken());
        tlacidlo.disabled = true;
        try {
            const json = await (await fetch('index.php', { method: 'POST', body: formData })).json();
            showToast(json.message || json.error || 'Hotovo.', !json.success);
            if (json.success) {
                form.reset();
                setTimeout(() => nacitaj(true).then(render), 1500);
            }
        } catch (err) {
            showToast('Leták sa nepodarilo nahrať (možno je súbor príliš veľký).', true);
        } finally {
            tlacidlo.disabled = false;
        }
    });

    /** Príchod na stránku Letáky: ukáže, čo už je, a stiahne čerstvé údaje. */
    async function prisiel() {
        if (!data) $('letakyDlazdice').innerHTML = '<p class="text-secondary">Načítavam letáky…</p>';
        else render();
        await nacitaj(true);
        if (data) render();
        else $('letakyDlazdice').innerHTML = '<p class="text-danger">Letáky sa nepodarilo načítať. Skús to znova.</p>';
        if (data && data.kontrola) skontroluj();
    }

    /** Nové letáky a akcie zisťuje server v samostatnej požiadavke (aj minúty); potom sa zoznam obnoví. */
    let kontrolaBezi = false;
    async function skontroluj() {
        if (kontrolaBezi) return;
        kontrolaBezi = true;
        const formData = new FormData();
        formData.append('action', 'letaky_kontrola');
        formData.append('csrf_token', csrfToken());
        try {
            await fetch('index.php', { method: 'POST', body: formData });
        } catch (err) { /* nevadí, skúsi sa pri ďalšom otvorení */ }
        kontrolaBezi = false;
        await nacitaj(true);
        if (!strankaEl.hidden) render();
    }
    document.addEventListener('stranka-zmenena', (e) => { if (e.detail && e.detail.stranka === 'letaky') prisiel(); });

    /** Prejde na stránku Letáky (z okna Viac ho najprv zavrie). */
    function open() {
        const prejdi = () => {
            if (objednavky) {
                objednavky.prejdi('letaky');
                return;
            }
            // Bez Objednaného jedla (pred migráciou 2.2) nie je prepínanie stránok — ukážeme Letáky namiesto receptov.
            document.querySelectorAll('.stranka[data-stranka]').forEach((el) => { el.hidden = el.dataset.stranka !== 'letaky'; });
            window.scrollTo(0, 0);
            prisiel();
        };
        const otvorene = document.querySelector('.modal.show');
        if (otvorene) {
            otvorene.addEventListener('hidden.bs.modal', prejdi, { once: true });
            bootstrap.Modal.getInstance(otvorene)?.hide();
        } else {
            prejdi();
        }
    }
    if (!objednavky) {
        document.querySelectorAll('.app-bocna-polozka[data-stranka="letaky"]').forEach((btn) => btn.addEventListener('click', open));
    }
    if (location.hash === '#letaky' && objednavky) prisiel(); // príchod rovno na index.php#letaky (obnovenie stránky)

    /**
     * Náhľad receptu (3.7): pri surovine v akcii malý štítok s najlacnejším obchodom a cenou („Lidl 0,89 €",
     * „+1" keď je v akcii aj inde). Ťuknutie ukáže všetky obchody. Dlhý zoznam akcií pod surovinami už nie je.
     */
    function receptAkcie(recept) {
        $('viewRecipeAkcie')?.classList.add('d-none');
        const zoznam = $('viewRecipeSuroviny');
        if (!zoznam) return;
        zoznam.dataset.receptId = recept.id;
        if (data) stitkyAkcii(zoznam);
        nacitaj().then(() => {
            if (String(zoznam.dataset.receptId) === String(recept.id)) stitkyAkcii(zoznam);
        });
    }

    /** Štítky akcií pri surovinách zoznamu (li[data-surovina]); volá ich aj prepočet porcií. */
    function stitkyAkcii(zoznam) {
        if (!data || !zoznam) return;
        zoznam.querySelectorAll('li[data-surovina]').forEach((li) => {
            li.querySelectorAll('.surovina-akcia-stitok, .surovina-akcia-detail').forEach((el) => el.remove());
            const poObchodoch = [];
            const videne = new Set();
            akcieSuroviny(li.dataset.surovina).forEach((a) => { // najlacnejšia prvá, v každom obchode len jedna
                if (videne.has(a.obchod)) return;
                videne.add(a.obchod);
                poObchodoch.push(a);
            });
            if (!poObchodoch.length) return;
            const prva = poObchodoch[0];
            const stitok = document.createElement('button');
            stitok.type = 'button';
            stitok.className = 'surovina-akcia-stitok';
            stitok.setAttribute('aria-expanded', 'false');
            stitok.setAttribute('aria-label', li.dataset.surovina + ' je v akcii ' + obchod(prva.obchod).v + ' za ' + cena(prva.cena)
                + (poObchodoch.length > 1 ? ' a aj v ďalších obchodoch' : ''));
            stitok.innerHTML = '<i class="bi bi-tag-fill" aria-hidden="true"></i><span></span>';
            stitok.querySelector('span').textContent = obchod(prva.obchod).nazov + ' ' + cena(prva.cena)
                + (poObchodoch.length > 1 ? ' +' + (poObchodoch.length - 1) : '');
            stitok.addEventListener('click', () => {
                const otvoreny = li.querySelector('.surovina-akcia-detail');
                if (otvoreny) {
                    otvoreny.remove();
                    stitok.setAttribute('aria-expanded', 'false');
                    return;
                }
                const detail = document.createElement('div');
                detail.className = 'surovina-akcia-detail';
                poObchodoch.forEach((a) => detail.append(riadokAkcie(a, true)));
                li.append(detail);
                stitok.setAttribute('aria-expanded', 'true');
            });
            li.append(stitok);
        });
    }

    return { open, nacitaj, najlacnejsia, receptAkcie, stitkyAkcii, doNakupu };
})();
window.letakyApi = letaky;

/** Letáky (stránka; bočná ponuka na PC, okno Viac na telefóne). */
function openLetaky() {
    if (letaky) letaky.open();
}

/** Objednané jedlo (okno Viac na telefóne): zavrie Viac a prepne stránku. */
function openObjednane() {
    if (!objednavky) return;
    const otvorene = document.querySelector('.modal.show');
    if (otvorene) {
        otvorene.addEventListener('hidden.bs.modal', () => objednavky.prejdi('objednane'), { once: true });
        bootstrap.Modal.getInstance(otvorene)?.hide();
    } else {
        objednavky.prejdi('objednane');
    }
}

/* ========================================================================
   Úvod receptov (3.7, „Kuchynská tabuľa"): tip na dnešný obed z letákov
   (recept z appky alebo z rodinnej kuchárky), dlaždice kategórií
   a Objednané jedlá, pripomienka dlho nevareného receptu.
   Pri hľadaní alebo vybranej kategórii sa úvod skryje, aby boli výsledky
   hneď pod poľom hľadania.
   ======================================================================== */
(function initUvod() {
    const uvod = document.getElementById('uvod');
    if (!uvod) return;

    uvod.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-uvod]');
        if (!btn || btn.disabled) return;
        switch (btn.dataset.uvod) {
            case 'recept':
                // Rovnako ako ťuknutie na kartu receptu v zozname.
                document.querySelector('.recipe-row[data-recipe-id="' + btn.dataset.receptId + '"]')?.click();
                break;
            case 'tip-nakup':
                // Suroviny receptu v akcii do nákupu, rovnako ako na stránke Letáky.
                if (letaky?.doNakupu) letaky.doNakupu('letak_recept_do_nakupu', { recipe_id: btn.dataset.receptId, obchod: btn.dataset.obchod }, btn);
                break;
            case 'kucharka-recept':
                // Recept z kuchárky nie je v appke — AI asistent ho nájde v kuchárke a povie po slovensky (a uloží, keď chceš).
                if (asistent) asistent.opytaj(btn.dataset.otazka);
                break;
            case 'kucharka-nakup':
                if (letaky?.doNakupu) letaky.doNakupu('letak_kucharka_do_nakupu', { obchod: btn.dataset.obchod, nazov: btn.dataset.nazov || '' }, btn);
                break;
            case 'web-nakup':
                // 3.9: tip z kuchárskeho webu — suroviny v akcii do nákupu
                if (letaky?.doNakupu) letaky.doNakupu('letak_web_do_nakupu', { obchod: btn.dataset.obchod, url: btn.dataset.url }, btn);
                break;
            case 'web-ulozit':
                window.webRecept.uloz(btn.dataset.url, btn);
                break;
            case 'kategoria':
                document.querySelector('.kategoria-cip[data-kategoria="' + CSS.escape(btn.dataset.kategoria) + '"]')?.click();
                document.getElementById('recipesTable')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                break;
            case 'objednane':
                openObjednane();
                break;
            case 'letaky':
                openLetaky();
                break;
        }
    });

    // 3.13: náhľad tipu z webu je priamo z webu — keď ho web nepustí, ostane ikonka (nie rozbitý obrázok)
    uvod.querySelectorAll('img[data-web-obrazok]').forEach((img) => {
        const nahrad = () => {
            const ikona = document.createElement('i');
            ikona.className = 'bi bi-globe2';
            ikona.setAttribute('aria-hidden', 'true');
            img.replaceWith(ikona);
        };
        if (img.complete && img.naturalWidth === 0) nahrad();
        else img.addEventListener('error', nahrad, { once: true });
    });

    const hladanie = document.getElementById('recipeSearch');
    const kategoria = document.getElementById('recipeCategoryFilter');
    const aktualizuj = () => {
        uvod.hidden = (hladanie && hladanie.value.trim() !== '') || (kategoria && kategoria.value !== '');
    };
    hladanie?.addEventListener('input', aktualizuj);
    kategoria?.addEventListener('change', aktualizuj);
    aktualizuj();

    // Tip z kuchárok pre aktuálne akcie ešte nie je vybraný: AI ho vyberie na pozadí (trvá desiatky sekúnd),
    // ukáže sa pri ďalšom otvorení appky. Na odpoveď sa nečaká.
    if (uvod.dataset.pripravTip === '1' && navigator.onLine !== false) {
        const formData = new FormData();
        formData.append('action', 'letaky_uvod_priprav');
        formData.append('csrf_token', csrfToken());
        fetch('index.php', { method: 'POST', body: formData }).catch(() => { /* skúsi sa pri ďalšom otvorení */ });
    }
})();


/* ========================================================================
   Sprievodca appkou (3.7): pri prvom otvorení Varečka prevedie appkou ako tutoriál v hre.
   Zvyšok obrazovky stmavne, zvýrazní sa jedno miesto a pri ňom bublina s textom, ktorý
   Varečka povie AI hlasom. Kroky bez ťukania idú ďalej samy, keď dohovorí (dá sa pozastaviť).
   Kde treba, používateľ sám ťukne na zvýraznené tlačidlo (ukáže ho ruka) — otvorí sa naozajstné
   okno (recept, Pridať, Nákup, AI, Viac) a sprievodca ukáže, čo v ňom je, aj s ukážkami (písanie,
   kategória, prepočet porcií). Nič sa pri tom neukladá. Raz pre každého používateľa
   (users.prehliadka_at, akcia prehliadka_hotova), znova cez Viac → Prehliadka appky alebo na PC v bočnej ponuke.
   3.15: po častiach (KAPITOLY). Po každej časti Pokračovať / Stačilo, prejdené časti si appka pamätá
   (users.prehliadka_kapitoly, akcia prehliadka_stav) a nabudúce ponúkne pokračovať. „Teraz nie" a Ukončiť
   ho len odložia — sám sa ponúkne najviac trikrát. Viac → Prehliadka appky ukáže ponuku častí.
   ======================================================================== */
const prehliadka = (function initPrehliadka() {
    const nastavenia = window.APP_PREHLIADKA || {};
    const meno = nastavenia.asistentka || 'Varečka';
    const telefon = () => window.matchMedia('(max-width: 767.98px)').matches;
    const viditelny = (el) => !!el && el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden';

    /*
     * Kroky. ciel = [selektor na telefóne, selektor na PC] (null = krok na tom zariadení nie je, bez cieľa = v strede).
     *       Namiesto selektora môže byť pole selektorov — použije sa prvý, ktorý je na obrazovke vidno.
     * tukni: čaká sa, kým používateľ ťukne na zvýraznené miesto; okno: po ťuknutí sa otvorí okno.
     * vOkne: krok vo vnútri otvoreného okna; zavri: po kroku sa okno zavrie.
     * demo: ukážka — pole+text (písanie), klik (ťuknutie appky samej), pod = koľko px pod cieľom ukázať,
     *       pridaj = napísané pridať do nákupu ako ukážku (len na obrazovke, ostatní ju neuvidia).
     * volitelne: krok v okne, ktorý sa vynechá, keď to recept nemá (fotka, hodnotenie, výživa, postup).
     * upravy: krok o pridávaní a úpravách — pozerateľ (3.8) ho nevidí; pozeratel: krok len pre pozerateľa.
     * od: verzia, v ktorej krok pribudol (3.17) — kto videl sprievodcu pred ňou, tomu ho ukážu Novinky.
     *     Pri novom kroku daj od: 'X.Y' a zvýš PREHLIADKA_OBSAH (tu aj v includes/functions.php).
     */
    const KROKY = [
        { pozdrav: true, text: () => 'Ahoj' + (nastavenia.meno ? ' ' + nastavenia.meno : '') + '! Som ' + meno + ', tvoja pomocníčka v kuchyni. '
            + 'Prejdeme si appku spolu. Keď ťa poprosím, ťukni na miesto, ktoré ti ukážem.' },
        // 3.19: na telefóne užší cieľ — celý tip bol vysoký a bublina stála cez neho.
        // 3.20: ani text s tlačidlami (377 px) sa s bublinou medzi lišty nezmestil — len fotka so štítkom „N surovín v akcii"
        { kapitola: 'hladanie', ciel: [['.uvod-tip-foto', '.uvod-tip'], '.uvod-tip'],
            text: () => 'Tu je tip na obed: recept, na ktorý sú suroviny práve v akcii. Pri každom otvorení appky je iný.' },
        // 3.16: tip z kuchárskeho webu (len keď je na úvode a dá sa uložiť)
        { od: '3.16', upravy: true, ciel: ['.uvod-tip [data-uvod="web-ulozit"]', '.uvod-tip [data-uvod="web-ulozit"]'],
            text: () => 'Tento tip je z kuchárskeho webu. Tlačidlom Uložiť do appky ho pridáš medzi vaše recepty, aj so surovinami a postupom.' },
        { ciel: ['#recipeSearch', '#recipeSearch'], demo: { pole: '#recipeSearch', text: 'kur', pod: 340 },
            text: () => 'Tu hľadáš recepty. Pozri, napíšem sem kur a hneď sa ukážu recepty s kuracím mäsom.' },
        { ciel: ['.kategoria-cipy', '.kategoria-cipy'],
            demo: { klik: '.kategoria-cip:not([data-kategoria=""])', kategoria: true, spat: '.kategoria-cip[data-kategoria=""]', pod: 260 },
            text: () => 'Kategóriami si recepty roztriedíš, napríklad na polievky alebo dezerty. Všetko ťa vráti späť.' },
        // recept s fotkou, výživou a surovinami vyberie vyberRecept(), aby bolo čo ukázať
        { kapitola: 'recept', ciel: ['.recipe-row[data-prehliadka="recept"]', '.recipe-row[data-prehliadka="recept"]'], tukni: true, okno: true,
            text: () => ukazkovyRecept
                ? 'Takto vyzerá recept. Zatiaľ tu žiadny nie je, tak som pripravila ukážku. Ťukni naň a pozrieme sa dovnútra.'
                : 'Toto je recept. Ťukni naň a pozrieme sa dovnútra.' },
        { vOkne: true, volitelne: true, ciel: ['#viewRecipeGallery', '#viewRecipeGallery'],
            text: () => 'Hore sú fotky jedla. Keď ich je viac, prepneš si ich šípkami.' + (nastavenia.pozeratel ? '' : ' Novú fotku pridáš, keď jedlo uvaríte.') },
        { vOkne: true, ciel: ['#viewRecipeUdaje', '#viewRecipeUdaje'],
            text: () => 'Tu vidíš kategóriu, ako dlho trvá príprava, pre koľko osôb je recept a kedy ste ho naposledy varili.' },
        { vOkne: true, volitelne: true, upravy: true, ciel: ['#viewRecipeRating', '#viewRecipeRating'],
            text: () => 'Hviezdičkami dáš receptu známku. Vedľa vidíš, ako chutil ostatným.' },
        { vOkne: true, volitelne: true, ciel: ['#viewRecipeSurovinyWrap', '#viewRecipeSurovinyWrap'], demo: { klik: '#viewServingsPlus', pod: 0 },
            text: () => 'Tu sú suroviny. Plusom a mínusom prepočítaš množstvá na viac alebo menej porcií. Zelený štítok ukáže, keď je surovina v akcii.' },
        { vOkne: true, volitelne: true, ciel: ['#viewRecipeVyziva', '#viewRecipeVyziva'],
            text: () => 'Tu sú výživové hodnoty: kalórie, bielkoviny, sacharidy a tuky. Appka ich sama odhadne zo surovín.' },
        { vOkne: true, volitelne: true, ciel: ['#viewRecipeIngredientsWrap', '#viewRecipeIngredientsWrap'],
            text: () => 'A tu je postup, ako jedlo pripraviť, a poznámky k receptu.' },
        { vOkne: true, ciel: ['.view-mobil-akcie', '.view-pc-akcie-hore'],
            text: () => nastavenia.pozeratel ? 'Hore recept zdieľaš alebo si pozrieš jeho históriu.'
                : 'Hore recept zdieľaš, upravíš alebo si pozrieš jeho históriu.' },
        { vOkne: true, pozeratel: true, zavri: true,
            text: () => 'Recepty pridávajú a upravujú ostatní v rodine. Ty si ich môžeš pozerať, kedykoľvek chceš.' },
        { vOkne: true, volitelne: true, upravy: true, ciel: ['#viewRecipeShoppingBtn', '#viewPcNakup'],
            text: () => 'Týmto tlačidlom pridáš všetky suroviny do nákupného zoznamu.' },
        { vOkne: true, upravy: true, ciel: ['#viewMobilUvarene', '#viewPcUvarene'], zavri: true,
            text: () => 'A keď ste jedlo uvarili, ťukni na Uvarené. Zapíše sa dátum, môžeš pridať fotku, ostatným príde upozornenie a o pár mesiacov ti recept pripomeniem.' },
        { kapitola: 'pridat', upravy: true, ciel: ['.horna-lista-pridat', '.app-bocna-pridat'], tukni: true, okno: true,
            text: () => 'Tu pridáš nový recept. Skús to, ťukni naň.' },
        // 3.19: na telefóne veľké tlačidlo Odfotiť (celé okno svietilo cez celú obrazovku a bublina stála na ňom)
        { vOkne: true, upravy: true, ciel: [['#aiModal.show .ai-odfotit', '#recipeModal.show #aiVyplnitWrap', '.modal.show .modal-body'],
            ['#recipeModal.show #aiVyplnitWrap', '.modal.show .modal-body']], zavri: true,
            text: () => 'Recept môžeš odfotiť z kuchárky alebo z taniera a umelá inteligencia ho vyplní za teba, alebo ho napíšeš ručne. Teraz nič neukladáme, len sa pozeráme.' },
        { kapitola: 'nakup', ciel: ['#spodnaLista [data-lista="nakup"]', '.app-bocna-polozka[onclick="openShoppingModal()"]'], tukni: true, okno: true,
            text: () => 'Tu je nákupný zoznam. Ťukni naň.' },
        { vOkne: true, pozeratel: true, ciel: ['#shoppingList', '#shoppingList'], zavri: true,
            text: () => 'Tu vidíš, čo treba kúpiť. Zoznam spravujú ostatní v rodine a ty ho vidíš hneď, ako niečo pridajú.' },
        { vOkne: true, upravy: true, ciel: ['#shoppingAddInput', '#shoppingAddInput'], demo: { pole: '#shoppingAddInput', text: '2 l mlieko', pod: 230, pridaj: true },
            text: () => 'Sem napíšeš, čo treba kúpiť, aj s množstvom. Skúsim napísať dva litre mlieka a pridám ich na zoznam.' },
        { vOkne: true, upravy: true, ciel: ['#shoppingList .je-ukazka', '#shoppingList .je-ukazka'], demo: { klik: '#shoppingList .je-ukazka .shopping-check', po: 6500 }, zavri: true,
            text: () => 'Mlieko je na zozname aj s množstvom, ceruzkou ho zmeníš. V obchode položku odškrtneš a presunie sa medzi kúpené. '
                + 'Ostatní v rodine vidia zoznam hneď. Toto bola len ukážka, nikomu inému sa neukáže.' },
        { kapitola: 'varecka', ciel: ['#spodnaLista [data-lista="hlas"]', '.app-bocna-asistent'], tukni: true, okno: true, ai: true,
            text: () => 'Tlačidlo AI znamená umelá inteligencia. To som ja, ' + meno + '. Ťukni na mňa.' },
        { vOkne: true, ciel: ['#asistentMikrofon', '#asistentMikrofon'], ai: true,
            text: () => nastavenia.pozeratel
                ? 'Ťukneš na mikrofón a povieš, čo potrebuješ. Nájdem recept, poviem ti, čo v ňom je a kedy ste ho varili, alebo poradím, čo uvariť. Odpoviem aj nahlas.'
                : 'Ťukneš na mikrofón a povieš, čo potrebuješ. Nájdem recept, pridám suroviny do nákupu alebo zapíšem, že ste varili. Odpoviem aj nahlas.' },
        // 3.16: príklady otázok a recepty z kuchárskych webov
        { od: '3.16', vOkne: true, volitelne: true, ciel: ['#asistentModal .asistent-navrhy', '#asistentModal .asistent-navrhy'], ai: true, zavri: true,
            text: () => 'Tu sú príklady, čo sa ma môžeš opýtať. Recept ti nájdem aj na kuchárskych weboch, stačí povedať: nájdi na internete recept na perkelt.' },
        { kapitola: 'ostatne', ciel: ['#spodnaLista [data-lista="viac"]', null], tukni: true, okno: true,
            text: () => 'V ponuke Viac je zvyšok appky. Ťukni na ňu.' },
        { vOkne: true, ciel: ['#viacModal button[onclick="openLetaky()"]', null],
            text: () => 'Tu sú letáky obchodov. Uvidíš, čo je v akcii, a pri receptoch, čo sa oplatí kúpiť.' },
        { od: '3.16', vOkne: true, volitelne: true, ciel: ['#viacModal button[onclick="openObjednane()"]', null], zavri: true,
            text: () => 'Tu si zapíšete jedlo, ktoré ste si objednali domov, napríklad z Woltu. Appka spočíta, koľko ste za mesiac minuli.' },
        { ciel: [null, '.app-bocna-polozka[data-stranka="letaky"]'],
            text: () => 'Vľavo sú letáky obchodov. Uvidíš, čo je v akcii, a pri receptoch, čo sa oplatí kúpiť.' },
        { od: '3.16', ciel: [null, '.app-bocna-polozka[data-stranka="objednane"]'],
            text: () => 'Tu si zapíšete jedlo, ktoré ste si objednali domov, napríklad z Woltu. Appka spočíta, koľko ste za mesiac minuli.' },
        // 3.16: Nastavenia — upozornenia (aj s tlačidlom na zapnutie), odtlačok prsta, jazyk, prehliadka znova
        { od: '3.16', kapitola: 'nastavenia', ciel: ['#spodnaLista [data-lista="viac"]', null], tukni: true, okno: true,
            text: () => 'Nastavenia sú tiež v ponuke Viac. Ťukni na ňu.' },
        { od: '3.16', vOkne: true, ciel: ['#viacModal button[onclick="enablePushNotifications()"]', null], akcia: 'upozornenia',
            text: () => 'Tu zapneš upozornenia. Telefón ti dá vedieť, keď niekto pridá recept, niečo uvarí alebo pridá do nákupu.' },
        { od: '3.16', vOkne: true, ciel: ['#viacModal button[onclick="setupPasskeyFromApp()"]', null],
            text: () => 'Tu si nastavíš prihlásenie odtlačkom prsta alebo tvárou. Potom nemusíš písať heslo.' },
        { od: '3.16', vOkne: true, volitelne: true, ciel: ['#viacModal .viac-jazyk', null],
            text: () => 'Tu si vyberieš jazyk appky, slovenčinu alebo češtinu.' },
        { vOkne: true, ciel: ['#viacModal button[onclick="spustiPrehliadku()"]', null], zavri: true,
            text: () => 'A tu si túto prehliadku kedykoľvek pustíš znova.' },
        { od: '3.16', kapitola: 'nastavenia', ciel: [null, '.app-bocna-nastavenie[onclick="enablePushNotifications()"]'], akcia: 'upozornenia',
            text: () => 'Tu zapneš upozornenia. Prehliadač ti dá vedieť, keď niekto pridá recept, niečo uvarí alebo pridá do nákupu.' },
        { od: '3.16', ciel: [null, '.app-bocna-nastavenie[onclick="setupPasskeyFromApp()"]'],
            text: () => 'Tu si nastavíš prihlásenie odtlačkom prsta alebo tvárou. Potom nemusíš písať heslo.' },
        { od: '3.16', ciel: [null, '.app-bocna-jazyk'],
            text: () => 'Tu si vyberieš jazyk appky, slovenčinu alebo češtinu.' },
        { ciel: [null, '.app-bocna-nastavenie[onclick="spustiPrehliadku()"]'],
            text: () => 'A tu dole si túto prehliadku kedykoľvek pustíš znova.' },
    ];
    // Kroky bez „kapitola" patria do tej istej časti ako krok pred nimi (3.15)
    KROKY.reduce((akt, k) => (k.pozdrav ? akt : (k.kapitola = k.kapitola || akt)), null);

    /*
     * Časti sprievodcu (3.15). Pri prvom otvorení idú za sebou a po každej sa dá prestať („Stačilo"),
     * cez Viac → Prehliadka appky si človek vyberie, ktorú časť chce vidieť. Prejdené časti si appka
     * pamätá (users.prehliadka_kapitoly), nabudúce pokračuje od prvej neprejdenej.
     * Rovnaké id má PREHLIADKA_KAPITOLY v includes/functions.php (kontroluje testy/prehliadka.php).
     */
    const KAPITOLY = [
        { id: 'hladanie', ikona: 'bi-search', nazov: () => 'Hľadanie receptov' },
        { id: 'recept', ikona: 'bi-journal-text', nazov: () => 'Recept' },
        { id: 'pridat', ikona: 'bi-plus-circle', nazov: () => 'Pridať recept' },
        { id: 'nakup', ikona: 'bi-cart3', nazov: () => 'Nákupný zoznam' },
        { id: 'varecka', ikona: 'bi-stars', nazov: () => meno },
        { id: 'ostatne', ikona: 'bi-newspaper', nazov: () => 'Letáky a objednané jedlo' },
        { id: 'nastavenia', ikona: 'bi-gear', nazov: () => 'Nastavenia' }, // 3.16
    ];
    const hotove = new Set(Array.isArray(nastavenia.kapitoly) ? nastavenia.kapitoly : []);

    /*
     * Novinky (3.17): kto videl sprievodcu pred verziou PREHLIADKA_OBSAH, tomu sa raz ukážu len kroky s novším od.
     * Kto sprievodcu prešiel pred 3.16, nemá v účte verziu — videl obsah 3.15 (ZAKLAD).
     */
    const PREHLIADKA_OBSAH = '3.16'; // rovnaké v includes/functions.php, = najnovšie od v KROKY
    const PREHLIADKA_ZAKLAD = '3.15';
    /** '3.9' < '3.16' (po číslach, nie ako text). */
    const porovnajVerzie = (a, b) => {
        const x = String(a).split('.').map(Number);
        const y = String(b).split('.').map(Number);
        for (let i = 0; i < Math.max(x.length, y.length); i++) {
            if ((x[i] || 0) !== (y[i] || 0)) return (x[i] || 0) < (y[i] || 0) ? -1 : 1;
        }
        return 0;
    };
    const videnaVerzia = () => nastavenia.verzia || PREHLIADKA_ZAKLAD;
    const UVOD_NOVINKY = { uvod: true, novinky: true, nehovor: true,
        text: () => 'V appke pribudlo niečo nové. ' + meno + ' ti to ukáže, zaberie to chvíľu. Zapni si zvuk.' };
    const KONIEC_NOVINKY = { koniec: true, text: () => 'To je všetko nové. Dobrú chuť!' };

    // Kroky, ktoré sa skladajú podľa toho, ako sprievodca beží (3.15)
    const UVOD = { uvod: true, nehovor: true, text: () => meno + ' ti ukáže, čo kde v appke nájdeš. Bude pri tom hovoriť, tak si zapni zvuk. '
        + 'Je to niekoľko krátkych častí, po každej môžeš prestať.' };
    const uvodPokracuj = (dalsia) => ({ uvod: true, pokracuj: true, nehovor: true,
        text: () => 'Minule sme spolu prešli časť appky. Ďalej je: ' + dalsia.nazov() + '. Zapni si zvuk.' });
    const MENU = { menu: true, nehovor: true, text: () => 'Čo ti mám ukázať? Vyber si časť appky.' };
    const predel = (hotova, dalsia) => ({ predel: true, hotova: hotova.id,
        text: () => 'Výborne, táto časť je hotová. Ďalšia časť: ' + dalsia.nazov() + '. Pokračujeme?' });
    const koniecCelej = (hotova) => ({ koniec: true, hotova: hotova.id,
        text: () => nastavenia.ai ? 'Hotovo, teraz už vieš všetko podstatné. Dobrú chuť! A keď niečo nebudeš vedieť, opýtaj sa ma.'
            : 'Hotovo, teraz už vieš všetko podstatné. Dobrú chuť!' });
    const koniecCasti = (hotova) => ({ koniec: true, jedna: true, hotova: hotova.id,
        text: () => 'Hotovo, túto časť už poznáš.' });

    /*
     * Režim ladenia (3.18): záznam o každom kroku — čo sprievodca hľadal, čo našiel, kde to bolo, kam dal
     * svetlo a bublinu, ako sa to potom posúvalo a prečo krok preskočil. Na obrazovke je navyše tyrkysový
     * obrys skutočného prvku (svetlo môže byť inde) a tlačidlo Záznam (Kopírovať / Zdieľať).
     * Zapne sa adresou ?prehliadka=ladenie alebo v ponuke Prehliadka appky (len admin), pamätá si ho zariadenie.
     * Vypne sa ?prehliadka=normal alebo tým istým tlačidlom.
     */
    const ladenie = (function initLadenie() {
        let zapnute = false;
        try {
            const q = new URLSearchParams(location.search).get('prehliadka');
            if (q === 'ladenie') localStorage.setItem('prehliadkaLadenie', '1');
            if (q === 'normal') localStorage.removeItem('prehliadkaLadenie');
            zapnute = localStorage.getItem('prehliadkaLadenie') === '1';
        } catch (err) { /* súkromný režim */ }
        const zaznam = [];
        let start = performance.now();
        let polohy = { krok: -1, kluc: '', pocet: 0 };
        let obrys = null;
        let tlacidlo = null;
        let panel = null;
        const cislo = (x) => Math.round(x);
        const prvok = (el) => {
            if (!el) return '—';
            const triedy = Array.from(el.classList || []).filter((t) => !/^(d-|m[tbsexy]?-|p[tbsexy]?-|btn-sm|small)/.test(t)).slice(0, 3);
            return el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + (triedy.length ? '.' + triedy.join('.') : '');
        };
        const obdlznik = (b) => (b ? cislo(b.left) + ',' + cislo(b.top) + ' ' + cislo(b.width) + '×' + cislo(b.height) : '—');
        const obrazovka = () => {
            const vv = window.visualViewport;
            return window.innerWidth + '×' + window.innerHeight
                + (vv ? ' vv ' + cislo(vv.width) + '×' + cislo(vv.height) + (vv.offsetTop ? ' +' + cislo(vv.offsetTop) : '') : '')
                + ' scroll ' + cislo(window.scrollY);
        };
        function zapis(...casti) {
            if (!zapnute) return;
            const riadok = ((performance.now() - start) / 1000).toFixed(2) + 's ' + casti.join(' ');
            zaznam.push(riadok);
            if (zaznam.length > 3000) zaznam.splice(0, zaznam.length - 3000);
            try { console.log('[prehliadka]', riadok); } catch (err) { /* nič */ }
            if (tlacidlo) tlacidlo.querySelector('span').textContent = String(zaznam.length);
        }
        const udalosti = {
            resize: () => zapis('OBRAZOVKA', obrazovka()),
            vv: () => zapis('VIEWPORT', obrazovka()),
            fokus: (e) => {
                if (e.target.matches && e.target.matches('input, textarea, select')) zapis('FOKUS', prvok(e.target), '(klávesnica?)', obrazovka());
            },
            okno: (e) => zapis('OKNO', e.type.replace('.bs.modal', ''), '#' + (e.target.id || '?'), obrazovka()),
        };
        function zaciatok(rezim, vrstva) {
            if (!zapnute) return;
            zaznam.length = 0;
            start = performance.now();
            polohy = { krok: -1, kluc: '', pocet: 0 };
            const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
            zapis('ZAČIATOK', rezim, '| verzia', (document.querySelector('script[src^="script.js"]')?.getAttribute('src') || '?'));
            zapis('ZARIADENIE', navigator.userAgent);
            zapis('ZARIADENIE', 'obrazovka', obrazovka(), 'dpr', window.devicePixelRatio, standalone ? 'appka na ploche' : 'prehliadač',
                'telefón-rozloženie', window.matchMedia('(max-width: 767.98px)').matches ? 'áno' : 'nie');
            window.addEventListener('resize', udalosti.resize);
            window.visualViewport?.addEventListener('resize', udalosti.vv);
            document.addEventListener('focusin', udalosti.fokus, true);
            ['show.bs.modal', 'shown.bs.modal', 'hide.bs.modal', 'hidden.bs.modal'].forEach((u) => document.addEventListener(u, udalosti.okno));
            obrys = document.createElement('div');
            obrys.className = 'prehliadka-ladenie-obrys';
            obrys.innerHTML = '<span></span>';
            tlacidlo = document.createElement('button');
            tlacidlo.type = 'button';
            tlacidlo.className = 'prehliadka-ladenie-tlacidlo';
            tlacidlo.setAttribute('aria-label', 'Záznam sprievodcu');
            tlacidlo.innerHTML = '<i class="bi bi-bug" aria-hidden="true"></i><span>0</span>';
            tlacidlo.addEventListener('click', () => ukazPanel(true));
            vrstva.append(obrys, tlacidlo);
        }
        function koniec() {
            if (!zapnute) return;
            zapis('KONIEC', obrazovka());
            window.removeEventListener('resize', udalosti.resize);
            window.visualViewport?.removeEventListener('resize', udalosti.vv);
            document.removeEventListener('focusin', udalosti.fokus, true);
            ['show.bs.modal', 'shown.bs.modal', 'hide.bs.modal', 'hidden.bs.modal'].forEach((u) => document.removeEventListener(u, udalosti.okno));
            obrys = null;
            tlacidlo = null;
            ukazPanel(false);
        }
        /** Poloha cieľa, svetla a bubliny — zapíše sa pri prvom zobrazení kroku a pri každej zmene (posun = skákanie). */
        function poloha(index, el, b, svetlo, bublina, strana) {
            if (!zapnute) return;
            if (obrys) {
                obrys.hidden = !b;
                if (b) {
                    Object.assign(obrys.style, { top: b.top + 'px', left: b.left + 'px', width: b.width + 'px', height: b.height + 'px' });
                    obrys.querySelector('span').textContent = String(index + 1);
                }
            }
            const kluc = obdlznik(b) + '|' + obdlznik(svetlo) + '|' + (bublina ? cislo(bublina.top) + ',' + cislo(bublina.left) + ',' + cislo(bublina.height) : '') + '|' + strana;
            if (polohy.krok === index && polohy.kluc === kluc) return;
            const prvyRaz = polohy.krok !== index;
            polohy = { krok: index, kluc, pocet: prvyRaz ? 0 : polohy.pocet + 1 };
            if (polohy.pocet > 40) return; // nekonečné skákanie — stačí vedieť, že trvá
            zapis(prvyRaz ? 'POLOHA' : 'POSUN#' + polohy.pocet, 'krok', index + 1, 'cieľ', obdlznik(b), 'svetlo', obdlznik(svetlo),
                'bublina', bublina ? cislo(bublina.left) + ',' + cislo(bublina.top) + ' v' + cislo(bublina.height) : 'v strede', strana || '',
                polohy.pocet === 40 ? '(ďalšie posuny sa nezapisujú)' : '');
        }
        function ukazPanel(otvor) {
            if (!otvor) {
                if (!zaznam.length) return;
            }
            panel?.remove();
            panel = document.createElement('div');
            panel.className = 'prehliadka-ladenie-panel';
            panel.setAttribute('role', 'dialog');
            panel.setAttribute('aria-label', 'Ladenie sprievodcu');
            panel.innerHTML = '<div class="prehliadka-ladenie-hlava"><strong>Ladenie sprievodcu</strong><span></span></div>'
                + '<textarea readonly spellcheck="false"></textarea>'
                + '<div class="prehliadka-ladenie-tlacidla"><button type="button" class="btn btn-primary" data-akcia="kopiruj">Kopírovať</button>'
                + (navigator.share ? '<button type="button" class="btn btn-outline-secondary" data-akcia="zdielaj">Zdieľať</button>' : '')
                + '<button type="button" class="btn btn-outline-secondary" data-akcia="zavri">Zavrieť</button></div>';
            const text = zaznam.join('\n');
            panel.querySelector('textarea').value = text;
            panel.querySelector('.prehliadka-ladenie-hlava span').textContent = zaznam.length + ' riadkov';
            panel.addEventListener('click', (e) => {
                const akcia = e.target.closest('[data-akcia]')?.dataset.akcia;
                if (akcia === 'zavri') { panel.remove(); panel = null; }
                if (akcia === 'zdielaj') navigator.share({ title: 'Ladenie sprievodcu', text }).catch(() => { /* zrušené */ });
                if (akcia === 'kopiruj') {
                    const pole = panel.querySelector('textarea');
                    const hotovo = () => { e.target.textContent = 'Skopírované'; };
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(text).then(hotovo).catch(() => { pole.select(); document.execCommand('copy'); hotovo(); });
                    } else {
                        pole.focus();
                        pole.select();
                        document.execCommand('copy');
                        hotovo();
                    }
                }
            });
            document.body.append(panel);
        }
        return {
            zapnute: () => zapnute,
            prepni() {
                zapnute = !zapnute;
                try {
                    if (zapnute) localStorage.setItem('prehliadkaLadenie', '1');
                    else localStorage.removeItem('prehliadkaLadenie');
                } catch (err) { /* nič */ }
            },
            zapis, prvok, obdlznik, obrazovka, zaciatok, koniec, poloha,
        };
    })();
    /** Krátky popis kroku do záznamu: poradie v KROKY, časť, typ a selektor. */
    const popisKroku = (k) => {
        if (!k) return '—';
        const typ = k.uvod ? 'úvod' : k.menu ? 'ponuka' : k.predel ? 'predel' : k.koniec ? 'koniec' : k.pozdrav ? 'pozdrav' : '';
        const sel = k.ciel ? JSON.stringify(selektor(k)) : '(v strede)';
        return (KROKY.includes(k) ? '#' + (KROKY.indexOf(k) + 1) + ' ' : '') + (k.kapitola || typ)
            + (k.vOkne ? ' [v okne]' : '') + (k.tukni ? ' [ťukni]' : '') + (k.volitelne ? ' [voliteľný]' : '') + ' ' + sel;
    };

    /*
     * Tlačidlo v bubline, ktoré rovno niečo zapne (3.16, krok.akcia). Ukáže sa, len keď to má zmysel
     * (treba); kým je vidno, krok nejde ďalej sám — človek sa rozhodne a ťukne Ďalej.
     */
    const AKCIE = {
        upozornenia: {
            text: 'Zapnúť upozornenia',
            ikona: 'bi-bell',
            treba: () => typeof enablePushNotifications === 'function' && 'serviceWorker' in navigator && 'PushManager' in window
                && 'Notification' in window && Notification.permission === 'default',
            spusti: () => enablePushNotifications(),
        },
    };
    const akciaKroku = (krok) => (krok.akcia && AKCIE[krok.akcia] && AKCIE[krok.akcia].treba() ? AKCIE[krok.akcia] : null);

    const AUTO_PAUZA = 1300; // po dohovorení chvíľu počkať, kým ide ďalší krok
    // iPhone/iPad (3.7): zvuk spoľahlivo pustí len ťuknutie tesne pred ním — prvý krok čaká na ▶ Pustiť,
    // potom už ide sám. Android a PC začnú hovoriť hneď po Začať.
    const jeIOS = /iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    let cakaNaPlay = false;

    let kroky = [];
    let index = 0;
    let vrstva = null;
    let blok = null;
    let svetlo = null;
    let ruka = null;
    let bublina = null;
    let aktivny = null;
    let hlasZapnuty = false; // po ťuknutí na Začať (iPhone pustí zvuk až po ťuknutí)
    let pauza = false;
    let token = 0;           // číslo zobrazenia kroku — staré časovače a dohovorenia sa ignorujú
    let casovace = [];
    let cakaNaOkno = null;
    // Kým sa okno otvára alebo zatvára, ďalšie ťuknutie sa ignoruje (3.8). Dvojité ťuknutie predtým
    // posunulo sprievodcu o dva kroky a ten potom zvýrazňoval veci z iného okna.
    let prechod = false;
    let stavKroku = { hovori: false, demo: false, pridane: false };
    let novinkyRezim = false;   // 3.17: beží len Novinky (pri skončení sa zapíše videná verzia)
    let ukazkovyRecept = false; // 3.16: v appke nie je recept — sprievodca ukáže ukážkový (len na obrazovke)
    let strazca = null;      // pravidelná kontrola polohy (3.8): cieľ sa posunie aj bez scrollu (fotka, písmo, prekreslenie)
    let poslednaPoloha = '';

    const cas = (f, ms) => { const t = setTimeout(f, ms); casovace.push(t); return t; };
    const zrusCasovace = () => { casovace.forEach(clearTimeout); casovace = []; };

    function povedz(text, naKoniec) {
        if (!hlasZapnuty) {
            naKoniec(false);
            return;
        }
        if (asistent) {
            asistent.povedz(text, naKoniec, ladenie.zapnute() ? (...casti) => ladenie.zapis('  hlas', ...casti) : null);
        } else if ('speechSynthesis' in window && typeof SpeechSynthesisUtterance === 'function') {
            speechSynthesis.cancel();
            const rec = new SpeechSynthesisUtterance(text);
            rec.lang = window.APP_JAZYK_KOD || 'sk-SK';
            rec.onend = () => naKoniec(true);
            rec.onerror = () => naKoniec(false);
            speechSynthesis.speak(rec);
        } else {
            naKoniec(false);
        }
    }
    function stichni() {
        if (asistent) asistent.prestan();
        else if ('speechSynthesis' in window) speechSynthesis.cancel();
    }

    const selektor = (krok) => krok.ciel ? krok.ciel[telefon() ? 0 : 1] : undefined;
    const otvoreneOkno = () => document.querySelector('.modal.show');

    /** Prvý viditeľný prvok pre selektor kroku (aj pre pole náhradných selektorov). */
    function najdi(sel) {
        for (const jeden of [].concat(sel || [])) {
            const el = Array.from(document.querySelectorAll(jeden)).find(viditelny);
            if (el) return el;
        }
        return null;
    }

    function cielKroku(krok) {
        const sel = selektor(krok);
        if (!sel) return null;
        const el = najdi(sel);
        if (el) return el;
        return krok.vOkne ? otvoreneOkno()?.querySelector('.modal-content') || null : null;
    }

    const maCiel = (krok) => !!selektor(krok) && !!najdi(selektor(krok));

    /*
     * Viditeľná časť obrazovky pre cieľ (3.8): v okne len posuvná časť okna (bez hlavičky a pätičky
     * s tlačidlami Do nákupu / Uvarené), na stránke bez hornej lišty a spodnej lišty na telefóne.
     * Svetlo sa do nej oreže a cieľ sa do nej posunie — predtým svetlo zasahovalo aj pod pätičku.
     */
    function oblast(el) {
        const plna = { top: 0, left: 0, right: window.innerWidth, bottom: window.innerHeight, posuvna: null };
        if (!el || el.closest('.spodna-lista, .horna-lista, .app-bocna, .modal-header, .modal-footer')) return plna;
        const telo = el.closest('.modal-body');
        if (telo && telo !== el) {
            const o = telo.getBoundingClientRect();
            return { top: Math.max(0, o.top), left: Math.max(0, o.left), right: Math.min(window.innerWidth, o.right),
                bottom: Math.min(window.innerHeight, o.bottom), posuvna: telo };
        }
        if (el.closest('.modal')) return plna;
        const vysledok = { ...plna, posuvna: window };
        const horna = document.querySelector('.horna-lista');
        if (horna && viditelny(horna)) vysledok.top = Math.max(vysledok.top, horna.getBoundingClientRect().bottom);
        const spodna = document.getElementById('spodnaLista');
        if (spodna && viditelny(spodna)) vysledok.bottom = Math.min(vysledok.bottom, spodna.getBoundingClientRect().top);
        return vysledok;
    }

    /** Posunie cieľ do viditeľnej časti (aj s okrajom pre svetlo). stred = na stránke do stredu. */
    function ukazCiel(el, stred) {
        const o = oblast(el);
        if (!el || !o.posuvna) return;
        const r = el.getBoundingClientRect();
        const okraj = 20;
        const vyska = o.bottom - o.top;
        let posun = 0;
        if (stred) {
            posun = r.top + r.height / 2 - (o.top + vyska / 2);
            if (r.height > vyska - 2 * okraj) posun = r.top - o.top - okraj; // vysoký cieľ: hore, nech je vidno začiatok
        } else if (r.top < o.top + okraj) {
            posun = r.top - o.top - okraj;
        } else if (r.bottom > o.bottom - okraj) {
            posun = Math.min(r.bottom - o.bottom + okraj, r.top - o.top - okraj); // začiatok cieľa ostane vidno
        }
        if (Math.abs(posun) < 2) return;
        if (o.posuvna === window) window.scrollBy({ top: posun, behavior: 'instant' });
        else o.posuvna.scrollTop += posun;
    }

    /**
     * Pole s ukážkou na stránke trochu pod stred, aby nad ním bola bublina a pod ním výsledky.
     * 3.19: okamžite — Bootstrap má scroll-behavior: smooth, stránka sa posúvala 0,4 s a svetlo ju dobiehalo.
     */
    function posunNaUkazku(el) {
        window.scrollTo({ top: Math.max(0, window.scrollY + el.getBoundingClientRect().top - window.innerHeight * 0.38), behavior: 'instant' });
    }

    /** Po otvorení okna: kroky v ňom, ktoré tento recept nemá (napr. bez fotky), sa vynechajú — aj z počítadla. */
    function vynechajChybajuce(od) {
        let i = od;
        while (kroky[i] && kroky[i].vOkne) {
            if (kroky[i].volitelne && !maCiel(kroky[i])) {
                ladenie.zapis('VYNECHANÝ', popisKroku(kroky[i]), '— v otvorenom okne nie je');
                kroky.splice(i, 1);
            }
            else i++;
        }
    }

    /** Ukážka kategórií (3.8): kategória s najviac receptami — prvá v poradí mohla byť prázdna a svetlo svietilo na nič. */
    function kategoriaSReceptami() {
        const pocty = {};
        document.querySelectorAll('.recipe-row').forEach((el) => {
            let r = {};
            try { r = JSON.parse(el.dataset.payload || '{}'); } catch (err) { /* poškodené údaje karty */ }
            if (r.category) pocty[r.category] = (pocty[r.category] || 0) + 1;
        });
        const cipy = Array.from(document.querySelectorAll('.kategoria-cip:not([data-kategoria=""])')).filter(viditelny);
        let najlepsi = null;
        cipy.forEach((cip) => {
            const n = pocty[cip.dataset.kategoria] || 0;
            if (n > 0 && (!najlepsi || n > (pocty[najlepsi.dataset.kategoria] || 0))) najlepsi = cip;
        });
        return najlepsi || cipy[0] || null;
    }

    /*
     * Ukážkový recept (3.16): v appke bez receptov by časť Recept nemala čo ukázať. Karta aj náhľad sú len
     * na obrazovke (nič sa neukladá ani neposiela na server) a po skončení sprievodcu zmiznú.
     */
    function pridajUkazkovyRecept() {
        const telo = document.getElementById('recipeTableBody');
        if (!telo || telo.querySelector('.recipe-row')) return;
        const p = (text) => preloz(text);
        const data = {
            id: 0, name: p('Palacinky'), lastMadeDate: null, url: '', prep_time: 30, servings: 4, category: '', categoryLabel: '',
            imagePath: '', photos: [], badgeText: p('Ešte nikdy — skús to!'), badgeClass: 'text-bg-success', createdBy: meno, vyziva: null,
            suroviny: [
                { nazov: p('Múka hladká'), mnozstvo: 250, jednotka: 'g', poznamka: '' },
                { nazov: p('Mlieko'), mnozstvo: 500, jednotka: 'ml', poznamka: '' },
                { nazov: p('Vajcia'), mnozstvo: 2, jednotka: 'ks', poznamka: '' },
                { nazov: p('Soľ'), mnozstvo: 1, jednotka: 'štipka', poznamka: '' },
            ],
            ingredients: [p('1. Múku, mlieko, vajcia a soľ vymiešaj na hladké cesto.'),
                p('2. Na rozpálenej panvici s kvapkou oleja peč tenké palacinky z oboch strán.'),
                p('3. Natri ich lekvárom a zroluj.')].join('\n'),
        };
        const karta = document.createElement('div');
        karta.className = 'recipe-card recipe-row je-ukazka-receptu';
        Object.assign(karta.dataset, { recipeId: '0', payload: JSON.stringify(data), searchName: 'palacinky',
            searchIngredients: 'muka hladka mlieko vajcia sol', category: '', prepTime: '30', lastMade: '' });
        karta.innerHTML = '<div class="recipe-card-media"><div class="recipe-card-img-placeholder"><i class="bi bi-egg-fried"></i></div></div>'
            + '<div class="recipe-card-body"><div class="recipe-card-title-row"><span class="recipe-card-title" role="button" tabindex="0"></span></div>'
            + '<div class="mb-2"><span class="badge text-bg-success"></span></div>'
            + '<div class="d-flex flex-wrap gap-1 mb-2 recipe-card-meta"><span class="badge bg-body-secondary text-secondary-emphasis border small px-2 py-1">'
            + '<i class="bi bi-clock me-1"></i>30 min</span></div>'
            + '<div class="text-secondary small mb-2 recipe-card-autor"></div></div>';
        karta.querySelector('.recipe-card-title').textContent = data.name;
        karta.querySelector('.badge').textContent = data.badgeText;
        karta.querySelector('.recipe-card-autor').textContent = p('Ukážka, nikde sa neuloží');
        telo.querySelector('.recipes-grid-empty')?.setAttribute('hidden', '');
        telo.prepend(karta);
        ukazkovyRecept = true;
    }
    function odstranUkazkovyRecept() {
        if (!ukazkovyRecept) return;
        ukazkovyRecept = false;
        document.querySelector('.je-ukazka-receptu')?.remove();
        document.querySelector('#recipeTableBody .recipes-grid-empty')?.removeAttribute('hidden');
    }

    /** Recept na ukážku: s fotkou, výživou a surovinami (karta dostane data-prehliadka="recept"). */
    function vyberRecept() {
        pridajUkazkovyRecept(); // 3.16: appka bez receptov
        document.querySelectorAll('.recipe-row[data-prehliadka]').forEach((el) => el.removeAttribute('data-prehliadka'));
        let najlepsi = null;
        let najSkore = -1;
        Array.from(document.querySelectorAll('.recipe-row')).filter(viditelny).slice(0, 80).forEach((el) => {
            let r = {};
            try { r = JSON.parse(el.dataset.payload || '{}'); } catch (err) { /* poškodené údaje karty */ }
            const skore = (el.querySelector('.recipe-card-img') ? 4 : 0) + (r.vyziva ? 3 : 0)
                + ((r.suroviny || []).length ? 3 : 0) + (r.prep_time ? 1 : 0) + (r.ingredients ? 1 : 0) + (r.servings ? 1 : 0);
            if (skore > najSkore) {
                najlepsi = el;
                najSkore = skore;
            }
        });
        najlepsi?.setAttribute('data-prehliadka', 'recept');
    }

    /** Kroky pre toto zariadenie: bez cieľa na tomto zariadení preč, bez AI bez krokov asistenta. */
    function vyberKroky() {
        const vysledok = [];
        let bezOkna = false;
        const vynechaj = (k, dovod) => ladenie.zapis('VYNECHANÝ', popisKroku(k), '—', dovod); // 3.18
        KROKY.forEach((k) => {
            if (k.ai && !nastavenia.ai) return vynechaj(k, 'bez AI');
            if (nastavenia.pozeratel ? k.upravy : k.pozeratel) return vynechaj(k, 'rola'); // pozerateľ (3.8) nič nepridáva ani neupravuje
            if (k.vOkne) {
                if (!bezOkna && selektor(k) !== null) vysledok.push(k);
                else vynechaj(k, bezOkna ? 'jeho okno sa neotvorí' : 'nie je na tomto zariadení');
                return;
            }
            bezOkna = false;
            if (k.ciel && (selektor(k) === null || !cielKroku(k))) {
                if (k.okno) bezOkna = true; // ani kroky v jeho okne
                return vynechaj(k, selektor(k) === null ? 'nie je na tomto zariadení' : 'prvok nie je na stránke alebo nie je vidno');
            }
            vysledok.push(k);
        });
        return vysledok;
    }

    /* ---------- Časti sprievodcu (3.15) ---------- */
    let poKapitolach = {}; // id časti → jej kroky na tomto zariadení
    let pozdrav = null;

    /** Kroky pre toto zariadenie rozdelené po častiach. Časť bez krokov (napr. pozerateľ a Pridať) sa neukáže. */
    function pripravKapitoly() {
        poKapitolach = {};
        pozdrav = null;
        vyberKroky().forEach((k) => {
            if (k.pozdrav) pozdrav = k;
            else (poKapitolach[k.kapitola] = poKapitolach[k.kapitola] || []).push(k);
        });
    }
    const dostupne = () => KAPITOLY.filter((k) => (poKapitolach[k.id] || []).length);
    const neprejdene = () => dostupne().filter((k) => !hotove.has(k.id));
    const vsetkoHotove = () => dostupne().every((k) => hotove.has(k.id));

    /**
     * Novinky (3.17): kroky s od novším ako videná verzia, v poradí častí. Ku kroku v okne patrí aj krok,
     * ktorým sa okno otvára (ťuknutie), inak by nebolo kde ho ukázať.
     */
    function novinkyKroky() {
        const zaklad = videnaVerzia();
        const vysledok = [];
        dostupne().forEach((cast) => {
            const zoznam = poKapitolach[cast.id];
            zoznam.forEach((k, i) => {
                if (!k.od || porovnajVerzie(k.od, zaklad) <= 0) return;
                if (k.vOkne) {
                    let j = i;
                    while (j > 0 && zoznam[j].vOkne) j--;
                    if (!zoznam[j].vOkne && !vysledok.includes(zoznam[j])) vysledok.push(zoznam[j]);
                }
                if (!vysledok.includes(k)) vysledok.push(k);
            });
        });
        return vysledok;
    }
    const novinkyKluc = () => String(nastavenia.pouzivatel || 1) + ':' + PREHLIADKA_OBSAH;
    /** Novinky videl (alebo celého sprievodcu) — v zariadení, aby sa offline neukázali znova. */
    function zapamatajNovinky() {
        nastavenia.verzia = PREHLIADKA_OBSAH;
        try { localStorage.setItem('prehliadkaNovinky', novinkyKluc()); } catch (err) { /* súkromný režim */ }
    }

    /** Viac častí za sebou: medzi nimi Stačilo / Pokračovať, na konci záver. */
    function zaSebou(casti, sPozdravom) {
        const zoznam = sPozdravom && pozdrav ? [pozdrav] : [];
        casti.forEach((k, i) => {
            zoznam.push(...poKapitolach[k.id], casti[i + 1] ? predel(k, casti[i + 1]) : koniecCelej(k));
        });
        return zoznam;
    }

    /** Zapamätať v zariadení, že sa sprievodca už sám neukáže (offline kópia stránky). */
    function zapamataj() {
        nastavenia.ukazat = false;
        if (vsetkoHotove()) zapamatajNovinky(); // 3.17: videl všetko, aj nové kroky
        try { localStorage.setItem('prehliadkaHotova', String(nastavenia.pouzivatel || 1)); } catch (err) { /* súkromný režim */ }
    }

    /** Prejdené časti a stav na server (ponuknuta / priebeh / zatvorena / hotova — includes/functions.php). */
    function posliStav(stav) {
        const formData = new FormData();
        formData.append('action', 'prehliadka_stav');
        formData.append('stav', stav);
        formData.append('kapitoly', Array.from(hotove).join(','));
        formData.append('csrf_token', csrfToken());
        fetch('index.php', { method: 'POST', body: formData })
            .then((r) => r.json())
            .then((d) => { if (d && d.success && d.ukazat === false) zapamataj(); })
            .catch(() => { /* bez internetu — skúsi sa pri ďalšej časti */ });
    }

    /** Ťuknutie na Začať, Pokračovať alebo časť v ponuke: od teraz môže hovoriť (iPhone až po ▶ Pustiť). */
    function zacni(zoznam) {
        if (!hlasZapnuty) {
            if (jeIOS) cakaNaPlay = true;
            else hlasZapnuty = true;
        }
        kroky = zoznam;
        ukaz(1);
    }

    /** Ponuka častí (Viac → Prehliadka appky): veľké tlačidlá, prejdené s fajkou. */
    function vykresliMenu() {
        const obal = bublina.querySelector('.prehliadka-kapitoly');
        obal.innerHTML = '';
        const casti = dostupne();
        const zostava = neprejdene();
        const rozpracovana = zostava.length > 0 && zostava.length < casti.length;
        const tlacidlo = (hlavne, ikona, text, prejdena, akcia) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn prehliadka-kapitola' + (hlavne ? ' btn-primary' : '') + (prejdena ? ' je-prejdena' : '');
            btn.innerHTML = '<i class="bi ' + ikona + '" aria-hidden="true"></i><span class="prehliadka-kapitola-nazov"></span>'
                + (prejdena ? '<i class="bi bi-check-circle-fill prehliadka-kapitola-fajka" aria-hidden="true"></i><span class="visually-hidden">prejdené</span>' : '');
            btn.querySelector('.prehliadka-kapitola-nazov').textContent = text;
            btn.addEventListener('click', akcia);
            obal.append(btn);
        };
        if (rozpracovana) {
            tlacidlo(true, 'bi-play-fill', 'Pokračovať: ' + zostava[0].nazov(), false, () => zacni([MENU, ...zaSebou(zostava, false)]));
        }
        tlacidlo(!rozpracovana, 'bi-collection-play', 'Celá prehliadka', false, () => zacni([MENU, ...zaSebou(casti, true)]));
        casti.forEach((k) => tlacidlo(false, k.ikona, k.nazov(), hotove.has(k.id),
            () => zacni([MENU, ...poKapitolach[k.id], koniecCasti(k)])));
        if (window.APP_IS_ADMIN) { // 3.18: režim ladenia (záznam o krokoch na kopírovanie)
            tlacidlo(false, 'bi-bug', ladenie.zapnute() ? 'Ladenie: zapnuté' : 'Ladenie: vypnuté', false, () => {
                ladenie.prepni();
                skonci();
                spusti('menu');
            });
        }
    }

    function vytvor() {
        vrstva = document.createElement('div');
        vrstva.className = 'prehliadka';
        vrstva.setAttribute('role', 'dialog');
        vrstva.setAttribute('aria-modal', 'true');
        vrstva.setAttribute('aria-label', 'Prehliadka appky');
        blok = document.createElement('div');
        blok.className = 'prehliadka-blok';
        svetlo = document.createElement('div');
        svetlo.className = 'prehliadka-svetlo';
        ruka = document.createElement('div');
        ruka.className = 'prehliadka-ruka';
        ruka.innerHTML = '<i class="bi bi-hand-index-thumb-fill" aria-hidden="true"></i>';
        bublina = document.createElement('div');
        bublina.className = 'prehliadka-bublina';
        bublina.innerHTML = '<div class="prehliadka-postup" aria-hidden="true"><span></span></div>'
            + '<div class="prehliadka-hlava"><span class="prehliadka-avatar" aria-hidden="true"><i class="bi bi-stars"></i></span>'
            + '<span class="prehliadka-kto"><strong class="prehliadka-meno"></strong><span class="prehliadka-krok"></span></span>'
            + '<span class="prehliadka-vlny" aria-hidden="true"><i></i><i></i><i></i><i></i></span>'
            + '<button type="button" class="prehliadka-pauza" aria-label="Pozastaviť"><i class="bi bi-pause-fill" aria-hidden="true"></i></button>'
            + '<button type="button" class="prehliadka-zopakuj" aria-label="Povedať znova"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></button></div>'
            + '<div class="prehliadka-hotovo" aria-hidden="true"><i class="bi bi-patch-check-fill"></i></div>'
            + '<p class="prehliadka-text" aria-live="polite"></p>'
            + '<p class="prehliadka-tukni"><i class="bi bi-hand-index-thumb" aria-hidden="true"></i> Ťukni na zvýraznené miesto</p>'
            // 3.22: to isté tlačidlom — z klávesnice alebo ovládania prepínačom sa na zvýraznené miesto nedá dostať
            + '<button type="button" class="btn btn-primary prehliadka-otvorit" hidden>Otvoriť <i class="bi bi-chevron-right" aria-hidden="true"></i></button>'
            + '<button type="button" class="btn btn-primary prehliadka-akcia" hidden></button>'
            + '<div class="prehliadka-kapitoly" hidden></div>'
            + '<div class="prehliadka-tlacidla"><button type="button" class="btn prehliadka-preskocit"></button>'
            + '<button type="button" class="btn prehliadka-spat"><i class="bi bi-chevron-left" aria-hidden="true"></i><span class="visually-hidden">Späť</span></button>'
            + '<button type="button" class="btn prehliadka-druhe" hidden></button>'
            + '<button type="button" class="btn btn-primary prehliadka-dalej"></button></div>';
        bublina.querySelector('.prehliadka-meno').textContent = meno;
        bublina.querySelector('.prehliadka-zopakuj').addEventListener('click', () => {
            hlasZapnuty = true;
            hovorKrok(token);
        });
        bublina.querySelector('.prehliadka-pauza').addEventListener('click', () => nastavPauzu(!pauza));
        bublina.querySelector('.prehliadka-preskocit').addEventListener('click', () => skonci());
        bublina.querySelector('.prehliadka-otvorit').addEventListener('click', () => {
            if (kroky[index].tukni && aktivny && !prechod) tukol();
        });
        bublina.querySelector('.prehliadka-spat').addEventListener('click', () => {
            ladenie.zapis('ŤUKNUTIE', 'Späť', 'na kroku', index + 1); // 3.19
            spat();
        });
        // 3.16: Zapnúť upozornenia a pod. — spustí sa rovno z ťuknutia (prehliadač pýta povolenie len po ťuknutí)
        bublina.querySelector('.prehliadka-akcia').addEventListener('click', (e) => {
            const akcia = akciaKroku(kroky[index]);
            if (!akcia || prechod) return;
            const btn = e.currentTarget;
            const moj = token;
            btn.disabled = true;
            Promise.resolve().then(() => akcia.spusti()).catch(() => { /* chybu ukáže samotná akcia */ }).finally(() => {
                btn.disabled = false;
                if (moj === token) nastavTlacidla(kroky[index]);
            });
        });
        // 3.15: Od začiatku (pri pokračovaní) alebo Iná časť (po jednej časti → späť do ponuky)
        bublina.querySelector('.prehliadka-druhe').addEventListener('click', () => {
            if (prechod) return;
            if (kroky[index].pokracuj) zacni([UVOD, ...zaSebou(dostupne(), true)]);
            else ukaz(0);
        });
        bublina.querySelector('.prehliadka-dalej').addEventListener('click', () => {
            ladenie.zapis('ŤUKNUTIE', cakaNaPlay ? '▶ Pustiť' : 'Ďalej', 'na kroku', index + 1, stavKroku.hovori ? '(hlas ešte hral)' : ''); // 3.19
            if (cakaNaPlay) { // iPhone: ▶ Pustiť — hovoriť začne priamo z tohto ťuknutia
                cakaNaPlay = false;
                hlasZapnuty = true;
                nastavTlacidla(kroky[index]);
                hovorKrok(token);
                return;
            }
            if (kroky[index].uvod) {
                zacni(kroky); // Začať = ťuknutie, od teraz môže hovoriť (iPhone: ďalší krok počká na ▶ Pustiť)
                return;
            }
            dalej();
        });
        // ťuknutie mimo bubliny: pri kroku „ťukni" na zvýraznené miesto ho stlačí, inak nič (aby sa omylom nič nestlačilo)
        blok.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const krok = kroky[index];
            if (!krok.tukni || !aktivny || prechod) return;
            const r = aktivny.getBoundingClientRect();
            const okraj = 12;
            if (e.clientX >= r.left - okraj && e.clientX <= r.right + okraj && e.clientY >= r.top - okraj && e.clientY <= r.bottom + okraj) {
                tukol();
            } else {
                svetlo.classList.remove('je-upozornenie');
                void svetlo.offsetWidth; // znova spustiť animáciu
                svetlo.classList.add('je-upozornenie');
            }
        });
        vrstva.append(blok, svetlo, ruka, bublina);
        document.body.append(vrstva);
        document.body.classList.add('prehliadka-bezi');
        window.addEventListener('resize', poloz);
        window.addEventListener('scroll', poloz, true);
        document.addEventListener('keydown', klavesy, true);
        // Cieľ sa môže posunúť aj bez scrollu a zmeny veľkosti okna (načíta sa fotka alebo písmo, okno sa ešte
        // dosúva, zoznam sa prekreslí) — vtedy by svetlo ostalo na starom mieste. Preto kontrola každých 200 ms.
        poslednaPoloha = '';
        strazca = setInterval(() => {
            if (!vrstva) return;
            const el = aktivny && aktivny.isConnected ? aktivny : null;
            const b = el ? el.getBoundingClientRect() : null;
            const kluc = b ? [b.top, b.left, b.width, b.height].map(Math.round).join(',') : 'nic';
            const poloha = kluc + '|' + bublina.offsetHeight + '|' + window.innerWidth + 'x' + window.innerHeight;
            if (poloha !== poslednaPoloha) {
                poslednaPoloha = poloha;
                poloz();
            }
        }, 200);
    }

    function klavesy(e) {
        if (!vrstva) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            skonci();
        } else if (e.key === 'ArrowRight' && !kroky[index].tukni) {
            dalej();
        } else if (e.key === 'ArrowRight' && aktivny && !prechod) {
            tukol(); // 3.22: pri kroku „ťukni" šípka vpravo stlačí zvýraznené miesto
        } else if (e.key === 'ArrowLeft') {
            spat();
        } else if (e.key === ' ' && document.activeElement === document.body) {
            e.preventDefault();
            nastavPauzu(!pauza);
        }
    }

    function nastavPauzu(nova) {
        pauza = nova;
        bublina.classList.toggle('je-pauza', pauza);
        const btn = bublina.querySelector('.prehliadka-pauza');
        btn.innerHTML = '<i class="bi ' + (pauza ? 'bi-play-fill' : 'bi-pause-fill') + '" aria-hidden="true"></i>';
        btn.setAttribute('aria-label', pauza ? 'Pokračovať' : 'Pozastaviť');
        if (pauza) {
            stichni();
            stavKroku.hovori = false;
            bublina.classList.remove('hovori');
            zrusCasovace();
        } else {
            skusAuto(token); // pokračovať: ďalší krok po krátkej pauze
        }
    }

    /** Používateľ ťukol na zvýraznené miesto: naozaj ho stlačí, pri okne počká, kým sa otvorí. */
    function tukol() {
        if (prechod) return;
        const krok = kroky[index];
        const ciel = aktivny;
        const dalsi = index + 1;
        const moj = token;
        ruka.classList.remove('je-videt');
        const tukZaciatok = performance.now();
        ladenie.zapis('ŤUKOL', ladenie.prvok(ciel), ladenie.obdlznik(ciel?.getBoundingClientRect()));
        if (krok.okno) {
            prechod = true;
            clearTimeout(cakaNaOkno);
            const otvorene = () => {
                clearTimeout(cakaNaOkno);
                document.removeEventListener('shown.bs.modal', otvorene);
                if (moj !== token) return;
                ladenie.zapis('ŤUKOL', 'okno otvorené', '#' + (otvoreneOkno()?.id || '?'), 'po', Math.round(performance.now() - tukZaciatok), 'ms');
                vynechajChybajuce(dalsi);
                setTimeout(() => { if (moj === token) ukaz(dalsi); }, 200);
            };
            document.addEventListener('shown.bs.modal', otvorene);
            cakaNaOkno = setTimeout(() => { // okno sa neotvorilo (napr. bez internetu) — kroky v ňom preskočiť
                document.removeEventListener('shown.bs.modal', otvorene);
                if (moj !== token) return;
                let mimo = dalsi;
                while (kroky[mimo] && kroky[mimo].vOkne) mimo++;
                ladenie.zapis('PRESKOČENÉ', 'okno sa do 3 s neotvorilo, kroky', dalsi + 1, '–', mimo, 'vynechané');
                ukaz(mimo);
            }, 3000);
        }
        ciel.click();
        if (!krok.okno) ukaz(dalsi);
    }

    function dalej() {
        const krok = kroky[index];
        if (!vrstva || krok.tukni || krok.menu || prechod) return;
        if (krok.demo && krok.demo.pridaj) pridajUkazku(krok.demo); // Ďalej skôr, ako ukážka dopísala (3.8)
        if (index >= kroky.length - 1) {
            skonci();
            return;
        }
        const dalsi = index + 1;
        if (krok.zavri) zavriOkno(() => ukaz(dalsi));
        else ukaz(dalsi);
    }

    /** Späť: z okna aj do okna sa vracia na krok s ťuknutím (okno sa zavrie, ťukne sa znova). */
    function spat() {
        if (prechod) return;
        let ciel = index - 1;
        while (ciel > 0 && kroky[ciel].vOkne && !otvoreneOkno()) ciel--;
        if (kroky[index].vOkne && kroky[index - 1] && !kroky[index - 1].vOkne) {
            const predosly = index - 1;
            zavriOkno(() => ukaz(predosly, -1));
            return;
        }
        if (ciel !== index - 1 || (!kroky[ciel].vOkne && otvoreneOkno())) {
            zavriOkno(() => ukaz(ciel, -1));
            return;
        }
        ukaz(ciel, -1);
    }

    function zavriOkno(potom) {
        const okno = otvoreneOkno();
        if (!okno) {
            potom();
            return;
        }
        prechod = true;
        const moj = token;
        okno.addEventListener('hidden.bs.modal', () => setTimeout(() => { if (moj === token) potom(); }, 120), { once: true });
        bootstrap.Modal.getInstance(okno)?.hide();
    }

    /** Svetlo nad cieľom, ruka pri tlačidle a bublina pod ním alebo nad ním (pri ukážke mimo nej). */
    function poloz() {
        if (!vrstva) return;
        const okraj = 8;
        const krok = kroky[index];
        // cieľ sa medzitým prekreslil (napr. nákupný zoznam po obnove) — nájsť ho znova
        if (aktivny && !aktivny.isConnected) aktivny = cielKroku(krok);
        if (!aktivny) {
            ladenie.poloha(index, null, null, null, null, 'v strede');
            svetlo.classList.add('je-skryte');
            ruka.classList.remove('je-videt');
            bublina.classList.add('v-strede');
            bublina.style.top = bublina.style.left = '';
            return;
        }
        const b = aktivny.getBoundingClientRect();
        // 3.19: cieľ sa práve skryl (zatvára sa okno) — svetlo a bublina ostanú, kde sú, neskáču do rohu
        if (!b.width && !b.height) return;
        const r = { top: b.top, left: b.left, width: b.width, height: b.height, bottom: b.bottom };
        const o = oblast(aktivny);
        svetlo.classList.remove('je-skryte');
        bublina.classList.remove('v-strede');
        const sirka = Math.min(380, window.innerWidth - 24);
        const vyska = bublina.offsetHeight;
        let left = Math.max(12, Math.min(window.innerWidth - sirka - 12, r.left + r.width / 2 - sirka / 2));
        let top;
        if (krok.demo && krok.demo.pod !== undefined) {
            // Ukážka: svetlo aj na to, čo sa pod cieľom ukáže (recepty, návrhy), na šírku stránky,
            // a bublina mimo — nad cieľom, keď je tam miesto, inak dole (na PC vpravo dole)
            r.bottom = Math.min(window.innerHeight - 8, b.bottom + krok.demo.pod);
            if (krok.demo.pod > 0) {
                const obal = aktivny.closest('.modal-body, .stranka');
                if (obal) {
                    const o = obal.getBoundingClientRect();
                    r.left = Math.max(o.left + 4, 8);
                    r.width = Math.min(o.right - 4, window.innerWidth - 8) - r.left;
                }
            }
            const nad = r.top - okraj - 12 - vyska;
            top = nad >= 12 ? nad : window.innerHeight - vyska - 12;
            if (nad < 12 && !telefon()) {
                left = window.innerWidth - sirka - 20;
            } else if (nad < 12) {
                r.bottom = Math.min(r.bottom, top - okraj - 12);
            }
            r.height = Math.max(Math.min(b.height, r.bottom - r.top), r.bottom - r.top);
        }
        // svetlo len na viditeľnú časť cieľa (nie pod pätičku okna, spodnú lištu ani mimo obrazovky)
        const hore = Math.max(r.top, o.top + okraj);
        const dole = Math.min(r.top + r.height, o.bottom - okraj);
        if (dole - hore >= 24) {
            r.top = hore;
            r.height = dole - hore;
            r.bottom = dole;
        }
        if (krok.demo && krok.demo.pod !== undefined) {
            // poloha bubliny pri ukážke je už vypočítaná vyššie
        } else {
            const podCielom = window.innerHeight - r.bottom;
            top = podCielom >= vyska + 24 || podCielom > r.top ? r.bottom + okraj + 12 : r.top - okraj - 12 - vyska;
            // veľký cieľ (celé okno) — bublina dole na obrazovku cez neho
            if (r.height > window.innerHeight * 0.55) top = window.innerHeight - vyska - 16;
        }
        Object.assign(svetlo.style, { top: (r.top - okraj) + 'px', left: (r.left - okraj) + 'px',
            width: (r.width + 2 * okraj) + 'px', height: (r.height + 2 * okraj) + 'px' });
        Object.assign(bublina.style, { width: sirka + 'px', left: left + 'px', top: Math.max(12, Math.min(window.innerHeight - vyska - 12, top)) + 'px' });
        if (ladenie.zapnute()) { // 3.18
            const bTop = Math.max(12, Math.min(window.innerHeight - vyska - 12, top));
            ladenie.poloha(index, aktivny, b, { left: r.left - okraj, top: r.top - okraj, width: r.width + 2 * okraj, height: r.height + 2 * okraj },
                { top: bTop, left, height: vyska }, bTop >= r.bottom ? 'pod' : bTop + vyska <= r.top ? 'nad' : 'CEZ CIEĽ');
        }
        // ruka ukazuje na stred tlačidla (pri krokoch s ťuknutím)
        if (krok.tukni) {
            Object.assign(ruka.style, { left: (b.left + b.width / 2) + 'px', top: (b.top + b.height / 2) + 'px' });
            ruka.classList.add('je-videt');
        } else {
            ruka.classList.remove('je-videt');
        }
    }

    /** Ukážky: písanie do poľa písmeno po písmene, alebo ťuknutie appky samej (kategória, porcie). */
    function demo(krok, moj) {
        const d = krok.demo;
        ladenie.zapis('UKÁŽKA', d.pole ? 'píše do ' + d.pole + ' „' + d.text + '“ (focus → klávesnica)' : 'ťuká ' + d.klik, d.pod !== undefined ? '| svetlo +' + d.pod + ' px pod cieľ' : '');
        if (d.pole) {
            const pole = document.querySelector(d.pole);
            if (!pole) return hotovoDemo(moj);
            let i = 0;
            pole.value = '';
            pole.focus({ preventScroll: true }); // aby sa ukázali aj návrhy pod poľom (nákup)
            const pis = () => {
                if (moj !== token) return;
                pole.value = d.text.slice(0, ++i);
                pole.dispatchEvent(new Event('input', { bubbles: true }));
                poloz();
                if (i < d.text.length) cas(pis, 170);
                else if (d.pridaj) cas(pridaj, 1000);
                else hotovoDemo(moj);
            };
            // nákup: napísané sa pridá ako ukážka (len na obrazovke) a pole sa vyprázdni ako po naozajstnom pridaní
            const pridaj = () => {
                if (moj !== token) return;
                pridajUkazku(d);
                pole.value = '';
                pole.dispatchEvent(new Event('input', { bubbles: true }));
                pole.blur();
                const novy = document.querySelector('#shoppingList .je-ukazka');
                if (novy) {
                    novy.classList.add('je-nova');
                    ukazCiel(novy);
                }
                poloz();
                cas(() => hotovoDemo(moj), 900);
            };
            cas(pis, 1000);
        } else if (d.klik) {
            cas(() => {
                if (moj !== token) return;
                const el = d.kategoria ? kategoriaSReceptami() : Array.from(document.querySelectorAll(d.klik)).find(viditelny);
                if (el) {
                    el.click();
                    // ťuknutie mohlo cieľ prekresliť alebo presunúť (odškrtnutá položka ide medzi kúpené)
                    const novy = cielKroku(krok);
                    if (novy) aktivny = novy;
                    // ťuknutie mohlo cieľ zväčšiť (prepočet porcií pridá riadok) — znova celý do viditeľnej časti
                    if (aktivny && aktivny.closest('.modal-body')) ukazCiel(aktivny);
                    // 3.19: kategória posunie stránku k receptom a kategórie odišli z obrazovky — vrátiť ich
                    // (hneď aj o chvíľu, keby sa stránka ešte posúvala)
                    const naspat = () => {
                        if (moj !== token || !aktivny || aktivny.closest('.modal') || !d.pod) return;
                        const pred = aktivny.getBoundingClientRect().top;
                        posunNaUkazku(aktivny);
                        if (Math.abs(aktivny.getBoundingClientRect().top - pred) > 1) ladenie.zapis('  vrátené po ťuknutí', Math.round(pred), '→', Math.round(aktivny.getBoundingClientRect().top));
                        poloz();
                    };
                    naspat();
                    cas(naspat, 350);
                    poloz();
                    if (d.klik === '#viewServingsPlus') cas(() => {
                        if (moj !== token) return;
                        el.click();
                        if (aktivny && aktivny.closest('.modal-body')) ukazCiel(aktivny);
                        poloz();
                    }, 700); // dvakrát plus
                }
                cas(() => hotovoDemo(moj), 900);
            }, d.po || 1800);
        }
    }
    /** Ukážková položka v nákupe (len na obrazovke). */
    function pridajUkazku(d) {
        if (stavKroku.pridane) return;
        stavKroku.pridane = true;
        if (typeof shopping !== 'undefined' && shopping) shopping.ukazka(d.text);
    }

    function hotovoDemo(moj) {
        if (moj !== token) return;
        stavKroku.demo = false;
        skusAuto(moj);
    }
    /** Pri odchode z kroku: vymazať napísané a vrátiť ťuknuté (kategória Všetko). */
    function zrusDemo() {
        kroky.forEach((k) => {
            if (!k.demo) return;
            const pole = k.demo.pole && document.querySelector(k.demo.pole);
            if (pole && pole.value) {
                pole.value = '';
                pole.dispatchEvent(new Event('input', { bubbles: true }));
                pole.blur();
            }
            const spat = k.demo.spat && document.querySelector(k.demo.spat);
            if (spat && !spat.classList.contains('is-active')) spat.click();
        });
    }

    /** Krok bez ťukania ide ďalej sám, keď Varečka dohovorí a ukážka skončí (ak nie je pauza). */
    function skusAuto(moj) {
        const krok = kroky[index];
        if (moj !== token || pauza || stavKroku.hovori || stavKroku.demo || krok.tukni || krok.uvod || krok.koniec
            || krok.predel || krok.menu || !hlasZapnuty) return; // 3.15: po časti sa čaká na Pokračovať / Stačilo
        if (akciaKroku(krok)) return; // 3.16: ponúka Zapnúť upozornenia — počká na Ďalej
        bublina.classList.add('ide-dalej');
        ladenie.zapis('AUTO', 'krok', index + 1, 'ide ďalej sám o', AUTO_PAUZA, 'ms');
        cas(() => {
            if (moj === token && !pauza) dalej();
        }, AUTO_PAUZA);
    }

    function hovorKrok(moj) {
        const krok = kroky[index];
        if (krok.nehovor) return;
        stichni();
        stavKroku.hovori = true;
        bublina.classList.add('hovori');
        const zaciatok = Date.now();
        const textKroku = preloz(krok.text()); // 3.8: po česky, keď má používateľ češtinu
        povedz(textKroku, (ok) => {
            if (moj !== token) return;
            bublina.classList.remove('hovori');
            // bez zvuku (výpadok hlasu) alebo podozrivo krátko (zvuk sa prerušil) — nechať čas prečítať si text
            const trvalo = Date.now() - zaciatok;
            const naozaj = ok && trvalo >= textKroku.length * 30;
            const naCitanie = naozaj ? 0 : Math.max(0, Math.max(4500, textKroku.length * 65) - trvalo);
            ladenie.zapis('HLAS', 'krok', index + 1, ok ? 'dohral' : 'NEHRAL', trvalo, 'ms, text', textKroku.length, 'znakov',
                naozaj ? '' : '→ čas na čítanie ' + naCitanie + ' ms' + (ok ? ' (podozrivo krátko)' : ''));
            cas(() => {
                if (moj !== token) return;
                stavKroku.hovori = false;
                skusAuto(moj);
            }, naCitanie);
        });
    }

    function ukaz(novy, smer = 1) {
        prechod = false;
        clearTimeout(cakaNaOkno);
        zrusCasovace();
        zrusDemo();
        stichni();
        const moj = ++token;
        index = Math.max(0, Math.min(kroky.length - 1, novy));
        let krok = kroky[index];
        // voliteľný krok v okne, ktorý tento recept nemá — preskočiť ďalej (alebo späť)
        while (krok.vOkne && krok.volitelne && otvoreneOkno() && !maCiel(krok) && kroky[index + smer]) {
            ladenie.zapis('VYNECHANÝ', popisKroku(krok), '— v okne nie je');
            index += smer;
            krok = kroky[index];
        }
        // krok mimo okna, ale okno je otvorené (Späť, preskočené) → najprv zavrieť
        if (!krok.vOkne && otvoreneOkno()) {
            ladenie.zapis('ZATVÁRAM', '#' + otvoreneOkno().id, 'pred krokom', index + 1);
            zavriOkno(() => ukaz(index));
            return;
        }
        aktivny = krok.ciel ? cielKroku(krok) : null;
        // 3.18: ladenie — čo krok hľadal a čo našiel (aj keď našiel len celé okno namiesto prvku)
        const pred = aktivny ? aktivny.getBoundingClientRect() : null;
        const posuvnaPred = aktivny?.closest('.modal-body')?.scrollTop;
        ladenie.zapis('KROK', (index + 1) + '/' + kroky.length, popisKroku(krok), smer < 0 ? '(späť)' : '');
        if (krok.ciel) {
            const presny = najdi(selektor(krok));
            ladenie.zapis('  cieľ', ladenie.prvok(aktivny), ladenie.obdlznik(pred), presny ? '' : '— PRVOK NENÁJDENÝ, svieti náhradný (celé okno)',
                '| okno', otvoreneOkno() ? '#' + otvoreneOkno().id : '—', '|', ladenie.obrazovka());
        }
        if (aktivny && krok.demo && krok.demo.pod && !aktivny.closest('.modal')) {
            posunNaUkazku(aktivny);
        } else if (aktivny) {
            ukazCiel(aktivny, !aktivny.closest('.modal')); // na stránke do stredu, v okne len toľko, aby bol celý vidno
        }
        if (aktivny && ladenie.zapnute()) {
            const po = aktivny.getBoundingClientRect();
            if (Math.abs(po.top - pred.top) > 1 || Math.abs(po.left - pred.left) > 1) {
                ladenie.zapis('  posunuté', ladenie.obdlznik(pred), '→', ladenie.obdlznik(po), '| stránka', Math.round(window.scrollY),
                    posuvnaPred !== undefined ? '| okno ' + posuvnaPred + '→' + aktivny.closest('.modal-body').scrollTop : '');
            }
            const o = oblast(aktivny);
            ladenie.zapis('  viditeľná časť', Math.round(o.top) + '–' + Math.round(o.bottom), o.posuvna === window ? '(stránka)' : o.posuvna ? '(okno)' : '(nič sa neposúva)',
                po.height > o.bottom - o.top ? '— CIEĽ JE VYŠŠÍ AKO VIDITEĽNÁ ČASŤ' : '');
        }
        // 3.15: koniec časti — zapamätať, že ju prešiel (aj keď appku potom zavrie bez Ukončiť)
        if (krok.hotova && smer === 1 && !hotove.has(krok.hotova)) {
            hotove.add(krok.hotova);
            posliStav(vsetkoHotove() ? 'hotova' : 'priebeh');
        }
        const text = preloz(krok.text());
        // postup za celý sprievodca, počítadlo krokov v rámci časti („Nákupný zoznam · krok 2 z 4")
        const obsah = (k) => !!k.kapitola || !!k.pozdrav;
        const pocet = kroky.filter(obsah).length || 1;
        const poradie = kroky.slice(0, index + 1).filter(obsah).length;
        const vCasti = krok.kapitola ? kroky.filter((k) => k.kapitola === krok.kapitola) : [];
        const cast = KAPITOLY.find((k) => k.id === krok.kapitola);
        // plynulá výmena textu bubliny
        bublina.classList.add('je-zmena');
        bublina.classList.remove('ide-dalej', 'hovori');
        bublina.classList.toggle('je-koniec', !!(krok.koniec || krok.predel));
        bublina.classList.toggle('je-menu', !!krok.menu);
        bublina.querySelector('.prehliadka-text').textContent = text;
        bublina.querySelector('.prehliadka-krok').textContent = cast
            ? cast.nazov() + ' · krok ' + (vCasti.indexOf(krok) + 1) + ' z ' + vCasti.length : '';
        bublina.querySelector('.prehliadka-postup span').style.width = (krok.uvod || krok.menu ? 0 : krok.koniec ? 100 : Math.round(poradie / pocet * 100)) + '%';
        if (krok.menu) vykresliMenu();
        nastavTlacidla(krok);
        const dalejBtn = bublina.querySelector('.prehliadka-dalej');
        svetlo.classList.toggle('je-tukni', !!krok.tukni);
        requestAnimationFrame(() => {
            poloz();
            requestAnimationFrame(() => bublina.classList.remove('je-zmena'));
            if (krok.menu) bublina.querySelector('.prehliadka-kapitola')?.focus({ preventScroll: true });
            else if (!krok.tukni) dalejBtn.focus({ preventScroll: true });
            else bublina.querySelector('.prehliadka-otvorit').focus({ preventScroll: true }); // 3.22
        });
        stavKroku = { hovori: false, demo: !!krok.demo, pridane: false };
        if (!krok.nehovor && !cakaNaPlay) hovorKrok(moj);
        if (krok.demo) demo(krok, moj);
    }

    /** Tlačidlá bubliny podľa kroku (a či iPhone ešte čaká na ▶ Pustiť). */
    function nastavTlacidla(krok) {
        bublina.querySelector('.prehliadka-zopakuj').hidden = !!krok.nehovor || cakaNaPlay;
        bublina.querySelector('.prehliadka-pauza').hidden = !!(krok.nehovor || krok.tukni || krok.koniec || krok.predel || cakaNaPlay);
        bublina.querySelector('.prehliadka-tukni').hidden = !krok.tukni;
        bublina.querySelector('.prehliadka-otvorit').hidden = !krok.tukni || cakaNaPlay;
        bublina.querySelector('.prehliadka-kapitoly').hidden = !krok.menu;
        const akcia = cakaNaPlay ? null : akciaKroku(krok);
        const akciaBtn = bublina.querySelector('.prehliadka-akcia');
        akciaBtn.hidden = !akcia;
        if (akcia) akciaBtn.innerHTML = '<i class="bi ' + akcia.ikona + '" aria-hidden="true"></i> ' + akcia.text;
        const dalejBtn = bublina.querySelector('.prehliadka-dalej');
        dalejBtn.hidden = !!(krok.tukni || krok.menu);
        dalejBtn.classList.toggle('je-play', cakaNaPlay);
        dalejBtn.innerHTML = krok.uvod ? '<i class="bi bi-play-fill" aria-hidden="true"></i> ' + (krok.pokracuj ? 'Pokračovať' : 'Začať')
            : cakaNaPlay ? '<i class="bi bi-play-fill" aria-hidden="true"></i> Pustiť'
            : krok.koniec ? 'Hotovo'
            : (krok.predel ? 'Pokračovať' : 'Ďalej') + ' <i class="bi bi-chevron-right" aria-hidden="true"></i>';
        bublina.querySelector('.prehliadka-spat').hidden = !!(krok.uvod || krok.menu) || index === 0 || !!kroky[index - 1].uvod;
        // 3.15: Od začiatku (pokračovanie po prerušení), Iná časť (po jednej časti z ponuky)
        const druhe = bublina.querySelector('.prehliadka-druhe');
        druhe.hidden = !(krok.pokracuj || (krok.jedna && kroky[0].menu));
        druhe.textContent = krok.pokracuj ? 'Od začiatku' : 'Iná časť';
        const preskocit = bublina.querySelector('.prehliadka-preskocit');
        preskocit.textContent = krok.uvod ? 'Teraz nie' : krok.menu ? 'Zavrieť' : krok.predel ? 'Stačilo' : 'Ukončiť';
        preskocit.hidden = !!krok.koniec;
    }

    function skonci() {
        clearTimeout(cakaNaOkno);
        zrusCasovace();
        token++;
        zrusDemo();
        stichni();
        if (vrstva) {
            vrstva.remove();
            vrstva = null;
        }
        document.body.classList.remove('prehliadka-bezi');
        window.removeEventListener('resize', poloz);
        window.removeEventListener('scroll', poloz, true);
        document.removeEventListener('keydown', klavesy, true);
        clearInterval(strazca);
        strazca = null;
        const okno = otvoreneOkno();
        if (okno) bootstrap.Modal.getInstance(okno)?.hide();
        window.scrollTo({ top: 0, behavior: 'smooth' });
        odstranUkazkovyRecept(); // 3.16
        ladenie.koniec(); // 3.18: v režime ladenia ukáže záznam
        if (novinkyRezim) { // 3.17: novinky sa ponúkajú len raz (aj „Teraz nie")
            novinkyRezim = false;
            zapamatajNovinky();
            posliStav('novinky');
            return;
        }
        // 3.15: všetky časti prejdené → viac sa sám neukáže (v účte aj v zariadení). Inak len odložený:
        // pri ďalšom otvorení sa ponúkne pokračovať (najviac PREHLIADKA_PONUK_NAJVIAC ponúk, rozhodne server).
        if (vsetkoHotove()) zapamataj();
        posliStav(vsetkoHotove() ? 'hotova' : 'zatvorena');
    }

    /** rezim: auto = sám pri otvorení appky (úvod, pokračovanie), novinky (3.17), inak ponuka častí (Viac → Prehliadka appky). */
    function spusti(rezim) {
        const auto = rezim === 'auto';
        if (vrstva) return;
        // Prehliadka je na stránke receptov — zavrieť otvorené okno a prepnúť na Recepty
        const otvorene = otvoreneOkno();
        if (otvorene) {
            otvorene.addEventListener('hidden.bs.modal', () => setTimeout(() => spusti(rezim), 150), { once: true });
            bootstrap.Modal.getInstance(otvorene)?.hide();
            return;
        }
        if (objednavky && objednavky.aktualna && objednavky.aktualna() !== 'recepty') objednavky.prejdi('recepty');
        const hladanie = document.getElementById('recipeSearch');
        if (hladanie && hladanie.value) {
            hladanie.value = '';
            hladanie.dispatchEvent(new Event('input', { bubbles: true }));
        }
        document.querySelector('.kategoria-cip[data-kategoria=""]:not(.is-active)')?.click();
        window.scrollTo(0, 0);
        vyberRecept();
        pripravKapitoly();
        hlasZapnuty = false;
        cakaNaPlay = false;
        pauza = false;
        vytvor();
        ladenie.zaciatok(rezim, vrstva); // 3.18
        if (auto) {
            // 3.15: kto minule skončil v polovici, pokračuje od prvej neprejdenej časti
            const zostava = neprejdene();
            kroky = zostava.length && zostava.length < dostupne().length
                ? [uvodPokracuj(zostava[0]), ...zaSebou(zostava, false)]
                : [UVOD, ...zaSebou(dostupne(), true)];
            posliStav('ponuknuta');
        } else if (rezim === 'novinky') {
            kroky = [UVOD_NOVINKY, ...novinkyKroky(), KONIEC_NOVINKY];
        } else {
            kroky = [MENU];
            // 3.19: spustené z ponuky — vety sa vopred pripravovali len pri prvom otvorení appky. Kým si človek
            // vyberie časť, server ich AI hlasom pripraví a pozdrav potom na iPhone hrá hneď po ▶ Pustiť.
            if (asistent && navigator.onLine !== false) asistent.pripravHlas(vety());
        }
        novinkyRezim = rezim === 'novinky';
        if (ladenie.zapnute()) ladenie.zapis('KROKY', kroky.length + ':', kroky.map((k, i) => (i + 1) + '=' + popisKroku(k)).join(' | '));
        ukaz(0);
    }

    /** Vety, ktoré sprievodca povie (na prípravu AI hlasu vopred). */
    function vety() {
        const texty = KROKY.filter((k) => !k.nehovor && (!k.ai || nastavenia.ai) && !(nastavenia.pozeratel ? k.upravy : k.pozeratel)
            && (!k.ciel || selektor(k) !== null)).map((k) => k.text());
        KAPITOLY.slice(1).forEach((k) => texty.push(predel(k, k).text())); // „Ďalšia časť: …"
        texty.push(koniecCelej(KAPITOLY[0]).text(), koniecCasti(KAPITOLY[0]).text());
        return texty.map((t) => preloz(t));
    }

    /*
     * Rady pri prvom otvorení okna (3.17): krátka bublina bez stmavenia a bez hlasu, každá raz
     * (users.prehliadka_rady, akcia prehliadka_rada). Len kým človek príslušnú časť sprievodcu neprešiel
     * a kým sprievodca nebeží. Rovnaké id má PREHLIADKA_RADY v includes/functions.php.
     */
    const RADY = [
        { id: 'nakup', kapitola: 'nakup', okna: ['shoppingModal'], upravy: true,
            text: () => 'Sem napíšeš, čo treba kúpiť, aj s množstvom, napríklad 2 l mlieko. V obchode položku odškrtneš a ostatní to hneď uvidia.' },
        { id: 'pridat', kapitola: 'pridat', okna: ['recipeModal', 'aiModal'], upravy: true,
            text: () => 'Recept môžeš odfotiť a umelá inteligencia ho vyplní za teba, alebo ho napíšeš ručne. Uloží sa až tlačidlom Uložiť.' },
        { id: 'varecka', kapitola: 'varecka', okna: ['asistentModal'],
            text: () => 'Ťukni na mikrofón a povedz, čo potrebuješ, napríklad: čo uvariť na obed? Odpoviem aj nahlas.' },
        { id: 'letaky', kapitola: 'ostatne', stranka: 'letaky',
            text: () => 'Tu sú letáky obchodov. Ťukni na Akcie pri obchode a uvidíš, čo je v zľave. Pri receptoch ti appka ukáže suroviny v akcii.' },
        { id: 'objednane', kapitola: 'ostatne', stranka: 'objednane', upravy: true,
            text: () => 'Sem si zapíšete jedlo, ktoré ste si objednali domov, aj s cenou. Appka spočíta, koľko ste za mesiac minuli.' },
    ];
    function rady() {
        if (!nastavenia.novinky) return; // bez migrácie 3.17 by sa ukazovali stále
        const videne = new Set(Array.isArray(nastavenia.rady) ? nastavenia.rady : []);
        let aktivna = null; // { el, okno }

        const zavri = () => {
            if (!aktivna) return;
            aktivna.el.remove();
            aktivna = null;
        };
        const ukaz = (rada, okno) => {
            zavri();
            if (vrstva || videne.has(rada.id) || hotove.has(rada.kapitola)
                || (rada.upravy && nastavenia.pozeratel)) return;
            videne.add(rada.id);
            const formData = new FormData();
            formData.append('action', 'prehliadka_rada');
            formData.append('rada', rada.id);
            formData.append('csrf_token', csrfToken());
            fetch('index.php', { method: 'POST', body: formData }).catch(() => { /* bez internetu — ukáže sa nabudúce znova */ });

            const el = document.createElement('div');
            el.className = 'prehliadka-rada' + (okno ? '' : ' na-stranke');
            el.setAttribute('role', 'status');
            el.innerHTML = '<span class="prehliadka-avatar" aria-hidden="true"><i class="bi bi-stars"></i></span>'
                + '<div class="prehliadka-rada-telo"><strong class="prehliadka-meno"></strong><p class="prehliadka-rada-text"></p>'
                + '<button type="button" class="btn btn-primary prehliadka-rada-ok">Rozumiem</button></div>';
            el.querySelector('.prehliadka-meno').textContent = meno;
            el.querySelector('.prehliadka-rada-text').textContent = preloz(rada.text());
            el.querySelector('.prehliadka-rada-ok').addEventListener('click', zavri);
            // v okne priamo do neho (fokus okna by tlačidlo mimo neho nepustil), inak na stránku
            (okno ? okno.querySelector('.modal-content') || okno : document.body).append(el);
            aktivna = { el, okno };
        };

        document.addEventListener('shown.bs.modal', (e) => {
            const rada = RADY.find((r) => r.okna && r.okna.includes(e.target.id));
            if (rada) setTimeout(() => { if (e.target.classList.contains('show')) ukaz(rada, e.target); }, 300);
        });
        document.addEventListener('hidden.bs.modal', (e) => { if (aktivna && aktivna.okno === e.target) zavri(); });
        document.addEventListener('stranka-zmenena', (e) => {
            if (aktivna && !aktivna.okno) zavri();
            const rada = RADY.find((r) => r.stranka && r.stranka === e.detail?.stranka);
            if (rada) setTimeout(() => ukaz(rada, null), 300);
        });
    }

    // 3.17: čakajú Novinky? (stĺpce z migrácie 3.17, sprievodcu už videl, ale starší obsah, a nie v tomto zariadení)
    let videlNovinky = false;
    try { videlNovinky = localStorage.getItem('prehliadkaNovinky') === novinkyKluc(); } catch (err) { /* nič */ }
    const cakajuNovinky = !!nastavenia.novinky && !nastavenia.ukazat && !videlNovinky
        && porovnajVerzie(videnaVerzia(), PREHLIADKA_OBSAH) < 0;

    // Pozdrav Varečky a vety sprievodcu (ak sa ešte ukáže) vopred AI hlasom, aby hrali hneď
    if (asistent) {
        window.addEventListener('load', () => setTimeout(() => {
            if (navigator.onLine === false || (typeof OfflineRezim !== 'undefined' && OfflineRezim.jeAktivny())) return;
            const texty = [document.getElementById('asistentPozdrav')?.textContent || ''];
            if (nastavenia.ukazat) texty.push(...vety());
            else if (cakajuNovinky) { // 3.17: len vety noviniek
                pripravKapitoly();
                texty.push(...novinkyKroky().map((k) => preloz(k.text())), preloz(KONIEC_NOVINKY.text()));
            }
            asistent.pripravHlas(texty.filter(Boolean));
        }, 1500));
    }

    // Prvé otvorenie appky: po načítaní úvodu (nie offline a nie pri príchode z upozornenia na konkrétnu vec)
    let hotovo = false;
    try { hotovo = localStorage.getItem('prehliadkaHotova') === String(nastavenia.pouzivatel || 1); } catch (err) { /* nič */ }
    const bezCiela = !Number(window.APP_OPEN_RECIPE) && !Number(window.APP_OPEN_TIP)
        && !Number(window.APP_OPEN_OBJEDNAVKA) && !new URLSearchParams(location.search).has('otvor');
    const offline = () => typeof OfflineRezim !== 'undefined' && OfflineRezim.jeAktivny();
    if (nastavenia.ukazat && !hotovo && bezCiela) {
        window.addEventListener('load', () => setTimeout(() => {
            if (!otvoreneOkno() && !offline()) spusti('auto');
        }, 900));
    } else if (cakajuNovinky && bezCiela) {
        // 3.17: po aktualizácii raz Novinky — len keď na tomto zariadení je čo ukázať
        window.addEventListener('load', () => setTimeout(() => {
            if (otvoreneOkno() || offline() || vrstva) return;
            pripravKapitoly();
            if (novinkyKroky().length) spusti('novinky');
            else {
                zapamatajNovinky();
                posliStav('novinky');
            }
        }, 900));
    }

    rady(); // 3.17: rady pri prvom otvorení okna

    return { spusti: () => spusti('menu'), bezi: () => !!vrstva };
})();

/** Viac → Prehliadka appky, bočná ponuka (PC). */
function spustiPrehliadku() {
    prehliadka.spusti();
}

/**
 * Po prepnutí na češtinu (3.8): kým sa stránka načíta znova, server preloží recepty a ostatné údaje,
 * ktoré ešte preložené nie sú — appka sa potom otvorí rovno celá po česky. Najviac 90 s, potom sa
 * načíta aj tak (zvyšok sa doplní pri otvorení).
 */
async function pripravPreklad() {
    const vrstva = document.createElement('div');
    vrstva.className = 'jazyk-priprava';
    vrstva.setAttribute('role', 'status');
    vrstva.setAttribute('translate', 'no');
    vrstva.innerHTML = '<span class="spinner-border" aria-hidden="true"></span><strong>Připravuji appku v češtině…</strong>'
        + '<span>Recepty a suroviny se překládají, chvilku to potrvá.</span>';
    document.body.append(vrstva);
    const zrus = new AbortController();
    const casovac = setTimeout(() => zrus.abort(), 90000);
    try {
        const formData = new FormData();
        formData.append('action', 'preklad_vopred');
        formData.append('csrf_token', csrfToken());
        await fetch('index.php', { method: 'POST', body: formData, signal: zrus.signal });
    } catch (err) { /* nevadí — zvyšok sa preloží pri otvorení */ }
    clearTimeout(casovac);
}

/* ========================================================================
   Jazyk appky (3.8): Nastavenia → Jazyk (Viac na telefóne, bočná ponuka na PC).
   Uloží sa k účtu (akcia jazyk_nastav) a stránka sa načíta znova v novom jazyku.
   ======================================================================== */
document.addEventListener('click', async (e) => {
    const tlacidlo = e.target.closest('.jazyk-volba-tlacidlo');
    if (!tlacidlo || tlacidlo.classList.contains('is-active')) return;
    const volba = tlacidlo.closest('.jazyk-volba');
    volba.querySelectorAll('.jazyk-volba-tlacidlo').forEach((b) => {
        b.classList.toggle('is-active', b === tlacidlo);
        b.setAttribute('aria-pressed', b === tlacidlo ? 'true' : 'false');
        b.disabled = true;
    });
    try {
        const formData = new FormData();
        formData.append('action', 'jazyk_nastav');
        formData.append('jazyk', tlacidlo.dataset.jazyk);
        formData.append('csrf_token', csrfToken());
        const odpoved = await fetch('index.php', { method: 'POST', body: formData }).then((r) => r.json());
        if (!odpoved.success) throw new Error(odpoved.error || 'jazyk');
        if (tlacidlo.dataset.jazyk !== 'sk') await pripravPreklad();
        location.reload();
    } catch (err) {
        showToast('Jazyk sa nepodarilo zmeniť. Skús to znova.', true);
        volba.querySelectorAll('.jazyk-volba-tlacidlo').forEach((b) => {
            b.disabled = false;
            const aktivny = b.dataset.jazyk === (window.APP_JAZYK || 'sk');
            b.classList.toggle('is-active', aktivny);
            b.setAttribute('aria-pressed', aktivny ? 'true' : 'false');
        });
    }
});

/* ========================================================================
   Inštalácia na plochu (3.8): Viac → „Nainštalovať appku", kým je appka
   otvorená v prehliadači (napr. kto bol prihlásený už predtým a inštaláciu na
   prihlásení nevidel). Na PC v bočnej ponuke, len keď to prehliadač vie.
   ======================================================================== */
function otvorInstalaciu() {
    const modal = document.getElementById('instalaciaModal');
    if (!modal || !window.Instalacia) return;
    const obsah = document.getElementById('instalaciaModalObsah');
    if (!obsah.hasAttribute('data-instalacia')) Instalacia.napoj(obsah);
    const ukaz = () => bootstrap.Modal.getOrCreateInstance(modal).show();
    const viac = document.getElementById('viacModal');
    if (viac && viac.classList.contains('show')) { // najprv zavrieť Viac, potom otvoriť návod
        viac.addEventListener('hidden.bs.modal', ukaz, { once: true });
        bootstrap.Modal.getInstance(viac)?.hide();
    } else {
        ukaz();
    }
}
(function () {
    if (!window.Instalacia || Instalacia.nainstalovana()) return;
    const riadok = document.getElementById('viacInstalovat');
    if (riadok && Instalacia.mobil) riadok.hidden = false;
    const bocna = document.getElementById('bocnaInstalovat');
    if (bocna) Instalacia.ponukniNaPc(bocna);
})();
