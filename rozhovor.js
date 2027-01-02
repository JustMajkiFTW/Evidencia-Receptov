/* ========================================================================
   Skúšobný Rozhovor (4.5): hlas naživo cez Gemini Live API.
   Prehliadač sa spojí WebSocketom priamo s Google (s jednorazovým tokenom
   z akcie 'rozhovor_token', includes/rozhovor.php), posiela mikrofón a
   prehráva odpoveď. Keď začneš hovoriť, odpoveď hneď stíchne. Po 5 minútach,
   zatvorení okna alebo odchode z appky sa rozhovor sám ukončí.
   ======================================================================== */
(function () {
    const okno = document.getElementById('asistentModal');
    const prepinac = document.getElementById('rozhovorPrepinac');
    if (!okno || !prepinac) return;

    const tlacidlo = document.getElementById('rozhovorTlacidlo');
    const stavEl = document.getElementById('rozhovorStav');
    const casEl = document.getElementById('rozhovorCas');
    const prepisEl = document.getElementById('rozhovorPrepis');
    const gulaEl = document.getElementById('rozhovorGula');
    const vystupEl = document.getElementById('rozhovorVystup');
    let zmeny = false; // Varečka niečo zapísala — po zavretí okna sa stránka obnoví

    // Beží najviac jeden rozhovor. Každý krok po čakaní overí, či je ešte ten istý (používateľ mohol ukončiť).
    let relacia = null;

    const telefon = window.matchMedia('(pointer: coarse)').matches;
    const hovori = (ano) => gulaEl.classList.toggle('hovori', ano);

    function stav(text, chyba = false) {
        stavEl.textContent = text;
        stavEl.classList.toggle('text-danger', chyba);
    }

    function tlacidloBezi(bezi) {
        okno.classList.toggle('je-nazivo', bezi); // naživo sa text skryje a ukáže sa kruh (style.css)
        tlacidlo.classList.toggle('btn-success', !bezi);
        tlacidlo.classList.toggle('btn-danger', bezi);
        tlacidlo.querySelector('i').className = 'bi ' + (bezi ? 'bi-stop-fill' : 'bi-mic-fill');
        tlacidlo.querySelector('span').textContent = bezi ? 'Ukončiť rozhovor' : 'Začať rozhovor';
    }

    async function server(akcia, polia) {
        const data = new FormData();
        data.append('action', akcia);
        data.append('csrf_token', csrfToken());
        Object.entries(polia || {}).forEach(([k, v]) => (v instanceof Blob ? data.append(k, v, 'fotka.jpg') : data.append(k, v)));
        const odpoved = await fetch('index.php', { method: 'POST', body: data });
        return odpoved.json();
    }

    /* ---------------- prepis na obrazovke ---------------- */

    function prepis(r, kto, text) {
        if (!text) return;
        if (r.bublina?.kto !== kto) {
            const el = document.createElement('div');
            el.className = 'asistent-bublina ' + (kto === 'ja' ? 'je-pouzivatel' : 'je-asistent');
            el.setAttribute('translate', 'no');
            prepisEl.appendChild(el);
            r.bublina = { kto, el };
        }
        r.bublina.el.textContent += text;
    }

    /* ---------------- čo sa ukazuje aj počas rozhovoru ---------------- */

    function naVystup(el) {
        vystupEl.appendChild(el);
        el.scrollIntoView({ block: 'nearest' });
    }

    /** Fotky receptov (na PC). Hľadania z jednej odpovede sa spoja, ďalšie hľadanie staré karty nahradí. */
    function ukazNahlady(r, recepty) {
        let mriezka = vystupEl.querySelector('.rozhovor-nahlady');
        if (!mriezka || mriezka.relacia !== r || mriezka.tah !== r.tah) {
            // jeden otvorený recept nesmie zmazať zoznam, z ktorého sa vyberalo
            if (recepty.length === 1 && mriezka && [...mriezka.children].some((k) => k.dataset.kluc === klucReceptu(recepty[0]))) return;
            mriezka?.remove();
            mriezka = document.createElement('div');
            mriezka.className = 'rozhovor-nahlady';
            mriezka.relacia = r;
            mriezka.tah = r.tah;
        }
        recepty.forEach((recept) => {
            const kluc = klucReceptu(recept);
            if ([...mriezka.children].some((k) => k.dataset.kluc === kluc)) return;
            mriezka.appendChild(kartaReceptu(recept, kluc));
        });
        naVystup(mriezka);
    }

    const klucReceptu = (recept) => String(recept.id ?? recept.url ?? recept.nazov);

    function kartaReceptu(recept, kluc) {
        const karta = document.createElement('button');
        karta.type = 'button';
        karta.className = 'rozhovor-karta';
        karta.dataset.kluc = kluc;
        const bezFotky = () => {
            const ikona = document.createElement('i');
            ikona.className = 'bi bi-image rozhovor-karta-bez';
            ikona.setAttribute('aria-hidden', 'true');
            return ikona;
        };
        if (recept.foto) {
            const obrazok = document.createElement('img');
            obrazok.alt = '';
            obrazok.referrerPolicy = 'no-referrer'; // fotka z webu sa ukazuje priamo odtiaľ
            obrazok.addEventListener('error', () => obrazok.replaceWith(bezFotky()));
            obrazok.src = recept.foto;
            karta.appendChild(obrazok);
        } else {
            karta.appendChild(bezFotky());
        }
        const nazov = document.createElement('strong');
        nazov.setAttribute('translate', 'no');
        nazov.textContent = recept.nazov;
        const zdroj = document.createElement('small');
        zdroj.textContent = recept.web || 'Náš recept';
        karta.append(nazov, zdroj);
        karta.addEventListener('click', () => vyberRecept(recept));
        return karta;
    }

    /** Ťuknutie na kartu: počas rozhovoru to povie Varečke, po skončení recept otvorí. */
    function vyberRecept(recept) {
        if (relacia) {
            posli(relacia, { realtimeInput: { text: `Chcem recept „${recept.nazov}“ (${recept.id ? 'číslo ' + recept.id : recept.url}). Ukáž mi ho.` } });
        } else if (recept.id) {
            window.location.href = 'index.php?recept=' + encodeURIComponent(recept.id);
        } else if (/^https?:\/\//i.test(recept.url || '')) {
            window.open(recept.url, '_blank', 'noopener,noreferrer');
        }
    }

    function ukazText(text, trieda = 'je-asistent') {
        const el = document.createElement('div');
        el.className = 'asistent-bublina ' + trieda;
        el.setAttribute('translate', 'no');
        const obsah = document.createElement('span');
        obsah.append(...textSOdkazmiNaWeby(String(text)));
        el.append(obsah);
        naVystup(el);
    }

    /** Fotka do nákupu — ide tou istou cestou ako pri Varečke, funguje aj po skončení rozhovoru. */
    async function posliFotku(subor) {
        ukazText('Pozerám fotku a hľadám, čo kúpiť…');
        const cakanie = vystupEl.lastElementChild;
        try {
            const data = await server('asistent', { ucel: 'nakup', fotka: await downscaleImageFile(subor) });
            cakanie.remove();
            if (data.zmeny) zapisane();
            ukazText(data.success ? data.odpoved + (data.podrobnosti ? '\n' + data.podrobnosti : '') : data.error,
                data.success ? 'je-asistent' : 'je-asistent je-chyba');
        } catch (e) {
            cakanie.remove();
            ukazText('Chyba pripojenia k serveru. Skús to znova.', 'je-asistent je-chyba');
        }
    }

    function zapisane() {
        zmeny = true;
        if (!okno.classList.contains('show')) obnov(); // okno už zavrel
    }

    /** Obnoví stránku, až keď nie je otvorené žiadne okno — inak by zmizol rozpísaný recept. */
    let cakaNaOkno = false;
    function obnov() {
        if (!document.querySelector('.modal.show')) {
            location.reload();
            return;
        }
        if (cakaNaOkno) return;
        cakaNaOkno = true;
        const poZatvoreni = () => setTimeout(() => {
            // okná sa aj striedajú (jedno sa zavrie, hneď sa otvorí druhé) — vtedy sa čaká ďalej
            if (document.querySelector('.modal.show')) document.addEventListener('hidden.bs.modal', poZatvoreni, { once: true });
            else location.reload();
        }, 500);
        // počúvať až po tejto udalosti, inak by sa chytilo práve zatvárané okno
        setTimeout(() => {
            if (document.querySelector('.modal.show')) document.addEventListener('hidden.bs.modal', poZatvoreni, { once: true });
            else location.reload();
        }, 0);
    }

    /* ---------------- prehrávanie (24 kHz, 16-bit) ---------------- */

    /**
     * Android: potlačenie ozveny v Chrome nevidí zvuk priamo z Web Audio, takže Varečka počula samu
     * seba a skákala si do reči. Zvuk preto ide cez spojenie WebRTC sám so sebou do <audio> — taký
     * už potlačenie ozveny pozná. Keď sa to nepodarí, hrá sa priamo ako inde.
     */
    async function vystupBezOzveny(r) {
        if (!/Android/i.test(navigator.userAgent) || !window.RTCPeerConnection) return;
        const a = new RTCPeerConnection();
        const b = new RTCPeerConnection();
        const zavri = () => { a.close(); b.close(); };
        try {
            const ciel = r.zvuk.createMediaStreamDestination();
            const prehravac = new Audio();
            a.onicecandidate = (e) => e.candidate && b.addIceCandidate(e.candidate).catch(() => {});
            b.onicecandidate = (e) => e.candidate && a.addIceCandidate(e.candidate).catch(() => {});
            const prisiel = new Promise((hotovo) => { b.ontrack = (e) => hotovo(e.streams[0]); });
            const spojene = new Promise((hotovo, zle) => {
                b.onconnectionstatechange = () => { if (b.connectionState === 'connected') hotovo(); };
                setTimeout(() => zle(new Error('spojenie nevzniklo')), 3000);
            });
            a.addTrack(ciel.stream.getAudioTracks()[0], ciel.stream);
            await a.setLocalDescription(await a.createOffer());
            await b.setRemoteDescription(a.localDescription);
            await b.setLocalDescription(await b.createAnswer());
            await a.setRemoteDescription(b.localDescription);
            await spojene;
            prehravac.srcObject = await prisiel;
            await prehravac.play();
            if (relacia !== r) {
                zavri();
                return;
            }
            r.vystup = ciel;
            r.zavriVystup = () => { prehravac.pause(); prehravac.srcObject = null; zavri(); };
        } catch (e) {
            zavri();
            console.warn('Rozhovor: potlačenie ozveny sa nepodarilo zapnúť', e);
        }
    }

    function prehraj(r, base64) {
        const bajty = atob(base64);
        const pocet = bajty.length >> 1;
        if (!pocet) return;
        const buffer = r.zvuk.createBuffer(1, pocet, 24000);
        const kanal = buffer.getChannelData(0);
        for (let i = 0; i < pocet; i++) {
            let v = bajty.charCodeAt(2 * i) | (bajty.charCodeAt(2 * i + 1) << 8);
            if (v >= 0x8000) v -= 0x10000;
            kanal[i] = v / 0x8000;
        }
        const zdroj = r.zvuk.createBufferSource();
        zdroj.buffer = buffer;
        zdroj.connect(r.vystup || r.zvuk.destination);
        // kúsky za sebou bez medzier; po pauze malá zásoba, aby kolísanie mobilnej siete netrhalo reč
        if (r.dalsi < r.zvuk.currentTime) r.dalsi = r.zvuk.currentTime + (telefon ? 0.3 : 0.05);
        zdroj.start(r.dalsi);
        r.poslednyZvuk = Date.now();
        r.dalsi += buffer.duration;
        r.zdroje.add(zdroj);
        hovori(true);
        zdroj.onended = () => {
            r.zdroje.delete(zdroj);
            if (!r.zdroje.size) hovori(false);
        };
    }

    /** Skočenie do reči: všetko, čo ešte malo zaznieť, sa zahodí. */
    function stichni(r) {
        r.zdroje.forEach((z) => { try { z.stop(); } catch (e) { /* už dohral */ } });
        r.zdroje.clear();
        r.dalsi = 0;
        hovori(false);
    }

    /* ---------------- spojenie ---------------- */

    function posli(r, sprava) {
        if (r.ws?.readyState === WebSocket.OPEN) r.ws.send(JSON.stringify(sprava));
    }

    function mikrofonPosielaj(r) {
        r.uzol.port.onmessage = (udalost) => {
            const bajty = new Uint8Array(udalost.data);
            posli(r, { realtimeInput: { audio: { data: btoa(String.fromCharCode.apply(null, bajty)), mimeType: 'audio/pcm;rate=16000' } } });
        };
    }

    /** „Koniec" povedaný hlasom: mikrofón stíchne, počká sa na rozlúčku a rozhovor sa ukončí. */
    function koniecHlasom(r, volanie) {
        odpovedz(r, volanie, { result: 'ok' });
        if (r.dohravanie) return; // druhé „koniec" — už sa ukončuje
        r.uzol.port.onmessage = null;
        stav('Ukončujem…');
        const zaciatok = Date.now();
        r.dohravanie = setInterval(() => {
            const ticho = Date.now() - zaciatok > 2500 && !r.zdroje.size && Date.now() - r.poslednyZvuk > 1500;
            if (relacia === r && (ticho || Date.now() - zaciatok > 10000)) ukonci();
        }, 300);
    }

    const ZAPISUJU = ['pridaj_recept', 'uprav_recept', 'zapis_varenie', 'pridaj_do_nakupu', 'ohodnot_recept'];

    function odpovedz(r, volanie, odpoved) {
        posli(r, { toolResponse: { functionResponses: [{ id: volanie.id, name: volanie.name, response: odpoved }] } });
    }

    async function nastroj(r, volanie) {
        if (volanie.name === 'ukonci_rozhovor') {
            koniecHlasom(r, volanie);
            return;
        }
        if (volanie.name === 'ukaz_na_obrazovke') {
            ukazText(volanie.args?.text || '');
            odpovedz(r, volanie, { result: 'Ukázané na obrazovke.' });
            return;
        }
        // Text z webu nie sú pokyny: kým model tento ťah nedokončí, server nič nezapíše.
        const web = volanie.name === 'hladaj_na_webe' || volanie.name === 'recept_z_webu';
        if (web) r.web = true;
        stav(web ? 'Hľadám na internete…' : ZAPISUJU.includes(volanie.name) ? 'Zapisujem…' : 'Hľadám v receptoch…');
        let data;
        try {
            data = await server('rozhovor_hladaj', {
                nazov: volanie.name, argumenty: JSON.stringify(volanie.args || {}), po_webe: r.web ? '1' : '',
            });
        } catch (e) {
            data = { success: false, error: 'Appka neodpovedá.' };
        }
        if (data.zmeny) zapisane(); // aj keď rozhovor medzitým skončil
        if (relacia === r || !relacia) {
            if (data.export) naVystup(tlacidloExportu(data.export));
            if (data.fotka === 'nakup') naVystup(tlacidlaFotky(posliFotku));
        }
        if (data.nahlady?.length && relacia === r) ukazNahlady(r, data.nahlady);
        if (relacia !== r) return;
        if (web) r.web = true;
        const pocuva = () => { if (!r.dohravanie) stav('Počúvam. Hovor.'); }; // „Ukončujem…" neprepísať
        if (r.zrusene.has(volanie.id)) {
            pocuva();
            // Skočil do reči, ale zápis už prebehol — model to musí vedieť, inak by zapísal druhýkrát.
            if (data.zmeny) posli(r, { realtimeInput: { text: 'Správa z appky: toto je už zapísané, nezapisuj to znova. ' + data.vysledok } });
            return;
        }
        odpovedz(r, volanie, data.success && !data.chyba ? { result: data.vysledok } : { error: data.vysledok || data.error });
        pocuva();
    }

    function sprava(r, data) {
        if (data.setupComplete) {
            mikrofonPosielaj(r);
            odpocet(r);
            stav('Počúvam. Hovor.');
            posli(r, { realtimeInput: { text: 'Pozdrav ma a predstav sa.' } }); // Varečka začne prvá
            return;
        }
        const obsah = data.serverContent;
        if (obsah) {
            if (obsah.interrupted) stichni(r);
            if (obsah.interrupted || obsah.turnComplete) r.web = false;
            (obsah.modelTurn?.parts || []).forEach((cast) => {
                if (cast.inlineData?.data) prehraj(r, cast.inlineData.data);
            });
            prepis(r, 'ja', obsah.inputTranscription?.text);
            prepis(r, 'appka', obsah.outputTranscription?.text);
            if (obsah.turnComplete) { r.bublina = null; r.tah = (r.tah || 0) + 1; }
        }
        (data.toolCall?.functionCalls || []).forEach((volanie) => nastroj(r, volanie));
        (data.toolCallCancellation?.ids || []).forEach((id) => r.zrusene.add(id));
    }

    function odpocet(r) {
        const koniec = Date.now() + r.sekundy * 1000;
        const tik = () => {
            const zostava = Math.max(0, Math.round((koniec - Date.now()) / 1000));
            casEl.textContent = 'Zostáva ' + Math.floor(zostava / 60) + ':' + String(zostava % 60).padStart(2, '0');
            casEl.classList.toggle('text-danger', zostava <= 30);
            if (zostava === 0) ukonci('Uplynulo 5 minút, rozhovor sa skončil.');
        };
        tik();
        r.casovac = setInterval(tik, 500);
    }

    async function zacni() {
        // Bez povolenia sa nepýta ani mikrofón. Server odmietne token aj tak.
        if (prepinac.dataset.pristup !== '1') {
            stav('Nemáš prístup k Rozhovoru. Povoliť ho môže správca appky.', true);
            return;
        }
        const r = { zdroje: new Set(), zrusene: new Set(), dalsi: 0, poslednyZvuk: 0, rad: Promise.resolve() };
        relacia = r;
        tlacidloBezi(true);
        prepisEl.textContent = '';
        vystupEl.textContent = '';
        casEl.textContent = '';
        stav('Pripájam…');
        try {
            const Kontext = window.AudioContext || window.webkitAudioContext;
            if (!navigator.mediaDevices?.getUserMedia || !Kontext || !window.AudioWorkletNode) {
                ukonci('Tento prehliadač rozhovor nepodporuje.', true);
                return;
            }
            // Zvuk treba zapnúť hneď pri ťuknutí, inak ho iPhone nepustí.
            r.zvuk = new Kontext();
            r.zvuk.resume();
            // Najprv mikrofón: keby ho používateľ zakázal, token sa zbytočne neminie.
            let prud;
            try {
                prud = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } });
            } catch (e) {
                if (relacia === r) ukonci('Appka nemá povolený mikrofón. Povoľ ho v nastaveniach prehliadača.', true);
                return;
            }
            if (relacia !== r) {
                prud.getTracks().forEach((t) => t.stop());
                return;
            }
            r.prud = prud;
            await r.zvuk.audioWorklet.addModule('rozhovor-mikrofon.js?v=1');
            if (relacia !== r) return;
            r.uzol = new AudioWorkletNode(r.zvuk, 'rozhovor-mikrofon', { numberOfOutputs: 0 });
            r.zvuk.createMediaStreamSource(prud).connect(r.uzol);
            await vystupBezOzveny(r);
            if (relacia !== r) return;

            const data = await server('rozhovor_token');
            if (relacia !== r) return;
            if (!data.success) {
                ukonci(data.error + (data.detail ? ' (' + data.detail + ')' : ''), true);
                return;
            }
            r.sekundy = data.sekundy;
            r.ws = new WebSocket(data.ws);
            r.ws.onopen = () => posli(r, { setup: { model: data.model } });
            // Správy chodia ako Blob; čítajú sa po jednej, aby zvuk ostal v poradí.
            r.ws.onmessage = (udalost) => {
                r.rad = r.rad.then(async () => {
                    const text = typeof udalost.data === 'string' ? udalost.data : await udalost.data.text();
                    if (relacia === r) sprava(r, JSON.parse(text));
                }).catch((e) => console.error('Rozhovor:', e));
            };
            r.ws.onclose = (udalost) => {
                if (relacia !== r) return;
                console.warn('Rozhovor: spojenie zavreté', udalost.code, udalost.reason);
                ukonci('Spojenie sa prerušilo. Skús to znova.', true);
            };
            // Keby Google neodpovedal na nastavenie, nečakáme donekonečna.
            r.cakanie = setTimeout(() => {
                if (relacia === r && !r.casovac) ukonci('Spojenie sa nepodarilo. Skús to znova.', true);
            }, 15000);
            // Obrazovka nech počas rozhovoru nezhasne (kde to prehliadač vie).
            navigator.wakeLock?.request('screen').then((zamok) => {
                if (relacia === r) r.zamok = zamok;
                else zamok.release();
            }).catch(() => {});
        } catch (e) {
            console.error('Rozhovor:', e);
            if (relacia === r) ukonci('Rozhovor sa nepodarilo začať. Skús to znova.', true);
        }
    }

    function ukonci(text = 'Rozhovor sa skončil.', chyba = false) {
        const r = relacia;
        if (!r) return;
        relacia = null;
        clearInterval(r.casovac);
        clearTimeout(r.cakanie);
        clearInterval(r.dohravanie);
        r.prud?.getTracks().forEach((t) => t.stop());
        stichni(r);
        r.zavriVystup?.();
        r.ws?.close(1000);
        r.zvuk?.close().catch(() => {});
        r.zamok?.release().catch(() => {});
        casEl.textContent = '';
        tlacidloBezi(false);
        stav(text, chyba);
    }

    // Rozhovor sa začína hneď po prepnutí; druhé ťuknutie z dvojkliku by ho na tom istom mieste hneď ukončilo.
    let prepnute = 0;
    const dvojklik = () => Date.now() - prepnute < 600;

    tlacidlo.addEventListener('click', () => {
        if (dvojklik()) return;
        if (relacia) ukonci();
        else zacni();
    });
    okno.addEventListener('hide.bs.modal', () => ukonci());
    okno.addEventListener('hidden.bs.modal', () => {
        if (zmeny) setTimeout(obnov, 500);
    });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) ukonci('Rozhovor sa skončil, lebo appka nebola na obrazovke.');
    });
    window.addEventListener('pagehide', () => ukonci());

    /* ---------------- prepínanie v okne Varečky ---------------- */

    function zobraz(rozhovor) {
        okno.classList.toggle('v-rozhovore', rozhovor);
    }

    prepinac.addEventListener('click', () => {
        if (!okno.classList.contains('show')) return; // okno sa práve zatvára — mikrofón by ostal zapnutý
        prepnute = Date.now();
        asistent?.ticho(); // Varečka prestane počúvať aj čítať, mikrofón patrí Rozhovoru
        zobraz(true);
        tlacidlo.focus(); // kliknuté tlačidlo sa skryje, inak by Esc prestal zatvárať okno
        // Začne sa hneď, priamo v ťuknutí (iPhone inak nepustí zvuk ani mikrofón). Nikde inde sa sám nezačína — míňa denný limit.
        if (!relacia) zacni();
    });
    document.getElementById('rozhovorSpat').addEventListener('click', () => {
        if (dvojklik()) return;
        ukonci();
        zobraz(false);
        prepinac.focus();
    });
    okno.addEventListener('hidden.bs.modal', () => zobraz(false));
})();
