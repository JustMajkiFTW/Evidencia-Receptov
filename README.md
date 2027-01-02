# Evidencia receptov

Rodinná webová appka na recepty. Beží v prehliadači a dá sa pridať na plochu telefónu ako aplikácia (PWA). Je pre malú skupinu ľudí, ktorí si recepty spravujú spoločne, a má veľké ovládacie prvky, aby sa s ňou dobre pracovalo aj starším.

## Čo appka vie

- **Rodiny** (4.0): každý sa vie sám zaregistrovať (len prihlasovacie meno, e-mail a heslo), potom si založí rodinu alebo sa pripojí pozývacím kódom či odkazom. Recepty, fotky, hodnotenia, história varenia, nákup, objednané jedlo, kuchárky v PDF, upozornenia aj pripojenie k Claude sú len pre rodinu — iné rodiny ich nevidia. Zoznam surovín, kategórie a kuchárske weby sú spoločné. Pozri [Rodiny](#rodiny).
- **Recepty** s kategóriou, časom prípravy, porciami, postupom a **galériou fotiek** (každé varenie môže mať vlastnú fotku s dátumom).
- **Suroviny z číselníka.** Vyhľadávanie ignoruje veľké písmená a diakritiku, pri preklepe appka ponúkne „Nemysleli ste Paradajky?“.
- **Hľadanie receptov po slovensky.** Nezáleží na páde ani na diakritike: „kuraciu cigánsku“ nájde „Kuracia cigánska“, „gulášu“ nájde „Hovädzí guláš“. Keď nič nesedí presne, appka skúsi podobné názvy („rezne“ → „Vyprážaný rezeň“). Platí v hľadaní aj pre AI asistenta.
- **Výživové hodnoty na porciu** (kcal, bielkoviny, sacharidy, tuky, cukry, nasýtené tuky, vláknina, soľ) ako všeobecný odhad zo surovín. Hodnoty surovín doplní AI samo, admin ich môže opraviť. Pozri [Výživové hodnoty](#výživové-hodnoty).
- **Prepočet porcií** s prevodom jednotiek (2000 g → 2 kg, 0,5 PL → 1½ ČL).
- **Spoločný nákupný zoznam.** Zlúči suroviny z viacerých receptov, dá sa odškrtávať a poslať do Google Keep. Zmeny od ostatných sa ukážu do pár sekúnd a keď niekto niečo pridá, ostatným príde upozornenie. Množstvo sa dá zadať pri pridávaní (aj priamo v texte: „2 l mlieko", „mlieko 2l", „pol kila masla") a pri každej položke upraviť ťuknutím na ceruzku (veľké − / + a jednotka).
- **Uvarené, hodnotenie a história.** Pri recepte je vidno, kedy sa naposledy varil, a po 90 dňoch appka pripomenie, že by sa hodil zopakovať.
- **Objednané jedlo** (Wolt, Bolt Food, Bistro.sk a iné) zvlášť od receptov: kedy sme naposledy mali objednané jedlo, z akej reštaurácie a čo to bolo. Ku každej objednávke sa dá pridať fotka a ohodnotiť ju hviezdičkami, klik na objednávku otvorí jej náhľad (ako pri recepte). Hľadanie, filter podľa služby, objednávky po mesiacoch so súčtom cien. Samostatná stránka na celú obrazovku: na PC v bočnej ponuke pod Receptami, na telefóne v spodnej lište.
- **Upozornenia do telefónu** na nový recept, uvarený recept (aj s tým, kedy sa varil naposledy), novú objednávku jedla, nové hodnotenie, pridanie do nákupu a dlho nevarené recepty.
- **Prihlásenie** heslom alebo odtlačkom prsta či Face ID, s možnosťou zostať prihlásený 90 dní.
- **Recepty bez internetu** (len na čítanie).
- **Inštalácia na plochu.** Na telefóne v prehliadači appka namiesto prihlásenia najprv ukáže, ako si ju pridať na plochu (Android tlačidlom, iPhone obrázkovým návodom); dá sa preskočiť.
- **Recept z fotky.** AI (Gemini, Claude alebo OpenAI) z fotky jedla alebo kuchárky navrhne celý recept, ty ho skontroluješ a uložíš. Nepovinné.
- **AI asistentka Varečka v appke.** Ťukneš na AI (spodná lišta, na PC bočná ponuka), Varečka ťa pozdraví menom a povieš, čo potrebuješ: „čo treba kúpiť?", „kedy sme naposledy robili guláš?", „navrhni recept na bábovku a ulož ho", „v guláši daj tri cibule". Každú odpoveď povie aj nahlas (aj na napísanú otázku), 🔊 pri odpovedi ju zopakuje. Rozumie aj osloveniu „Vareška", „Varecha"… Používa ten istý kľúč k AI ako recept z fotky, nikto si nemusí zakladať žiadny účet. Pozri [AI asistent](#ai-asistent).
- **Sprievodca appkou** pri prvom otvorení, ako tutoriál v hre: Varečka ukáže, čo kde v appke je (zvýraznené tlačidlo a bublina s textom, ktorý povie AI hlasom). Kroky bez ťukania idú ďalej samy, keď Varečka dohovorí (⏸ pozastaví, ↺ zopakuje). Kde treba, ťukneš na zvýraznené tlačidlo sám (ukáže ho ruka) — otvorí sa naozajstné okno (recept, Pridať, Nákup, AI, Viac) a Varečka ukáže, čo v ňom je, aj s ukážkami: písanie do hľadania, kategória, celý recept (fotky, kategória a čas, hodnotenie, suroviny s prepočtom porcií, výživové hodnoty, postup, Zdieľať/Upraviť/História, Do nákupu, Uvarené — na ukážku si vyberie recept s fotkou a výživou, čo recept nemá, preskočí) a v nákupe naozaj pridá „2 l mlieko“ a odškrtne ho. Ukážková položka je len na obrazovke (na server nejde, ostatní ju neuvidia) a po zavretí nákupu zmizne. Nič sa pri tom neukladá. Od 3.15 je **po častiach** (Hľadanie receptov, Recept, Pridať recept, Nákupný zoznam, Varečka, Objednané jedlo — do 3.23 aj Letáky, od 3.16 aj Nastavenia): po každej časti sa dá prestať („Stačilo“) a appka si pamätá prejdené časti — nabudúce ponúkne pokračovať od ďalšej (alebo od začiatku). „Teraz nie“ a Ukončiť sprievodcu len odložia, sám sa ponúkne najviac trikrát. Cez Viac → Prehliadka appky (na PC v bočnej ponuke) si vyberieš časť, ktorú chceš vidieť, prejdené majú fajku. Od 3.16 ukáže aj tip z kuchárskeho webu (Uložiť do appky), príklady otázok pre Varečku (aj hľadanie na weboch), Objednané jedlo a Nastavenia (upozornenia — s tlačidlom **Zapnúť upozornenia**, prihlásenie odtlačkom, jazyk); v appke bez receptov ukáže ukážkový recept (palacinky), len na obrazovke. Od 3.17 po aktualizácii, keď v sprievodcovi pribudlo niečo nové, raz ukáže **len novinky**, a pri prvom otvorení Nákupu, Pridať, Varečky, Letákov a Objednaného jedla krátku **radu** (bublina bez stmavenia a bez hlasu, tlačidlo Rozumiem) — len kým tú časť sprievodcu človek neprešiel.
- **Tip na dnešný obed** na úvode receptov: náhodné hlavné jedlo z kuchárskych webov (Varecha.sk, Recepty.sk, Dobrú chuť a ďalšie zo Správy), pri každom otvorení iné. Tlačidlá **Otvoriť recept**, **Uložiť do appky** a **Do nákupu**. Pozri [Tip na dnešný obed](#tip-na-dnešný-obed). (Letáky obchodov boli v 3.6–3.23, v 3.24 sú zrušené.)
- **Recepty z kuchárskych webov** (3.9): Varecha.sk, Recepty.sk a Dobrú chuť, od 3.10 aj ďalšie, ktoré admin pridá v **Správe → Kuchárske weby** (s poradím, kde sa hľadá najprv). Tip na dnešný obed aj tip týždňa môže byť recept z webu, na ktorý sú suroviny v akcii (so zdrojom a odkazom, tlačidlá Otvoriť recept, Do nákupu a **Uložiť do appky**), a Varečka vie na týchto weboch hľadať („nájdi na internete recept na perkelt"). Pozri [Recepty z kuchárskych webov](#recepty-z-kuchárskych-webov).
- **Kuchárky v PDF.** Admin nahrá kuchárky v PDF (v Správe alebo cez FTP do priečinka `kucharky/`), appka z nich vytiahne text a AI asistent aj Claude v nich hľadajú, čo by sa dalo uvariť, aj s názvom knihy a stranou. Pozri [Kuchárky v PDF](#kuchárky-v-pdf).
- **AI asistent (Claude).** Appka sa dá pripojiť k asistentovi Claude. Potom mu stačí napísať alebo povedať, nech recept nájde a uloží do appky, zapíše varenie alebo pridá suroviny do nákupu. Od 3.7 vidí „Pripojiť k Claude" len admin (appka má vlastnú AI asistentku), vytvorené pripojenia fungujú ďalej. Nepovinné, pozri [AI asistent](#ai-asistent-claude).
- **Rozloženie pre telefón** (horná lišta s menom, prepínačom motívu a tlačidlom Pridať, spodná lišta so štyrmi dlaždicami Recepty, Nákup, AI, Viac — rovnaká aj v Správe, formulár v troch krokoch) a **pre PC** (bočná ponuka), svetlý a tmavý vzhľad. Rýchle dvojité ťuknutie stránku na telefóne nepriblíži, zväčšiť sa dá dvoma prstami.
- **Vzhľad „Kuchynská tabuľa"** (od 3.7): teplý drevený kuchynský stôl — ovsené pozadie (v tmavom motíve tmavý orech), paprikové tlačidlá, výrazné 2 px okraje a zaoblené karty. Písmo Atkinson Hyperlegible (navrhnuté pre slabší zrak), nadpisy Newsreader, gramáže a ceny IBM Plex Mono. Na úvode receptov je **Tip na dnešný obed** (od 3.24 náhodné hlavné jedlo z kuchárskych webov, pri každom otvorení iné, pozri [Tip na dnešný obed](#tip-na-dnešný-obed)), dlaždice kategórií s počtom receptov, **Objednané jedlá** s útratou za mesiac a pripomienka receptu nevareného viac ako 90 dní aj s tým, kto ho varil naposledy. Pri hľadaní alebo výbere kategórie sa úvod skryje.
- **Po slovensky aj po česky.** Každý si v Nastaveniach (na telefóne Viac → Jazyk, na PC v bočnej ponuke SK / CZ) vyberie jazyk, platí pre jeho účet na všetkých zariadeniach. Kto si ešte nevybral, dostane jazyk telefónu (český telefón otvorí appku aj prihlásenie rovno po česky). Appka sa vždy otvorí rovno v jeho jazyku: po prepnutí na češtinu sa celá preloží, kým sa načíta znova, a keď niekto iný pridá recept, stránka chvíľu (najviac 5 s) počká na jeho preklad namiesto toho, aby blikla po slovensky. Po česky je celá appka aj sprievodca, Správa, upozornenia do telefónu (každý ich dostane vo svojom jazyku) a **Varečka** — odpovedá po česky a hovorí českým hlasom (rovnaký hlas Google, len cs-CZ; hlas telefónu na iPhone Zuzana), rozumie po česky aj po slovensky. Po česky sú aj **recepty** (názov, postup, poznámky), **suroviny**, kategórie, nákupný zoznam a objednávky — píše sa ďalej po slovensky a v databáze ostáva slovenčina, české preklady sa ukladajú bokom (zoznam surovín je preložený vopred, ostatné preloží AI raz pri prvom zobrazení alebo hneď po uložení receptu). Hľadanie receptov aj surovín funguje aj po česky („kuřecí", „mléko"). Pri úprave receptu je vo formulári pôvodný slovenský text. Prihlasovacia stránka má dole odkazy Slovenčina / Čeština. Pozri [Preklad](#preklad-do-češtiny).
- **Roly:** **Admin** (od 4.0 **Správca appky**, aj Správa), **Používateľ** (bežný člen rodiny) a **Pozerateľ** — appku a recepty len pozerá: nevidí tlačidlá Pridať, Upraviť, Zmazať, Uvarené, Do nákupu ani hodnotenie, nákupný zoznam a objednané jedlo vidí len na čítanie a sprievodca mu ukáže len to, čo môže. **AI asistentku Varečku** má, ale len na pozeranie: nájde recept, povie, čo v ňom je, kedy a kto ho varil, čo je v akcii a čo uvariť, recept z kuchárky aj uloženie do poznámok v telefóne — nástroje, ktoré zapisujú (pridať či upraviť recept, Uvarené, hodnotenie, nákup, nákup z fotky), nedostane. Server zápis od pozerateľa odmietne aj mimo tlačidiel appky. Rolu nastaví admin v Správe → Používatelia (pri novom účte aj tlačidlom **Rola** pri existujúcom), zmena platí hneď, bez odhlásenia. Od 4.0 s rodinami nastavuje Pozerateľa správca rodiny na stránke **Rodina**.
- **Správa** používateľov, kategórií, surovín a kuchárskych webov pre admina, v rovnakom vzhľade ako zvyšok appky (na PC bočná ponuka, na telefóne spodná lišta).
- **Zmeny** v Správe: prehľad všetkých vydaní podľa generácií (3.x, 2.x, 1.x) s hľadaním a filtrom „Len migrácie“, na telefóne aj na PC. Berie sa priamo z GitHub Releases, takže nový Release sa tam ukáže sám. Vydanie aj celý prehľad sa dá **zdieľať ako obrázok** (na telefóne rovno do WhatsAppu či Messengera, na PC stiahnuť).

## Požiadavky

| | |
|---|---|
| Server | Apache s povoleným `.htaccess` (pri nginx pozri [nižšie](#nginx)) |
| PHP | 8.4.1 alebo novšie, rozšírenia `pdo_mysql`, `openssl`, `curl`, `mbstring`, `gd` |
| Databáza | MariaDB 10.5 alebo novšia |
| Composer | Na stiahnutie knižníc do `vendor/`. Stačí ho mať na vlastnom počítači. |
| HTTPS | Potrebné pre pridanie na plochu, upozornenia a biometriu |

Node.js ani žiadne zostavovanie netreba, súbory sa nahrávajú tak, ako sú.

> **Prečo ešte Composer:** upozornenia už žiadnu knižnicu nepotrebujú, posiela ich vlastný kód v `includes/webpush.php`. Biometria (`webauthn/`) však stojí na knižnici `web-auth/webauthn-lib` a `includes/functions.php` načítava `vendor/autoload.php` na každej stránke. Bez `vendor/` appka nebeží vôbec.

## Inštalácia na webhosting

1. **Knižnice.** V priečinku projektu spusti `composer install --no-dev`. Vznikne priečinok `vendor/`.
2. **Súbory.** Nahraj celý projekt aj s `vendor/` na server, napríklad cez FTP. Appka funguje v koreni domény aj v podpriečinku. Do priečinka `uploads/` musí PHP vedieť zapisovať (práva 755 alebo 775). Fotky receptov idú do `uploads/recipes/`, fotky objednaného jedla do `uploads/objfood/` (ten si appka vytvorí sama pri prvej fotke).
3. **Databáza.** V administrácii hostingu vytvor databázu a používateľa s heslom. V phpMyAdmin klikni na **Import** a nahraj `sql/instalacia.sql`.
4. **Sprievodca.** Otvor `https://tvoja-domena/install.php`. Skontroluje server, pripraví obsah súboru `includes/.env` aj s kľúčmi (ulož ho, doplň údaje k databáze a obnov stránku) a vytvorí prvého admina.
5. **Upratanie.** Zmaž `install.php` zo servera a v administrácii hostingu zapni HTTPS (Let's Encrypt býva zadarmo).
6. **Cron (nepovinné).** Pripomienka „dlho ste nevarili" sa pošle pri prvom otvorení appky v daný deň medzi 9:00 a 20:00. Ak má chodiť aj vtedy, keď appku nikto neotvorí, nastav denné volanie `https://tvoja-domena/cron.php?key=HODNOTA_CRON_KEY`.

Verejná registrácia neexistuje, účty vytvára admin v **Správe**. Upozornenia a prihlásenie odtlačkom si každý zapne v appke sám. Na iPhone fungujú upozornenia len v appke pridanej na plochu (iOS 16.4 a novší).

**Inštalácia na plochu (3.8):** keď sa stránka otvorí na telefóne v prehliadači, namiesto prihlásenia sa najprv ukáže **Nainštaluj si appku** (`instalacia.js`). Na Androide (Chrome, Edge, Samsung) je tlačidlo **Inštalovať appku** a prehliadač sa už len opýta; ak tlačidlo neponúkne (appka už je nainštalovaná alebo to prehliadač nevie), ukáže návod cez ponuku ⋮. Na iPhone a iPade (Safari aj Chrome) Apple inštaláciu tlačidlom nedovolí, preto je tam obrázkový návod Zdieľať → Pridať na plochu → Pridať. V prehliadači vo vnútri Messengera, Facebooku či Instagramu návod, ako stránku otvoriť v normálnom prehliadači. Dole je **Pokračovať v prehliadači** — zariadenie si to zapamätá a ďalej ukazuje rovno prihlásenie (po zlom hesle sa inštalácia neukáže). V appke z plochy sa nič z toho neukazuje. Na PC sa prihlásenie nemení, len keď to prehliadač vie, pribudne pod ním tlačidlo **Nainštalovať appku do počítača** (a v bočnej ponuke **Nainštalovať appku**). Kto je už prihlásený v prehliadači, nájde návod vo **Viac → Nainštalovať appku**; tam vedie aj „Ako na to" pri upozorneniach na iPhone. Inštalácia potrebuje HTTPS — na domácom `http://` serveri sa dá vyskúšať len vzhľad návodu.

**Kontrola na záver:** adresa `https://tvoja-domena/includes/.env` musí vrátiť chybu 403 alebo 404 a prihlásenie aj pridanie receptu s fotkou musí fungovať.

### Lokálne spustenie

```
composer install --no-dev
mysql -u root -p -e "CREATE DATABASE recepty CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci; CREATE USER 'recepty'@'localhost' IDENTIFIED BY 'zvol-si-heslo'; GRANT ALL ON recepty.* TO 'recepty'@'localhost';"
mysql -u recepty -p recepty < sql/instalacia.sql
php -S localhost:8000
```

Potom otvor `http://localhost:8000/install.php` a do `.env` daj `APP_HOST=localhost`. Heslo k databáze nesmie byť prázdne, takže účet `root` bez hesla z XAMPP-u appka neprijme.

- Vstavaný server PHP nepozná `.htaccess` a vydal by aj `includes/.env`. Používaj ho len na `localhost`, nikdy ho nesprístupňuj do siete.
- Na `localhost` funguje všetko okrem biometrie, tá potrebuje HTTPS na `APP_HOST`. Z iného zariadenia v domácej sieti bez HTTPS nefunguje ani plocha, offline režim a upozornenia.

### Docker (lokálne)

Najjednoduchšie spustenie na vlastnom počítači: netreba inštalovať PHP, MariaDB ani Composer, stačí [Docker Desktop](https://www.docker.com/products/docker-desktop/). Je to **len na skúšanie doma**, appka na serveri beží ďalej na webhostingu.

```
docker compose up --build
```

Prvé spustenie trvá pár minút (stiahne sa PHP 8.4 s Apache, MariaDB 10.11 a knižnice do `vendor/`). Keď sa vo výpise objaví `Appka je pripravená`, otvor **http://localhost:8080** a prihlás sa menom **admin** a heslom **recepty**. Databáza sa naplní sama zo `sql/instalacia.sql`, `install.php` netreba.

| Príkaz | Čo spraví |
|---|---|
| `docker compose up --build` | Spustí appku (Ctrl+C ju zastaví). S `-d` beží na pozadí. |
| `docker compose down` | Zastaví appku. Recepty v lokálnej databáze ostanú. |
| `docker compose down -v` | Zastaví appku a **zmaže** lokálnu databázu aj stiahnuté knižnice. |
| `docker compose logs -f app` | Výpis appky a chýb PHP. |
| `docker compose exec app bash testy/spusti-testy.sh` | [Testy](#testy) priamo v kontajneri (appka musí bežať). |
| `docker compose --profile db up` | Spustí aj Adminer na prehliadanie databázy: http://localhost:8081 (server `db`, používateľ `recepty`, heslo `recepty-lokalne-heslo`). |

- **Kód sa nekopíruje.** Priečinok projektu je pripojený do kontajnera, zmena v súbore je vidno po obnovení stránky. Pri CSS a JS si prehliadač drží starú verziu v cache service workera, kým sa nezvýši `CACHE_NAME` (alebo v nástrojoch prehliadača zaškrtni *Update on reload*).
- **Nová verzia z GitHubu:** po `git pull` stačí `docker compose up --build`. Pri štarte sa vždy spustí `sql/instalacia.sql` aj všetky migrácie (dajú sa spúšťať opakovane), takže lokálna databáza sa doplní sama, a keď sa zmení `composer.lock`, knižnice sa stiahnu znova.
- **Nastavenie** je v `docker-compose.yml` (databáza, `APP_HOST=localhost`, lokálne kľúče na upozornenia, `APP_DEBUG=1`). Heslá v ňom platia len pre tento počítač. Port `8080` sa dá zmeniť premennou `RECEPTY_PORT`.
- **AI** (recept z fotky, AI asistent): skopíruj `docker/.env.example` ako `docker/.env` a doplň kľúč. Ak máš v projekte aj `includes/.env`, appka si z neho vezme to, čo Docker nenastavuje (napr. AI kľúče), databázu a adresu však vždy prepíše Docker.
- **Fotky a kuchárky** sa ukladajú do `uploads/` a `kucharky/` v projekte, rovnako ako na serveri (na GitHub nejdú).
- Appka je dostupná len z tohto počítača (`127.0.0.1`). Biometria na `http://localhost` nefunguje, potrebuje HTTPS, všetko ostatné áno.
- **Claude Code:** v `.claude/launch.json` je nastavenie náhľadu — Claude Code spustí `docker compose up` a appku ukáže na porte 8080.
- Na server sa nič z toho nenahráva (`docker/`, `docker-compose.yml`, `.claude/` sú vylúčené v `nasadenie.yml`). Či Docker funguje, overuje `.github/workflows/docker.yml`.

### Testovanie na domácom serveri

Testovacia kópia appky na vlastnom serveri (homelab) s Dockerom: nová verzia sa dá vyskúšať v celej domácej sieti skôr, než pôjde do `main` a na server pre rodinu. Má vlastnú databázu a fotky, so skutočnou appkou nemá nič spoločné.

**Ako to funguje:** appka beží z vetvy **`test`** na GitHube. Kontajner `aktualizator` sa každú minútu pozrie, či na nej nie je nový commit. Keď áno, stiahne ho, appku reštartuje (pri zmene v `docker/` ju aj znova postaví, migrácie sa spustia samy) a počká, kým odpovie. Čo práve beží, ukáže `http://recepty.home/nasadene.txt`, a ak je nastavené ntfy, príde upozornenie. Keď je verzia v poriadku, vetva `test` sa zlúči do `main`.

```
nová zmena → commit do vetvy test → domáci server ju sám nasadí → vyskúšať → zlúčiť do main → release
```

**Inštalácia (raz, na serveri):**

```
sudo git clone -b test https://github.com/JustMajkiFTW/Evidencia-Receptov.git /opt/recepty-test
cd /opt/recepty-test/docker/homelab
sudo cp .env.example .env
sudo nano .env          # heslá, priečinok na dáta, port, ntfy, AI kľúče
sudo docker compose up -d --build
```

Potom v **Nginx Proxy Manager** pridaj Proxy Host `recepty.home` → IP servera, port `8095` (s pravidlom `*.home` v AdGuard netreba nič ďalšie) a prihlás sa menom a heslom z `RECEPTY_ADMIN_MENO` / `RECEPTY_ADMIN_HESLO`. Stack uvidíš aj v Portaineri (ako vytvorený mimo neho) a výpis v Dozzle alebo cez `sudo docker compose logs -f`.

- Fotky, kuchárky a databáza sú v `RECEPTY_DATA` (predvolene `/data/recepty-test`), mimo priečinka s kódom. Cache (AI hlas, recepty z webov a tip na obed, výber hlasu) je v `includes/cache/` v priečinku s kódom — pri štarte mu kontajner nastaví vlastníka `www-data`, inak by doňho Apache nemohol zapisovať (od 3.7). Priečinok `/opt/recepty-test` spravuje aktualizátor — ručné zmeny v ňom pri ďalšej verzii zmiznú.
- Keď `docker compose up` hlási `Pool overlaps with other one`, rozsah siete `RECEPTY_SIET` už používa iný stack. Obsadené rozsahy vypíše `sudo docker network inspect $(sudo docker network ls -q) --format '{{.Name}} {{range .IPAM.Config}}{{.Subnet}} {{end}}'`, v `.env` daj voľný a spusti `sudo docker compose up -d`.
- Na inú vetvu sa dá prepnúť v `.env` (`RECEPTY_VETVA`) a `sudo docker compose up -d`.
- Appka beží cez obyčajné `http://`, takže na telefóne nejde pridať na plochu, upozornenia ani biometria. Všetko ostatné (aj AI asistent s písaním) sa dá vyskúšať.
- Aktualizátor má prístup k Dockeru na serveri (`docker.sock`, rovnako ako Portainer) a spúšťa kód z vetvy `test`. Do repozitára môžeš nahrávať len ty, takže beží len tvoj kód.
- Na skúšku so skutočnými receptami: exportuj databázu v phpMyAdmin na hostingu a na serveri ju nahraj príkazom `sudo docker compose exec -T db mariadb -u recepty -pHESLO_Z_ENV recepty < zaloha.sql`.

### nginx

Appka chráni `includes/` a `sql/` súbormi `.htaccess`, ktoré pozná len Apache. Na nginx musíš prístup zakázať sám, inak si ktokoľvek stiahne `includes/.env` s heslami:

```nginx
location ^~ /includes/ { deny all; }
location ^~ /sql/      { deny all; }
location ^~ /vendor/   { deny all; }
```

## Nastavenie v `includes/.env`

Vzor je v `includes/.env.example`. Súbor obsahuje heslá, preto nepatrí na GitHub (je v `.gitignore`).

| Premenná | Význam |
|---|---|
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | Pripojenie k databáze. Heslo nesmie byť prázdne. `DB_CHARSET` je nepovinné (predvolene `utf8mb4`). |
| `APP_HOST` | Doména appky bez `https://` a bez lomky, napr. `recepty.example.com`. Potrebuje ju biometria. |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | Kľúče pre upozornenia, vygeneruje ich `install.php`. Nemeň ich, inak si všetci musia upozornenia povoliť znova. |
| `VAPID_SUBJECT` | Kontakt na správcu v tvare `mailto:meno@domena.sk`. |
| `CRON_KEY` | Tajný kľúč pre `cron.php`, aspoň 16 znakov. Prázdny = cron vypnutý. |
| `APP_DEBUG` | `1` zobrazí presnú chybu na obrazovke. V prevádzke nechaj `0`. |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_SIFROVANIE`, `SMTP_USER`, `SMTP_PASS` | Schránka, z ktorej appka posiela maily (4.1). `SMTP_SIFROVANIE` je `ssl` (port 465) alebo `tls` (port 587). Bez `SMTP_HOST` sa maily neposielajú. |
| `MAIL_OD`, `APP_URL` | Nepovinné: odosielateľ (predvolene `SMTP_USER`) a adresa appky v odkazoch (predvolene `https://APP_HOST/…`). `MAIL_PRIECINOK` uloží maily do priečinka namiesto odoslania (testy). |
| `GEMINI_API_KEY`, `ANTHROPIC_API_KEY`, `OPENAI_API_KEY`, `GROQ_API_KEY`, `MISTRAL_API_KEY` | Kľúče k AI (recept z fotky, AI asistent, výživa). Stačí jeden, bez kľúča sú tieto funkcie vypnuté. Gemini a Groq majú bezplatnú verziu, pozri [AI zadarmo](#ai-zadarmo-gemini--groq). Groq fotky nevie. |
| `AI_PORADIE` | V akom poradí služby skúšať, predvolene `gemini,groq,claude,openai,mistral`. Keď prvá zlyhá (minutý limit, výpadok), skúsi sa ďalšia. |
| `AI_DENNY_LIMIT` | Koľko fotiek môže jeden používateľ poslať za deň, predvolene `5` (do 4.0 `20`; `0` = bez limitu). Celá rodina spolu najviac dvojnásobok. |
| `AI_ASISTENT_MODEL_GEMINI`, `…_CLAUDE`, `…_OPENAI`, `…_MISTRAL`, `…_GROQ` | Iný model len pre AI asistenta (napr. rýchlejší `gemini-flash-lite-latest`). Prázdne = rovnaké ako pri fotke. |
| `AI_ASISTENT_DENNY_LIMIT` | Koľko otázok môže jeden používateľ položiť AI asistentovi za deň, predvolene `30` (do 4.0 `100`; `0` = bez limitu). Počíta sa zvlášť od fotiek. Celá rodina spolu najviac dvojnásobok. |
| `HLAS_DENNY_LIMIT` | Koľko nových zvukov AI hlasu môže jeden používateľ za deň, predvolene `50` (do 4.0 `150`). Celá rodina spolu najviac dvojnásobok. |
| `RODINA_MAX_RECEPTOV`, `RODINA_MAX_KUCHAROK`, `RODINA_MAX_CLENOV` | Predvolené limity každej rodiny (4.0): `200` receptov, `2` kuchárky, `10` členov, `0` = bez limitu. Jednotlivým rodinám ich (aj limity AI) zmeníš v Správe → Rodiny. |
| `AI_PREPIS_PORADIE` | Poradie služieb pri prepise hlasu z iPhonu, napr. `groq,gemini`. Prázdne = Groq prvý (ak má kľúč), potom `AI_PORADIE`. |
| `AI_PREPIS_MODEL_GROQ`, `…_GEMINI`, `…_MISTRAL`, `…_OPENAI` | Modely na prepis hlasu (viac oddelených čiarkou), aby prepis nemíňal limit modelu, ktorý odpovedá. Prázdne = Groq `whisper-large-v3,whisper-large-v3-turbo`, Gemini modely asistenta, Mistral `voxtral-mini-latest`, OpenAI `gpt-4o-mini-transcribe`. |
| `RECEPTY_WEBY` | `0` vypne [recepty z kuchárskych webov](#recepty-z-kuchárskych-webov). Prázdne = zapnuté, keď je kľúč Claude alebo Gemini. |
| `KUCHARKY_PRIECINOK` | Iný priečinok s kuchárkami v PDF (celá cesta na serveri). Prázdne = `kucharky/` v appke. |
| `ZMENY_REPO`, `ZMENY_GITHUB_TOKEN` | Stránka Správa → Zmeny: iný repozitár s releasmi (predvolene `JustMajkiFTW/Evidencia-Receptov`) a nepovinný token len na čítanie, ak by nestačil limit GitHubu bez tokenu (60 požiadaviek za hodinu; appka sa pýta najviac raz za 10 minút). |
| `AI_MODEL_GEMINI`, `…_CLAUDE`, `…_OPENAI`, `…_MISTRAL`, `…_GROQ` | Iné modely než predvolené, viac oddelených čiarkou (skúšajú sa po rade). Pri bezplatných verziách daj na prvé miesto model s najvyšším denným limitom. |

Premenné `AI_ADRESA_…` a `RECEPTY_WEBY_PRIAMO=0` (vypne priame hľadanie na kuchárskych weboch, aby testy nechodili na internet) slúžia len na testy, v prevádzke ich nevypĺňaj.

### AI zadarmo (Gemini + Groq)

Gemini aj Groq majú bezplatnú verziu bez platobnej karty, obe s limitmi pre každý model zvlášť (Gemini denné, obnovia sa okolo 9:00 nášho času):

```
GEMINI_API_KEY=…          # aistudio.google.com/apikey
GROQ_API_KEY=…            # console.groq.com/keys
AI_PORADIE=gemini,groq
AI_MODEL_GEMINI=gemini-flash-lite-latest,gemini-3.8-flash   # model s vyšším denným limitom na prvom mieste
```

- **Prepis hlasu z iPhonu** robí Groq (Whisper, rozumie aj slovenčine) ako prvý — má vlastný denný limit, takže nemíňa limit Gemini. Keď ho minie, prepíše Gemini.
- **Asistent, výživa:** odpovedá Gemini, Groq až keď Gemini minie limit. Groq má v bezplatnom pláne malý limit tokenov za minútu, takže pri rýchlo položených otázkach môže odpovedať pomalšie alebo vôbec — je to záloha, nie hlavná služba.
- **Recept a nákup z fotky** Groq nevie, tie robí len Gemini (alebo Claude, OpenAI, Mistral).
- Keď majú limit minutý všetky služby, appka povie „Bezplatný limit AI je na dnes minutý…" namiesto všeobecnej chyby.

V bezplatných verziách môžu Google aj Groq používať poslané otázky, nahrávky a fotky podľa svojich podmienok; platené verzie sú prísnejšie. **Mistral** appka vie tiež (`MISTRAL_API_KEY`, aj prepis cez Voxtral), ale jeho API je od novembra 2026 len s predplateným kreditom. Za pár centov mesačne je spoľahlivejší aj Claude Haiku (`ANTHROPIC_API_KEY`).

## AI asistent

Zapne sa sám, keď je v `.env` kľúč k aspoň jednej AI službe (tie isté ako pri recepte z fotky, v poradí `AI_PORADIE`). Databázu netreba meniť.

1. AI asistentka sa volá **Varečka** (`ASISTENT_MENO` v `includes/functions.php`, oslovenia, na ktoré reaguje, v `ASISTENT_OSLOVENIA`). Otvorí sa tlačidlom **AI** v spodnej lište, mikrofónom vo vyhľadávaní receptov, v okne **Viac** a na PC v bočnej ponuke (**AI Varečka**). Po otvorení pozdraví menom („Ahoj Marián, tu Varečka. Čo ideme dnes robiť?") a povie to aj AI hlasom (len po ťuknutí — iPhone inak zvuk nepustí). Na **Androide** (a v Chrome/Edge na PC) stačí podržať prst na ikone appky a vybrať **AI asistent**; položku sa dá potiahnuť na plochu ako samostatnú ikonu. Otvorí appku rovno v asistentovi, mikrofón sa zapne ťuknutím (bez neho by telefón odpoveď nahlas neprečítal). iPhone takú ponuku pri webových appkách nemá.
2. Android a PC rozpoznajú reč priamo v prehliadači (slovenčina). **iPhone** nahrá zvuk a prepíše ho AI na serveri (Groq, Gemini, Mistral alebo OpenAI, Claude zvuk neprijíma) — rozpoznávanie v Safari totiž po prvom prečítaní odpovede nahlas zamrzne. Nahrávanie skončí samo po chvíli ticha (kto hovorí dlhšie, napr. diktuje recept, tomu znesie aj trojsekundovú pauzu), ťuknutím alebo po 2,5 minútach, mikrofón sa hneď uvoľní. Čítanie nahlas na iPhone stlmí mikrofón, preto sa pred nahrávaním zastaví a chvíľu sa počká; keď mikrofón aj tak nič nezachytí, nahrávka sa nepošle a appka povie, nech to skúsiš znova. Admin vidí pod každou nahrávkou jej dĺžku a hlasitosť a môže si ju vypočuť. Kde nejde ani jedno, appka ponúkne pole na písanie, do ktorého sa dá nadiktovať mikrofónom na klávesnici.
3. Otázka ide na server (`includes/asistent.php`). AI dostane tie isté nástroje ako asistent cez MCP (nájdi, zobraz, ulož recept, zapíš varenie, história receptu, čo sme varili, hodnotenie, nákup) a volá ich, kým nemá odpoveď. Hľadanie receptu nezáleží na páde („kedy sme robili kuraciu cigánsku?“), pri preklepe vráti podobný recept a asistent povie, že presne taký nie je. Rady a návrhy („čím nahradím smotanu?", „čo uvarím z…", „prečo mi spľasla piškóta?") a diktovanie receptu dostanú dlhšie premýšľanie modelu (Gemini a OpenAI `medium`, Groq `medium`), krátke príkazy idú rýchlo ako doteraz.
4. Odpoveď má dve časti: krátku prečíta **AI hlas** a podrobnosti (celý recept, postup, zoznam varení) ukáže pod ňou na obrazovke. Ťuknutie na reproduktor prečíta aj podrobnosti. Od 3.7 bez prepínača: každú odpoveď povie nahlas, aj na napísanú otázku (kto nechce počuť, stlmí telefón). Na iPhone sa prehrávač zvuku odomkne pri otvorení asistenta 0,1 s ticha, takže aj pomalšie vyrobený AI hlas zahrá sám, bez ťuknutia na reproduktor.
5. **AI hlas (3.5):** server vyrobí z odpovede zvuk cez Gemini TTS (ten istý `GEMINI_API_KEY`) a appka ho prehrá ako bežný zvuk — znie prirodzenejšie a **iPhone ho prečíta aj v tichom režime** (hlas telefónu tichý režim stlmí). Pod oknom sa dá prepnúť **AI hlas / Hlas telefónu** (zapamätá sa v zariadení). Keď AI hlas nejde (minutý bezplatný limit, výpadok, text dlhší ako 2000 znakov), prečíta odpoveď hlas telefónu; po minutom limite (429) sa AI hlas do konca dňa neskúša. Rovnaký text sa druhýkrát nevyrába, hotové zvuky sú týždeň v `includes/cache/hlas/`. **Od 3.7:** pozdrav Varečky a vety sprievodcu appkou si appka pri otvorení pripraví vopred na pozadí (akcia `hlas_priprav`, po jednej s pauzou kvôli minútovému limitu bezplatného plánu) a uloží natrvalo do `includes/cache/hlas/trvale/` — pri prehratí sa už nič nevyrába. Keď AI hlas pri pozdrave alebo sprievodcovi nejde, appka radšej mlčí, ako by ich čítal robotický hlas telefónu (text je na obrazovke, 🔊 to skúsi znova); bežné odpovede prečíta hlas telefónu ako doteraz. Pri minútovom limite (429 …PerMinute…) sa počká a skúsi znova, celý deň sa AI hlas preskakuje len pri dennom limite. Keď model namiesto zvuku vráti text (stávalo sa pri otázke ako „Čo ideme dnes robiť?"), skúsi sa ešte raz s jasnejším pokynom. **Google Cloud Text-to-Speech** (`HLAS_GOOGLE_API_KEY`, odporúčané od 3.7): ide ako prvý, keď má kľúč — odpovie za zlomok sekundy (Gemini TTS potrebuje 3–8 s) a má 1 milión znakov mesačne zadarmo. Predvolený hlas `sk-SK-Chirp3-HD-Kore` (Chirp 3 HD, ten istý ženský hlas ako Gemini); admin si v **Správe → Používatelia → Hlas Varečky** vypočuje ukážky ôsmich ženských hlasov (Kore, Sulafat, Achernar, Vindemiatrix, Aoede, Leda, Despina, Gacrux) a vyberie jeden pre celú appku (uloží sa do `includes/cache/hlas/trvale/volba.json`, inak `HLAS_GOOGLE` z `.env`). Nastavenie: v [Google Cloud Console](https://console.cloud.google.com/) projekt s platobným účtom (bez neho API nejde, platí sa až nad bezplatný limit — oplatí sa nastaviť rozpočet s upozornením), zapnúť **Cloud Text-to-Speech API**, v Credentials vytvoriť API kľúč a obmedziť ho len na toto API. Keď Google nejde, skúsi sa Gemini. Vypnutie AI hlasu `HLAS_AI=0`, pozri `.env.example`. Ako hlas telefónu znie na iPhone najlepšie **Laura (vylepšená)**: Nastavenia → Prístupnosť → Hovorený obsah → Hlasy → Slovenčina.

Keď poprosíš „ulož mi to do poznámok" (recept, nákup…), pri odpovedi sa ukáže tlačidlo **Uložiť do poznámok**. Otvorí zdieľanie telefónu, kde vyberieš Poznámky, Google Keep alebo správu; kde zdieľanie nejde (PC), text sa skopíruje. Keď sú v appke [kuchárky v PDF](#kuchárky-v-pdf), asistent v nich hľadá ako prvé a povie aj knihu a stranu. Recept z českej kuchárky povie aj zapíše po slovensky. Na „pridaj mi to do nákupu" pridá suroviny rovno do nákupu, recept kvôli tomu do appky neukladá.

**Nákup z fotky:** povedz „z fotky mi pridaj do nákupu" a pod odpoveďou sa ukážu tlačidlá **Odfotiť** a **Z galérie** (fotoaparát môže otvoriť len ťuknutie, sám od seba to telefón nedovolí). Na fotke môže byť recept z kuchárky alebo z obrazovky, nákupný zoznam na papieri alebo hotové jedlo. AI z nej vytiahne suroviny (český text preloží), pridajú sa do nákupu a ostatným príde upozornenie; recept sa neukladá. Počíta sa do denného limitu fotiek (`AI_DENNY_LIMIT`), ako recept z fotky.

**Kedy, kto, ako:** na „kedy sme robili kuraciu cigánsku?" asistent povie všetky dátumy (aj s dňom v týždni), kto varil, koľkokrát, ako ju kto ohodnotil a čo v nej je. Zvládne aj „čo sme varili minulý týždeň / v nedeľu / v októbri" a hodnotenie hlasom („daj tomu päť hviezdičiek"). Dátumy berie zo záznamov Uvarené v histórii receptu; varenie zapísané omylom a v recepte opravené na skorší dátum vynechá.

**Úprava receptu hlasom:** „v guláši daj tri cibule namiesto dvoch", „pridaj do bábovky kypriaci prášok", „vyhoď z toho papriku", „zmeň to na šesť porcií a prepočítaj", „pridaj na koniec krok…", „premenuj to na…". Asistent recept nájde, pozrie jeho suroviny a postup a na obrazovke ukáže, čo sa zmení (pred → po). Uloží až po „áno, ulož", v histórii receptu je „Upravené cez AI asistenta" aj so zmenami. Upraviť sa dá názov, porcie (aj s prepočtom množstiev), čas, kategória, postup a suroviny; fotky a mazanie receptu ostávajú v appke.

**Recept hlasom:** recept sa dá nadiktovať naraz alebo po častiach (názov, suroviny, postup, porcie, kedy sa varil). Asistent si ho skladá, na obrazovke ukazuje, čo už má, a pýta sa na to, čo chýba. Hotový recept ukáže celý na kontrolu a uloží ho až po „áno, ulož". Opravy („nie dve, ale tri vajcia") zapracuje. Na Androide končí rozpoznávanie reči pri prvej dlhšej pauze, preto je lepšie diktovať po častiach; asistent sa sám opýta na ďalšiu.

Všetko, čo asistent zapíše, je pod menom prihláseného používateľa, nový recept má v histórii „Pridané cez AI asistenta" a ostatným príde upozornenie (aj pri pridaní do nákupu). Rozhovor si pamätá posledných 12 správ, kým je okno otvorené. Keď služba zlyhá skôr, než asistent niečo zapísal, skúsi sa ďalšia v poradí.

## Rozhovor naživo (skúšobný režim)

Od verzie 4.5 je v okne Varečky (tlačidlo vedľa Poslať) skúšobný **Rozhovor** cez Gemini Live API: začne sa hneď po ťuknutí na toto tlačidlo (tlačidlom Začať rozhovor sa po skončení spustí znova), hovorí sa naživo (na obrazovke je len pulzujúci kruh, prepis sa ukáže po skončení), do odpovede sa dá skočiť a po 5 minútach sa rozhovor sám ukončí. Predstaví sa ako Varečka, má **tie isté nástroje a práva ako Varečka** (recepty, úpravy, varenie, hodnotenie, nákup aj z fotky, poznámky, kuchárky, weby — najviac 20 hľadaní na webe za deň; pozerateľ len pozerá), po česky hovorí po česky a na „koniec“ rozhovor ukončí. Recept zapíše až po potvrdení; čo sa nedá povedať, ukáže na obrazovke — na PC hneď vedľa kruhu, na telefóne pod ním.

Zapína sa v `includes/.env` riadkom `ROZHOVOR=1` s kľúčom `GEMINI_API_KEY` (ďalšie voľby sú v `includes/.env.example`). Potom pribudne tlačidlo Rozhovoru vedľa Poslať v okne Varečky. Mikrofón funguje len cez HTTPS alebo na `localhost`.

**Kto ho smie použiť:** správca appky vždy. Ostatným ho povolí celej rodine (Správa → Rodiny) alebo jednému človeku (Správa → Používatelia). Ikonu vidia všetci s AI, bez povolenia im appka napíše, že nemajú prístup. Povolenia sú v stĺpcoch `rodiny.rozhovor_povoleny` a `users.rozhovor_povoleny` — na existujúcej databáze spusti `sql/migracia-4.5.sql` (bez nej má Rozhovor len správca appky).

Pred zapnutím:

- Podľa [podmienok Gemini API](https://ai.google.dev/gemini-api/terms) treba pre používateľov v EÚ **platený kľúč** a appku s Gemini API nesmú používať ľudia mladší ako 18 rokov. Preto ho má predvolene len správca appky.
- Rozhovor sa platí podľa dĺžky a Google pri každej odpovedi účtuje aj doterajšiu históriu — v Google konzole si nastav strop výdavkov.

Ako to funguje: kľúč ostáva na serveri. Akcia `rozhovor_token` (prihlásenie, CSRF, denný limit) vypýta od Google jednorazový token a zamkne doň model, pokyny aj nástroje. Token platí na začatie 1 minútu a po 5,5 minúte Google správy odmietne. Prehliadač sa potom spojí WebSocketom priamo s Google. Volanie nástroja pošle prehliadač serveru (`rozhovor_hladaj`), ten ho vykoná s právami používateľa a len v údajoch vlastnej rodiny. Neúspešný pokus o token sa do denného limitu neráta (pokusov je najviac 30 za deň, pri vyššom limite trojnásobok limitu, pri limite 0 bez stropu).

## Kuchárky v PDF

Rodinné kuchárky v PDF sa dajú dať appke „prečítať". Potrebuje `sql/migracia-2.8.sql`, v `.env` nič netreba.

1. **Správa → Kuchárky** (len admin): vyber jedno alebo viac PDF a zvoľ **Nahrať**. Hneď sa spracujú, priebeh je vidno pri každej knihe. Väčšie súbory, než dovolí hosting (`upload_max_filesize`), nahraj cez FTP do priečinka `kucharky/` — v Správe sa ukážu ako nové a spracujú sa tlačidlom **Spracovať**, alebo samy cez `cron.php` (najviac 3 pri jednom spustení).
2. Appka vytiahne text každej strany (knižnica [smalot/pdfparser](https://github.com/smalot/pdfparser), pribalená v `includes/kniznice/pdfparser`) a uloží ho do databázy s fulltextovým indexom. Názov knihy vezme z PDF, inak zo súboru. Kniha s ~1000 stranami sa spracuje za pár desiatok sekúnd.
3. AI asistent aj Claude dostanú nástroj `hladaj_v_kucharkach`: na otázku „čo uvariť z kuracích stehien?" nájdu najvhodnejšie strany a odporučia recept s knihou a stranou. Recept z knihy uložia do appky len na požiadanie.

PDF musí obsahovať text (dá sa v ňom označiť text). Naskenované kuchárky bez textu sa označia ako **Bez textu (sken)**. Priečinok `kucharky/` je z internetu zablokovaný (`.htaccess`), PDF nie sú na GitHube a nasadenie ich nenahráva ani nemaže. V Správe sa dá hľadanie vyskúšať, kniha prečítať znova (po výmene súboru) alebo zmazať aj so súborom.

## Tip na dnešný obed

Od verzie 4.4 je to **Tip z webu** so zásobníkom (predtým 3.24–4.3 dvanástka hlavných jedál raz za týždeň). Databázu netreba meniť.

- **Zásobník:** 60 receptov z [kuchárskych webov](#recepty-z-kuchárskych-webov): 12 z hydiny, 8 bravčových, 8 z hovädzieho a mletého, 6 z rýb, 14 bezmäsitých, 6 polievok a 6 dezertov. Appka každý recept otvorí a nechá len tie so zoznamom surovín. Uložené je to v `includes/cache/weby/tip-obed.json`.
- **Ponuka týždňa:** 12 receptov zo všetkých druhov. Po týždni zo zásobníka vypadnú, zapamätajú sa (posledných 300) a ukáže sa ďalších 12. Keď nie je čím ich nahradiť, ostávajú.
- **Dopĺňanie:** po dávkach (druh, ktorý chýba najviac, a keď preň nič nie je, ďalší; najviac 6 receptov; tlačidlo v Správe prejde všetky druhy) najskôr 15 minút po sebe — úvod na pozadí (akcia `web_tip_priprav`) alebo `cron.php`. Prvá dávka prejde všetky druhy. Plný zásobník sa naplní za niekoľko otvorení appky.
- **Cena:** hľadá sa vyhľadávaním samotných webov (zadarmo). AI nastúpi, len keď web nič nedá, a najviac 3-krát za deň.
- **Na úvode** sa ukáže náhodný recept z ponuky, **Iný tip** listuje ďalšie a strieda druhy. Pod ním **Otvoriť recept**, **Uložiť do appky** a **Do nákupu** (akcia `web_do_nakupu`). Pozerateľ Uložiť a Do nákupu nevidí.
- **Správa → Kuchárske weby:** počty v zásobníku, ponuka týždňa a tlačidlo **Doplniť zásobník teraz**.
- Bez kľúča Claude alebo Gemini sa nehľadá; s `RECEPTY_WEBY=0` sa tip neukazuje.

## Recepty z kuchárskych webov

Od verzie 3.9. Weby: **Varecha.sk** (varecha.pravda.sk), **Recepty.sk** (recepty.aktuality.sk, od 3.12) a **Dobrú chuť** (dobruchut.aktuality.sk), od 3.10 aj ďalšie zo Správy. Potrebuje kľúč **Claude** (`ANTHROPIC_API_KEY`, hľadá nástrojom web search obmedzeným vždy na jeden web) alebo **Gemini** (Google Search s `site:`); berie sa v poradí z `AI_PORADIE`. `RECEPTY_WEBY=0` v `.env` všetko vypne. Tip týždňa z webu potrebuje `sql/migracia-3.9.sql`, správa webov `sql/migracia-3.10.sql`, zvyšok ide aj bez nich.

- **Správa → Kuchárske weby** (3.10, len admin, `admin/weby.php`): zoznam webov **v poradí priority** — šípkami sa posúvajú, web sa dá **pridať** (názov a adresa, napr. *Dobrú chuť* a `https://dobruchut.aktuality.sk/`; uloží sa doména bez www, platí aj pre jej subdomény; IP adresy a adresy z domácej siete appka neprijme), **vypnúť** (nehľadá sa a jeho recepty appka neotvorí) alebo **zmazať** (staré tipy si názov webu nechajú). **Adresa hľadania** (3.11): pri každom webe je vidno, akým vyhľadávaním appka hľadá priamo na webe (zistené z úvodnej stránky alebo zadané); keď ho appka nenájde, na webe vyhľadaj slovo *test* a vlož adresu stránky s výsledkami (slovo test sa nahradí hľadaným). **Vyskúšať hľadanie** (3.11): web + slovo → recepty, ktoré sa hodia, a pri ostatných dôvod. **Vyskúšať recept**: vložíš odkaz na recept a appka ukáže, čo z neho prečíta — či má zoznam surovín (vtedy sa hodí aj na tip na obed) alebo len text. **Tipy z webov**: počty v zásobníku, ponuka týždňa, tlačidlo **Doplniť zásobník teraz** a záznam, čo appka na weboch robila (riadky `WEBY:` zo záznamu chýb). Bez migrácie 3.10 stránka ukáže tri pôvodné weby a appka hľadá na nich.
- **Hľadá podľa priority:** na každý web sa AI pýta zvlášť, najprv na prvom; na ďalší ide, až keď z predošlých nemá dosť receptov (Varečka 3). Adresy mimo hľadaného webu appka zahodí a každý nájdený recept otvorí — vymyslené alebo zrušené stránky sa tak nedostanú ďalej, názov receptu sa berie zo stránky. Gemini: adresy zo zdrojov hľadania (presmerovania Google sa rozbalia), nielen z textu odpovede. **Priame hľadanie (3.10.2):** keď AI na webe nič nenájde alebo ju web nepustí, appka použije vyhľadávanie samotného webu (adresa zo schema.org SearchAction alebo formulára hľadania na úvodnej stránke, robots.txt sa rešpektuje, len stránky s údajmi receptu); tipy hľadá podľa 2 hlavných surovín v akcii. Hľadanie s výsledkom sa pamätá 24 h, prázdne sa nepamätá (ďalší pokus sa naozaj opýta AI). Keď nič nenájde, skúsi sa znova o 12 hodín, keď AI zlyhala, o hodinu. Do záznamu chýb píše, čo na ktorom webe našla a čo zahodila (`WEBY: …`). Zmena webov v Správe = tipy z webov sa pri ďalšej kontrole vyberú znova.

- **Tip z webu** (3.24, od 4.4 zásobník): recept zo zásobníka z týchto webov, pozri [Tip na dnešný obed](#tip-na-dnešný-obed).
- **Uložiť do appky:** appka recept z webu otvorí a AI ho prepíše do formulára receptu ako pri recepte z fotky — suroviny na názvy zo zoznamu appky, množstvá a jednotky, postup v krokoch a na konci riadok *Zdroj: Varecha.sk, autor: … (odkaz)*, odkaz na pôvodný recept do poľa Odkaz. Skontroluješ a uložíš tlačidlom **Uložiť recept**. Počíta sa do denného limitu AI ako fotka. Fotky z webov sa do receptu neukladajú.
- **Varečka a Claude:** nástroje `hladaj_na_webe` (nájde recepty podľa priority webov, vráti názov, web a odkaz; s parametrom `web` len na jednom webe — „nájdi na Dobrej chuti…", pád nevadí; presný názov receptu dá prvý) a `recept_z_webu` (prečíta celý recept). Na „nájdi na internete recept na…" alebo keď recept nie je v appke ani v kuchárkach, Varečka hľadá na weboch, vždy povie zdroj a odkaz dá na obrazovku (dá sa naň ťuknúť). Uložiť ho vie cez `pridaj_recept` s odkazom a riadkom Zdroj.
- **Pravidlá webov:** appka otvára len zapnuté weby zo zoznamu (iné adresy aj presmerovania mimo nich odmietne), rešpektuje ich **robots.txt** (pamätá si ho deň, robotom zakázané stránky neotvorí), predstaví sa ako *EvidenciaReceptov* a nič nesťahuje hromadne — len recepty, ktoré našla AI alebo si niekto otvoril, a tie si pamätá týždeň (`includes/cache/weby/`). Pri recepte z webu je vždy zdroj s odkazom. Náhľadový obrázok (3.13) appka nesťahuje, prehliadač ho načíta priamo z webu (ako náhľad odkazu). Varecha.sk vo svojich [pravidlách pre AI](https://varecha.pravda.sk/info/ai-content-policy/) dovoľuje osobné nekomerčné použitie cez AI asistenta so zdrojom a odkazom, nedovoľuje hromadné sťahovanie ani použitie ako zdroj pre vlastný produkt — keby sa appka niekedy ponúkala iným, túto časť treba vypnúť (`RECEPTY_WEBY=0`) alebo dohodnúť s webmi. Pri pridaní nového webu si pozri jeho podmienky — appka za behu kontroluje len robots.txt.

## Výživové hodnoty

V náhľade receptu sú výživové hodnoty **na porciu** (pri recepte bez porcií za celý recept): energia, bielkoviny, sacharidy (z toho cukry), tuky (z toho nasýtené), vláknina a soľ. Je to **všeobecný odhad**, nie údaj z etikety. Potrebuje `sql/migracia-3.0.sql` a kľúč k AI v `.env` (ten istý ako pri recepte z fotky).

1. Každá surovina má v tabuľke `suroviny_vyziva` hodnoty na 100 g a údaje na prepočet: hustotu (koľko gramov má 1 ml — pre ml, l, lyžice a šálku), hmotnosť jedného kusu (ks, plátok, strúčik) a balenia. Štipka sa ráta ako 0,5 g.
2. Hodnoty odhadne AI — samo po uložení receptu (len pre jeho nové suroviny, až po odpovedi, takže ukladanie nečaká), cez `cron.php` (najviac 120 surovín) alebo tlačidlom **Doplniť chýbajúce cez AI** v Správe → Suroviny.
3. Appka z nich spočíta recept: množstvo × hodnota na 100 g, sčíta a vydelí porciami. Prepočet porcií v náhľade výživu na porciu nemení. Suroviny bez množstva („podľa chuti") alebo bez hodnôt sa nezarátajú a pod hodnotami je napísané, ktoré to sú.
4. V Správe → Suroviny je pri každej surovine **Výživové hodnoty**: hodnoty sa dajú opraviť (napr. podľa etikety). Ručne zadané hodnoty AI už neprepíše.

AI asistent aj Claude dostanú výživu v nástroji `zobraz_recept`, takže odpovedia aj na „koľko kalórií má porcia guláša?". Bez migrácie 3.0 appka beží ďalej, len výživu neukazuje.

## AI asistent (Claude)

Appka má vstup pre AI asistentov cez **MCP** (Model Context Protocol): `mcp.php`. Asistent cez neho na pokyn používateľa, aj hlasom, robí to isté ako tlačidlá v appke. Nič netreba nastavovať v `.env`, stačí migrácia `sql/migracia-2.6.sql`.

**Pripojenie (každý člen rodiny zvlášť):**

1. V appke **Viac → Pripojiť k Claude** (na PC **Nastavenia → Pripojiť k Claude**) zvoľ **Vytvoriť adresu** a skopíruj ju. Appka ju ukáže len raz, v databáze je iba jej odtlačok.
2. V prehliadači otvor [claude.ai → Nastavenia → Konektory](https://claude.ai/settings/connectors), zvoľ **Pridať vlastný konektor**, názov `Recepty` a ako URL vlož adresu.
3. V mobilnej appke Claude sa konektor objaví sám. Bezplatná verzia Claude dovolí jeden vlastný konektor.

Asistent koná pod menom toho, komu adresa patrí: recept od neho má v histórii poznámku „Pridané cez AI asistenta“ a ostatným príde upozornenie ako pri bežnom pridaní. Adresa sa dá v tom istom okne kedykoľvek zrušiť, jeden používateľ môže mať najviac 5 adries. Zablokovaný používateľ sa cez adresu nepripojí.

| Nástroj | Čo robí |
|---|---|
| `najdi_recepty` | Hľadá podľa názvu, surovín alebo kategórie (bez ohľadu na diakritiku), aj „čo sme dlho nevarili". |
| `zobraz_recept` | Celý recept so surovinami a postupom. |
| `pridaj_recept` | Uloží nový recept. Suroviny napáruje na číselník (aj s iným poradím slov alebo preklepom), nové pridá. Rovnaký názov druhýkrát neuloží. |
| `uprav_recept` | Upraví recept, ktorý už v appke je: názov, porcie (aj s prepočtom množstiev), čas, kategóriu, postup a suroviny (pridať, zmeniť, odobrať). Bez `potvrdene` len vráti prehľad zmien a nič neuloží. |
| `zapis_varenie` | Ako tlačidlo Uvarené, aj so spätným dátumom. Ostatným príde upozornenie. |
| `pridaj_do_nakupu`, `zobraz_nakup` | Suroviny receptu do nákupu (aj na iný počet porcií) a čo treba kúpiť. |
| `hladaj_na_webe`, `recept_z_webu` | Recepty na [kuchárskych weboch](#recepty-z-kuchárskych-webov) Varecha.sk, Recepty.sk a Dobrú chuť: nájde ich (názov, web, odkaz) a prečíta celý recept (suroviny, postup, autor). Len s kľúčom Claude alebo Gemini (3.9). |
| `hladaj_v_kucharkach` | Hľadá v [kuchárkach v PDF](#kuchárky-v-pdf), vráti strany s textom, knihou a číslom strany. S `kniha` a `strana` vráti presne tú stranu (tip na dnešný obed). Len keď sú nejaké spracované. |

Funguje to s každým asistentom, ktorý vie pripojiť vlastný MCP server cez adresu. Stav k novembru 2026: Claude áno (aj zadarmo), ChatGPT dovolí zapisovať len vo firemných plánoch, Gemini má vlastné appky zatiaľ len v Spark mimo EÚ.

## Preklad do češtiny

Appka je napísaná po slovensky a čeština sa k nej pridáva slovníkom — texty sa nepíšu dvakrát:

- **`lang/cs.js`** — slovník slovenčina → čeština. `presne` sú celé texty („Pridať recept" → „Přidat recept"), `vzory` texty s číslom alebo menom: `{n}` číslo, `{x}` čokoľvek (ostane, napr. meno), `{t}` čokoľvek, čo sa tiež preloží (mesiac, kategória, „pred 3 mesiacmi"). Medzi `{ }` je čistý JSON — číta ho aj PHP.
- **`preklad.js`** — keď má používateľ češtinu, preloží stránku pred zobrazením (dovtedy je skrytá, aby neblikla slovensky) a potom aj všetko, čo appka doplní neskôr (okná, zoznamy, hlásenia, `confirm`). Prvky s `translate="no"` a polia na písanie nechá tak. `window.preloz(text)` používa `script.js` tam, kde text nejde na obrazovku (sprievodca a hlas, zdieľanie receptu).
- **`includes/preklad.php`** — jazyk používateľa (zo session, z `users.jazyk`, inak z cookie `recepty_jazyk`, inak jazyk telefónu z `Accept-Language`), `preloz()` na serveri (upozornenia do telefónu podľa jazyka príjemcu) a výber jazyka v Nastaveniach (akcia `jazyk_nastav`).
- **Údaje** (recepty, suroviny, kategórie, nákup, objednávky) sa píšu po slovensky. České preklady sú v tabuľke `preklady` (kľúč = SHA1 slovenského textu, takže upravený recept sa preloží znova). Zoznam surovín je preložený vopred (`migracia-3.8.sql`), ostatné preloží AI: po uložení receptu na pozadí (`preklad_receptu_po_odpovedi`), v `cron.php` a pri prvom zobrazení — `preklad.js` si text, ktorý nepozná, vypýta (akcia `preklad_doplnit`, najviac `PREKLAD_DENNY_LIMIT` nových prekladov za deň). index.php pošle uložené preklady údajov na stránke rovno (`window.prekladData`), takže sa ukážu hneď; texty bez prekladu pošle tiež a stránka sa ukáže až s ich prekladom (najviac 5 s). Po prepnutí na češtinu sa celá appka preloží ešte pred novým načítaním (akcia `preklad_vopred`), `cron.php` prekladá vopred aj nové akcie z letákov a nákup. Odpovede Varečky sa neprekladajú (`translate="no"`), už sú po česky.
- **Varečka:** pri češtine dostane AI pokyn odpovedať po česky (údaje do appky ukladá po slovensky), AI hlas použije cs-CZ variant vybraného hlasu Google (Chirp 3 HD) a pre Gemini TTS pokyn „po česky", rozpoznávanie reči a prepis nahrávky idú v češtine. Zvuky po česky sú v cache zvlášť.

Text, ktorý slovník nepozná, sa ukáže po slovensky. Na nájdenie takých textov: v appke s češtinou v konzole prehliadača `[...PREKLAD_CHYBA]`.

## Nová verzia na serveri

### Automaticky cez GitHub

Po vydaní verzie (Release) na GitHube spraví `.github/workflows/nasadenie.yml` toto:

1. spustí testy, a ak niečo zlyhá, nenahrá nič,
2. cez šifrované FTP nahrá len zmenené súbory a zmaže tie, ktoré v novej verzii už nie sú,
3. overí, že appka na serveri beží a že súbory s heslami nie sú dostupné z internetu.

Nikdy nenahrá ani nezmaže `includes/.env`, `vendor/`, `uploads/`, PDF v `kucharky/`, `sql/`, `install.php`, `testy/`, `ukazky/`, `nastroje/`, súbory pre Docker (`docker/`, `docker-compose.yml`, `.claude/`), `README.md`, `CLAUDE.md`, `LICENSE` a `composer.json` / `composer.lock`. Release označený ako pre-release sa nenahráva. Súbor `includes/.ftp-deploy-sync-state.json` na serveri nemaž, podľa neho sa nahrávajú len zmeny.

**Jednorazové nastavenie:** v repozitári otvor **Settings → Secrets and variables → Actions** a pridaj:

| Secret | Hodnota |
|---|---|
| `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD` | Prístup na FTP. Najlepšie samostatný FTP účet len na nahrávanie. |
| `FTP_DIR` | Priečinok appky s lomkou na konci, napr. `/recepty/`. Netreba, ak sa FTP účet prihlasuje rovno doň. |
| `APP_URL` | Adresa appky, napr. `https://recepty.example.com`. |

Nastavenie sa dá overiť cez **Actions → Nasadenie na server → Run workflow** so zaškrtnutým **Len skúška**: GitHub vypíše, čo by nahral, ale nič nezmení. Keď nahrávanie zlyhá, hlásenie v záložke **Actions** povie, ktorý Secret chýba alebo čo nesedí na FTP.

### Návrat k staršej verzii

**Actions → Nasadenie na server → Run workflow**, do poľa „verzia" napíš tag verzie, ktorá fungovala (napr. `V2.0.0`), a spusti. Databázu vracať netreba, lebo migrácie len pridávajú a staršia appka nové tabuľky ignoruje.

### Ručne cez FTP

1. Zálohuj databázu a priečinok `uploads/` (fotky receptov aj objednaného jedla).
2. Nahraj nové súbory cez staré. `includes/.env` a `uploads/` nechaj tak.
3. Ak verzia prináša `sql/migracia-X.Y.sql`, naimportuj ju v phpMyAdmin. Pri preskočení viacerých verzií naimportuj všetky chýbajúce od najstaršej.

Kým migrácia nie je naimportovaná, appka beží ďalej, len bez nových funkcií. Migráciu je bezpečné spustiť aj opakovane.

**Keď sa zmení `composer.lock`**, priečinok `vendor/` treba nahrať ručne (spusti `composer install --no-dev` a nahraj ho cez FTP). Automatické nahrávanie ho nerieši.

## Rodiny

Od 4.0 (`sql/migracia-4.0.sql`) môže appku používať viac rodín naraz, každá vidí len svoje dáta.

- **Registrácia** (`registracia.php`, odkaz na prihlásení): prihlasovacie meno, e-mail a heslo. Celé meno sa nepýta. Z jednej IP adresy najviac 5 účtov za hodinu.
- **Rodina** (`rodina.php`): bez rodiny sa dá založiť nová (zakladateľ je správca rodiny) alebo pripojiť kódom. Správca rodiny vidí pozývací kód a odkaz `registracia.php?pozvanka=KOD` (Poslať = zdieľanie alebo skopírovanie), vie vygenerovať nový kód (starý prestane platiť), zmeniť rolu člena (Správca rodiny, Člen, Pozerateľ) a člena vyhodiť. V rodine ostane vždy aspoň jeden správca.
- **Správca rodiny** upraví a zmaže ktorýkoľvek recept a fotku svojej rodiny a nahrá kuchárky rodiny. Do Správy nemá prístup a pripojenie k Claude nevidí (to má len správca appky).
- **Sprievodca appkou** pri ponuke: **Začať**, **Neskôr** (ponúkne sa pri ďalšom otvorení appky, nie po obnovení stránky) alebo **Nikdy** (sám sa už neponúkne, ostane vo Viac → Prehliadka appky).
- **Správca appky** (`users.role = 'admin'`) má Správu: AI hlas, suroviny, kategórie, kuchárske weby, kuchárky a **Správa → Rodiny** (`admin/rodiny.php`): všetky rodiny s počtom členov, receptov, kuchárok a dnešným použitím AI, **limity každej rodiny** (recept z fotky, Varečka, AI hlas a preklad na človeka za deň; najviac receptov, kuchárok a členov), poznámka (napr. „podporili projekt") a zablokovanie — zablokovaná rodina sa neprihlási, jej dáta ostanú. Prázdny limit = predvolený pre všetky rodiny, 0 = bez limitu. Je zároveň členom svojej rodiny; do dát iných rodín nevidí.
- **Predvolené limity rodiny:** 200 receptov, 2 kuchárky, 10 členov (`RODINA_MAX_RECEPTOV`, `RODINA_MAX_KUCHAROK`, `RODINA_MAX_CLENOV` v `.env`, 0 = bez limitu). Doterajšia rodina z migrácie a rodina prvého admina limity na recepty, kuchárky a členov nemajú. Správca rodiny vidí limity svojej rodiny na stránke Rodina.
- **Kuchárky rodiny:** správca rodiny nahrá PDF na stránke Rodina (súbor `r{id rodiny}-….pdf` v `kucharky/`, hneď sa spracuje); Varečka hľadá len v kuchárkach svojej rodiny.
- **Môj účet** (`ucet.php`): stiahnutie údajov a zmazanie vlastného účtu (potvrdí sa heslom). Jediný správca rodiny s ďalšími členmi ani jediný správca appky sa zmazať nemôže. Posledný člen sa zmaže aj s celou rodinou (recepty, fotky, nákup, objednávky, kuchárky).
- **E-maily** (4.1): po registrácii príde uvítací mail. **Zabudnuté heslo** (`zabudnute-heslo.php`): po zadaní mena alebo e-mailu príde odkaz na `nove-heslo.php`, platí hodinu a dá sa použiť raz. Odpoveď je rovnaká, aj keď účet neexistuje. E-mail sa dá doplniť alebo zmeniť v Môj účet (účty založené v Správe ho nemajú). Treba `sql/migracia-4.1.sql` a nastavený `SMTP_HOST` v `.env`, inak je na prihlásení len informácia s adresou recepty@cambalik.eu.
- **Dvojité overenie** (4.1, dobrovoľné, `ucet.php`): po hesle ešte kód e-mailom, alebo z overovacej appky (TOTP; kód e-mailom ostáva ako záloha). Zapne sa až po správnom kóde. Pýta sa na zariadení bez „Zostať prihlásený"; odtlačok a Face ID kód nepýtajú. Kto sa zamkne, tomu ho správca appky vypne v Správe. Keď na serveri nie sú nastavené maily, overenie e-mailom sa preskočí.
- **Spriatelené rodiny** (4.2, `sql/migracia-4.2.sql`): správca rodiny na stránke Rodina vytvorí **kód na zdieľanie** (iný ako pozývací, do rodiny sa s ním nedá vstúpiť). Správca druhej rodiny ho zadá a pošle žiadosť; príde e-mailom a ukáže sa v appke s tlačidlami **Povoliť** / **Odmietnuť**. Potom druhá rodina nad receptami prepne na **Od rodiny** (`spriatelene.php`): vidí názov, fotku, suroviny a postup, vie dať suroviny do svojho nákupu a **Uložiť k nám** ako vlastnú kópiu. Originál nezmení; autora, históriu varenia, hodnotenia, nákup, objednávky ani kuchárky nevidí. Prístup je jednosmerný a zrušiť ho vie ktorákoľvek strana. Recept sa dá skryť prepínačom **Len pre našu rodinu**. Varečka a MCP cudzie recepty nevidia.
- **Existujúce dáta:** migrácia založí rodinu „Naša rodina" a dá do nej všetkých doterajších používateľov aj všetky dáta. Admini sú správcovia appky aj rodiny, pozerateľ ostane pozerateľom. Nová inštalácia založí rodinu prvému adminovi pri prvom prihlásení.
- **Denné limity AI** sú nižšie (fotka 5, Varečka 30, AI hlas 50, preklad 100 na používateľa) a celá rodina spolu má najviac dvojnásobok. Ak má `.env` limity zapísané (napr. `AI_DENNY_LIMIT=20`), platia tie.
- Bez migrácie appka beží ako jedna rodina, registrácia je vypnutá.

V kóde: `includes/rodiny.php` (`rodina_sql()` pridá do dotazu ` AND family_id = N`, `rodina_oznac()` po vložení, `rodina_cudzi_zaznam()` stráži `recipe_id`, `photo_id`, `item_id` a `objednavka_id` v každej akcii `index.php`). Cron prejde pripomienky po rodinách, ostatné úlohy pre všetky rodiny naraz (`rodina_vsetky()`).

## Pre vývojára

### Technológie

PHP 8.4 bez frameworku, MariaDB cez PDO, čistý JavaScript bez zostavovania, Bootstrap 5.3 a Bootstrap Icons z CDN. Jediná knižnica cez Composer je `web-auth/webauthn-lib` na biometriu.

Všetky akcie (uloženie receptu, hodnotenie, nákup) idú ako POST na `index.php` s parametrom `action`, vracajú JSON a vyžadujú prihlásenie a CSRF token. Výnimka je `mcp.php` pre AI asistenta: prijíma správy JSON-RPC (MCP, Streamable HTTP bez stavu, verzie protokolu 2024-11-05 až 2025-11-25) a namiesto prihlásenia overí tajný kľúč z adresy (`?kluc=…`, prípadne `Authorization: Bearer`).

### Súbory

| Súbor alebo priečinok | Na čo slúži |
|---|---|
| `index.php` | Hlavná stránka so všetkými oknami a spracovanie všetkých akcií. |
| `login.php`, `logout.php` | Prihlásenie a odhlásenie. |
| `registracia.php`, `rodina.php`, `ucet.php` | Rodiny (4.0): registrácia, založenie rodiny a pripojenie kódom, členovia a pozvánka, Môj účet so zmazaním účtu. Spoločná hlavička a koniec stránky je v `includes/stranka.php`. |
| `sukromie.php`, `moje-udaje.php` | Ochrana súkromia (3.23): čo appka ukladá a komu čo posiela, verejná stránka (odkaz aj na prihlásení). Stiahnutie všetkých údajov prihláseného človeka ako JSON, bez tajných stĺpcov (hash hesla, kľúče, tokeny). |
| `install.php` | Sprievodca prvou inštaláciou, potom sa maže. |
| `cron.php` | Denné pripomienky, spracovanie nových kuchárok v PDF, doplnenie výživových hodnôt surovín a zásobník tipov z kuchárskych webov (3.24, 4.4), chránené kľúčom `CRON_KEY`. |
| `mcp.php` | Vstup pre AI asistenta (MCP): overí kľúč z adresy a odpovie na správy JSON-RPC. Bez session a bez prihlásenia. |
| `script.js` | Logika hlavnej stránky v prehliadači, aj rozloženie pre telefón a PC. Stránky Recepty a Objednané jedlo (`index.php#objednane`) sa prepínajú bez načítania, tlačidlo Späť v prehliadači funguje. Adresa `index.php?otvor=pridat`, `nakup`, `viac` alebo `objednavky` otvorí príslušné okno (odkazy zo Správy). |
| `suroviny.js` | Výber surovín, kľúč suroviny, návrh pri preklepe a prepočet jednotiek. |
| `rozhovor.js`, `rozhovor-mikrofon.js` | Skúšobný Rozhovor v prehliadači: mikrofón (16 kHz), WebSocket na Gemini Live, prehrávanie, skočenie do reči, limit 5 minút. |
| `theme.js`, `webauthn-client.js`, `style.css` | Motív a prepnutie na HTTPS, biometria v prehliadači, štýly. |
| `sw.js`, `manifest.json`, `offline.html` | PWA: cache, kópia receptov na čítanie bez internetu, príjem upozornení. |
| `instalacia.js` | Inštalácia appky na plochu (3.8): obrazovka na prihlásení na telefóne v prehliadači, okno vo Viac, tlačidlo na PC; registruje service worker aj na prihlásení. |
| `admin/` | Správa: používatelia (`index.php`), rodiny a ich limity (`rodiny.php`, 4.0), kategórie receptov (`kategorie.php`), suroviny (`suroviny.php`) kuchárky v PDF (`kucharky.php`), kuchárske weby (`weby.php`, 3.10) a prehľad vydaní (`zmeny.php`, údaje z GitHub Releases cez `includes/zmeny.php`, vlastné CSS `includes/zmeny.css` zo Stitch návrhu — keď v šablóne pribudne nová trieda, CSS znova zostaví `nastroje/zmeny-css/zostav.sh`). `prevod-surovin.php` je jednorazový prevod zo starej verzie. |
| `includes/config.php`, `env.php` | Session, zápis chýb, načítanie `.env`, pripojenie k databáze. |
| `includes/auth.php` | Prihlásenie, „Zostať prihlásený", brzda proti hádaniu hesla. |
| `zabudnute-heslo.php`, `nove-heslo.php` | Zabudnuté heslo (4.1): žiadosť o odkaz a nastavenie nového hesla. |
| `qrcode.js` | QR kód pre overovaciu appku (4.1.1): knižnica qrcode-generator 1.4.4 (Kazuhiko Arase, MIT), pribalená. |
| `overenie.php`, `includes/dvojfaktor.php` | Dvojité overenie (4.1): druhý krok prihlásenia, kódy e-mailom a TOTP. |
| `includes/mail.php`, `includes/obnova.php` | E-maily (4.1): vlastný SMTP klient a šablóna vo vzhľade appky; tokeny na obnovu hesla. |
| `includes/rodiny.php` | Rodiny (4.0): filter dát rodiny, roly v rodine, založenie, pripojenie, pozvánky, vyhodenie člena, registrácia, zmazanie účtu a rodiny, prehľad a zablokovanie pre správcu appky. |
| `spriatelene.php`, `includes/zdielanie.php` | Spriatelené rodiny (4.2): cudzie recepty len na čítanie; kód na zdieľanie, žiadosti a povolenia. Cudzie recepty sa do `index.php` nenačítajú, každý prístup overí `zdielanie_recept()`. |
| `includes/functions.php` | Recepty, suroviny, porcie, nákup, fotky, hodnotenia, upozornenia, hľadanie so skloňovaním (`hladanie_zhoda`, rovnaké pravidlá má hľadanie v `script.js`). |
| `includes/webpush.php` | Odosielanie upozornení (šifrovanie a podpis cez openssl a curl). |
| `includes/objednavky.php` | Objednané jedlo: načítanie, kontrola a uloženie objednávok aj s fotkou, kto ich môže zmazať. |
| `includes/ai.php` | Recept z fotky: volanie AI služieb, kontrola odpovede, párovanie surovín, denný limit. |
| `includes/rozhovor.php` | Skúšobný Rozhovor: jednorazový token pre Gemini Live, nastavenie rozhovoru, tie isté nástroje ako Varečka (aj zápis), denný limit. |
| `includes/asistent.php` | AI asistent: rozhovor s AI (Gemini, Claude, OpenAI) s volaním nástrojov appky, prepis nahrávky z iPhonu, text do poznámok, nákup z fotky, denný limit. |
| `includes/hlas.php` | AI hlas asistenta (3.5): zvuk z Gemini TTS (PCM zabalené do WAV) alebo Google Cloud TTS (MP3), uložené zvuky v `includes/cache/hlas/`, preskočenie služby po minutom limite. |
| `includes/vyziva.php` | Výživové hodnoty: prepočet dávok na gramy, výpočet receptu na porciu, odhad hodnôt surovín cez AI, uloženie a kontrola. |
| `includes/weby.php` | Recepty z kuchárskych webov (3.9): hľadanie cez AI (Claude web search, Gemini Google Search), robots.txt, recept zo stránky (schema.org JSON-LD), tip na dnešný obed (zásoba hlavných jedál, 3.24), suroviny receptu do nákupu, prepis receptu do formulára. |
| `includes/kucharky.php` | Kuchárky v PDF: nahratie, čítanie textu po stranách, fulltextové hľadanie. |
| `includes/kniznice/pdfparser/` | Pribalená knižnica smalot/pdfparser 2.13.1 (LGPL-3.0) na čítanie PDF, bez Composera. |
| `kucharky/` | PDF kuchárky (nie sú na GitHube, z internetu zablokované). |
| `includes/mcp.php` | AI asistent: adresy (vytvorenie, overenie, zrušenie), popis nástrojov pre asistenta a ich vykonanie nad funkciami appky. |
| `includes/sprava.php` | Spoločné rozloženie stránok Správy: bočná ponuka na PC, tlačidlá častí a spodná lišta na telefóne. |
| `includes/preklad.php`, `preklad.js`, `lang/cs.js` | Čeština (3.8): jazyk používateľa (`users.jazyk`, cookie `recepty_jazyk`), slovník slovenčina → čeština a jeho použitie na serveri (`preloz()`, upozornenia) a na stránke (`preklad.js`). Pozri [Preklad](#preklad-do-češtiny). |
| `webauthn/` | Serverová časť biometrie. |
| `sql/` | `instalacia.sql` pre novú inštaláciu a `migracia-X.Y.sql` pre aktualizácie. |
| `uploads/recipes/`, `uploads/objfood/` | Fotky receptov a fotky objednaného jedla. |
| `testy/`, `.github/workflows/` | Automatické testy a nahrávanie na server. `testy/falosna-ai.php` je falošná AI služba pre test AI asistenta, `testy/hladanie.php` test hľadania so skloňovaním a textu upozornenia na nákup, `testy/vyziva.php` test výživových hodnôt, `testy/preklad.php` test slovníka češtiny a akcií pozerateľa, `testy/prehliadka.php` test sprievodcu appkou (miesta, ktoré zvýrazňuje, v appke sú). |
| `docker/`, `docker-compose.yml` | [Lokálne spustenie v Dockeri](#docker-lokálne): obraz PHP 8.4 s Apache (`docker/Dockerfile`), príprava pri štarte (`docker/entrypoint.sh`: knižnice, databáza, lokálny admin), nastavenie PHP a Apache. `.claude/launch.json` je náhľad pre Claude Code. `docker/homelab/` je [testovacia appka na domácom serveri](#testovanie-na-domácom-serveri) s aktualizátorom z vetvy `test`. Na server sa nenahrávajú. |

### Databáza

Celá štruktúra s komentármi je v `sql/instalacia.sql`.

| Oblasť | Tabuľky |
|---|---|
| Rodiny (4.0) | `rodiny` (názov, pozývací kód, kto založil, `aktivna` = nezablokovaná, limity `ai_foto`, `ai_asistent`, `ai_hlas`, `ai_preklad`, `max_receptov`, `max_kucharok`, `max_clenov` — NULL = predvolené, 0 = bez limitu — a `poznamka`); `family_id` v `users`, `recipes`, `nakupny_zoznam`, `objednane_jedla`, `kucharky` (fotky, hodnotenia, história a suroviny receptu patria rodine cez recept) |
| Účty | `users` (od 4.0 aj `email`, `family_id` a `rola_rodiny`: family_admin, member, viewer; `role`: admin = správca appky, user, viewer = pozerateľ; od 3.7 aj `prehliadka_at` — kedy prešiel sprievodcu appkou, od 3.15 `prehliadka_kapitoly` — prejdené časti sprievodcu a `prehliadka_ponuky` — koľkokrát sa sám ponúkol, od 3.17 `prehliadka_verzia` — ktorú verziu sprievodcu videl (novinky) a `prehliadka_rady` — ukázané rady; od 3.8 `jazyk` — sk / cs, NULL = podľa telefónu), `login_attempts`, `auth_tokens` (Zostať prihlásený), `webauthn_credentials`, `push_subscriptions` |
| Recepty | `recipes`, `recipe_logs` (história), `recipe_ratings`, `recipe_photos` (galéria), `kategorie_receptov` |
| Suroviny a nákup | `suroviny`, `suroviny_vyziva` (výživové hodnoty na 100 g), `recept_suroviny`, `recept_suroviny_zaloha`, `nakupny_zoznam` |
| Recept z fotky | `ai_rozpoznania` (denný limit) |
| Čeština | `preklady` (preklady receptov, surovín a ďalších údajov, 3.8) |
| Objednané jedlo | `objednane_jedla` (Wolt, Bolt Food…, s receptami nesúvisí), `objednavky_hodnotenia` |
| AI asistent | `ai_pripojenia` (adresy pre Claude a iných, len odtlačky kľúčov) |
| Kuchárky v PDF | `kucharky` (súbory a stav spracovania), `kucharky_strany` (text strán s fulltextovým indexom) |
| Kuchárske weby | `kucharske_weby` (weby na hľadanie receptov v poradí priority, zapnuté/vypnuté, 3.10) |
| Letáky (od 3.24 sa nepoužívajú, tabuľky ostávajú) | `letaky` (aktuálne letáky obchodov), `letaky_akcie` (potraviny v akcii), `letaky_upozornenia` (staršie upozornenia), `letaky_tipy` (tip týždňa: recept z appky, kuchárky alebo od 3.9 z kuchárskeho webu a suroviny v akcii), `letaky_tipy_nakup` (kto si tip už pridal do nákupu) |

| Migrácia | Čo pridá |
|---|---|
| `migracia-1.1.sql` | Tabuľku `recipe_photos` a prenesie do nej doterajšie fotky. |
| `migracia-1.5.sql` | Tabuľku `kategorie_receptov` s doterajšími siedmimi kategóriami. |
| `migracia-1.8.sql` | Tabuľku `ai_rozpoznania`. |
| `migracia-2.2.sql` | Tabuľku `objednane_jedla`. |
| `migracia-2.4.sql` | Stĺpec `foto` v `objednane_jedla` (fotka objednávky). |
| `migracia-2.5.sql` | Tabuľku `objednavky_hodnotenia` (hodnotenie objednávok hviezdičkami). |
| `migracia-2.6.sql` | Tabuľku `ai_pripojenia` (AI asistent cez MCP). |
| `migracia-2.8.sql` | Tabuľky `kucharky` a `kucharky_strany` (kuchárky v PDF). |
| `migracia-3.0.sql` | Tabuľku `suroviny_vyziva` (výživové hodnoty surovín). |
| `migracia-3.7.sql` | Stĺpec `prehliadka_at` v `users` (sprievodca appkou sa každému ukáže raz). |
| `migracia-3.17.sql` | Stĺpce `prehliadka_verzia` a `prehliadka_rady` v `users` (novinky v sprievodcovi a rady pri prvom otvorení okna). Bez nich sa novinky ani rady neukazujú. |
| `migracia-3.15.sql` | Stĺpce `prehliadka_kapitoly` a `prehliadka_ponuky` v `users` (sprievodca po častiach). Bez nich sprievodca funguje ako v 3.14 — nepamätá si časti a Teraz nie ho vypne. |
| `migracia-3.12.sql` | Oprava adresy Recepty.sk v `kucharske_weby` na `recepty.aktuality.sk` (štruktúra sa nemení). Bez nej appka adresu opraví sama pri čítaní. |
| `migracia-3.11.sql` | Stĺpec `hladanie` v `kucharske_weby` (adresa hľadania na webe zadaná v Správe). Bez neho si appka adresu zisťuje len sama. |
| `migracia-3.10.sql` | Tabuľku `kucharske_weby` s tromi doterajšími webmi (Správa → Kuchárske weby). Bez nej appka hľadá na troch pôvodných weboch a Správa ich len ukáže. |
| `migracia-3.9.sql` | Stĺpce `web_zdroj` a `web_url` v `letaky_tipy` (tip týždňa z kuchárskeho webu). Bez nej sú recepty z webov na úvode a u Varečky, len tip týždňa ostane z appky a kuchárok. |
| `migracia-4.0.sql` | Tabuľku `rodiny`, stĺpce `family_id` (users, recipes, nakupny_zoznam, objednane_jedla, kucharky), `email` a `rola_rodiny` v `users`. Doterajších používateľov a dáta dá do rodiny „Naša rodina". Bez nej appka beží ako jedna rodina a registrácia je vypnutá. |
| `migracia-4.1.sql` | Tabuľku `heslo_obnova` (odkazy na nové heslo) a stĺpce dvojitého overenia v `users`. Bez nej sa heslo e-mailom obnoviť nedá. |
| `migracia-4.2.sql` | Tabuľku `rodiny_zdielanie` a stĺpce `rodiny.kod_zdielania`, `recipes.len_rodina`. Bez nej appka beží bez spriatelených rodín. |
| `migracia-3.8.sql` | Stĺpec `jazyk` v `users` (slovenčina / čeština pri účte) a tabuľku `preklady` (české preklady receptov a údajov, so zoznamom surovín po česky). Bez nej si jazyk pamätá len zariadenie, upozornenia chodia po slovensky a recepty a suroviny ostanú po slovensky. |

### Pravidlá pre novú verziu

- Zmeny databázy patria do `sql/migracia-X.Y.sql` a zároveň do `sql/instalacia.sql`. Migrácia musí ísť spustiť opakovane bez zdvojenia dát.
- Appka musí bežať aj bez migrácie, s kontrolou existencie tabuľky (napr. `recipes_have_photos()`).
- Migrácie len pridávajú. Tabuľku ani stĺpec nemaž ani nepremenúvaj v tej istej verzii, inak by návrat k staršej verzii nestačil.
- Po zmene CSS, JS alebo `offline.html` zvýš `CACHE_NAME` v `sw.js` a číslo za `?v=` v `index.php` a `login.php`.
- Knižnice z CDN v `index.php` musia byť aj v `CDN_ASSETS` v `sw.js`, pri ikonách aj písmo `bootstrap-icons.woff2`.
- Kľúč suroviny (malé písmená, bez diakritiky) sa počíta na troch miestach a musí vyjsť rovnako: `surovina_key()` vo `functions.php`, `normKey()` v `suroviny.js` a stĺpec `kluc` v `sql/instalacia.sql`.
- Každá verzia má riadok v [Histórii verzií](#história-verzií) v tvare `**X.Y**`.
- Nový text v appke (tlačidlo, hlásenie, upozornenie) dopíš aj do `lang/cs.js` — kým tam nie je, ukáže sa aj českým používateľom po slovensky. Text s číslom alebo menom patrí medzi `vzory`. Údaje (recepty, suroviny, mená) označ `translate="no"`, ak by sa náhodou zhodovali s textom appky.
- Nová akcia v `index.php`, ktorá len číta, patrí do `POZERATEL_AKCIE` v `includes/auth.php`, inak ju pozerateľ nesmie. Nový nástroj AI asistentky, ktorý niečo zapisuje, patrí do `POZERATEL_BEZ_NASTROJOV`.

Okrem pravidla o migráciách, ktoré len pridávajú, všetko ostatné skontrolujú testy.

### Testy

`testy/spusti-testy.sh` beží na GitHube pri každom nahratí do `main` a pred nahratím na server. Overí syntax PHP, pravidlá vyššie, novú inštaláciu, beh novej appky nad databázou predchádzajúcej verzie, migrácie a celý priechod appkou (`testy/smoke.php` sa prihlási, pridá a upraví recept, použije nákup, správu, pripojí sa ako AI asistent cez `mcp.php` a ďalšie) a AI asistenta s falošnou AI službou (`testy/falosna-ai.php`) pre Gemini, Claude aj OpenAI vrátane prepnutia na záložnú službu, a hľadanie so skloňovaním aj text upozornenia na nákup (`testy/hladanie.php`), výživové hodnoty (`testy/vyziva.php`), slovník češtiny a akcie pozerateľa (`testy/preklad.php`), recepty z kuchárskych webov — povolené weby, robots.txt, recept zo stránky, suroviny v akcii (`testy/weby.php`), sprievodcu appkou — miesta, ktoré zvýrazňuje, v appke naozaj sú (`testy/prehliadka.php`), a v priechode appkou aj účet pozerateľa (zápisy odmietne, zmena roly platí hneď) a prepnutie do češtiny. Offline režim v prehliadači treba vyskúšať ručne.

Na vlastnom počítači (PHP 8.4.1+, bežiaca MariaDB, stiahnutý `vendor/`):

```
TEST_DB_ROOT_USER=root TEST_DB_ROOT_PASS=heslo bash testy/spusti-testy.sh
```

Test si založí vlastné databázy `recepty_test_…` a na konci ich zmaže. Tvoj `.env` ani fotky nemení. Na Windows sa dá spustiť cez Git Bash alebo WSL.

Bez vlastného PHP a MariaDB stačí [Docker](#docker-lokálne): `docker compose up -d` a potom `docker compose exec app bash testy/spusti-testy.sh`.

## Riešenie problémov

Chyby sa zapisujú do `includes/debug-log.txt`. S `APP_DEBUG=1` v `.env` sa presná chyba ukáže priamo na obrazovke.

| Príznak | Čo s tým |
|---|---|
| „Chýba povinná konfiguračná premenná…" | Doplň uvedený riadok do `includes/.env`. |
| „Aplikácia sa nevie pripojiť k databáze" | Skontroluj `DB_HOST`, `DB_NAME`, `DB_USER` a `DB_PASS`. |
| Biela stránka | Chýba `vendor/` alebo je na serveri PHP staršie než 8.4.1. |
| Fotka sa nenahrá | Do `uploads/recipes/` (pri objednanom jedle `uploads/objfood/`) sa nedá zapisovať alebo chýba rozšírenie `gd`. |
| Upozornenia nechodia | Používateľ ich nepovolil, appka nebeží na HTTPS, alebo je v logu `PUSH ZLYHAL`. Na iPhone len v appke z plochy. V **Správe → Používatelia** je pri každom vidno, na koľkých zariadeniach ich má zapnuté; kto ich má vypnuté, vidí v appke pásik so Zapnúť. Keď ich niekto v telefóne zablokoval, appka ich zapnúť nevie, musí ich povoliť v nastaveniach telefónu (pásik ukáže kde). |
| Biometria hlási chybu | `APP_HOST` nesedí s doménou alebo appka nebeží na HTTPS. |
| Pri novom recepte sa „Kedy varené“ neuložilo | Safari na iPhone ukazuje v prázdnom dátumovom poli dnešný dátum, hoci v ňom nič nie je. Použi tlačidlo Dnes / Včera alebo v kalendári ťukni na deň; pod poľom je napísané, čo sa uloží. |
| AI asistent nepočuje | Prehliadač nemá povolený mikrofón (na iPhone Nastavenia → Safari → Mikrofón). Vždy sa dá nadiktovať do poľa mikrofónom na klávesnici. |
| iPhone sa pýta na mikrofón stále znova | Appka na ploche (PWA) si na iPhone povolenie nepamätá medzi spusteniami — to je obmedzenie iOS. Kým je appka otvorená, pýta sa raz. V Safari pomôže Nastavenia → Safari → Mikrofón → Povoliť. |
| Na iPhone asistent hovorí „Mikrofón nič nezachytil“ alebo nerozumie | Mikrofón dával ticho (napr. hneď po čítaní nahlas). Ťukni znova; keď to nepomôže, zavri asistenta a otvor ho znova. Admin vidí pod nahrávkou hlasitosť a môže si ju vypočuť — keď je skoro nulová, ticho dáva iPhone. |
| Asistent hlási „Bezplatný limit AI je na dnes minutý" alebo admin vidí „minutý limit alebo kredit (429)" | Bezplatné verzie majú limit na každý model (Gemini sa obnoví okolo 9:00 nášho času). Pridaj ďalšiu bezplatnú službu Groq (`GROQ_API_KEY`, `AI_PORADIE=gemini,groq`), daj na prvé miesto model s vyšším limitom, alebo zapni platenie. |
| Upozornenie na nákup príde viackrát | Položky pridané jedným človekom za 15 minút sa zlúčia do jedného upozornenia, ktoré sa len obnoví. Suroviny receptu majú vlastné upozornenie pre každý recept. |
| Na iPhone asistent hlási, že prepis hlasu nejde | Prepis robí Groq, Gemini, Mistral alebo OpenAI: aspoň jedna z nich musí mať kľúč (Groq stačí mať v `.env`, ostatné aj v `AI_PORADIE`). Admin vidí pod chybou „Prepis zlyhal: …“ s dôvodom pri každom modeli (napr. 429 = minutý limit, 503 = preťažený); to isté je v `includes/debug-log.txt` pod `AI ASISTENT prepis`. |
| Kuchárka je „Bez textu (sken)" | PDF je naskenované, text v ňom nie je. Treba verziu s textom (alebo ju najprv prehnať cez OCR). |
| Kuchárka sa nespracuje (chyba alebo bez konca) | Pri veľkej knihe môže hosting prerušiť spracovanie po časovom limite PHP — skús **Prečítať znova** alebo nechaj cron. V `includes/debug-log.txt` hľadaj `KUCHÁRKY`. |
| Asistent odpovedá, ale nečíta nahlas | iPhone je v tichom režime (prepínač alebo tlačidlo Akcia) — Safari vtedy nečíta. Ťukni na reproduktor pri odpovedi. Skontroluj aj prepínač Čítať odpovede nahlas v okne asistenta. |
| Hlas asistenta znie zle alebo nie po slovensky | V telefóne chýba slovenský hlas: na iPhone stiahni Lauru (vylepšenú) v Nastavenia → Prístupnosť → Hovorený obsah → Hlasy. |
| Asistent odpovedá pomaly | Ako admin uvidíš pod odpoveďou, koľko trvali volania AI (bývajú dve: zistiť, čo treba, a odpovedať). Ak je pomalá AI, skús rýchlejší model v `AI_ASISTENT_MODEL_GEMINI` (napr. `gemini-flash-lite-latest`) alebo iné `AI_PORADIE`. |
| Asistent hlási, že neodpovedá | V `includes/debug-log.txt` hľadaj `AI ASISTENT` (zlý kľúč, minutý kredit, výpadok služby). |
| Claude sa nevie pripojiť ku konektoru | Adresa bola zrušená alebo zle skopírovaná (v appke vytvor novú), alebo nie je spustená `migracia-2.6.sql`. V `includes/debug-log.txt` hľadaj `AI ASISTENT`. |
| Recept nemá výživové hodnoty | Chýba migrácia `migracia-3.0.sql`, kľúč k AI, alebo suroviny ešte nemajú hodnoty (Správa → Suroviny → Doplniť chýbajúce cez AI). Recept musí mať suroviny vybrané zo zoznamu aj s množstvami; v `includes/debug-log.txt` hľadaj `VÝŽIVA`. |
| Po nahratí novej verzie starý vzhľad | V `sw.js` nebol zvýšený `CACHE_NAME`. |
| Bez internetu sa ukáže „Si offline" | Appka sa v zariadení ešte neotvorila s internetom po prihlásení. |
| V logu `FOTKY`, `KATEGÓRIE`, `SUROVINY`, `OBJEDNAVKY`… | V databáze chýba tabuľka, naimportuj migráciu. |

## Zálohovanie

Zálohovať treba databázu (export v phpMyAdmin), priečinok `uploads/` (recepty aj objednané jedlo) a súbor `includes/.env`. Všetko ostatné je na GitHube.

Pri prenose na iný server stačí tieto tri veci preniesť a v `.env` upraviť údaje k databáze a `APP_HOST`. Pri zmene domény si každý musí znova zapnúť prihlásenie odtlačkom.

## Únik údajov

Keď sa niekto cudzí dostane k appke, databáze alebo súboru `includes/.env`:

1. Zmeň heslo k databáze a všetky kľúče v `includes/.env` (AI služby, `CRON_KEY`, VAPID). Nové VAPID kľúče znamenajú, že si každý musí znova zapnúť upozornenia.
2. Zruš všetky zapamätané prihlásenia: `DELETE FROM auth_tokens;` a v Správe nastav členom rodiny nové heslá. V Správe zruš aj adresy pre AI asistenta (Claude).
3. Pozri `includes/debug-log.txt` a logy hostingu, čo sa stalo a odkedy.
4. Daj vedieť rodine, čo sa stalo a čo si majú zmeniť.
5. Keď appku používajú aj iní ľudia ako rodina a unikli osobné údaje, ohlás to do 72 hodín Úradu na ochranu osobných údajov SR (dataprotection.gov.sk).

Bezpečnostné chyby sa hlásia podľa [SECURITY.md](SECURITY.md).

## Licencia

Copyright (C) 2026 Marián Čambálik

Evidencia receptov je pod licenciou [GNU Affero General Public License, len verzia 3](LICENSE) (AGPL-3.0-only). Kód sa smie používať, upravovať a šíriť, ale kto upravenú verziu ponúka iným, aj len ako webovú stránku, musí jej zdrojový kód zverejniť pod rovnakou licenciou. Použitie za iných podmienok (napríklad bez zverejnenia úprav) sa dá dohodnúť s autorom.

Verzie do 3.2.1 vrátane boli vydané pod licenciou MIT a pre ne MIT platí ďalej.

## História verzií

- **4.5** **Kto smie Rozhovor:** správca appky ho povolí celej rodine alebo jednému človeku; ostatní uvidia, že nemajú prístup. Databáza: `sql/migracia-4.5.sql`.
- **4.5** **Rozhovor začne hneď:** po ťuknutí na tlačidlo Rozhovor už netreba druhé ťuknutie na Začať a na PC sa recepty, zoznamy aj prepis ukážu hneď vedľa kruhu. Upozornenie na umelú inteligenciu a Google je vidno aj počas rozhovoru.
- **4.5** **Varečka radí, čo uvariť:** najprv z rodinných receptov, vie hľadať podľa nadiktovaných surovín, na požiadanie niečo mimo vašich receptov a kuchárok a naraz až 10 receptov z webov; pri vlastnom návrhu to povie.
- **4.5** **Fotky receptov v Rozhovore:** na PC aj telefóne sa nájdené recepty ukážu ako karty s fotkou; ťuknutím si recept vyberieš.
- **4.5** **Rozhovor na telefóne:** do reči sa skáče hlasom ako na PC; na Androide ide zvuk tak, aby ho potlačenie ozveny odfiltrovalo a Varečka si neskákala do reči sama.
- **4.5** **Rozhovor naživo (skúšobný):** hlasový rozhovor cez Gemini Live, do odpovede sa dá skočiť, predstaví sa ako Varečka, má tie isté nástroje a práva ako ona, na „koniec“ alebo po 5 minútach sa ukončí; je v okne Varečky (tlačidlo vedľa Poslať) a mikrofón pri hľadaní receptov je preč. Zapína sa `ROZHOVOR=1`, predvolene je vypnutý. Asistent už príliš dlhý postup neoreže, ale odmietne (najviac 15 000 znakov). Bezpečnosť: heslo v Môj účet sa nedá skúšať donekonečna, mená cez odtlačok sa dajú skúšať len obmedzene, obrovské fotky sa odmietnu a appka overí každé presmerovanie webu pred jeho otvorením. Databáza sa nemení.
- **4.4.2** Pri pridávaní a úprave receptu je jeden dátum **Kedy varené** (Dnes / Včera) pod fotkou. Nová fotka dostane ten istý dátum, staršie si nechajú svoj. Databáza sa nemení.
- **4.4** **Tip z webu:** zásobník 60 receptov (mäsité, bezmäsité, polievky aj dezerty), každý týždeň iných 12, tlačidlo Iný tip. Dopĺňa sa sám na pozadí, väčšinou bez AI.
- **4.3** **Bezpečnosť a súkromie:** umelú inteligenciu a kuchárky v PDF povoľuje novej rodine správca appky (Správa → Rodiny). Heslo sa nedá hádať z mnohých adries. Odtlačok sa pridá len po zadaní hesla a obnova hesla zruší staré odtlačky aj kľúče Claude. Doplnená Ochrana súkromia. Treba `sql/migracia-4.3.sql`.
- **4.2** **Spriatelené rodiny:** s povolením správcu si jedna rodina pozrie recepty druhej, dá suroviny do nákupu alebo si uloží kópiu. Recept sa dá nechať len pre vlastnú rodinu. Treba `sql/migracia-4.2.sql`.
- **4.1.1** Pri pridávaní overovacej appky sa ukáže QR kód a tlačidlo na skopírovanie kľúča.
- **4.1** **E-maily:** uvítací mail po registrácii a zabudnuté heslo (odkaz e-mailom, platí hodinu). V Môj účet sa dá doplniť alebo zmeniť e-mail a zapnúť **dvojité overenie** (kód e-mailom alebo z overovacej appky). Treba `sql/migracia-4.1.sql` a údaje k schránke (`SMTP_…`) v `.env`.
- **4.0** **Rodiny:** registrácia (len prihlasovacie meno, e-mail a heslo), rodiny s pozývacím kódom a odkazom, úplne oddelené dáta rodín (recepty, fotky, hodnotenia, história, nákup, objednané jedlo, kuchárky, upozornenia, pripojenie k Claude). Správca appky (Správa, zablokovanie rodiny) je oddelený od správcu rodiny (členovia, nový kód, úprava a mazanie receptov rodiny). Môj účet so stiahnutím údajov a zmazaním vlastného účtu. Zabudnuté heslo zatiaľ len ako informácia (recepty@cambalik.eu). Nižšie denné limity AI (fotka 5, Varečka 30, AI hlas 50, preklad 100) a limit celej rodiny. Správa → Rodiny: všetky rodiny a limity každej z nich (AI, recepty, kuchárky, členovia), poznámka a zablokovanie. Správca rodiny nahrá kuchárky rodiny v PDF. Zoznam surovín rozšírený o 1593 položiek (spolu 2011) aj s českými názvami. Sprievodca appkou sa pri ponuke dá odložiť (Neskôr = pri ďalšom otvorení appky) alebo vypnúť (Nikdy). Treba `sql/migracia-4.0.sql` — doterajšie dáta pôjdu do jednej rodiny. Pozri [Rodiny](#rodiny).
- **3.25** **Opravy z auditu (A5–A12):** dátum posledného varenia sa kontroluje (nie v budúcnosti, neplatný neprejde). Cudziu objednávku jedla môže upraviť len ten, kto ju zapísal, alebo admin (ako pri mazaní). Text chyby (aj SQL) ide len do `debug-log.txt`, používateľ vidí všeobecnú hlášku (s `APP_DEBUG=1` aj detail). AI hlas má denný limit na používateľa (`HLAS_DENNY_LIMIT`, predvolene 150 nových zvukov), preklad cez AI tiež (300 požiadaviek, preklad celej appky 10-krát za deň); pevné vety AI hlasu, ktoré 90 dní nikto nepočul, sa zmažú. Varečka po čítaní z webu (`hladaj_na_webe`, `recept_z_webu`) v tej istej odpovedi nič nezapíše — opýta sa a zapíše po ďalšej správe (ochrana pred príkazmi skrytými v texte webu). Kľúč suroviny v PHP a JS sa zhoduje aj pre ã å ì ò õ ù û ÿ a ďalšie („Crème brûlée"). Appka aj databáza počítajú „dnes" v slovenskom čase (denné limity AI na hostingu v UTC).
- **3.24** **Letáky zrušené, nový tip na dnešný obed:** stránka Letáky, upozornenia na nový leták a na recepty v akcii, značky „v akcii" v nákupe a v recepte, nahrávanie letákov v Správe a nástroj Varečky `akcie_v_letakoch` sú preč (`includes/letaky.php` zmazaný; tabuľky v databáze ostávajú, migráciu netreba). **Tip na dnešný obed** na úvode je teraz náhodné hlavné jedlo z kuchárskych webov: AI raz za týždeň nájde zásobu až 12 receptov (cron alebo úvod na pozadí), pri každom otvorení appky sa ukáže iný. Tlačidlá **Otvoriť recept**, **Uložiť do appky** a **Do nákupu** (všetky suroviny receptu). V Správe → Kuchárske weby je stav zásoby a Hľadať tipy znova. Sprievodca bez krokov o letákoch, časť „Objednané jedlo".
- **3.23** **Ochrana súkromia (GDPR, AI Act)** z auditu: nová stránka **Ochrana súkromia** (`sukromie.php`, v ponuke „Súkromie a moje údaje“ aj na prihlásení) — kto appku spravuje, čo ukladá, ktorým AI službám čo posiela, práva a odkaz na zdrojový kód (AGPL). **Stiahnuť moje údaje** (`moje-udaje.php`): všetko o prihlásenom človeku v súbore JSON. **Zmazanie používateľa** v Správe maže aj jeho zapamätané prihlásenia, odtlačky (passkey), odber upozornení, záznamy o použití AI, adresy pre AI asistenta, tipy z letákov a pokusy o prihlásenie (predtým v databáze ostávali); recepty a história varenia ostanú bez mena. **Varečka** má v okne vetu, že je umelá inteligencia a môže sa pomýliť, a pri AI hlase hovorí „Hovorím AI hlasom…“. **Recepty z webov** sa nečítajú, keď si web vyhradil strojové čítanie (`tdm-reservation: 1`, `noai` v hlavičke alebo `<meta>`). **Cron** maže neúspešné pokusy o prihlásenie staršie ako 30 dní a otáča `debug-log.txt` nad 1 MB. Nový `SECURITY.md`, v README postup pri úniku údajov, v testoch kontrola knižníc (`composer audit`, len upozorní). Databáza sa nemení.
- **3.22** **Prístupnosť** (z auditu podľa WCAG 2.2 AA, pre starších ľudí a čítačku VoiceOver): **recept sa otvorí aj z klávesnice** (názov receptu Enter / medzerník); v **sprievodcovi** pri kroku „Ťukni na zvýraznené miesto“ je aj tlačidlo **Otvoriť** a šípka vpravo (z klávesnice sa predtým nedalo pokračovať); po **zatvorení okna** sa fokus vráti na tlačidlo, ktorým sa otvorilo; krížiky majú popis „Zavrieť“ a okná názov; **viditeľný rámik fokusu** na všetkých tlačidlách; **okraj polí** formulára je tmavší (aspoň 3 : 1); v tmavej téme tmavý text na oranžovej (SK/CZ, Otvoriť leták, šípka Hore, sprievodca); **hviezdičky** výraznejšie, dajú sa vybrať Tabom a čítačka povie, koľko je vybraných; prihlásenie s popismi polí a `autocomplete` (heslo doplní správca hesiel); **chybové oznámenie** ostane, kým ho človek nezavrie, ostatné sa ukážu 8 s (predtým 3,5 s); **Varečka** má počas reči tlačidlo **Zastaviť** (len stíši, mikrofón nezapne); krížiky a malé tlačidlá aspoň 44 px; bublina sprievodcu sa pri veľkom písme dá posúvať; väčšie písmo „Nový recept“ a „Krok x z y“. Databáza sa nemení.
- **3.21** **Bezpečnostné opravy** (z auditu appky): **odkaz na recept** prijme len webovú adresu `http`/`https` — odkaz `javascript:` by po kliknutí spustil skript pod účtom toho, kto klikol (aj admina); adresa bez `https://` („www.recept.sk“) sa doplní, neplatná vráti chybu a starý zlý odkaz sa v appke neukáže. **Upozornenia** sa posielajú len na známe push služby prehliadačov (Google, Mozilla, Apple, Microsoft) a len cez https — predtým sa dala uložiť adresa v domácej sieti a server na ňu posielal požiadavky. **Zmazaný účet a zmena hesla** odhlásia aj otvorené prihlásenie (predtým fungovalo ďalej s rolou zo session, aj s rolou admin, kým nevypršala nečinnosť); admin, ktorý mení heslo sám sebe, ostane prihlásený. Nové **bezpečnostné hlavičky** (`X-Frame-Options`, `frame-ancestors`, `nosniff`, `Referrer-Policy`) — cudzia stránka nevloží appku do skrytého rámu. Databáza sa nemení.
- **3.20** **Varečka na iPhone už po dohratí nenecháva prehrávač na zamknutej obrazovke**: kým mal prehrávač AI hlasu v sebe zvuk, iPhone ho bral ako rozohrané médium a na zamknutej obrazovke a v ovládacom centre ukazoval „Evidencia receptov“ s tlačidlom ▶ (aj po chybe alebo zastavení). Po dohratí, chybe, zastavení aj po tichom odomknutí sa prehrávač vyprázdni (odomknutie ťuknutím mu ostáva). Sprievodca: v kroku s tipom na obed svieti na telefóne len fotka so štítkom „N surovín v akcii“ — text s tlačidlami (377 px) sa s bublinou medzi lišty nezmestil a bublina zakrývala tlačidlá. Databáza sa nemení.
- **3.19** **Sprievodca appkou presnejšie na iPhone** (podľa záznamu z režimu ladenia): pri ukážkach (hľadanie, kategórie) sa stránka posunie **okamžite** — Bootstrap má plynulý posun a svetlo stránku dobiehalo, chvíľu svietilo mimo a bublina preskočila; po ťuknutí na kategóriu (appka posunie stránku k receptom) sa kategórie **vrátia na obrazovku**; pri zatváraní okna svetlo a bublina **ostanú na mieste** (skryté miesto malo rozmer 0×0 a svetlo prebliklo do ľavého horného rohu); na telefóne užšie ciele — pri tipe na obed len text s tlačidlami, v okne Pridať tlačidlo Odfotiť (predtým celé okno a bublina stála cez neho). **Hlas pozdravu**: keď iPhone prvé prehratie AI hlasu odmietne, sprievodca to po chvíli skúsi znova a keď zvuk hrá aj tak, počká, kým dohrá (predtým išiel ďalej, kým Varečka ešte hovorila); pri spustení z ponuky sa vety sprievodcu vopred pripravia AI hlasom. Režim ladenia navyše zapisuje, ktorý hlas išiel, za koľko sa načítal a presnú chybu prehrávania, a ťuknutia na Ďalej, ▶ Pustiť a Späť. Databáza sa nemení.
- **3.18** **Režim ladenia sprievodcu** (pre hľadanie chýb, keď sprievodca zvýrazní zlé miesto alebo preskakuje): admin ho zapne v **Viac → Prehliadka appky → Ladenie: zapnuté** (alebo adresou `?prehliadka=ladenie`, vypne `?prehliadka=normal`), pamätá si ho zariadenie. Sprievodca potom pri každom kroku zapíše, čo hľadal (selektor) a čo našiel (prvok a jeho poloha, alebo že svieti náhradné celé okno), ako posunul stránku alebo okno, aká je viditeľná časť, kam dal svetlo a bublinu (pod / nad / cez cieľ), každý ďalší **posun** (skákanie) s poradovým číslom, prečo krok vynechal (rola, bez AI, prvok nie je vidno, okno sa do 3 s neotvorilo), ako dlho hral hlas a kedy išiel ďalej sám; navyše zmeny veľkosti obrazovky a `visualViewport` (klávesnica na iPhone), fokus polí a otváranie okien. Na obrazovke je tyrkysový prerušovaný **obrys skutočného prvku** s číslom kroku (svetlo môže byť inde) a vľavo hore tlačidlo so záznamom; po skončení sprievodcu sa záznam ukáže sám — **Kopírovať** alebo **Zdieľať**. Bežní používatelia nič z toho nevidia. Databáza sa nemení.
- **3.17** **Sprievodca appkou — novinky a rady:** kto sprievodcu už videl a v novej verzii pribudli kroky, tomu sa po otvorení appky raz ukáže **len to, čo je nové** („V appke pribudlo niečo nové…“, Začať / Teraz nie) — aj so zvýraznením a hlasom ako celý sprievodca; ku kroku v okne sa pridá aj krok, ktorým sa okno otvára. Kroky majú verziu (`od: '3.16'` v `KROKY`), obsah sprievodcu má verziu `PREHLIADKA_OBSAH` (v `script.js` aj `includes/functions.php`); kto sprievodcu prešiel pred 3.16, videl obsah 3.15. Novinky sa ponúknu len raz, aj „Teraz nie“ ich zapíše ako videné. **Rady pri prvom otvorení okna:** Nákupný zoznam, Pridať recept, Varečka, Letáky a Objednané jedlo ukážu pri prvom otvorení krátku bublinu s radou (bez stmavenia a bez hlasu, veľké tlačidlo Rozumiem), každú raz a len tomu, kto tú časť sprievodcu ešte neprešiel; pozerateľ nevidí rady o pridávaní. Nová akcia `prehliadka_rada` (aj pre pozerateľa). `testy/prehliadka.php` overí, že `PREHLIADKA_OBSAH` sedí s krokmi a rady s oknami v appke. Migrácia `migracia-3.17.sql` (stĺpce `users.prehliadka_verzia` a `prehliadka_rady`), bez nej sa novinky ani rady neukazujú.
- **3.16** **Sprievodca appkou — nový obsah:** nová časť **Nastavenia** (upozornenia, prihlásenie odtlačkom / Face ID, jazyk, kde sa dá prehliadka pustiť znova). Pri upozorneniach je v bubline veľké tlačidlo **Zapnúť upozornenia** — prehliadač sa hneď opýta na povolenie; ukáže sa len tam, kde sa upozornenia dajú zapnúť a ešte o nich nikto nerozhodol, a kým je vidno, sprievodca nejde ďalej sám. Časť **Letáky a objednané jedlo** (predtým Letáky a ďalšie) ukáže aj Objednané jedlo. V časti Hľadanie receptov, keď je tip na obed z kuchárskeho webu, ukáže tlačidlo **Uložiť do appky**; vo Varečke príklady otázok a hľadanie receptov na kuchárskych weboch. **Appka bez receptov:** časť Recept ukáže ukážkový recept (palacinky so surovinami a postupom) — karta aj náhľad sú len na obrazovke, nič sa neukladá a po skončení sprievodcu zmizne. Hlásenia (toast) sú počas sprievodcu nad stmavnutím. Databáza sa nemení.
- **3.15** **Sprievodca appkou po častiach:** prehliadka je rozdelená na šesť krátkych častí (Hľadanie receptov, Recept, Pridať recept, Nákupný zoznam, Varečka, Letáky a ďalšie). Po každej časti Varečka povie, čo príde ďalej, a dá na výber **Pokračovať** alebo **Stačilo**; v bubline je názov časti a krok v nej („Nákupný zoznam · krok 2 z 4“). Prejdené časti si appka pamätá v účte (aj po zavretí appky v polovici), takže nabudúce ponúkne **Pokračovať** od ďalšej časti alebo **Od začiatku**. **„Teraz nie“ a Ukončiť** sprievodcu už nevypnú navždy — len ho odložia, sám sa ponúkne najviac trikrát (`PREHLIADKA_PONUK_NAJVIAC`). **Viac → Prehliadka appky** (na PC v bočnej ponuke) ukáže ponuku častí s veľkými tlačidlami: Pokračovať, Celá prehliadka a jednotlivé časti, prejdené s fajkou; po jednej časti **Iná časť** vráti do ponuky. Pozerateľ nevidí časť Pridať recept, bez AI chýba časť Varečka. Nová akcia `prehliadka_stav` (aj pre pozerateľa). Nový test `testy/prehliadka.php` overí, že miesta, ktoré sprievodca zvýrazňuje (selektory v `KROKY`), v appke naozaj sú a že časti v `script.js` a `includes/functions.php` sedia. Migrácia `migracia-3.15.sql` (stĺpce `users.prehliadka_kapitoly` a `prehliadka_ponuky`), bez nej sprievodca funguje ako doteraz.
- **3.14** **Alkohol v akciách z letákov:** Varečka na „je v akcii pivo?" odpovedala, že nie je, hoci v letáku bolo — appka alkohol z letákov zámerne vynechávala. Teraz AI z letáka vypíše aj pivo (aj nealko), víno, šumivé víno, liehoviny a likéry (sú aj surovinou v receptoch, napr. guláš na pive), názov začne druhom („Pivo Zlatý Bažant 12 %", „Rum Božkov") a napáruje ich na suroviny Pivo, Víno, Rum… — rátajú sa aj do receptov v akcii. Hľadanie **„alkohol"** (aj „liehoviny", „alkoholické nápoje") ukáže všetok alkohol v akcii — na stránke Letáky, vo Varečke aj cez Claude (`akcie_v_letakoch`). Aktuálne letáky sa po nasadení raz prečítajú znova (pri otvorení Letákov alebo cronom, `LETAKY_POKYNY_VERZIA`), staré akcie ostanú, kým sa to nepodarí. Drogériu a sladené nápoje appka naďalej nesleduje. Databáza sa nemení.
- **3.13.1** Oprava vzhľadu: pri tipe na obed z webu bol text tlačidla **Otvoriť recept** (odkaz na web) posunutý hore, nie v strede ako pri ostatných tlačidlách. Databáza sa nemení.
- **3.13** **Náhľad pri tipe na obed z webu:** tip z kuchárskeho webu má na úvode obrázok receptu — z údajov receptu (schema.org `image`) alebo z náhľadu stránky (`og:image`). Obrázok sa nesťahuje ani neukladá, prehliadač ho načíta priamo z webu (bez odosielania adresy appky) a zdroj s odkazom je pod názvom; keď ho web nepustí, ostane ikonka. Uložené recepty z webov sa raz načítajú znova (kvôli obrázku), staršie tipy dostanú obrázok po **Hľadať tipy znova** alebo po novom letáku. Databáza sa nemení.
- **3.12** Oprava: **Recepty.sk** sú na adrese `recepty.aktuality.sk` (nie `recepty.sk`), preto na nich appka nevedela hľadať. **Priame hľadanie** na weboch aktuality.sk (Dobrú chuť, Recepty.sk) bralo z výsledkov odkazy na kategórie z ponuky stránky (`/recepty/2/maso-a-hydina/`) namiesto receptov — ponuka, hlavička a päta sa teraz vynechajú, kategórie s číslom sa nepočítajú a odkazy na jednotlivé recepty (`/recept/…`, `…-recept.html`) idú prvé. Migrácia `migracia-3.12.sql` opraví adresu Recepty.sk v databáze (štruktúra sa nemení); appka správnu adresu používa aj bez nej.
- **3.11** **Recepty z webov bez údajov pre vyhľadávače:** appka prečíta recept aj zo schema.org microdata (`itemprop`) alebo z obyčajného textu — zoznam pod nadpisom *Suroviny* (Ingrediencie, Potrebujeme…) a kroky pod *Postup* (Príprava); predtým brala len JSON-LD, preto z Dobrej chuti nič neprešlo („8 odkazov, receptov 0"). Uložené stránky z 3.10 sa načítajú znova. **Správa → Kuchárske weby:** pri webe je vidno, akú adresu hľadania appka používa (zistenú alebo zadanú), a dá sa zadať **Adresa hľadania** — na webe vyhľadáš slovo *test* a vložíš adresu výsledkov (pre Recepty.sk, kde si ju appka nevie zistiť). **Vyskúšať hľadanie:** vyber web a slovo, appka ukáže adresu hľadania, recepty, ktoré sa hodia, a pri ostatných dôvod (robots.txt, stránka sa nedá otvoriť, chýba zoznam surovín). Záznam `WEBY: priame hľadanie` píše aj dôvody. Migrácia `migracia-3.11.sql` (stĺpec `hladanie` v `kucharske_weby`), bez nej sa adresa hľadania zisťuje len sama.
- **3.10.3** **Letáky prečíta aj Claude:** keď Gemini zlyhá alebo má minutý limit (bezplatný plán), akcie z letáka prečíta Claude (`ANTHROPIC_API_KEY`) — text letáka z AkčnéLetáky.sk, PDF do 22 MB ako dokument, alebo vyhľadávanie na webe. Minutý limit Gemini už nezastaví čítanie ostatných letákov, keď je kľúč Claude. Aj **tipy z rodinných kuchárok** vyberie pri zlyhaní Gemini ďalšia služba z `AI_PORADIE`. Záznam chýb ukáže, ktorá AI leták prečítala. Databáza sa nemení.
- **3.10.2** **Priame hľadanie na webe:** keď AI na niektorom webe nič nenájde alebo ju web nepustí (Recepty.sk Claudovo hľadanie blokuje — „domains not accessible to our user agent", Dobrú chuť v ňom nemá výsledky), appka použije vyhľadávanie samotného webu. Adresu hľadania zistí z úvodnej stránky webu (schema.org SearchAction alebo formulár hľadania, pamätá sa týždeň), rešpektuje robots.txt a z výsledkov berie len stránky receptov s údajmi receptu. Pre tip na obed hľadá podľa 2 hlavných surovín v akcii (najprv mäso a ryby), Varečka podľa toho, čo človek povedal. Záznam `WEBY:` ukáže, aké vyhľadávanie appka na webe našla a koľko receptov. Databáza sa nemení.
- **3.10.1** Oprava: hľadanie receptov na weboch cez Claude padalo s chybou 400 „Country code SK is not supported" — appka posielala Claudovi polohu Slovensko, ktorú web search nepodporuje. Poloha sa už neposiela, hľadá sa len na zvolenom webe. Databáza sa nemení.
- **3.10** **Správa → Kuchárske weby:** admin pridá ďalší kuchársky web (názov a adresa), zmení **poradie priority** šípkami, web vypne alebo zmaže a **vyskúša recept** z neho (či appka nájde zoznam surovín). Appka hľadá **najprv na prvom webe**, na ďalších až keď nemá dosť receptov (Varečka aj tip na obed). **Tip na dnešný obed** je v poradí **najprv z webov, potom z rodinných kuchárok, až potom recept z appky**. **Opravené hľadanie podľa názvu:** AI sa pýta na každý web zvlášť (predtým hľadala na všetkých naraz a Varecha.sk zaplnila všetky miesta), presný názov receptu dá prvý, Varečka vie hľadať len na jednom webe („nájdi na Dobrej chuti…"), prázdny výsledok si appka už nepamätá 24 hodín, pri Gemini berie adresy zo zdrojov hľadania a každý nájdený recept overí otvorením; záznam chýb ukáže, čo na ktorom webe našla. V Správe → Kuchárske weby je stav tipov z webov pre každý obchod, tlačidlo Hľadať tipy znova a záznam hľadania; keď AI zlyhá, tipy sa skúsia znova o hodinu (nie o 12 hodín). Odkazy vo Varečke podľa webov zo Správy. Migrácia `migracia-3.10.sql` (tabuľka `kucharske_weby`), bez nej ostanú tri pôvodné weby.
- **3.9** **Recepty z kuchárskych webov** Varecha.sk, Recepty.sk a Dobrú chuť: **tip na dnešný obed aj tip týždňa** môže byť recept z webu, na ktorý sú suroviny v akcii — AI (Claude web search obmedzený na tieto weby, záložne Gemini s Google Search) nájde recepty na hlavné jedlo a appka každý otvorí a z údajov receptu (schema.org) overí, že aspoň 3 suroviny v akcii v ňom naozaj sú (pád nevadí, s množstvom z receptu). Na úvode zdroj s odkazom a autorom, **Otvoriť recept**, **Do nákupu** a **Uložiť do appky** (AI recept prepíše do formulára so surovinami appky, postupom, odkazom a riadkom Zdroj — uloží sa až tlačidlom Uložiť recept). Tip týždňa z webu na stránke Letáky s odkazom a tlačidlami, upozornenie uvedie web. **Varečka** (aj Claude) má nástroje `hladaj_na_webe` a `recept_z_webu` („nájdi na internete recept na…"), vždy povie zdroj, odkazy na recepty v odpovedi sa dajú ťuknúť. Appka rešpektuje robots.txt, otvára len tieto tri weby, nič nesťahuje hromadne (recept si pamätá týždeň) a fotky z webov neberie. `RECEPTY_WEBY=0` vypne. Migrácia `migracia-3.9.sql` (stĺpce `web_zdroj`, `web_url` v `letaky_tipy`), bez nej len tip týždňa ostane z appky a kuchárok.
- **3.8** **Čeština:** každý si v Nastaveniach (Viac → Jazyk, na PC SK / CZ v bočnej ponuke) vyberie Slovenčinu alebo Češtinu, platí pre jeho účet na všetkých zariadeniach (bez migrácie len pre zariadenie); kto si nevybral, dostane jazyk telefónu. Appka sa otvorí rovno v jeho jazyku — po prepnutí sa najprv celá preloží („Připravuji appku v češtině…"), nový recept od iných stránka pred zobrazením chvíľu počká na preklad. Po česky je celá appka, sprievodca, Správa, prihlasovacia stránka (odkazy dole), offline stránka a upozornenia do telefónu — každý ich dostane vo svojom jazyku. **Varečka** odpovedá po česky, hovorí českým AI hlasom (cs-CZ variant vybraného hlasu Google, hlas telefónu Zuzana) a rozumie po česky; recepty a suroviny ukladá po slovensky ako doteraz. Po česky aj recepty (názov, postup, poznámky), suroviny, kategórie, nákup, objednávky a akcie z letákov — píše sa po slovensky, preklady sa ukladajú do tabuľky `preklady` (zoznam surovín preložený vopred, ostatné AI raz po uložení, v crone alebo pri prvom zobrazení), hľadanie receptov a surovín ide aj po česky. Slovník je v `lang/cs.js` (~900 textov a ~180 vzorov s číslami a menami), prekladá ho `preklad.js` a na serveri `preloz()` ([Preklad](#preklad-do-češtiny)). **Rola Pozerateľ:** appku a recepty len pozerá — bez tlačidiel Pridať, Upraviť, Zmazať, Uvarené, Do nákupu a hodnotenia, nákup a objednané jedlo len na čítanie, vlastný sprievodca; AI asistentku Varečku má len na hľadanie a pozeranie (bez nástrojov na zápis, `POZERATEL_BEZ_NASTROJOV`); server zápisy od neho odmietne (aj cez Claude). Admin nastaví rolu pri novom účte alebo tlačidlom **Rola** pri existujúcom, zmena platí hneď (rola sa číta z databázy pri každom otvorení). **Inštalácia appky na plochu:** na telefóne v prehliadači sa namiesto prihlásenia najprv ukáže **Nainštaluj si appku** — na Androide tlačidlo Inštalovať, na iPhone obrázkový návod Zdieľať → Pridať na plochu, v Messengeri návod na otvorenie v prehliadači; **Pokračovať v prehliadači** si zariadenie zapamätá. Na PC tlačidlo pod prihlásením a v bočnej ponuke (keď to prehliadač vie), prihláseným v prehliadači vo **Viac → Nainštalovať appku** ([Inštalácia na plochu](#inštalácia-na-webhosting)). **Sprievodca appkou — presnejšie zvýraznenie:** svetlo sa oreže na viditeľnú časť (už nezasahuje pod tlačidlá Do nákupu / Uvarené ani mimo obrazovky) a cieľ sa posunie celý do okna aj po zväčšení (prepočet porcií); poloha sa kontroluje každých 200 ms, takže sedí aj po načítaní fotky či písma; dvojité ťuknutie počas otvárania alebo zatvárania okna už nepreskočí krok (predtým sprievodca ukazoval kroky nákupu v okne Pridať recept); Ďalej počas ukážky v nákupe ukážkovú položku hneď pridá (predtým svietilo celé okno); ukážka kategórií ťukne na kategóriu, v ktorej sú recepty; na PC pri Pridať recept svieti časť s fotkou, nie celý dlhý formulár. Migrácia `migracia-3.8.sql` (stĺpec `users.jazyk`, tabuľka `preklady` so zoznamom surovín po česky).
- **3.7.2** **Zdieľanie zmien ako obrázok:** v Správe → Zmeny má každé vydanie tlačidlo **Zdieľať** a hore je **Zdieľať prehľad ako obrázok**. Appka nakreslí obrázok (PNG, šírka 1080 px, vo farbách stránky a v aktuálnom motíve) — pri vydaní nadpis, štítky a všetky body (dlhé vydanie sa skráti s „+ N ďalších zmien“, technické poznámky sa vynechajú), pri prehľade počet vydaní, aktuálnu verziu, migrácie a 6 posledných vydaní. Najprv ukáže náhľad, potom ho tlačidlo **Zdieľať** pošle cez systémové zdieľanie telefónu, **Stiahnuť** ho uloží (na PC a cez http:// je len Stiahnuť). Obrázok vzniká v prehliadači, nič sa neposiela na server. Databáza sa nemení.
- **3.7.1** **Zmeny v Správe:** nové tlačidlo **Zmeny** (na PC v bočnej ponuke pod Správou, na telefóne medzi tlačidlami Správy) otvorí prehľad všetkých vydaní — karty podľa generácií, najnovšie vydanie zvýraznené, hľadanie vo funkciách aj SQL, filter „Len migrácie“, rozbaľovanie starších vydaní a odkaz na GitHub release. **Údaje sú priamo z GitHub Releases:** po vydaní novej verzie sa ukáže sama (najneskôr do 10 minút, hneď po Obnoviť), text releasu sa prevedie na sekcie (nadpisy `###`), body a Technické poznámky (časť Pri aktualizácii / Po nasadení a vety o migrácii), štítok Migrácia SQL podľa `migracia-X.Y.sql` v texte. Zoznam sa ukladá do `includes/cache/zmeny/`, keď GitHub neodpovedá, ukáže sa posledný uložený. Len pre admina, motív (svetlý/tmavý) je spoločný s appkou. Databáza sa nemení.
- **3.7** **Nový vzhľad „Kuchynská tabuľa (Drevený stôl)":** ovsené pozadie, biele karty a paprikové tlačidlá (tmavý motív: tmavý orech a oranžová), šalviová na akcie z letákov, jantárová na pripomienky; písmo Atkinson Hyperlegible, nadpisy Newsreader, čísla IBM Plex Mono; karty so zaoblením 24 px, tlačidlá a polia 16 px, všade 2 px okraje namiesto tieňov. **Telefón:** horná lišta (logo, meno — ťuknutím okno Viac s nastaveniami, prepínač motívu, Pridať) a spodná lišta so štyrmi rovnakými dlaždicami **Recepty, Nákup, AI (iskričky), Viac** (bez AI je namiesto nej Objednané), rovnaká aj v Správe. Letáky a Objednané jedlo sú na úvode ako dlaždice a v okne Viac. **Úvod receptov:** Tip na dnešný obed z letákov s tlačidlami Otvoriť recept a Do nákupu — **aj z rodinných kuchárok** (AI vyberie recept, na ktorý sú suroviny v akcii; kniha a strana, Ukázať recept cez AI asistenta, Do nákupu), pri každom otvorení appky iný tip (zásoba receptov z appky a z kuchárok, AI vyberie až 5 receptov z kuchárok na obchod), dlaždice kategórií s najviac receptami, Letáky a Objednané jedlá s útratou za mesiac, pripomienka receptu nevareného viac ako 90 dní aj s tým, kto ho naposledy varil. Na PC ostáva bočná ponuka. **Nová ikona appky** (doska na krájanie, kuchárka, varecha a bylinka na paprikovom podklade) na ploche telefónu, v prehliadači aj ako logo v appke, skratky Asistent a Nákup v paprikovej farbe. Písmo je z rovnakého CDN ako Bootstrap a sw.js ho uloží aj na offline. **Stránka Letáky:** biele karty obchodov s tlačidlami Leták a Akcie, nahratie letáka zbalené. **AI asistentka Varečka:** meno v okne asistenta a v pozdrave „Ahoj Marián, tu Varečka. Čo ideme dnes robiť?" (povie ho AI hlasom), rozumie aj osloveniu Vareška, Varecha…; prepínač „Čítať nahlas" zrušený — každú odpoveď povie nahlas, 🔊 pri odpovedi ju zopakuje. Na veľkom tlačidle je aj počas reči mikrofón (nie reproduktor) — ťuknutie Varečku preruší a hneď počúva. **Sprievodca appkou** pri prvom otvorení ako tutoriál v hre (do 23 krokov, zvýraznenie na obrazovke, Varečka hovorí AI hlasom, kroky bez ťukania idú samy po dohovorení — pauza a zopakovanie, ukazovateľ postupu; na recept, Pridať, Nákup, AI a Viac ťukne používateľ sám, ukáže mu to ruka, otvorí sa naozajstné okno a sprievodca ukáže, čo v ňom je, aj s ukážkou písania; recept prejde celý — fotky, údaje, hodnotenie, suroviny, výživu (kcal), postup a tlačidlá; v nákupe pridá ukážkovú položku „2 l mlieko“ a odškrtne ju, len na obrazovke, ostatní ju neuvidia; na iPhone prvý krok čaká na ▶ Pustiť — zvuk pustí ťuknutie tesne pred ním, potom už ide sám; Android a PC hovoria hneď po Začať), každému raz, znova cez Viac → Prehliadka appky. **Hlas Varečky** na výber v Správe (8 ženských hlasov Google s ukážkou). V sprievodcovi Varečka hovorí **umelá inteligencia** namiesto skratky „AI" (hlas ju čítal zle), inde ostáva AI. iPhone: prvý krok sprievodcu a pozdrav sa už neprerušia — skutočný zvuk sa pustí až po dohraní tichého odomknutia a koniec ticha sa nepočíta ako koniec reči. **Nákup:** množstvo pri pridávaní aj z textu („2 l mlieko", „pol kila masla", „20 dkg šunky"), úprava množstva pri položke (veľké − / + a jednotka). **Náhľad receptu:** namiesto dlhého zoznamu akcií štítok pri surovine („Lidl 0,89 € +1"). **Pripojiť k Claude** len pre admina. Nástroj `hladaj_v_kucharkach` vie vrátiť presnú stranu (kniha + strana). **AI hlas:** Google Cloud Text-to-Speech (Chirp 3 HD, hlas Kore) ide prvý, keď má kľúč `HLAS_GOOGLE_API_KEY` — odpovie hneď namiesto 3–8 s; pozdrav a sprievodca sa vyrobia vopred a natrvalo (`hlas_priprav`), pri výpadku AI hlasu ich nečíta robotický hlas telefónu; minútový limit Gemini počká a skúsi znova namiesto vypnutia AI hlasu na celý deň (pri odpovedi najviac 4 s). Na iPhone AI hlas zahrá sám aj vtedy, keď ho AI vyrábala dlhšie (prehrávač sa odomkne skutočným tichom, nie prázdnym zvukom). Migrácia `migracia-3.7.sql` (stĺpec `users.prehliadka_at`, bez nej sa sprievodca sám neukáže).
- **3.6.1** Hlasový asistent: na otázku o tipoch a akciách povedal „tipy máš na obrazovke", ale nič sa nezobrazilo — AI si myslela, že nástroj akcie_v_letakoch ich ukáže sám. Teraz ich vypíše pod odpoveď, a keď to AI aj tak vynechá, appka ukáže to, čo našiel nástroj (recepty, strany kuchárok, tip týždňa so surovinami a cenami). Opravené aj volanie nástroja bez parametrov (napr. „čo uvariť z akcií"): Gemini vrátil chybu 400 „Proto field is not repeating" a Claude by ho tiež odmietol. Databáza sa nemení.
- **3.6** **Letáky** Kauflandu, Tesca, Lidla a Billy (bočná ponuka, Viac): dlaždice s platnosťou a značkou NOVÝ, ťuknutie otvorí aktuálny leták z webu obchodu. Nový leták appka zistí sama (cron, alebo pri otvorení Letákov), ochranu webu proti robotom neobchádza. AI (Gemini) z letáka vytiahne potraviny v akcii — z PDF obchodu, z letáka nahratého adminom alebo cez vyhľadávanie — a napáruje ich na suroviny. **Recepty, na ktoré je teraz akcia** (aspoň 3 suroviny v jednom obchode) a **upozornenie** „čo tak uvariť…" najviac raz za týždeň na obchod. Akcie aj pri položkách v nákupe a v náhľade receptu, nástroj `akcie_v_letakoch` pre asistenta a Claude. Leták sa otvára v samostatnom okne (na PC vyskakovacie okno), Billa rovno ako PDF na prezeranie. Kaufland (www.kaufland.sk chce overenie „nie som robot") zo stránky predajní predajne.kaufland.sk s PDF, záložne AkčnéLetáky.sk. Letáky sú samostatná stránka (ako Objednané jedlo), nie okno. **Napokon (29. 11.): dlaždica otvára PDF letáka (aj Tesco), príde upozornenie, keď vyjde nový leták, a akcie AI číta z textu letáka na AkčnéLetáky.sk (PDF Lidla má 100 MB); `LETAKY_AKCIE=0` čítanie akcií vypne. Tip týždňa aj z rodinných kuchárok v PDF (AI vyberie recept, na ktorý sú suroviny v akcii v jednom obchode), ťuknutie na upozornenie pridá tie suroviny do nákupu; na stránke Letáky tlačidlá Pridať do nákupu.** Migrácia `migracia-3.6.sql`.
- **3.5** **AI hlas asistenta:** odpoveď číta AI hlas (Gemini TTS s tým istým kľúčom) namiesto hlasu telefónu — znie prirodzenejšie a iPhone ho prehrá aj v **tichom režime**, lebo appka ho púšťa ako bežný zvuk. Pod oknom asistenta prepínač **AI hlas / Hlas telefónu**. Keď AI hlas nejde (limit, výpadok, dlhý text), číta hlas telefónu ako doteraz; po minutom limite sa do konca dňa neskúša. Rovnaký text sa nevyrába dvakrát (zvuky týždeň v `includes/cache/hlas/`). Nepovinne Google Cloud Text-to-Speech (`HLAS_GOOGLE_API_KEY`). Databáza sa nemení.
- **3.4** **Upozornenie na uvarený recept:** keď niekto ťukne na Uvarené (alebo to zapíše asistent či Claude), ostatným príde napr. *Mama uvaril(a) „Guláš" — naposledy pred mesiacom*, ťuknutie otvorí recept. Posiela sa len pri varení dnes alebo včera (dopisovanie staršej histórie neupozorňuje) a keď ten istý recept v ten deň zapíšu dvaja, príde jedno. **Úprava receptu hlasom:** „v guláši daj tri cibule", „pridaj do bábovky kypriaci prášok", „zmeň to na šesť porcií a prepočítaj" — asistent ukáže zmeny (pred → po) a uloží ich až po súhlase, v histórii receptu je, čo sa zmenilo. Nový nástroj `uprav_recept` aj pre Claude cez MCP. **AI asistent:** hlasový asistent sa premenoval na AI asistent, keďže už zvláda viac než hlasové otázky. **Brave:** rozpoznávanie reči v Brave hneď skončí chybou, preto Brave rovno nahráva a prepisuje na serveri ako iPhone; keď rozpoznávanie v prehliadači zlyhá aj inde, appka sa prepne na nahrávanie. Databáza sa nemení.
- **3.3** Hlasový asistent ako skúsený kuchár. Na „kedy sme robili…" povie všetky varenia, kto varil, hodnotenia a suroviny (nové nástroje `historia_receptu`, `co_sme_varili`, `ohodnot_recept` — aj pre Claude cez MCP), zvládne „čo sme varili minulý týždeň" a hodnotenie hlasom. Recept sa dá nadiktovať po častiach, asistent ho ukáže na kontrolu a uloží až po súhlase; otázka môže mať do 4000 znakov a nahrávka z iPhonu do 2,5 minúty s dlhšou pauzou pri diktovaní. Odpoveď má krátku časť na čítanie nahlas a podrobnosti na obrazovke. Rady a návrhy dostanú dlhšie premýšľanie modelu. **Android:** podržanie ikony appky ponúkne skratky **Hlasový asistent** a **Nákupný zoznam**. **Upozornenia:** posielajú sa s vysokou prioritou (prídu hneď aj v úspornom režime), kto ich má vypnuté, uvidí v appke pásik s tlačidlom Zapnúť, a v Správe pri používateľoch je vidno, kto ich má zapnuté. Vypnuté upozornenia v telefóne appka obísť nemôže. **Licencia:** od tejto verzie [AGPL-3.0](#licencia) namiesto MIT, staršie verzie ostávajú pod MIT. **Docker na lokálne spustenie:** `docker compose up --build` spustí appku na http://localhost:8080 s PHP 8.4, Apache a MariaDB 10.11, databáza sa pripraví sama a prihlásiť sa dá ako admin / recepty ([návod](#docker-lokálne)), s náhľadom pre Claude Code (`.claude/launch.json`) a testom Dockeru na GitHube (`docker.yml`). **Testovanie na domácom serveri:** `docker/homelab/` spustí testovaciu kópiu, ktorá si sama nasadzuje nové commity z vetvy `test` ([návod](#testovanie-na-domácom-serveri)). Na server sa z toho nič nenahráva. Databáza sa nemení.
- **3.2.1** Nákupný zoznam: menu **Vymazať** (Len kúpené / Celý zoznam) sa na telefóne otváralo smerom dole a schovalo sa pod spodnú lištu. Teraz sa otvára nahor a položky sú väčšie na ťuknutie. Databáza sa nemení.
- **3.2** Ďalšie AI služby, aby appka nezávisela len od limitu Gemini. **Groq** (`GROQ_API_KEY`, bezplatný plán bez karty): prepis hlasu z iPhonu cez Whisper ako prvá voľba (vlastný denný limit, nemíňa Gemini) a asistent aj výživa ako záloha; fotky Groq nevie a preskočí sa. **Mistral** (`MISTRAL_API_KEY`, API s kreditom): asistent, prepis cez Voxtral, fotky aj výživa. Poradie a modely na prepis: `AI_PREPIS_PORADIE`, `AI_PREPIS_MODEL_GROQ` / `_GEMINI` / `_MISTRAL`. Keď majú minutý limit všetky služby, appka povie „Bezplatný limit AI je na dnes minutý…" namiesto všeobecnej chyby. Databáza sa nemení.
- **3.1** Nákup z fotky v hlasovom asistentovi: na „z fotky mi pridaj do nákupu" sa ukážu tlačidlá Odfotiť a Z galérie, AI z fotky (recept, kuchárka, nákupný zoznam, jedlo, aj po česky) vytiahne suroviny a pridá ich do nákupu bez uloženia receptu, ostatným príde upozornenie. Počíta sa do denného limitu fotiek. Databáza sa nemení.
- **3.0** Výživové hodnoty: v náhľade receptu sú kcal, bielkoviny, sacharidy, tuky, cukry, nasýtené tuky, vláknina a soľ na porciu ako všeobecný odhad zo surovín. Hodnoty surovín na 100 g (aj hustota, hmotnosť kusu a balenia na prepočet ml, lyžíc a kusov) doplní AI samo po uložení receptu, cronom alebo tlačidlom v Správe → Suroviny, kde sa dajú aj ručne opraviť. Asistent aj Claude vedia povedať, koľko kalórií či bielkovín má porcia. Migrácia `migracia-3.0.sql`.
- **2.9.3** Nákup z kuchárky bez uloženia receptu: keď asistent (v appke aj Claude) pridáva do nákupu suroviny receptu, ktorý v appke nie je (z kuchárky, z webu, vlastný návrh, alebo len „pridaj mlieko a chlieb"), pridá ich rovno do nákupu — recept neuloží a ostatným príde len upozornenie na nákup („… pridal(a) do nákupu suroviny na „Zemiakové placky""). Suroviny sa napárujú na zoznam appky a zlúčia s rovnakými v nákupe. Recepty z českých kuchárok asistent vždy prekladá do slovenčiny (názov, suroviny aj postup) a v kuchárkach hľadá slovensky aj česky. Databáza sa nemení.
- **2.9.2** Hlasový asistent nezapisuje z nejasnej reči: skomolený prepis („robili koracu cigánsko") zapísal varenie. Asistent teraz zapisuje (varenie, nákup, recept) len na jasný pokyn, pri otázke „kedy sme robili…" len hľadá a pri nezrozumiteľnej vete sa opýta. Keď po zápise zlyhá, povie presne, čo zapísal. Prepis nahrávky dostane názvy receptov z appky, aby ich AI napísala správne (Gemini aj OpenAI). Databáza sa nemení.
- **2.9.1** Prepis hlasu z iPhonu: keď prvý model Gemini nahrávku neprepíše (preťažený, minutý limit, prázdna odpoveď), skúsia sa ďalšie modely z `AI_ASISTENT_MODEL_GEMINI` (inak `AI_MODEL_GEMINI`), potom ďalšia služba v poradí. Keď prepis aj tak zlyhá, admin vidí v okne asistenta presný dôvod pri každom modeli (aj keď zlyhá samotný asistent). Databáza sa nemení.
- **2.9** Hľadanie po slovensky: nezáleží na páde („kuraciu cigánsku“ nájde „Kuracia cigánska“), keď nič nesedí presne, skúsia sa podobné názvy („rezne“ → „Vyprážaný rezeň“). Platí vo vyhľadávaní receptov aj pre hlasového asistenta a Claude (asistent povie, keď je to len podobný recept). **Upozornenie na nákup:** keď niekto pridá položku alebo suroviny receptu (aj cez asistenta), ostatným príde upozornenie, ťuknutie otvorí nákup. Položky pridané za sebou sa zlúčia do jedného upozornenia, upozornenia sa odosielajú až po odpovedi, takže pridávanie nečaká. **Hlas na iPhone:** nahrávalo sa ticho a AI z neho „prepísala" len „..." — tiché odomknutie čítania nahlas tesne pred zapnutím mikrofónu mikrofón stlmilo. Hlas sa teraz odomyká pri otvorení asistenta, pred nahrávaním sa počká na koniec čítania, meranie hlasitosti na iPhone naozaj beží (nahrávka sa sama ukončí po tichu), tichá nahrávka sa neposiela a prepis z bodiek alebo „[ticho]“ sa berie ako nič. Admin vidí pod nahrávkou jej dĺžku a hlasitosť a môže si ju vypočuť. Databáza sa nemení.
- **2.8** Hlasový asistent na iPhone už netreba po každej otázke reštartovať: iPhone zvuk nahrá a prepíše ho AI na serveri (Gemini alebo OpenAI), nahrávanie skončí samo po chvíli ticha a mikrofón sa hneď uvoľní. Asistent vie pripraviť text na uloženie — tlačidlo **Uložiť do poznámok** otvorí zdieľanie (Poznámky, Google Keep), na PC text skopíruje. **Kuchárky v PDF:** v Správe (alebo cez FTP do `kucharky/`) sa nahrajú kuchárky, appka vytiahne text strán a asistent aj Claude v nich hľadajú, čo uvariť, aj s knihou a stranou. Migrácia `migracia-2.8.sql`.
- **2.7.3** Hlasový asistent rýchlejšie: model premýšľa čo najkratšie (Gemini a OpenAI najprv „minimal"), na pomalý alebo preťažený model sa pred záložným pokusom čaká najviac 25 sekúnd namiesto 45, pre asistenta sa dá nastaviť rýchlejší model (`AI_ASISTENT_MODEL_…`). Počas čakania okno ukazuje ubehnuté sekundy, admin vidí pod odpoveďou rozpis času (volania AI, nástroje) a zapisuje sa aj do `includes/debug-log.txt`. Databáza sa nemení.
- **2.7.2** Hlasový asistent na iPhone: odpoveď sa nečítala nahlas sama. Safari zahodí čítanie spustené hneď po zastavení predošlého a appka si tým rušila aj „odomknutie" čítania z ťuknutia — teraz sa zastavuje len to, čo naozaj hovorí, a po zastavení sa chvíľu počká. Pri každej odpovedi je tlačidlo reproduktora (prečíta ju aj pri vypnutom čítaní nahlas) a keď telefón čítanie aj tak nepustí, appka poradí, čo skontrolovať. Databáza sa nemení.
- **2.7.1** Oprava automatického testu: časť „databáza predchádzajúcej verzie bez migrácie" pre pripojenie k Claude sa riadi tým, či tá databáza tabuľku `ai_pripojenia` už má (po vydaní 2.6 ju má). Appka sa nemení, databáza tiež nie.
- **2.7** Hlasový asistent priamo v appke: mikrofón vo vyhľadávaní (na PC aj v bočnej ponuke, na telefóne aj vo Viac). Reč rozpozná telefón, AI zo `.env` (Gemini, Claude alebo OpenAI) použije nástroje appky (nájdi, ulož recept, uvarené, nákup) a odpoveď prečíta telefón svojím slovenským hlasom. Kde rozpoznanie reči nejde, ostáva písanie s diktovaním z klávesnice. Denný limit `AI_ASISTENT_DENNY_LIMIT` (predvolene 100) sa počíta zvlášť od fotiek. Pripojenie cez MCP sa v nastaveniach volá „Pripojiť k Claude". Databáza sa nemení.
- **2.6** AI asistent: appka sa dá pripojiť k Claude cez MCP (`mcp.php`). Asistent na pokyn, aj hlasom, nájde a zobrazí recept, uloží nový recept (suroviny napáruje na číselník, rovnaký názov druhýkrát neuloží), zapíše varenie a pridá suroviny do nákupu. Každý používateľ si vo Viac / Nastaveniach vytvorí vlastnú adresu (ukáže sa len raz, v databáze je odtlačok) a môže ju zrušiť, všetko sa zapisuje pod jeho menom a ostatným príde upozornenie. Migrácia `migracia-2.6.sql`.
- **2.5.2** Šípka hore: keď sa stránka (recepty aj Objednané jedlo) posunie aspoň o obrazovku nižšie, vpravo dole sa ukáže okrúhle tlačidlo so šípkou, ktoré vráti na začiatok. Na telefóne je nad spodnou lištou, na PC v pravom dolnom rohu. Databáza sa nemení.
- **2.5.1** Oprava „Naposledy varené“ pri pridávaní receptu: na iPhone sa dátum často neuložil (Safari ukazuje v prázdnom poli dnešný dátum, hoci v ňom nič nie je), a tak bol nový recept „ešte nevarený“. Pod poľom pribudli veľké tlačidlá Dnes, Včera a vymazať a text, čo sa naozaj uloží. Najvyšší dátum (dnes) sa nastaví pri každom otvorení formulára, aby appka otvorená v telefóne niekoľko dní neodmietla dnešný dátum. Databáza sa nemení.
- **2.5** Objednané jedlo: klik na objednávku otvorí náhľad ako pri recepte (fotka, údaje, čo sme mali), upraviť a zmazať sa dá z neho. Hodnotenie hviezdičkami (každý jedno, priemer v zozname aj v náhľade). Upozornenie ostatným pri novej objednávke a autorovi pri hodnotení, ťuknutie otvorí náhľad objednávky (aj cez prihlásenie). Migrácia `migracia-2.5.sql`.
- **2.4** Fotka pri objednanom jedle: vo formulári Odfotiť alebo Z galérie (na PC Vybrať fotku), v zozname miniatúra, pri Naposledy objednané fotka poslednej objednávky. Fotky sa ukladajú do `uploads/objfood/` a spracujú sa rovnako ako fotky receptov (zmenšenie, JPEG). Pri novej fotke, odstránení alebo zmazaní objednávky sa starý súbor zmaže. Migrácia `migracia-2.4.sql`.
- **2.3.1** Objednané jedlo: namiesto foodora je na výber Bistro.sk (červený krúžok „Bi“). Staršie záznamy z foodora sa ukazujú ako Iné. Databáza sa nemení.
- **2.3** Objednané jedlo je samostatná stránka na celú obrazovku namiesto okna, aj formulár na pridanie a úpravu. Spodná lišta na telefóne: Recepty, Objednané, Pridať (v strede), Nákup, Viac. Tlačidlo Späť v telefóne vráti z formulára na zoznam a zo zoznamu na recepty. Databáza sa nemení.
- **2.2** Objednané jedlo: zvlášť od receptov sa dá zapísať jedlo z Wolt, Bolt Food, foodora a podobne (kedy, odkiaľ, reštaurácia, čo sme mali, nepovinne cena). Hore je vidno, kedy sme naposledy objednávali a čo, zoznam sa dá prehľadávať a filtrovať podľa služby a pozrieť aj bez internetu. Na PC v bočnej ponuke pod Receptami, na telefóne v okne Viac. Zapísať a upraviť môže každý, zmazať ten, kto objednávku zapísal, alebo admin. Migrácia `migracia-2.2.sql`.
- **2.1** Správa v rovnakom vzhľade ako appka: na PC bočná ponuka s časťami Správy, na telefóne veľké tlačidlá častí a spodná lišta. Kategórie receptov majú vlastnú stránku, nové heslo sa zadáva priamo pri používateľovi. Databáza sa nemení.
- **2.0.2** Rýchle dvojité ťuknutie (napr. pri pridávaní receptu) už na telefóne nepriblíži stránku. Priblíženie dvoma prstami ostáva.
- **2.0.1** Obsah na PC sa roztiahne na celú šírku obrazovky, na veľkom monitore je viac stĺpcov kariet.
- **2.0** Nové rozloženie na PC: bočná ponuka, veľké hľadanie, kategórie ako tlačidlá, karty s tlačidlami Uvarené a Do nákupu, náhľad receptu s fotkami vľavo a receptom vpravo.
- **1.9** Formulár receptu na telefóne v troch krokoch (Základ, Suroviny, Postup a fotka). Recept z fotky ide rovno do vyplneného formulára.
- **1.8.2** Keď je Gemini preťažený, appka skúsi záložný ľahší model. V `AI_MODEL_…` môže byť viac modelov.
- **1.8.1** Oprava: rozpoznanie cez Gemini nestihlo odpovedať, AI teraz premýšľa krátko.
- **1.8** Recept z fotky cez AI (Gemini, Claude, OpenAI) s denným limitom. Migrácia `migracia-1.8.sql`.
- **1.7** Nové rozloženie pre telefón: spodná lišta Recepty, Pridať, Nákup, Viac a okná na celú obrazovku s veľkými tlačidlami.
- **1.6** Správa surovín (kategória, premenovanie, zlúčenie, zmazanie) a návrh „Nemysleli ste …?" pri preklepe.
- **1.5** Prepočet porcií prevádza jednotky (2000 g → 2 kg). Kategórie receptov spravuje admin. Migrácia `migracia-1.5.sql`.
- **1.4** Nákupný zoznam sa sám obnovuje každých 5 sekúnd.
- **1.3** Recepty sa dajú pozerať aj bez internetu.
- **1.2** Automatické testy a automatické nahrávanie na server po vydaní verzie, návrat k staršej verzii jedným klikom.
- **1.1** Galéria fotiek receptu a okno Uvarené s dátumom. Migrácia `migracia-1.1.sql`.
- **1.0** Prvá zverejnená verzia.
