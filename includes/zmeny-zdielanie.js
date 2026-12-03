/* zmeny-zdielanie.js — Správa → Zmeny: zdieľanie vydania alebo celého prehľadu ako obrázok (3.7.2).
   Obrázok (PNG, šírka 1080 px) kreslí prehliadač do canvasu z údajov v <script id="zmeny-data">,
   nič sa neposiela na server. Prvé ťuknutie ukáže náhľad v okne, druhé ho pošle cez systémové
   „Zdieľať" (telefón: WhatsApp, Messenger…) — iPhone dovolí zdieľať len hneď po ťuknutí,
   preto sa obrázok pripraví vopred. Kde zdieľanie súborov nejde (PC, http://), ostáva Stiahnuť.
   Vkladá sa priamo do admin/zmeny.php. */
(function () {
  var dataEl = document.getElementById('zmeny-data');
  var okno = document.getElementById('zdielanie');
  if (!dataEl || !okno) return;
  var data = JSON.parse(dataEl.textContent || '{}');
  var vydania = data.vydania || [];

  var nahlad = document.getElementById('zdielanie-nahlad');
  var nadpisOkna = document.getElementById('zdielanie-nadpis');
  var tlZdielat = document.getElementById('zdielanie-zdielat');
  var tlStiahnut = document.getElementById('zdielanie-stiahnut');
  var tlZavriet = document.getElementById('zdielanie-zavriet');
  var hlaska = document.getElementById('zdielanie-hlaska');

  var SIRKA = 1080;
  var OKRAJ = 64;
  var MAX_VYSKA = 2700;            // dlhé vydanie sa skráti, zvyšok je na GitHube
  var PISMO_NADPIS = '"Bitter", Georgia, serif';
  var PISMO_TEXT = '"Work Sans", "Segoe UI", Roboto, Arial, sans-serif';
  var PISMO_KOD = '"Fira Code", ui-monospace, Menlo, Consolas, monospace';

  // farby zo Stitch návrhu (rovnaké ako na stránke)
  var FARBY = {
    light: { pozadie: '#FCF9F4', karta: '#FFFFFF', dlazdica: '#F6F3EE', text: '#1C1C19', tlmeny: '#594143',
             okraj: '#E0BEC1', primarna: '#780026', naPrimarnej: '#FFFFFF', sekundarna: '#805600', naSekundarnej: '#FFFFFF',
             terciarna: '#004231', naTerciarnej: '#FFFFFF' },
    dark:  { pozadie: '#131411', karta: '#1C1C19', dlazdica: '#20201D', text: '#E5E2DD', tlmeny: '#E0BEC1',
             okraj: '#594143', primarna: '#FFB2BA', naPrimarnej: '#670020', sekundarna: '#FFBA46', naSekundarnej: '#442C00',
             terciarna: '#8BD5B8', naTerciarnej: '#003829' }
  };

  var ikonaAppky = null;
  var pripravene = null;   // { blob, subor, nazov }
  var otvaraciePrvky = null;

  /* ---------- pomocné kreslenie ---------- */

  function zaoblenyObdlznik(ctx, x, y, w, h, r) {
    r = Math.min(r, h / 2, w / 2);
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
  }

  /** Úseky [[text, tučné], …] zalomí do riadkov širokých najviac sirka. */
  function zalom(ctx, behy, sirka, velkost, pismo, vahaTucna) {
    var slova = [];
    behy.forEach(function (beh) {
      String(beh[0]).split(/(\s+)/).forEach(function (cast) {
        if (cast !== '') slova.push({ t: cast, b: !!beh[1], medzera: /^\s+$/.test(cast) });
      });
    });
    var riadky = [];
    var riadok = [];
    var sirkaRiadku = 0;
    function font(b) { return (b ? (vahaTucna || '600') + ' ' : '400 ') + velkost + 'px ' + pismo; }
    function uzavri() {
      while (riadok.length && riadok[riadok.length - 1].medzera) riadok.pop();
      if (riadok.length) riadky.push(riadok);
      riadok = [];
      sirkaRiadku = 0;
    }
    slova.forEach(function (s) {
      ctx.font = font(s.b);
      var w = s.medzera ? ctx.measureText(' ').width : ctx.measureText(s.t).width;
      if (s.medzera) {
        if (riadok.length) { riadok.push({ t: ' ', b: s.b, w: w, medzera: true }); sirkaRiadku += w; }
        return;
      }
      if (sirkaRiadku + w > sirka && riadok.length) uzavri();
      // príliš dlhé slovo (adresa) rozdelíme po znakoch
      if (w > sirka) {
        var kus = '';
        Array.from(s.t).forEach(function (znak) {
          if (ctx.measureText(kus + znak).width > sirka && kus) {
            riadok.push({ t: kus, b: s.b, w: ctx.measureText(kus).width }); uzavri(); kus = '';
          }
          kus += znak;
        });
        s = { t: kus, b: s.b }; w = ctx.measureText(kus).width;
      }
      riadok.push({ t: s.t, b: s.b, w: w });
      sirkaRiadku += w;
    });
    uzavri();
    riadky.font = font;
    return riadky;
  }

  function kresliRiadky(ctx, riadky, x, y, vyskaRiadku, farba, farbaTucna) {
    riadky.forEach(function (riadok, i) {
      var px = x;
      riadok.forEach(function (kus) {
        ctx.font = riadky.font(kus.b);
        ctx.fillStyle = kus.b ? (farbaTucna || farba) : farba;
        if (!kus.medzera) ctx.fillText(kus.t, px, y + i * vyskaRiadku);
        px += kus.w;
      });
    });
  }

  /** Štítok (napr. verzia). Vráti šírku. */
  function stitok(ctx, kresli, x, y, text, pismo, velkost, pozadie, farba) {
    ctx.font = pismo;
    var w = ctx.measureText(text).width + velkost * 1.2;
    var h = velkost * 1.9;
    if (kresli) {
      ctx.fillStyle = pozadie;
      zaoblenyObdlznik(ctx, x, y, w, h, h / 2);
      ctx.fill();
      ctx.fillStyle = farba;
      ctx.textBaseline = 'middle';
      ctx.fillText(text, x + velkost * 0.6, y + h / 2 + 1);
      ctx.textBaseline = 'alphabetic';
    }
    return w;
  }

  function fajka(ctx, cx, cy, r, f) {
    ctx.fillStyle = f.primarna;
    ctx.beginPath(); ctx.arc(cx, cy, r, 0, Math.PI * 2); ctx.fill();
    ctx.strokeStyle = f.naPrimarnej;
    ctx.lineWidth = r * 0.22; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
    ctx.beginPath();
    ctx.moveTo(cx - r * 0.45, cy + r * 0.02);
    ctx.lineTo(cx - r * 0.12, cy + r * 0.35);
    ctx.lineTo(cx + r * 0.48, cy - r * 0.32);
    ctx.stroke();
  }

  /** Hlavička obrázka: ikona appky, názov a podnadpis. Vráti novú pozíciu y. */
  function hlavicka(ctx, kresli, f, y, podnadpis) {
    var velkost = 84;
    if (kresli) {
      if (ikonaAppky) {
        ctx.save();
        zaoblenyObdlznik(ctx, OKRAJ, y, velkost, velkost, 20);
        ctx.clip();
        ctx.drawImage(ikonaAppky, OKRAJ, y, velkost, velkost);
        ctx.restore();
      } else {
        ctx.fillStyle = f.primarna;
        zaoblenyObdlznik(ctx, OKRAJ, y, velkost, velkost, 20); ctx.fill();
      }
      ctx.fillStyle = f.text;
      ctx.font = '600 36px ' + PISMO_TEXT;
      ctx.fillText('Evidencia receptov', OKRAJ + velkost + 24, y + 38);
      ctx.fillStyle = f.tlmeny;
      ctx.font = '400 28px ' + PISMO_TEXT;
      ctx.fillText(podnadpis, OKRAJ + velkost + 24, y + 76);
    }
    return y + velkost + 44;
  }

  /** Päta: adresa appky. */
  function pata(ctx, kresli, f, y, vpravo) {
    if (kresli) {
      ctx.font = '400 28px ' + PISMO_TEXT;
      ctx.fillStyle = f.tlmeny;
      ctx.fillText(location.host || 'Evidencia receptov', OKRAJ, y + 28);
      if (vpravo) {
        ctx.font = '500 28px ' + PISMO_KOD;
        ctx.fillText(vpravo, SIRKA - OKRAJ - ctx.measureText(vpravo).width, y + 28);
      }
    }
    return y + 28 + OKRAJ;
  }

  /* ---------- obrázok jedného vydania ---------- */

  function kresliVydanie(ctx, kresli, f, v) {
    var y = hlavicka(ctx, kresli, f, OKRAJ, 'Čo je nové');
    var kartaY = y;
    var vnutri = 52;
    var x0 = OKRAJ + vnutri;
    var sirka = SIRKA - 2 * OKRAJ - 2 * vnutri;
    var vyskaKarty = 0;

    function obsah(kresliObsah) {
      var yy = kartaY + vnutri;
      // štítky a dátum
      var w = stitok(ctx, kresliObsah, x0, yy, v.tag, '500 28px ' + PISMO_KOD, 28, f.primarna, f.naPrimarnej);
      stitok(ctx, kresliObsah, x0 + w + 14, yy, v.migracia ? 'Migrácia SQL' : 'Bez migrácie',
        '600 26px ' + PISMO_TEXT, 26, v.migracia ? f.sekundarna : f.terciarna, v.migracia ? f.naSekundarnej : f.naTerciarnej);
      if (kresliObsah && v.datum) {
        ctx.font = '400 28px ' + PISMO_TEXT; ctx.fillStyle = f.tlmeny;
        ctx.textBaseline = 'middle';
        ctx.fillText(v.datum, x0 + sirka - ctx.measureText(v.datum).width, yy + 27);
        ctx.textBaseline = 'alphabetic';
      }
      yy += 54 + 36;
      // nadpis
      var nadpis = zalom(ctx, [[v.nazov, true]], sirka, 54, PISMO_NADPIS, '700');
      if (kresliObsah) kresliRiadky(ctx, nadpis, x0, yy + 46, 64, f.text);
      yy += nadpis.length * 64 + 28;

      var vynechane = 0;
      var koniec = false;
      v.sekcie.forEach(function (s) {
        if (koniec) { vynechane += s.p.length; return; }
        if (s.n) {
          var n = zalom(ctx, [[s.n, true]], sirka, 38, PISMO_NADPIS);
          if (yy + n.length * 48 + 60 > MAX_VYSKA - 260) { koniec = true; vynechane += s.p.length; return; }
          yy += 14;
          if (kresliObsah) kresliRiadky(ctx, n, x0, yy + 36, 48, f.text);
          yy += n.length * 48 + 18;
        }
        s.p.forEach(function (p) {
          if (koniec) { vynechane++; return; }
          var riadky = zalom(ctx, p.b, sirka - 56, 32, PISMO_TEXT);
          var pod = p.p.map(function (b) { return zalom(ctx, b, sirka - 96, 30, PISMO_TEXT); });
          var vyska = riadky.length * 46 + pod.reduce(function (a, r) { return a + r.length * 42 + 6; }, 0);
          if (yy + vyska > MAX_VYSKA - 260) { koniec = true; vynechane++; return; }
          if (kresliObsah) {
            fajka(ctx, x0 + 17, yy + 22, 17, f);
            kresliRiadky(ctx, riadky, x0 + 56, yy + 33, 46, f.tlmeny, f.text);
          }
          yy += riadky.length * 46;
          pod.forEach(function (r) {
            yy += 6;
            if (kresliObsah) {
              ctx.fillStyle = f.tlmeny;
              ctx.beginPath(); ctx.arc(x0 + 72, yy + 21, 5, 0, Math.PI * 2); ctx.fill();
              kresliRiadky(ctx, r, x0 + 96, yy + 31, 42, f.tlmeny, f.text);
            }
            yy += r.length * 42;
          });
          yy += 16;
        });
        yy += 12;
      });
      if (vynechane > 0) {
        var text = '+ ' + vynechane + ' ' + (vynechane === 1 ? 'ďalšia zmena' : vynechane < 5 ? 'ďalšie zmeny' : 'ďalších zmien') + ' v appke';
        if (kresliObsah) {
          ctx.font = '600 30px ' + PISMO_TEXT; ctx.fillStyle = f.primarna;
          ctx.fillText(text, x0, yy + 34);
        }
        yy += 52;
      }
      return yy - kartaY + vnutri - 12;
    }

    vyskaKarty = obsah(false);
    if (kresli) {
      ctx.fillStyle = f.karta;
      zaoblenyObdlznik(ctx, OKRAJ, kartaY, SIRKA - 2 * OKRAJ, vyskaKarty, 40); ctx.fill();
      ctx.strokeStyle = f.primarna; ctx.lineWidth = 3; ctx.stroke();
      obsah(true);
    }
    return pata(ctx, kresli, f, kartaY + vyskaKarty + 36, 'verzia ' + v.tag.replace(/^v/i, ''));
  }

  /* ---------- obrázok prehľadu ---------- */

  function kresliPrehlad(ctx, kresli, f) {
    var y = hlavicka(ctx, kresli, f, OKRAJ, 'Prehľad vydaní');
    var sirka = SIRKA - 2 * OKRAJ;
    var najnovsie = vydania[0];

    var nadpis = zalom(ctx, [['Čo je nové v appke', true]], sirka, 64, PISMO_NADPIS, '700');
    if (kresli) kresliRiadky(ctx, nadpis, OKRAJ, y + 54, 74, f.text);
    y += nadpis.length * 74 + 28;

    // tri dlaždice so štatistikou
    var dlazdice = [
      ['Vydania', String(vydania.length), f.primarna],
      ['Aktuálna', najnovsie ? najnovsie.tag : '–', f.text],
      ['Migrácie', String(data.migracie || 0), f.sekundarna]
    ];
    var medzera = 24;
    var wd = (sirka - 2 * medzera) / 3;
    if (kresli) {
      dlazdice.forEach(function (d, i) {
        var x = OKRAJ + i * (wd + medzera);
        ctx.fillStyle = f.dlazdica;
        zaoblenyObdlznik(ctx, x, y, wd, 156, 32); ctx.fill();
        ctx.strokeStyle = f.okraj; ctx.lineWidth = 2; ctx.stroke();
        ctx.font = '600 26px ' + PISMO_TEXT; ctx.fillStyle = f.tlmeny;
        ctx.fillText(d[0], x + 28, y + 50);
        ctx.font = '700 ' + (d[1].length > 6 ? 46 : 56) + 'px ' + PISMO_NADPIS; ctx.fillStyle = d[2];
        ctx.fillText(d[1], x + 28, y + 122);
      });
    }
    y += 156 + 52;

    if (kresli) {
      ctx.font = '600 38px ' + PISMO_NADPIS; ctx.fillStyle = f.text;
      ctx.fillText('Posledné vydania', OKRAJ, y + 34);
    }
    y += 34 + 28;

    // karta so zoznamom posledných vydaní
    var zoznam = vydania.slice(0, 6);
    var vnutri = 40;
    var x0 = OKRAJ + vnutri;
    var w0 = sirka - 2 * vnutri;
    var riadkyVydani = zoznam.map(function (v) {
      var r = zalom(ctx, [[v.nazov, true]], w0, 34, PISMO_TEXT);
      var dva = r.slice(0, 2);   // najviac dva riadky názvu
      dva.font = r.font;
      return dva;
    });
    var vyskaKarty = vnutri * 2 - 32;
    riadkyVydani.forEach(function (r) { vyskaKarty += 52 + 14 + r.length * 46 + 32; });

    if (kresli) {
      ctx.fillStyle = f.karta;
      zaoblenyObdlznik(ctx, OKRAJ, y, sirka, vyskaKarty, 40); ctx.fill();
      ctx.strokeStyle = f.okraj; ctx.lineWidth = 2; ctx.stroke();
      var yy = y + vnutri;
      zoznam.forEach(function (v, i) {
        var w = stitok(ctx, true, x0, yy, v.tag, '500 26px ' + PISMO_KOD, 26, f.primarna, f.naPrimarnej);
        if (v.migracia) {
          stitok(ctx, true, x0 + w + 12, yy, 'Migrácia SQL', '600 24px ' + PISMO_TEXT, 24, f.sekundarna, f.naSekundarnej);
        }
        ctx.font = '400 26px ' + PISMO_TEXT; ctx.fillStyle = f.tlmeny;
        ctx.textBaseline = 'middle';
        ctx.fillText(v.datum, x0 + w0 - ctx.measureText(v.datum).width, yy + 25);
        ctx.textBaseline = 'alphabetic';
        yy += 52 + 14;
        kresliRiadky(ctx, riadkyVydani[i], x0, yy + 30, 46, f.text, f.text);
        yy += riadkyVydani[i].length * 46 + 32;
        if (i < zoznam.length - 1) {
          ctx.strokeStyle = f.okraj; ctx.lineWidth = 2;
          ctx.beginPath(); ctx.moveTo(x0, yy - 16); ctx.lineTo(x0 + w0, yy - 16); ctx.stroke();
        }
      });
    }
    y += vyskaKarty + 36;
    return pata(ctx, kresli, f, y, vydania.length > 6 ? '+ ' + (vydania.length - 6) + ' starších' : '');
  }

  /* ---------- príprava obrázka ---------- */

  function nacitajPisma() {
    if (!document.fonts || !document.fonts.load) return Promise.resolve();
    var pisma = ['700 54px "Bitter"', '600 38px "Bitter"', '400 32px "Work Sans"', '600 32px "Work Sans"', '500 28px "Fira Code"'];
    var cakanie = Promise.all(pisma.map(function (p) { return document.fonts.load(p).catch(function () {}); }));
    var limit = new Promise(function (ok) { setTimeout(ok, 3000); });
    return Promise.race([cakanie, limit]);
  }

  function nacitajIkonu() {
    if (ikonaAppky) return Promise.resolve();
    return new Promise(function (ok) {
      var img = new Image();
      img.onload = function () { ikonaAppky = img; ok(); };
      img.onerror = function () { ok(); };
      img.src = '../app-icons/icon-192.png?v=5';
    });
  }

  function vyrobObrazok(kresli) {
    var f = document.documentElement.classList.contains('dark') ? FARBY.dark : FARBY.light;
    var platno = document.createElement('canvas');
    platno.width = SIRKA;
    platno.height = 10;
    var ctx = platno.getContext('2d');
    var vyska = Math.ceil(kresli(ctx, false, f));          // 1. prechod: zmerať výšku
    platno.height = Math.min(Math.max(vyska, 600), MAX_VYSKA + 200);
    ctx = platno.getContext('2d');
    ctx.fillStyle = f.pozadie;
    ctx.fillRect(0, 0, platno.width, platno.height);
    kresli(ctx, true, f);                                    // 2. prechod: nakresliť
    return new Promise(function (ok, chyba) {
      platno.toBlob(function (blob) { blob ? ok(blob) : chyba(new Error('toBlob')); }, 'image/png');
    });
  }

  function vieZdielatSubor(subor) {
    try { return !!(navigator.canShare && navigator.share && navigator.canShare({ files: [subor] })); }
    catch (e) { return false; }
  }

  function otvorOkno(nadpis) {
    otvaraciePrvky = document.activeElement;
    nadpisOkna.textContent = nadpis;
    nahlad.removeAttribute('src');
    nahlad.classList.add('hidden');
    hlaska.textContent = 'Pripravujem obrázok…';
    tlZdielat.disabled = true;
    tlStiahnut.disabled = true;
    okno.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    tlZavriet.focus();
  }

  function zavriOkno() {
    okno.classList.add('hidden');
    document.body.style.overflow = '';
    if (nahlad.src) URL.revokeObjectURL(nahlad.src);
    pripravene = null;
    if (otvaraciePrvky && otvaraciePrvky.focus) otvaraciePrvky.focus();
  }

  function priprav(nadpis, nazovSuboru, textZdielania, kresli) {
    otvorOkno(nadpis);
    Promise.all([nacitajPisma(), nacitajIkonu()]).then(function () {
      return vyrobObrazok(kresli);
    }).then(function (blob) {
      var subor = new File([blob], nazovSuboru, { type: 'image/png' });
      pripravene = { blob: blob, subor: subor, text: textZdielania, nazov: nazovSuboru };
      nahlad.src = URL.createObjectURL(blob);
      nahlad.classList.remove('hidden');
      var zdielat = vieZdielatSubor(subor);
      tlZdielat.classList.toggle('hidden', !zdielat);
      tlZdielat.disabled = !zdielat;
      tlStiahnut.disabled = false;
      hlaska.textContent = zdielat ? 'Obrázok je pripravený.' : 'Obrázok si stiahni a pošli ďalej.';
    }).catch(function (e) {
      if (window.console) console.error('Zdieľanie: obrázok sa nepodarilo pripraviť', e);
      hlaska.textContent = 'Obrázok sa nepodarilo pripraviť. Skús to znova.';
    });
  }

  tlZdielat.addEventListener('click', function () {
    if (!pripravene) return;
    navigator.share({ files: [pripravene.subor], title: 'Evidencia receptov', text: pripravene.text })
      .catch(function (e) {
        if (e && e.name !== 'AbortError') hlaska.textContent = 'Zdieľanie nevyšlo, obrázok si môžeš stiahnuť.';
      });
  });

  tlStiahnut.addEventListener('click', function () {
    if (!pripravene) return;
    var a = document.createElement('a');
    a.href = URL.createObjectURL(pripravene.blob);
    a.download = pripravene.nazov;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000);
  });

  tlZavriet.addEventListener('click', zavriOkno);
  okno.addEventListener('click', function (e) { if (e.target === okno) zavriOkno(); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !okno.classList.contains('hidden')) zavriOkno();
  });

  // tlačidlá Zdieľať pri vydaniach a Zdieľať prehľad
  document.addEventListener('click', function (e) {
    var tl = e.target.closest ? e.target.closest('[data-zdielaj]') : null;
    if (!tl) return;
    e.preventDefault();
    var kto = tl.getAttribute('data-zdielaj');
    if (kto === 'prehlad') {
      priprav('Prehľad vydaní', 'evidencia-receptov-prehlad.png',
        'Čo je nové v appke Evidencia receptov', function (ctx, kresli, f) { return kresliPrehlad(ctx, kresli, f); });
      return;
    }
    var v = vydania[parseInt(kto, 10)];
    if (!v) return;
    priprav('Vydanie ' + v.tag, 'evidencia-receptov-' + v.tag + '.png',
      'Čo je nové v appke Evidencia receptov — verzia ' + v.tag.replace(/^v/i, ''),
      function (ctx, kresli, f) { return kresliVydanie(ctx, kresli, f, v); });
  });
})();
