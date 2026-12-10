/* ========================================================================
   Slovník: slovenčina → čeština (verzia 3.8). Načíta ho index.php, prihlásenie
   a Správa, keď má používateľ v Nastaveniach češtinu (includes/preklad.php).
   Prekladá ho preklad.js na stránke a funkcia preloz() na serveri.

   presne = celý text appky („Pridať recept" → „Přidat recept").
   vzory  = text s číslom alebo menom: {n} číslo, {x} čokoľvek (ostane),
            {t} čokoľvek, čo sa tiež preloží (napr. mesiac, kategória).
   Nový text v appke dopíš sem — kým tu nie je, ukáže sa po slovensky.
   Medzi { } musí ostať čistý JSON (číta ho aj PHP): úvodzovky ", bez komentárov.
   ======================================================================== */
window.APP_PREKLAD = {
 "presne": {
  "(Add custom connector).": "(Add custom connector).",
  "(Používať služby Google na push správy).": "(Používat služby Google pro push zprávy).",
  "(Safari alebo Chrome).": "(Safari nebo Chrome).",
  "(admin)": "(admin)",
  "(iOS 16.4 alebo novší), nie v bežnej karte prehliadača.": "(iOS 16.4 nebo novější), ne v běžné kartě prohlížeče.",
  "(nepovinné)": "(nepovinné)",
  "(nevarili sme": "(nevařili jsme",
  "(tri bodky ⋮ hore alebo dole).": "(tři tečky ⋮ nahoře nebo dole).",
  "(včera)": "(včera)",
  "(všeobecný odhad na 100 g, z neho appka počíta recept na porciu): všetky suroviny z receptov ich majú. Doplní ich AI samo po uložení receptu (a cronom); opraviť sa dajú pri surovine nižšie — ručne zadané AI neprepíše.": "(obecný odhad na 100 g, z něj appka počítá recept na porci): všechny suroviny z receptů je mají. Doplní je AI sama po uložení receptu (a cronem); opravit se dají u suroviny níže — ručně zadané AI nepřepíše.",
  "(štvorček so šípkou).": "(čtvereček se šipkou).",
  "(štvorček so šípkou). V novšom iPhone je najprv pod tromi bodkami ⋯ vpravo dole.": "(čtvereček se šipkou). V novějším iPhonu je nejdřív pod třemi tečkami ⋯ vpravo dole.",
  ", URL: vlož skopírovanú adresu a potvrď.": ", URL: vlož zkopírovanou adresu a potvrď.",
  ", appka ju už znova neukáže. Nikomu ju neposielaj: kto ju má, môže v appke pridávať recepty pod tvojím menom.": ", appka ji už znovu neukáže. Nikomu ji neposílej: kdo ji má, může v appce přidávat recepty pod tvým jménem.",
  "-- Nevybrané --": "-- Nevybráno --",
  ". Appka sa otvorí cez celú obrazovku a pôjdu v nej upozornenia.": ". Appka se otevře přes celou obrazovku a budou v ní fungovat upozornění.",
  ". Bez neho hovorí Varečka hlasom Gemini (": ". Bez něj mluví Varečka hlasem Gemini (",
  ". Potom mu stačí napísať alebo povedať napríklad:": ". Pak mu stačí napsat nebo říct například:",
  "A keď ste jedlo uvarili, ťukni na Uvarené. Zapíše sa dátum, môžeš pridať fotku, ostatným príde upozornenie a o pár mesiacov ti recept pripomeniem.": "A když jste jídlo uvařili, klepni na Uvařeno. Zapíše se datum, můžeš přidat fotku, ostatním přijde upozornění a za pár měsíců ti recept připomenu.",
  "A tu dole si túto prehliadku kedykoľvek pustíš znova.": "A tady dole si tuhle prohlídku kdykoli pustíš znovu.",
  "A tu je postup, ako jedlo pripraviť, a poznámky k receptu.": "A tady je postup, jak jídlo připravit, a poznámky k receptu.",
  "A tu si túto prehliadku kedykoľvek pustíš znova.": "A tady si tuhle prohlídku kdykoli pustíš znovu.",
  "AI": "AI",
  "AI Varečka": "AI Varečka",
  "AI asistent": "AI asistent",
  "AI asistenta": "AI asistenta",
  "AI asistentka": "AI asistentka",
  "AI asistentka Varečka": "AI asistentka Varečka",
  "AI doplnilo výživové hodnoty": "AI doplnila nutriční hodnoty",
  "AI hlas": "AI hlas",
  "AI hlas nejde": "AI hlas nefunguje",
  "AI hlas teraz nejde, ťukni na reproduktor o chvíľu.": "AI hlas teď nefunguje, klepni na reproduktor za chvilku.",
  "AI hlas teraz nejde.": "AI hlas teď nefunguje.",
  "AI teraz hodnoty neodhadla. Skús to neskôr.": "AI teď hodnoty neodhadla. Zkus to později.",
  "Admin": "Admin",
  "Admin (aj Správa)": "Admin (i Správa)",
  "Adresa je skopírovaná.": "Adresa je zkopírovaná.",
  "Adresa pre AI asistenta": "Adresa pro AI asistenta",
  "Adresu podrž prstom a skopíruj ručne.": "Adresu podrž prstem a zkopíruj ručně.",
  "Adresu sa nepodarilo vytvoriť.": "Adresu se nepodařilo vytvořit.",
  "Aj v bezplatnej verzii Claude sa dá pridať jeden vlastný konektor. Funguje to aj s inými asistentmi, ktorí podporujú vlastné MCP konektory.": "I v bezplatné verzi Claude se dá přidat jeden vlastní konektor. Funguje to i s jinými asistenty, kteří podporují vlastní MCP konektory.",
  "Ak máš iOS starší než 16.4, notifikácie na tomto zariadení nie sú dostupné.": "Pokud máš iOS starší než 16.4, notifikace na tomto zařízení nejsou dostupné.",
  "Ak už appku na ploche máš, otvor ju odtiaľ.": "Pokud už appku na ploše máš, otevři ji odtud.",
  "Akcia zlyhala.": "Akce selhala.",
  "Akcie": "Akce",
  "Ako chceš tento kľúč pomenovať?": "Jak chceš tento klíč pojmenovat?",
  "Ako chutilo?": "Jak chutnalo?",
  "Ako ich povoliť": "Jak je povolit",
  "Ako na to": "Jak na to",
  "Ako sa jedlo volá a ako dlho trvá": "Jak se jídlo jmenuje a jak dlouho trvá",
  "Ako sa jedlo volá a pre koľkých je": "Jak se jídlo jmenuje a pro kolik lidí je",
  "Ako sa varí a ako jedlo vyzerá": "Jak se vaří a jak jídlo vypadá",
  "Appka ich sama zapnúť nemôže. Povoľ ich v nastaveniach — ukážem ti kde.": "Appka je sama zapnout nemůže. Povol je v nastavení — ukážu ti kde.",
  "Appku": "Appku",
  "Appku otvor z ikony na ploche a klikni znova na": "Appku otevři z ikony na ploše a klikni znovu na",
  "Apríl": "Duben",
  "Asistent premýšľa": "Asistent přemýšlí",
  "August": "Srpen",
  "Bez internetu sa to nedá. Recepty si teraz môžeš len pozerať.": "Bez internetu to nejde. Recepty si teď můžeš jen prohlížet.",
  "Bez pripojenia": "Bez připojení",
  "Bez textu (sken)": "Bez textu (sken)",
  "Bez výživových hodnôt": "Bez nutričních hodnot",
  "Bezmäsité": "Bezmasé",
  "Bezmäsité jedlá": "Bezmasá jídla",
  "Bezplatný denný limit Gemini je minutý, akcie sa prečítajú zajtra.": "Bezplatný denní limit Gemini je vyčerpán, akce se přečtou zítra.",
  "Bielkoviny": "Bílkoviny",
  "Bielkoviny, sacharidy, tuky a vláknina spolu nemôžu mať viac ako 100 g na 100 g.": "Bílkoviny, sacharidy, tuky a vláknina dohromady nemohou mít víc než 100 g na 100 g.",
  "Biometria bola úspešne pridaná. Nabudúce sa môžeš prihlásiť odtlačkom / Face ID priamo z prihlasovacej stránky.": "Biometrie byla úspěšně přidána. Příště se můžeš přihlásit otiskem / Face ID přímo z přihlašovací stránky.",
  "Boli ste odhlásený po dlhšej nečinnosti.": "Byli jste odhlášeni po delší nečinnosti.",
  "Brave má push notifikácie v predvolenom nastavení vypnuté.": "Brave má push notifikace ve výchozím nastavení vypnuté.",
  "Bylinky a koreniny": "Bylinky a koření",
  "Celé meno": "Celé jméno",
  "Celý zoznam": "Celý seznam",
  "Cena": "Cena",
  "Cena musí byť číslo v eurách, napr. 24,90.": "Cena musí být číslo v eurech, např. 24,90.",
  "Cestoviny a ryža": "Těstoviny a rýže",
  "Cestoviny, ryža a obilniny": "Těstoviny, rýže a obiloviny",
  "Chcem pridať nový recept.": "Chci přidat nový recept.",
  "Chvíľku, počúvam nahrávku…": "Chvilku, poslouchám nahrávku…",
  "Chvíľku, premýšľam…": "Chvilku, přemýšlím…",
  "Chyba": "Chyba",
  "Chyba pripojenia k serveru.": "Chyba připojení k serveru.",
  "Chyba pripojenia k serveru. Skús to znova.": "Chyba připojení k serveru. Zkus to znovu.",
  "Chystám hlas…": "Chystám hlas…",
  "Chýba verejný VAPID kľúč (includes/.env).": "Chybí veřejný VAPID klíč (includes/.env).",
  "Cukry nemôžu byť viac ako sacharidy a nasýtené tuky viac ako tuky.": "Cukry nemohou být víc než sacharidy a nasycené tuky víc než tuky.",
  "December": "Prosinec",
  "Dezerty": "Dezerty",
  "Dezerty a pečenie": "Dezerty a pečení",
  "Dlho ste nevarili 🍽️": "Dlouho jste nevařili 🍽️",
  "Dnes": "Dnes",
  "Dnešný počet fotiek je minutý, zajtra to pôjde znova. Recept zatiaľ vyplň ručne.": "Dnešní počet fotek je vyčerpán, zítra to půjde znovu. Recept zatím vyplň ručně.",
  "Dnešný počet otázok pre asistenta je minutý. Zajtra to pôjde znova.": "Dnešní počet otázek pro asistenta je vyčerpán. Zítra to půjde znovu.",
  "Do adresného riadku napíš": "Do adresního řádku napiš",
  "Do nákupu": "Do nákupu",
  "Do nákupu sa to nepodarilo pridať. Skús to znova.": "Do nákupu se to nepodařilo přidat. Zkus to znovu.",
  "Doplň názov suroviny, alebo riadok vypni, aby ostal v poznámkach.": "Doplň název suroviny, nebo řádek vypni, aby zůstal v poznámkách.",
  "Dátum": "Datum",
  "Dátum nemôže byť v budúcnosti.": "Datum nemůže být v budoucnosti.",
  "Dátum nesedí. Vyber deň, keď ste jedlo mali (nie v budúcnosti).": "Datum nesedí. Vyber den, kdy jste jídlo měli (ne v budoucnosti).",
  "Dátum novej fotky": "Datum nové fotky",
  "Energia": "Energie",
  "Evidencia": "Evidence",
  "Evidencia receptov": "Evidence receptů",
  "Ešte nikdy — skús to!": "Ještě nikdy — zkus to!",
  "Február": "Únor",
  "Fit": "Fit",
  "Fotka": "Fotka",
  "Fotka bola zmazaná.": "Fotka byla smazána.",
  "Fotka je príliš veľká (max 8 MB).": "Fotka je příliš velká (max 8 MB).",
  "Fotka je príliš veľká pre limit servera. Skús menšiu fotku (appka ju teraz pred odoslaním sama zmenší, skús to prosím znova).": "Fotka je příliš velká pro limit serveru. Zkus menší fotku (appka ji teď před odesláním sama zmenší, zkus to prosím znovu).",
  "Fotka je príliš veľká.": "Fotka je příliš velká.",
  "Fotka jedla": "Fotka jídla",
  "Fotka jedla alebo receptu z kuchárky — AI navrhne názov a suroviny. Nič sa neuloží, kým nestlačíš Uložiť.": "Fotka jídla nebo receptu z kuchařky — AI navrhne název a suroviny. Nic se neuloží, dokud nestiskneš Uložit.",
  "Fotka jedla sa pridá aj do galérie receptu. Nič sa nezapíše, kým to neskontroluješ.": "Fotka jídla se přidá i do galerie receptu. Nic se nezapíše, dokud to nezkontroluješ.",
  "Fotka na rozpoznanie": "Fotka k rozpoznání",
  "Fotka nie je uložená v zariadení": "Fotka není uložená v zařízení",
  "Fotka objednaného jedla": "Fotka objednaného jídla",
  "Fotka objednávky": "Fotka objednávky",
  "Fotka receptu": "Fotka receptu",
  "Fotka už neexistuje.": "Fotka už neexistuje.",
  "Fotka, z ktorej sa recept vyplnil": "Fotka, ze které se recept vyplnil",
  "Fotku sa nepodarilo rozpoznať.": "Fotku se nepodařilo rozpoznat.",
  "Fotku sa nepodarilo zmazať.": "Fotku se nepodařilo smazat.",
  "Fotky môže mazať len administrátor.": "Fotky může mazat jen administrátor.",
  "Fotky receptu": "Fotky receptu",
  "Galéria fotiek ešte nie je v databáze pripravená.": "Galerie fotek ještě není v databázi připravená.",
  "Gemini má teraz veľa požiadaviek naraz (limit za minútu) — ťukni Skúsiť znova o 15 minút.": "Gemini má teď moc požadavků najednou (limit za minutu) — klepni na Zkusit znovu za 15 minut.",
  "Heslo": "Heslo",
  "História": "Historie",
  "História receptu": "Historie receptu",
  "História:": "Historie:",
  "Hlas": "Hlas",
  "Hlas Varečky": "Hlas Varečky",
  "Hlas telefónu": "Hlas telefonu",
  "Hlas:": "Hlas:",
  "Hlavná ponuka": "Hlavní nabídka",
  "Hlavné jedlá": "Hlavní jídla",
  "Hlavné menu": "Hlavní menu",
  "Hodnotenie sa nepodarilo uložiť.": "Hodnocení se nepodařilo uložit.",
  "Hore recept zdieľaš alebo si pozrieš jeho históriu.": "Nahoře recept sdílíš nebo si prohlédneš jeho historii.",
  "Hore recept zdieľaš, upravíš alebo si pozrieš jeho históriu.": "Nahoře recept sdílíš, upravíš nebo si prohlédneš jeho historii.",
  "Hore sú fotky jedla. Keď ich je viac, prepneš si ich šípkami.": "Nahoře jsou fotky jídla. Když jich je víc, přepneš si je šipkami.",
  "Hore sú fotky jedla. Keď ich je viac, prepneš si ich šípkami. Novú fotku pridáš, keď jedlo uvaríte.": "Nahoře jsou fotky jídla. Když jich je víc, přepneš si je šipkami. Novou fotku přidáš, až jídlo uvaříte.",
  "Hotovo": "Hotovo",
  "Hotovo, túto časť už poznáš.": "Hotovo, tuhle část už znáš.",
  "Hľadanie receptov": "Hledání receptů",
  "Ladenie sprievodcu": "Ladění průvodce",
  "Záznam sprievodcu": "Záznam průvodce",
  "Ladenie: zapnuté": "Ladění: zapnuto",
  "Ladenie: vypnuté": "Ladění: vypnuto",
  "Skopírované": "Zkopírováno",
  "V appke pribudlo niečo nové.": "V appce přibylo něco nového.",
  "To je všetko nové. Dobrú chuť!": "To je všechno nové. Dobrou chuť!",
  "Sem napíšeš, čo treba kúpiť, aj s množstvom, napríklad 2 l mlieko. V obchode položku odškrtneš a ostatní to hneď uvidia.": "Sem napíšeš, co je potřeba koupit, i s množstvím, například 2 l mléko. V obchodě položku odškrtneš a ostatní to hned uvidí.",
  "Recept môžeš odfotiť a umelá inteligencia ho vyplní za teba, alebo ho napíšeš ručne. Uloží sa až tlačidlom Uložiť.": "Recept můžeš vyfotit a umělá inteligence ho vyplní za tebe, nebo ho napíšeš ručně. Uloží se až tlačítkem Uložit.",
  "Ťukni na mikrofón a povedz, čo potrebuješ, napríklad: čo uvariť na obed? Odpoviem aj nahlas.": "Klepni na mikrofon a řekni, co potřebuješ, například: co uvařit k obědu? Odpovím i nahlas.",
  "Sem si zapíšete jedlo, ktoré ste si objednali domov, aj s cenou. Appka spočíta, koľko ste za mesiac minuli.": "Sem si zapíšete jídlo, které jste si objednali domů, i s cenou. Appka spočítá, kolik jste za měsíc utratili.",
  "Zapnúť upozornenia": "Zapnout upozornění",
  "Tento tip je z kuchárskeho webu. Tlačidlom Uložiť do appky ho pridáš medzi vaše recepty, aj so surovinami a postupom.": "Tento tip je z kuchařského webu. Tlačítkem Uložit do appky ho přidáš mezi vaše recepty, i se surovinami a postupem.",
  "Takto vyzerá recept. Zatiaľ tu žiadny nie je, tak som pripravila ukážku. Ťukni naň a pozrieme sa dovnútra.": "Takhle vypadá recept. Zatím tu žádný není, tak jsem připravila ukázku. Klepni na něj a podíváme se dovnitř.",
  "Tu sú príklady, čo sa ma môžeš opýtať. Recept ti nájdem aj na kuchárskych weboch, stačí povedať: nájdi na internete recept na perkelt.": "Tady jsou příklady, na co se mě můžeš zeptat. Recept ti najdu i na kuchařských webech, stačí říct: najdi na internetu recept na perkelt.",
  "Tu si zapíšete jedlo, ktoré ste si objednali domov, napríklad z Woltu. Appka spočíta, koľko ste za mesiac minuli.": "Tady si zapíšete jídlo, které jste si objednali domů, například z Woltu. Appka spočítá, kolik jste za měsíc utratili.",
  "Nastavenia sú tiež v ponuke Viac. Ťukni na ňu.": "Nastavení jsou také v nabídce Více. Klepni na ni.",
  "Tu zapneš upozornenia. Telefón ti dá vedieť, keď niekto pridá recept, niečo uvarí alebo pridá do nákupu.": "Tady zapneš upozornění. Telefon ti dá vědět, když někdo přidá recept, něco uvaří nebo přidá do nákupu.",
  "Tu zapneš upozornenia. Prehliadač ti dá vedieť, keď niekto pridá recept, niečo uvarí alebo pridá do nákupu.": "Tady zapneš upozornění. Prohlížeč ti dá vědět, když někdo přidá recept, něco uvaří nebo přidá do nákupu.",
  "Tu si nastavíš prihlásenie odtlačkom prsta alebo tvárou. Potom nemusíš písať heslo.": "Tady si nastavíš přihlášení otiskem prstu nebo obličejem. Pak nemusíš psát heslo.",
  "Tu si vyberieš jazyk appky, slovenčinu alebo češtinu.": "Tady si vybereš jazyk appky, slovenštinu nebo češtinu.",
  "Palacinky": "Palačinky",
  "Múka hladká": "Mouka hladká",
  "Mlieko": "Mléko",
  "Vajcia": "Vejce",
  "1. Múku, mlieko, vajcia a soľ vymiešaj na hladké cesto.": "1. Mouku, mléko, vejce a sůl vymíchej na hladké těsto.",
  "2. Na rozpálenej panvici s kvapkou oleja peč tenké palacinky z oboch strán.": "2. Na rozpálené pánvi s kapkou oleje peč tenké palačinky z obou stran.",
  "3. Natri ich lekvárom a zroluj.": "3. Potři je povidly a zabal.",
  "Ukážka, nikde sa neuloží": "Ukázka, nikam se neuloží",
  "Celá prehliadka": "Celá prohlídka",
  "Od začiatku": "Od začátku",
  "Stačilo": "Stačí",
  "Iná časť": "Jiná část",
  "prejdené": "prošlé",
  "Čo ti mám ukázať? Vyber si časť appky.": "Co ti mám ukázat? Vyber si část appky.",
  "Výborne, táto časť je hotová.": "Výborně, tahle část je hotová.",
  "Pokračujeme?": "Pokračujeme?",
  "Zapni si zvuk.": "Zapni si zvuk.",
  "Minule sme spolu prešli časť appky.": "Minule jsme spolu prošli část appky.",
  "Hotovo, appka je na ploche.": "Hotovo, appka je na ploše.",
  "Hotovo, kuchárky sú spracované.": "Hotovo, kuchařky jsou zpracované.",
  "Hotovo, teraz už vieš všetko podstatné. Dobrú chuť!": "Hotovo, teď už víš všechno podstatné. Dobrou chuť!",
  "Hotovo, teraz už vieš všetko podstatné. Dobrú chuť! A keď niečo nebudeš vedieť, opýtaj sa ma.": "Hotovo, teď už víš všechno podstatné. Dobrou chuť! A když něco nebudeš vědět, zeptej se mě.",
  "Hovoriť": "Mluvit",
  "Hovorím… ťukni na mikrofón, ak chceš hovoriť ty.": "Mluvím… klepni na mikrofon, pokud chceš mluvit ty.",
  "Hustota (g v 1 ml)": "Hustota (g v 1 ml)",
  "Hviezdičkami dáš receptu známku. Vedľa vidíš, ako chutil ostatným.": "Hvězdičkami dáš receptu známku. Vedle vidíš, jak chutnal ostatním.",
  "Hľadaj jedlo alebo reštauráciu…": "Hledej jídlo nebo restauraci…",
  "Hľadaj podľa názvu alebo surovín...": "Hledej podle názvu nebo surovin...",
  "Hľadať": "Hledat",
  "Hľadať recept": "Hledat recept",
  "Hľadať surovinu": "Hledat surovinu",
  "Hľadať surovinu…": "Hledat surovinu…",
  "Hľadať v akciách": "Hledat v akcích",
  "Hľadať v kuchárkach": "Hledat v kuchařkách",
  "Hľadať v objednanom jedle": "Hledat v objednaném jídle",
  "Ikona na ploche, upozornenia": "Ikona na ploše, upozornění",
  "Internet je späť": "Internet je zpět",
  "Internet je späť. Najprv ťukni hore na „Načítať aktuálne recepty“.": "Internet je zpět. Nejdřív klepni nahoře na „Načíst aktuální recepty“.",
  "Iné": "Jiné",
  "Inštalovať": "Instalovat",
  "Inštalovať aplikáciu": "Instalovat aplikaci",
  "Inštalovať appku": "Instalovat appku",
  "JPG, PNG alebo WEBP — appka ju sama zmenší.": "JPG, PNG nebo WEBP — appka ji sama zmenší.",
  "JPG, PNG alebo WEBP, max 8 MB — automaticky sa zmenší.": "JPG, PNG nebo WEBP, max 8 MB — automaticky se zmenší.",
  "Január": "Leden",
  "Jazyk": "Jazyk",
  "Jazyk sa nepodarilo zmeniť. Skús to znova.": "Jazyk se nepodařilo změnit. Zkus to znovu.",
  "Jednorazový prevod receptov zo starej verzie, kde boli suroviny len ako text. Každý riadok starého textu sa stane surovinou zo zoznamu, alebo ostane v poznámkach receptu. Skontroluj návrhy, uprav čo nesedí a recept ulož. Pôvodný text sa zálohuje, prevod sa dá vrátiť späť.": "Jednorázový převod receptů ze staré verze, kde byly suroviny jen jako text. Každý řádek starého textu se stane surovinou ze seznamu, nebo zůstane v poznámkách receptu. Zkontroluj návrhy, uprav, co nesedí, a recept ulož. Původní text se zálohuje, převod jde vrátit zpět.",
  "Jednotka": "Jednotka",
  "Jednotka novej položky": "Jednotka nové položky",
  "Júl": "Červenec",
  "Jún": "Červen",
  "Kategória": "Kategorie",
  "Kategória neexistuje.": "Kategorie neexistuje.",
  "Kategória premenovaná.": "Kategorie přejmenována.",
  "Kategória pridaná.": "Kategorie přidána.",
  "Kategória receptov": "Kategorie receptů",
  "Kategória suroviny": "Kategorie suroviny",
  "Kategória zmazaná.": "Kategorie smazána.",
  "Kategória:": "Kategorie:",
  "Kategóriami si recepty roztriedíš, napríklad na polievky alebo dezerty. Všetko ťa vráti späť.": "Kategoriemi si recepty roztřídíš, například na polévky nebo dezerty. Vše tě vrátí zpět.",
  "Kategórie": "Kategorie",
  "Kategórie receptov": "Kategorie receptů",
  "Kategórie receptov — Správa — Evidencia receptov": "Kategorie receptů — Správa — Evidence receptů",
  "Kategórie sú tlačidlá nad receptami a výber vo formulári, v tomto poradí. Premenovanie zmení názov pri všetkých receptoch tejto kategórie. Zmazať sa dá len kategória, ktorú nepoužíva žiadny recept.": "Kategorie jsou tlačítka nad recepty a výběr ve formuláři, v tomto pořadí. Přejmenování změní název u všech receptů této kategorie. Smazat jde jen kategorie, kterou nepoužívá žádný recept.",
  "Kedy": "Kdy",
  "Kedy sa varilo": "Kdy se vařilo",
  "Kedy ste ho naposledy varili?": "Kdy jste ho naposledy vařili?",
  "Keď si niečo objednáte, zapíš to tlačidlom": "Když si něco objednáte, zapiš to tlačítkem",
  "Klikni na": "Klikni na",
  "Konzervy": "Konzervy",
  "Kopírovať": "Kopírovat",
  "Korenie a bylinky": "Koření a bylinky",
  "Kroky formulára": "Kroky formuláře",
  "Kuchárka je zmazaná.": "Kuchařka je smazaná.",
  "Kuchárky": "Kuchařky",
  "Kuchárky v PDF": "Kuchařky v PDF",
  "Kuchárky v PDF (s textom, nie skeny) appka prečíta a AI asistent v nich potom hľadá, čo uvariť, aj s knihou a stranou. PDF sa dajú nahrať tu, alebo cez FTP do priečinka": "Kuchařky v PDF (s textem, ne skeny) appka přečte a AI asistent v nich pak hledá, co uvařit, i s knihou a stránkou. PDF se dají nahrát tady, nebo přes FTP do složky",
  "Kuchárky v PDF — Správa — Evidencia receptov": "Kuchařky v PDF — Správa — Evidence receptů",
  "Len kúpené": "Jen koupené",
  "Leták": "Leták",
  "Letáky": "Letáky",
  "Marec": "Březen",
  "Mazanie zlyhalo, skúste to znova.": "Mazání selhalo, zkuste to znovu.",
  "Mazanie zlyhalo.": "Mazání selhalo.",
  "Menej": "Méně",
  "Menej možností": "Méně možností",
  "Menej porcií": "Méně porcí",
  "Meno je povinné.": "Jméno je povinné.",
  "Mikrofón nie je povolený. Povoľ ho pri ďalšom ťuknutí, alebo to nadiktuj do poľa mikrofónom na klávesnici.": "Mikrofon není povolený. Povol ho při dalším klepnutí, nebo to nadiktuj do pole mikrofonem na klávesnici.",
  "Mikrofón nič nezachytil. Ťukni naň a skús to znova. Ak to nepomôže, zavri asistenta a otvor ho znova.": "Mikrofon nic nezachytil. Klepni na něj a zkus to znovu. Pokud to nepomůže, zavři asistenta a otevři ho znovu.",
  "Mikrofón tu appka použiť nemôže. Ťukni do poľa nižšie a nadiktuj to mikrofónom na klávesnici.": "Mikrofon tu appka použít nemůže. Klepni do pole níže a nadiktuj to mikrofonem na klávesnici.",
  "Mlieko je na zozname aj s množstvom, ceruzkou ho zmeníš. V obchode položku odškrtneš a presunie sa medzi kúpené. Ostatní v rodine vidia zoznam hneď. Toto bola len ukážka, nikomu inému sa neukáže.": "Mléko je na seznamu i s množstvím, tužkou ho změníš. V obchodě položku odškrtneš a přesune se mezi koupené. Ostatní v rodině vidí seznam hned. Tohle byla jen ukázka, nikomu jinému se neukáže.",
  "Mliečne výrobky a vajcia": "Mléčné výrobky a vejce",
  "Množstvo": "Množství",
  "Množstvo novej položky (nepovinné)": "Množství nové položky (nepovinné)",
  "Množstvo sa nepodarilo uložiť.": "Množství se nepodařilo uložit.",
  "Množstvo:": "Množství:",
  "Mrazené": "Mražené",
  "Máj": "Květen",
  "Mäso": "Maso",
  "Mäso a ryby": "Maso a ryby",
  "Mäso a údeniny": "Maso a uzeniny",
  "Múky a obilniny": "Mouky a obiloviny",
  "NOVÝ": "NOVÝ",
  "Na 100 g suroviny": "Na 100 g suroviny",
  "Na fotke som nenašiel jedlo ani recept. Skús inú fotku, alebo vyplň recept ručne.": "Na fotce jsem nenašel jídlo ani recept. Zkus jinou fotku, nebo vyplň recept ručně.",
  "Na iPhone a iPade fungujú notifikácie": "Na iPhonu a iPadu fungují notifikace",
  "Na iPhone pridaj appku na plochu a otvor ju odtiaľ — potom pôjdu zapnúť.": "Na iPhonu přidej appku na plochu a otevři ji odtud — pak půjdou zapnout.",
  "Na ploche budeš mať ikonu": "Na ploše budeš mít ikonu",
  "Na prepočet porcií doplň pri recepte počet porcií (Upraviť recept).": "Pro přepočet porcí doplň u receptu počet porcí (Upravit recept).",
  "Na túto akciu nemáš oprávnenie.": "Na tuto akci nemáš oprávnění.",
  "Na webe obchodu ›": "Na webu obchodu ›",
  "Na zozname nie je nič na kúpenie.": "Na seznamu není nic ke koupi.",
  "Nahrať": "Nahrát",
  "Nahrať kuchárky": "Nahrát kuchařky",
  "Nahrávanie fotky zlyhalo, skús to znova.": "Nahrávání fotky selhalo, zkus to znovu.",
  "Nahrávka:": "Nahrávka:",
  "Nainštalovať appku": "Nainstalovat appku",
  "Nainštalovať appku do počítača": "Nainstalovat appku do počítače",
  "Nainštaluj si appku": "Nainstaluj si appku",
  "Najdlhšie nevarené": "Nejdéle nevařené",
  "Najnovšie pridané": "Nejnověji přidané",
  "Najnovšie pridané prvé": "Nejnověji přidané první",
  "Najprv pridaj appku na plochu": "Nejdřív přidej appku na plochu",
  "Najrýchlejšie": "Nejrychlejší",
  "Naozaj vymazať celý nákupný zoznam?": "Opravdu vymazat celý nákupní seznam?",
  "Naozaj zmazať túto objednávku?": "Opravdu smazat tuto objednávku?",
  "Naposledy cez": "Naposledy přes",
  "Naposledy objednané": "Naposledy objednané",
  "Naposledy varené": "Naposledy vařené",
  "Naposledy varené (nepovinné)": "Naposledy vařeno (nepovinné)",
  "Naposledy varené — najnovšie": "Naposledy vařené — nejnovější",
  "Naposledy varené — najstaršie": "Naposledy vařené — nejstarší",
  "Napíš názov receptu.": "Napiš název receptu.",
  "Napíš názov, napr. Paradajky": "Napiš název, např. Paradajky",
  "Napíš reštauráciu alebo čo ste mali.": "Napiš restauraci nebo co jste měli.",
  "Napíš sem suroviny alebo stručný postup...": "Napiš sem suroviny nebo stručný postup...",
  "Napíš, čo treba kúpiť.": "Napiš, co je potřeba koupit.",
  "Nastavenia": "Nastavení",
  "Nastavenia → Notifikácie → Recepty → Povoliť notifikácie.": "Nastavení → Oznámení → Recepty → Povolit oznámení.",
  "Nastaviť biometriu": "Nastavit biometrii",
  "Nastaviť heslo": "Nastavit heslo",
  "Načítaj aktuálne recepty, potom môžeš znova pridávať a upravovať.": "Načti aktuální recepty, pak můžeš znovu přidávat a upravovat.",
  "Načítavam dáta z databázy...": "Načítám data z databáze...",
  "Načítavam históriu...": "Načítám historii...",
  "Načítavam…": "Načítám…",
  "Načítať aktuálne recepty": "Načíst aktuální recepty",
  "Nechať tak": "Nechat být",
  "Nedozvieš sa, keď niekto pridá niečo do nákupu alebo nový recept.": "Nedozvíš se, když někdo přidá něco do nákupu nebo nový recept.",
  "Nemysleli ste": "Nemysleli jste",
  "Nemôžeš zmazať posledného administrátora.": "Nemůžeš smazat posledního administrátora.",
  "Nemôžeš zmazať sám seba.": "Nemůžeš smazat sám sebe.",
  "Neplatná odpoveď servera": "Neplatná odpověď serveru",
  "Neplatné hodnotenie.": "Neplatné hodnocení.",
  "Neplatné vstupné údaje.": "Neplatné vstupní údaje.",
  "Neplatný bezpečnostný token. Obnov stránku a skús znova.": "Neplatný bezpečnostní token. Obnov stránku a zkus znovu.",
  "Neplatný názov súboru.": "Neplatný název souboru.",
  "Nepodarilo sa nastaviť biometriu:": "Nepodařilo se nastavit biometrii:",
  "Nepodarilo sa pripraviť prihlásenie.": "Nepodařilo se připravit přihlášení.",
  "Nepodarilo sa pripraviť registráciu.": "Nepodařilo se připravit registraci.",
  "Nepodarilo sa uložiť fotku na server.": "Nepodařilo se uložit fotku na server.",
  "Nepodarilo sa uložiť notifikácie.": "Nepodařilo se uložit notifikace.",
  "Nepodarilo sa uložiť recept.": "Nepodařilo se uložit recept.",
  "Nepodarilo sa uložiť varenie.": "Nepodařilo se uložit vaření.",
  "Nerozumel som. Skús to znova alebo to napíš.": "Nerozuměl jsem. Zkus to znovu nebo to napiš.",
  "Nesprávne používateľské meno alebo heslo.": "Nesprávné uživatelské jméno nebo heslo.",
  "Nevyplnené — recept sa uloží ako ešte nevarený.": "Nevyplněno — recept se uloží jako ještě nevařený.",
  "Neznáma akcia.": "Neznámá akce.",
  "Neznáma kategória suroviny.": "Neznámá kategorie suroviny.",
  "Neznámy dôvod.": "Neznámý důvod.",
  "Neznámy jazyk.": "Neznámý jazyk.",
  "Neznámy obchod.": "Neznámý obchod.",
  "Niekto": "Někdo",
  "Niektoré kuchárky sa nepodarilo spracovať, dôvod je pri nich v zozname.": "Některé kuchařky se nepodařilo zpracovat, důvod je u nich v seznamu.",
  "Niečo sa pokazilo, skús to znova.": "Něco se pokazilo, zkus to znovu.",
  "Nič sa nenašlo.": "Nic se nenašlo.",
  "Nič sme nenašli": "Nic jsme nenašli",
  "Nič som nepočul. Ťukni na mikrofón a skús to znova.": "Nic jsem neslyšel. Klepni na mikrofon a zkus to znovu.",
  "Nič som nepočul. Ťukni na mikrofón a skús znova.": "Nic jsem neslyšel. Klepni na mikrofon a zkus znovu.",
  "Notifikácie": "Notifikace",
  "Notifikácie boli povolené!": "Notifikace byly povoleny!",
  "Notifikácie neboli povolené.": "Notifikace nebyly povoleny.",
  "Notifikácie nie sú dostupné": "Notifikace nejsou dostupné",
  "Notifikácie pre túto stránku si v minulosti zamietol, takže sa prehliadač už nepýta znova.": "Notifikace pro tuto stránku jsi v minulosti zamítl, takže se prohlížeč už znovu neptá.",
  "Notifikácie sa nepodarilo zapnúť": "Notifikace se nepodařilo zapnout",
  "Notifikácie sú zablokované": "Notifikace jsou zablokované",
  "November": "Listopad",
  "Nová fotka sa pridá do galérie, staršie ostanú. JPG, PNG alebo WEBP, max 8 MB.": "Nová fotka se přidá do galerie, starší zůstanou. JPG, PNG nebo WEBP, max 8 MB.",
  "Nová kategória": "Nová kategorie",
  "Nová objednávka": "Nová objednávka",
  "Nová, treba spracovať": "Nová, je potřeba zpracovat",
  "Nové heslo": "Nové heslo",
  "Nové hodnotenie ⭐": "Nové hodnocení ⭐",
  "Novú fotku pridáš, keď jedlo uvaríte.": "Novou fotku přidáš, až jídlo uvaříte.",
  "Nový recept": "Nový recept",
  "Nový recept z fotky": "Nový recept z fotky",
  "Nový recept 🍽️": "Nový recept 🍽️",
  "Novšia fotka": "Novější fotka",
  "Náhľad fotky": "Náhled fotky",
  "Náhľad novej fotky": "Náhled nové fotky",
  "Nákup": "Nákup",
  "Nákup 🛒": "Nákup 🛒",
  "Nákupný zoznam": "Nákupní seznam",
  "Nákupný zoznam ešte nie je v databáze pripravený.": "Nákupní seznam ještě není v databázi připravený.",
  "Nápoje": "Nápoje",
  "Nápoje a alkohol": "Nápoje a alkohol",
  "Názov kategórie": "Název kategorie",
  "Názov kategórie je povinný.": "Název kategorie je povinný.",
  "Názov receptu *": "Název receptu *",
  "Názov receptu je povinný.": "Název receptu je povinný.",
  "Názov receptu je príliš dlhý (max 150 znakov).": "Název receptu je příliš dlouhý (max 150 znaků).",
  "Názov suroviny": "Název suroviny",
  "Názov suroviny je povinný.": "Název suroviny je povinný.",
  "Názov:": "Název:",
  "Nízko kal. / Fit": "Nízkokal. / Fit",
  "O 5 minút menej": "O 5 minut méně",
  "O 5 minút viac": "O 5 minut více",
  "Obchod": "Obchod",
  "Objednané": "Objednané",
  "Objednané jedlo": "Objednané jídlo",
  "Objednané jedlo ešte nie je v databáze pripravené.": "Objednané jídlo ještě není v databázi připravené.",
  "Objednané jedlo 🛍️": "Objednané jídlo 🛍️",
  "Objednané jedlá": "Objednaná jídla",
  "Objednávka je upravená.": "Objednávka je upravená.",
  "Objednávka je zapísaná.": "Objednávka je zapsaná.",
  "Objednávka je zmazaná.": "Objednávka je smazaná.",
  "Obnoviť stránku": "Obnovit stránku",
  "Odfotiť": "Vyfotit",
  "Odfoť a suroviny ti navrhneme": "Vyfoť a suroviny ti navrhneme",
  "Odhad z fotky jedla. Skontroluj, či suroviny sedia, a uprav množstvá.": "Odhad z fotky jídla. Zkontroluj, jestli suroviny sedí, a uprav množství.",
  "Odhlásiť": "Odhlásit",
  "Odhlásiť sa": "Odhlásit se",
  "Odkaz na recept (URL)": "Odkaz na recept (URL)",
  "Odkaz na recept nie je platná webová adresa.": "Odkaz na recept není platná webová adresa.",
  "Odkaz na recept:": "Odkaz na recept:",
  "Odkaz na web, naposledy varené": "Odkaz na web, naposledy vařené",
  "Odkiaľ": "Odkud",
  "Odkiaľ bolo jedlo": "Odkud bylo jídlo",
  "Odoslať (Keep…)": "Odeslat (Keep…)",
  "Odpoveď sa neprečítala. Ťukni na reproduktor pri odpovedi a skontroluj, či nie je zapnutý tichý režim.": "Odpověď se nepřečetla. Klepni na reproduktor u odpovědi a zkontroluj, jestli není zapnutý tichý režim.",
  "Odstrániť": "Odstranit",
  "Odstrániť fotku": "Odstranit fotku",
  "Odstrániť surovinu": "Odstranit surovinu",
  "Odstrániť zo zoznamu": "Odstranit ze seznamu",
  "Ohodnotil(a) recept": "Ohodnotil(a) recept",
  "Október": "Říjen",
  "Oleje a tuky": "Oleje a tuky",
  "Oleje, tuky a octy": "Oleje, tuky a octy",
  "Omáčky a dochucovadlá": "Omáčky a dochucovadla",
  "Orechy a semená": "Ořechy a semena",
  "Ostatné": "Ostatní",
  "Otvor v prehliadači": "Otevři v prohlížeči",
  "Otvoriť": "Otevřít",
  "Otvoriť pôvodný recept": "Otevřít původní recept",
  "Otvoriť pôvodný web receptu": "Otevřít původní web receptu",
  "Otvoriť recept": "Otevřít recept",
  "Otvoriť tu": "Otevřít tady",
  "Otvoriť v prehliadači": "Otevřít v prohlížeči",
  "Otázka pre asistenta": "Otázka pro asistenta",
  "Ovocie": "Ovoce",
  "Ovocie a zelenina": "Ovoce a zelenina",
  "PL": "lž.",
  "Pečenie a sladidlá": "Pečení a sladidla",
  "Pečivo": "Pečivo",
  "Pokračovať": "Pokračovat",
  "Pokračovať v prehliadači": "Pokračovat v prohlížeči",
  "Polievky": "Polévky",
  "Pomenovanie (napr. Claude, Claude v telefóne)": "Pojmenování (např. Claude, Claude v telefonu)",
  "Poradie kategórií": "Pořadí kategorií",
  "Porcie:": "Porce:",
  "Poslať": "Poslat",
  "Posledný administrátor musí ostať administrátorom.": "Poslední administrátor musí zůstat administrátorem.",
  "Postup a fotka": "Postup a fotka",
  "Posunúť nižšie": "Posunout níž",
  "Posunúť vyššie": "Posunout výš",
  "Posuň zoznam nižšie a vyber": "Posuň seznam níž a vyber",
  "Použiť vybraný hlas": "Použít vybraný hlas",
  "Používatelia": "Uživatelé",
  "Používatelia — Správa — Evidencia receptov": "Uživatelé — Správa — Evidence receptů",
  "Používatelia, kategórie, suroviny": "Uživatelé, kategorie, suroviny",
  "Používateľ": "Uživatel",
  "Používateľ sa odhlási zo všetkých zariadení a prihlási sa novým heslom.": "Uživatel se odhlásí ze všech zařízení a přihlásí se novým heslem.",
  "Používateľ zmazaný.": "Uživatel smazán.",
  "Používateľské meno": "Uživatelské jméno",
  "Povedať znova": "Říct znovu",
  "Povedz, čo potrebuješ": "Řekni, co potřebuješ",
  "Povolené sú len JPG, PNG alebo WEBP obrázky.": "Povolené jsou jen obrázky JPG, PNG nebo WEBP.",
  "Pozastaviť": "Pozastavit",
  "Pozerateľ": "Divák",
  "Pozerateľ (len pozerá)": "Divák (jen prohlíží)",
  "Pozerateľ appku a recepty len pozerá — nič nepridá, neupraví ani neohodnotí. Zmena platí hneď.": "Divák appku a recepty jen prohlíží — nic nepřidá, neupraví ani neohodnotí. Změna platí hned.",
  "Pozerám sa na fotku…": "Dívám se na fotku…",
  "Pozerám sa na fotku… zvyčajne to trvá 5 až 20 sekúnd.": "Dívám se na fotku… obvykle to trvá 5 až 20 sekund.",
  "Pozeráš recepty uložené v zariadení": "Prohlížíš recepty uložené v zařízení",
  "Pozeráš recepty uložené v zariadení.": "Prohlížíš recepty uložené v zařízení.",
  "Poznámka": "Poznámka",
  "Poznámky": "Poznámky",
  "Poznámky / postup": "Poznámky / postup",
  "Počet porcií": "Počet porcí",
  "Počúvam… ťukni znova, keď skončíš.": "Poslouchám… klepni znovu, až skončíš.",
  "Pre tento recept zatiaľ neexistuje žiadna história.": "Pro tento recept zatím neexistuje žádná historie.",
  "Prehliadač nepodporuje priame zdieľanie — recept bol skopírovaný do schránky.": "Prohlížeč nepodporuje přímé sdílení — recept byl zkopírován do schránky.",
  "Prehliadač sa ešte opýta, či ju naozaj pridať — ťukni na": "Prohlížeč se ještě zeptá, jestli ji opravdu přidat — klepni na",
  "Prehliadka appky": "Prohlídka appky",
  "Prejdeme si appku spolu. Keď ťa poprosím, ťukni na miesto, ktoré ti ukážem.": "Projdeme si appku spolu. Když tě poprosím, klepni na místo, které ti ukážu.",
  "Prepnúť na svetlý režim": "Přepnout na světlý režim",
  "Prepnúť na tmavý režim": "Přepnout na tmavý režim",
  "Prepnúť svetlý alebo tmavý režim": "Přepnout světlý nebo tmavý režim",
  "Prepočet porcií": "Přepočet porcí",
  "Prerušiť a hovoriť": "Přerušit a mluvit",
  "Prevod": "Převod",
  "Prevod bol vrátený, recept má znova pôvodný text.": "Převod byl vrácen, recept má znovu původní text.",
  "Prevod surovín": "Převod surovin",
  "Prevod surovín na výber zo zoznamu": "Převod surovin na výběr ze seznamu",
  "Prevod surovín — Správa — Evidencia receptov": "Převod surovin — Správa — Evidence receptů",
  "Prečítať nahlas": "Přečíst nahlas",
  "Prečítať znova": "Přečíst znovu",
  "Pridal(a) fotku": "Přidal(a) fotku",
  "Pridal(a) recept": "Přidal(a) recept",
  "Pridané cez AI asistenta": "Přidáno přes AI asistenta",
  "Pridať": "Přidat",
  "Pridať do nákupu": "Přidat do nákupu",
  "Pridať fotku": "Přidat fotku",
  "Pridať fotku k receptu": "Přidat fotku k receptu",
  "Pridať kategóriu": "Přidat kategorii",
  "Pridať na plochu": "Přidat na plochu",
  "Pridať objednávku": "Přidat objednávku",
  "Pridať položku do nákupu": "Přidat položku do nákupu",
  "Pridať položku, napr. 2 l mlieko…": "Přidat položku, např. 2 l mléko…",
  "Pridať používateľa": "Přidat uživatele",
  "Pridať recept": "Přidat recept",
  "Pridať suroviny do nákupu": "Přidat suroviny do nákupu",
  "Pridať vlastný konektor": "Přidat vlastní konektor",
  "Pridá sa do galérie receptu s týmto dátumom, staršie fotky ostanú.": "Přidá se do galerie receptu s tímto datem, starší fotky zůstanou.",
  "Pridávať a upravovať sa dá, až keď bude internet.": "Přidávat a upravovat půjde, až bude internet.",
  "Prihlasovacie meno": "Přihlašovací jméno",
  "Prihlásenie": "Přihlášení",
  "Prihlásenie odtlačkom": "Přihlášení otiskem",
  "Prihlásenie skončilo. Prihlás sa znova.": "Přihlášení skončilo. Přihlas se znovu.",
  "Prihlásenie odtlačkom / Face ID": "Přihlášení otiskem / Face ID",
  "Prihlásenie vypršalo. Obnov stránku a skús to znova.": "Přihlášení vypršelo. Obnov stránku a zkus to znovu.",
  "Prihlásenie vypršalo. Obnov stránku, aby sa nákupný zoznam znova aktualizoval.": "Přihlášení vypršelo. Obnov stránku, aby se nákupní seznam znovu aktualizoval.",
  "Prihlásenie zlyhalo.": "Přihlášení selhalo.",
  "Prihlásenie — Evidencia receptov": "Přihlášení — Evidence receptů",
  "Prihlásiť sa": "Přihlásit se",
  "Prihlásiť sa odtlačkom / Face ID": "Přihlásit se otiskem / Face ID",
  "Pripoj appku k asistentovi": "Připoj appku k asistentovi",
  "Pripojenia sa nepodarilo načítať.": "Připojení se nepodařilo načíst.",
  "Pripojenie je späť.": "Připojení je zpět.",
  "Pripojenie je zrušené.": "Připojení je zrušeno.",
  "Pripojenie k AI asistentovi ešte nie je v databáze pripravené.": "Připojení k AI asistentovi ještě není v databázi připravené.",
  "Pripojenie k Claude": "Připojení ke Claude",
  "Pripojenie k Claude môže vytvoriť len admin.": "Připojení ke Claude může vytvořit jen admin.",
  "Pripojenie sa nepodarilo zrušiť.": "Připojení se nepodařilo zrušit.",
  "Pripojiť k Claude": "Připojit ke Claude",
  "Prázdne = appka vygeneruje": "Prázdné = appka vygeneruje",
  "Príliš veľa pokusov. Skús to znova o 15 minút.": "Příliš mnoho pokusů. Zkus to znovu za 15 minut.",
  "Pustiť": "Pustit",
  "Raňajky": "Snídaně",
  "Recept": "Recept",
  "Recept alebo obchod neexistuje.": "Recept nebo obchod neexistuje.",
  "Recept bol pridaný.": "Recept byl přidán.",
  "Recept bol upravený.": "Recept byl upraven.",
  "Recept bol vymazaný.": "Recept byl smazán.",
  "Recept môžeš odfotiť z kuchárky alebo z taniera a umelá inteligencia ho vyplní za teba, alebo ho napíšeš ručne. Teraz nič neukladáme, len sa pozeráme.": "Recept můžeš vyfotit z kuchařky nebo z talíře a umělá inteligence ho vyplní za tebe, nebo ho napíšeš ručně. Teď nic neukládáme, jen se díváme.",
  "Recept neexistuje.": "Recept neexistuje.",
  "Recept z appky ›": "Recept z appky ›",
  "Recept z upozornenia sa nepodarilo otvoriť:": "Recept z upozornění se nepodařilo otevřít:",
  "Recept z upozornenia už neexistuje.": "Recept z upozornění už neexistuje.",
  "Recepty": "Recepty",
  "Recepty pridávajú a upravujú ostatní v rodine. Ty si ich môžeš pozerať, kedykoľvek chceš.": "Recepty přidávají a upravují ostatní v rodině. Ty si je můžeš prohlížet, kdykoli chceš.",
  "Recepty si môžeš pozerať ďalej. Pridávať a upravovať sa dá, až keď sa pripojenie vráti.": "Recepty si můžeš dál prohlížet. Přidávat a upravovat půjde, až se připojení vrátí.",
  "Recepty si môžeš pozerať, ale meniť ich teraz nemôžeš.": "Recepty si můžeš prohlížet, ale měnit je teď nemůžeš.",
  "Recepty z appky Claude": "Recepty z appky Claude",
  "Registrácia zlyhala.": "Registrace selhala.",
  "Reštartuj Brave a klikni znova na": "Restartuj Brave a klikni znovu na",
  "Reštaurácia": "Restaurace",
  "Reštaurácie, z ktorých ste už objednávali": "Restaurace, ze kterých jste už objednávali",
  "Rola": "Role",
  "Rozumiem": "Rozumím",
  "Ryby a morské plody": "Ryby a mořské plody",
  "Rýchlovky": "Rychlovky",
  "Rýchlovky / Večere": "Rychlovky / Večeře",
  "Rýchly výber dátumu varenia": "Rychlý výběr data vaření",
  "Sacharidy": "Sacharidy",
  "Sem napíšeš, čo treba kúpiť, aj s množstvom. Skúsim napísať dva litre mlieka a pridám ich na zoznam.": "Sem napíšeš, co je potřeba koupit, i s množstvím. Zkusím napsat dva litry mléka a přidám je na seznam.",
  "September": "Září",
  "Si pozerateľ — v appke si môžeš všetko pozrieť, ale nič nemeníš.": "Jsi divák — v appce si můžeš všechno prohlédnout, ale nic neměníš.",
  "Skontroluj, či sa všetko prepísalo správne.": "Zkontroluj, jestli se všechno přepsalo správně.",
  "Skončiť a poslať": "Skončit a poslat",
  "Skopírované. Otvor Poznámky alebo Google Keep a vlož to.": "Zkopírováno. Otevři Poznámky nebo Google Keep a vlož to.",
  "Skopíruj si ju teraz": "Zkopíruj si ji teď",
  "Skvelé, chuť do jedla! 🍽️": "Skvělé, dobrou chuť! 🍽️",
  "Skús iné slovo alebo ťukni na Všetko.": "Zkus jiné slovo nebo klepni na Vše.",
  "Skúsim to inak — ťukni na mikrofón ešte raz a hovor.": "Zkusím to jinak — klepni na mikrofon ještě jednou a mluv.",
  "Skúsiť inú fotku": "Zkusit jinou fotku",
  "Skúsiť znova": "Zkusit znovu",
  "Soľ": "Sůl",
  "Spracovaná": "Zpracovaná",
  "Spracovať": "Zpracovat",
  "Spracúvam…": "Zpracovávám…",
  "Správa": "Správa",
  "Späť": "Zpět",
  "Späť hore": "Zpět nahoru",
  "Späť na objednávky": "Zpět na objednávky",
  "Späť na recepty": "Zpět na recepty",
  "Späť na zoznam objednávok": "Zpět na seznam objednávek",
  "Staršia fotka": "Starší fotka",
  "Strukoviny": "Luštěniny",
  "Stručný postup, pomôcky, kde čo kúpiť…": "Stručný postup, pomůcky, kde co koupit…",
  "Surovina": "Surovina",
  "Surovina neexistuje.": "Surovina neexistuje.",
  "Surovinu nejde zlúčiť samú so sebou.": "Surovinu nejde sloučit samu se sebou.",
  "Suroviny": "Suroviny",
  "Suroviny / Poznámky": "Suroviny / Poznámky",
  "Suroviny a množstvá sú odhad, skontroluj ich a uprav.": "Suroviny a množství jsou odhad, zkontroluj je a uprav.",
  "Suroviny a postup": "Suroviny a postup",
  "Suroviny bez kategórie": "Suroviny bez kategorie",
  "Suroviny pridané pri písaní receptov nemajú kategóriu, preto sú v nákupnom zozname v skupine „Ostatné“. Zaraď ich, oprav preklep v názve, alebo zlúč dve suroviny, ktoré sú to isté. Zmeny sa prejavia vo všetkých receptoch aj v nákupnom zozname.": "Suroviny přidané při psaní receptů nemají kategorii, proto jsou v nákupním seznamu ve skupině „Ostatní“. Zařaď je, oprav překlep v názvu, nebo slouč dvě suroviny, které jsou totéž. Změny se projeví ve všech receptech i v nákupním seznamu.",
  "Suroviny sa nepodarilo pridať do nákupu.": "Suroviny se nepodařilo přidat do nákupu.",
  "Suroviny — Správa — Evidencia receptov": "Suroviny — Správa — Evidence receptů",
  "Suroviny:": "Suroviny:",
  "Syry": "Sýry",
  "Súbor je väčší, než server dovolí nahrať.": "Soubor je větší, než server dovolí nahrát.",
  "Súbor nie je platný obrázok.": "Soubor není platný obrázek.",
  "Súbor sa nenahral.": "Soubor se nenahrál.",
  "Súbor sa nepodarilo uložiť.": "Soubor se nepodařilo uložit.",
  "Tam sa ti ukáže, ako appku pridať na plochu.": "Tam se ti ukáže, jak appku přidat na plochu.",
  "Telefón": "Telefon",
  "Tento prehliadač posiela upozornenia cez neznámu službu.": "Tento prohlížeč posílá upozornění přes neznámou službu.",
  "Tento iPhone/iPad web notifikácie nepodporuje. Potrebný je": "Tento iPhone/iPad webové notifikace nepodporuje. Potřebný je",
  "Tento recept nemá suroviny vybrané zo zoznamu.": "Tento recept nemá suroviny vybrané ze seznamu.",
  "Tento tip už neexistuje.": "Tento tip už neexistuje.",
  "Tento tip už neplatí — akcie sa medzitým zmenili. Obnov stránku.": "Tento tip už neplatí — akce se mezitím změnily. Obnov stránku.",
  "Teraz nie": "Teď ne",
  "Tip na dnešný obed": "Tip na dnešní oběd",
  "Tmavý motív": "Tmavý motiv",
  "Toto je recept. Ťukni naň a pozrieme sa dovnútra.": "Tohle je recept. Klepni na něj a podíváme se dovnitř.",
  "Toto používateľské meno už existuje.": "Toto uživatelské jméno už existuje.",
  "Tu hľadáš recepty. Pozri, napíšem sem kur a hneď sa ukážu recepty s kuracím mäsom.": "Tady hledáš recepty. Podívej, napíšu sem kur a hned se ukážou recepty s kuřecím masem.",
  "Tu je nákupný zoznam. Ťukni naň.": "Tady je nákupní seznam. Klepni na něj.",
  "Tu pridáš nový recept. Skús to, ťukni naň.": "Tady přidáš nový recept. Zkus to, klepni na něj.",
  "Tu sú výživové hodnoty: kalórie, bielkoviny, sacharidy a tuky. Appka ich sama odhadne zo surovín.": "Tady jsou nutriční hodnoty: kalorie, bílkoviny, sacharidy a tuky. Appka je sama odhadne ze surovin.",
  "Tu vidíš kategóriu, ako dlho trvá príprava, pre koľko osôb je recept a kedy ste ho naposledy varili.": "Tady vidíš kategorii, jak dlouho trvá příprava, pro kolik osob je recept a kdy jste ho naposledy vařili.",
  "Tu vidíš, čo treba kúpiť. Zoznam spravujú ostatní v rodine a ty ho vidíš hneď, ako niečo pridajú.": "Tady vidíš, co je potřeba koupit. Seznam spravují ostatní v rodině a ty ho vidíš hned, jak něco přidají.",
  "Tuky": "Tuky",
  "Tvoj prehliadač nepodporuje push notifikácie.": "Tvůj prohlížeč nepodporuje push notifikace.",
  "Tvoj účet sa nepodarilo nájsť v databáze.": "Tvůj účet se nepodařilo najít v databázi.",
  "Tvoje hodnotenie": "Tvoje hodnocení",
  "Tvoje hodnotenie objednávky": "Tvoje hodnocení objednávky",
  "Tvoje pripojenia": "Tvoje připojení",
  "Ty": "Ty",
  "Táto objednávka už neexistuje (niekto ju medzitým zmazal).": "Tato objednávka už neexistuje (někdo ji mezitím smazal).",
  "Táto objednávka už neexistuje.": "Tato objednávka už neexistuje.",
  "Táto stránka je len pre administrátora.": "Tato stránka je jen pro administrátora.",
  "Táto stránka je otvorená vo vnútri inej appky (napr. Messenger), tu sa nainštalovať nedá.": "Tato stránka je otevřená uvnitř jiné appky (např. Messenger), tady se instalovat nedá.",
  "Týmto tlačidlom pridáš všetky suroviny do nákupného zoznamu.": "Tímto tlačítkem přidáš všechny suroviny do nákupního seznamu.",
  "Ukladám…": "Ukládám…",
  "Ukončiť": "Ukončit",
  "Ukázať recept": "Ukázat recept",
  "Ukáž mi recept na palacinky.": "Ukaž mi recept na palačinky.",
  "Uloženie zlyhalo.": "Uložení selhalo.",
  "Uložené aj s fotkou. Chuť do jedla! 🍽️": "Uloženo i s fotkou. Dobrou chuť! 🍽️",
  "Uložiť": "Uložit",
  "Uložiť do poznámok": "Uložit do poznámek",
  "Uložiť hodnoty": "Uložit hodnoty",
  "Uložiť nový názov": "Uložit nový název",
  "Uložiť recept": "Uložit recept",
  "Uložiť rolu": "Uložit roli",
  "Upozornenia": "Upozornění",
  "Upozornenia máš vypnuté": "Upozornění máš vypnutá",
  "Upozornenia nefungujú v prehliadači": "Upozornění nefungují v prohlížeči",
  "Upozornenia sú v telefóne zablokované": "Upozornění jsou v telefonu zablokovaná",
  "Upravil(a) recept": "Upravil(a) recept",
  "Upraviť": "Upravit",
  "Upraviť objednávku": "Upravit objednávku",
  "Upraviť recept": "Upravit recept",
  "Uvarené": "Uvařeno",
  "Uvarené — zapísať dátum a pridať fotku": "Uvařeno — zapsat datum a přidat fotku",
  "Uvarené 🍳": "Uvařeno 🍳",
  "Už je v nákupe": "Už je v nákupu",
  "V Brave treba zapnúť push": "V Brave je potřeba zapnout push",
  "V Safari klikni dole na tlačidlo": "V Safari klikni dole na tlačítko",
  "V appke Claude v telefóne sa konektor objaví sám, potom už len povedz, čo chceš.": "V appce Claude v telefonu se konektor objeví sám, pak už jen řekni, co chceš.",
  "V decembri nič": "V prosinci nic",
  "V nastaveniach appky chýba kľúč k AI.": "V nastavení appky chybí klíč k AI.",
  "V ponuke Viac je zvyšok appky. Ťukni na ňu.": "V nabídce Více je zbytek appky. Klepni na ni.",
  "Varečka ti nájde recept, povie, čo v ňom je a kedy ste ho varili, a poradí, čo uvariť. Nič v appke nezmení. Odpovede povie aj nahlas.": "Varečka ti najde recept, řekne, co v něm je a kdy jste ho vařili, a poradí, co uvařit. Nic v appce nezmění. Odpovědi řekne i nahlas.",
  "Varečka ukáže, čo kde nájdeš": "Varečka ukáže, co kde najdeš",
  "Varečka vie recepty hľadať, uložiť nový recept, zapísať, že ste varili, a pridať suroviny do nákupu. Zapisuje sa to pod tvojím menom. Odpovede povie aj nahlas.": "Varečka umí recepty hledat, uložit nový recept, zapsat, že jste vařili, a přidat suroviny do nákupu. Zapisuje se to pod tvým jménem. Odpovědi řekne i nahlas.",
  "Verejná registrácia nie je, účty vytváraš tu. Heslo mu potom pošli, appka ho ukáže len raz.": "Veřejná registrace není, účty vytváříš tady. Heslo mu pak pošli, appka ho ukáže jen jednou.",
  "Viac": "Více",
  "Viac možností": "Více možností",
  "Viac porcií": "Více porcí",
  "Vlastnú rolu si zmeniť nemôžeš (aby si si nezobral Správu).": "Vlastní roli si změnit nemůžeš (aby sis nevzal Správu).",
  "Vlož ju do Claude": "Vlož ji do Claude",
  "Vláknina": "Vláknina",
  "Vpravo hore ťukni na": "Vpravo nahoře klepni na",
  "Vrátenie sa nepodarilo.": "Vrácení se nepodařilo.",
  "Vrátiť": "Vrátit",
  "Vrátiť späť": "Vrátit zpět",
  "Vyber": "Vyber",
  "Vyber aspoň jedno PDF.": "Vyber aspoň jedno PDF.",
  "Vyber deň, kedy sa varilo (nie v budúcnosti).": "Vyber den, kdy se vařilo (ne v budoucnosti).",
  "Vyber fotku (JPG, PNG alebo WEBP).": "Vyber fotku (JPG, PNG nebo WEBP).",
  "Vyber jeden z hlasov.": "Vyber jeden z hlasů.",
  "Vyber jednu z rolí.": "Vyber jednu z rolí.",
  "Vyber zo zoznamu. Ak tam surovina chýba, dá sa pridať ako nová.": "Vyber ze seznamu. Pokud tam surovina chybí, dá se přidat jako nová.",
  "Vyber, kedy ste jedlo mali.": "Vyber, kdy jste jídlo měli.",
  "Vybrať fotku": "Vybrat fotku",
  "Vybrať fotku z telefónu": "Vybrat fotku z telefonu",
  "Vymazať": "Vymazat",
  "Vyplnené z fotky": "Vyplněno z fotky",
  "Vyplnené z fotky jedla": "Vyplněno z fotky jídla",
  "Vyplnené z fotky receptu": "Vyplněno z fotky receptu",
  "Vyplniť ručne": "Vyplnit ručně",
  "Vyplniť ručne, bez AI": "Vyplnit ručně, bez AI",
  "Vyplniť z fotky": "Vyplnit z fotky",
  "Vypočuť hlas": "Poslechnout hlas",
  "Vypršala platnosť formulára, skús to znova.": "Vypršela platnost formuláře, zkus to znovu.",
  "Vypršala platnosť formulára. Obnov stránku a skús to znova.": "Vypršela platnost formuláře. Obnov stránku a zkus to znovu.",
  "Vyskúšať hľadanie": "Vyzkoušet hledání",
  "Vytvor si adresu": "Vytvoř si adresu",
  "Vytvoriť adresu": "Vytvořit adresu",
  "Vytvoriť používateľa": "Vytvořit uživatele",
  "Vyzerá ako sken bez textu — z takého PDF text prečítať nevieme.": "Vypadá jako sken bez textu — z takového PDF text přečíst neumíme.",
  "Výber hlasu ide s Google Cloud Text-to-Speech — v": "Výběr hlasu jde s Google Cloud Text-to-Speech — v",
  "Výživové hodnoty": "Nutriční hodnoty",
  "Výživové hodnoty celého receptu": "Nutriční hodnoty celého receptu",
  "Výživové hodnoty na porciu": "Nutriční hodnoty na porci",
  "Výživové hodnoty surovín": "Nutriční hodnoty surovin",
  "Včera": "Včera",
  "Vďaka za hodnotenie!": "Díky za hodnocení!",
  "Všeobecný odhad zo všetkých surovín.": "Obecný odhad ze všech surovin.",
  "Všeobecný odhad. Nezarátané (bez množstva alebo hodnôt):": "Obecný odhad. Nezapočítáno (bez množství nebo hodnot):",
  "Všetko": "Vše",
  "Všetko, čo asistent v appke urobí, sa zapíše pod tvojím menom.": "Všechno, co asistent v appce udělá, se zapíše pod tvým jménem.",
  "Všetky kategórie": "Všechny kategorie",
  "Všetky recepty sú prevedené.": "Všechny recepty jsou převedené.",
  "Všetky suroviny majú kategóriu.": "Všechny suroviny mají kategorii.",
  "Wolt, Bolt Food, Bistro.sk": "Wolt, Bolt Food, Bistro.sk",
  "Wolt, Bolt Food…": "Wolt, Bolt Food…",
  "Z galérie": "Z galerie",
  "Zapni": "Zapni",
  "Zapnuté = surovina zo zoznamu, vypnuté = riadok ostane v poznámkach.": "Zapnuto = surovina ze seznamu, vypnuto = řádek zůstane v poznámkách.",
  "Zapnuté = surovina, vypnuté = ostane v poznámkach": "Zapnuto = surovina, vypnuto = zůstane v poznámkách",
  "Zapnúť": "Zapnout",
  "Zapínam mikrofón…": "Zapínám mikrofon…",
  "Zapísal(a):": "Zapsal(a):",
  "Zastaviť": "Zastavit",
  "Zatiaľ bez hodnotenia": "Zatím bez hodnocení",
  "Zatiaľ bez hodnotenia · ťukni na hviezdičku": "Zatím bez hodnocení · klepni na hvězdičku",
  "Zatiaľ tu nie je žiadna kuchárka.": "Zatím tu není žádná kuchařka.",
  "Zatiaľ tu nie sú žiadne recepty. Pridaj prvý pomocou tlačidla „Pridať recept“.": "Zatím tu nejsou žádné recepty. Přidej první tlačítkem „Přidat recept“.",
  "Zatiaľ tu nič nie je.": "Zatím tu nic není.",
  "Zatiaľ žiadne recepty": "Zatím žádné recepty",
  "Zatiaľ žiadne. Vytvor si adresu v kroku 1.": "Zatím žádné. Vytvoř si adresu v kroku 1.",
  "Zavri prehliadač a appku": "Zavři prohlížeč a appku",
  "Zavri prehliadač a otvor appku": "Zavři prohlížeč a otevři appku",
  "Zavrieť": "Zavřít",
  "Začať": "Začít",
  "Začni písať a vyber zo zoznamu": "Začni psát a vyber ze seznamu",
  "Začni písať, napr. múka…": "Začni psát, např. mouka…",
  "Zdieľanie nie je v tomto prehliadači podporované.": "Sdílení není v tomto prohlížeči podporováno.",
  "Zdieľanie sa nepodarilo.": "Sdílení se nepodařilo.",
  "Zdieľanie tu nejde. Text je v odpovedi, podrž na ňom prst a skopíruj ho.": "Sdílení tu nejde. Text je v odpovědi, podrž na něm prst a zkopíruj ho.",
  "Zdieľať": "Sdílet",
  "Zdieľať recept": "Sdílet recept",
  "Zelenina": "Zelenina",
  "Zlúčiť": "Sloučit",
  "Zlúčiť s inou…": "Sloučit s jinou…",
  "Zmazal(a) fotku": "Smazal(a) fotku",
  "Zmazať": "Smazat",
  "Zmazať fotku": "Smazat fotku",
  "Zmazať ju môže len ten, kto ju zapísal, alebo admin.": "Smazat ji může jen ten, kdo ji zapsal, nebo admin.",
  "Zmazať kategóriu": "Smazat kategorii",
  "Zmazať kuchárku": "Smazat kuchařku",
  "Zmazať nepoužívanú surovinu": "Smazat nepoužívanou surovinu",
  "Zmazať objednávku": "Smazat objednávku",
  "Zmazať používateľa": "Smazat uživatele",
  "Zmazať recept": "Smazat recept",
  "Zmazať surovinu": "Smazat surovinu",
  "Zmenená, treba spracovať": "Změněná, je potřeba zpracovat",
  "Zmeniť motív": "Změnit motiv",
  "Zmeny": "Změny",
  "Zmeny vo verziách": "Změny ve verzích",
  "Zobraziť náhľad receptu": "Zobrazit náhled receptu",
  "Zobraziť zoznam": "Zobrazit seznam",
  "Zoradiť": "Seřadit",
  "Zoradiť recepty": "Seřadit recepty",
  "Zostať prihlásený na tomto zariadení": "Zůstat přihlášený na tomto zařízení",
  "Zoznam je prázdny. Suroviny pridáš tlačidlom s košíkom pri recepte, alebo napíš položku do poľa hore.": "Seznam je prázdný. Suroviny přidáš tlačítkem s košíkem u receptu, nebo napiš položku do pole nahoře.",
  "Zoznam je skopírovaný do schránky, vlož ho do Keepu.": "Seznam je zkopírovaný do schránky, vlož ho do Keepu.",
  "Zrušiť": "Zrušit",
  "Zrušiť a zavrieť": "Zrušit a zavřít",
  "Zrušiť pripojenie": "Zrušit připojení",
  "Zrušiť výber": "Zrušit výběr",
  "Zrušiť výber fotky": "Zrušit výběr fotky",
  "Zvyčajne to trvá 5 až 20 sekúnd": "Obvykle to trvá 5 až 20 sekund",
  "Základ": "Základ",
  "a aj v ďalších obchodoch": "a i v dalších obchodech",
  "admin": "admin",
  "akcie sa nenačítali": "akce se nenačetly",
  "akcie sa čítajú…": "akce se čtou…",
  "alebo": "nebo",
  "alebo lístok s receptom": "nebo lístek s receptem",
  "apríla": "dubna",
  "apríli": "dubnu",
  "augusta": "srpna",
  "auguste": "srpnu",
  "balenie": "balení",
  "bez množstva": "bez množství",
  "bez odtlačku": "bez otisku",
  "bielkoviny": "bílkoviny",
  "chýba": "chybí",
  "claude.ai → Nastavenia → Konektory": "claude.ai → Nastavení → Konektory",
  "decembra": "prosince",
  "decembri": "prosinci",
  "dl": "dl",
  "dnes": "dnes",
  "dní)": "dní)",
  "ešte nepoužité": "ještě nepoužité",
  "februára": "února",
  "februári": "únoru",
  "g": "g",
  "hladký a pokojný": "hladký a klidný",
  "hlasitosť max": "hlasitost max",
  "hodnotení": "hodnocení",
  "hore alebo dole.": "nahoře nebo dole.",
  "https://example.com/recept": "https://example.com/recept",
  "iOS 16.4 alebo novší": "iOS 16.4 nebo novější",
  "januára": "ledna",
  "januári": "lednu",
  "jedlo, stranu z kuchárky": "jídlo, stránku z kuchařky",
  "jemný": "jemný",
  "júla": "července",
  "júli": "červenci",
  "júna": "června",
  "júni": "červnu",
  "kcal": "kcal",
  "kg": "kg",
  "klikni na zámok vedľa adresy → Notifikácie → Povoliť, a stránku obnov.": "klikni na zámek vedle adresy → Oznámení → Povolit, a stránku obnov.",
  "ks": "ks",
  "kuchárky": "kuchařky",
  "l": "l",
  "láskavý": "laskavý",
  "marca": "března",
  "marci": "březnu",
  "mikrofón bol stlmený": "mikrofon byl ztlumený",
  "ml": "ml",
  "mladistvý": "mladistvý",
  "mája": "května",
  "máji": "květnu",
  "naposledy použité": "naposledy použité",
  "napr. 2× pizza šunková, hranolky, kofola": "např. 2× pizza šunková, hranolky, kofola",
  "napr. 4": "např. 4",
  "napr. 45": "např. 45",
  "napr. Eva Nováková": "např. Eva Nováková",
  "napr. Pizzeria Mamma": "např. Pizzeria Mamma",
  "napr. Telefón — Face ID": "např. Telefon — Face ID",
  "napr. kuracie mäso ryža": "např. kuřecí maso rýže",
  "napr. mama": "např. máma",
  "napr. Šaláty": "např. Saláty",
  "ne": "ne",
  "nedeľa": "neděle",
  "nič": "nic",
  "novembra": "listopadu",
  "novembri": "listopadu",
  "nová": "nová",
  "návrh": "návrh",
  "objednávka": "objednávka",
  "objednávky": "objednávky",
  "objednávok": "objednávek",
  "októbra": "října",
  "októbri": "říjnu",
  "otváraj z ikony na ploche.": "otevírej z ikony na ploše.",
  "pevný a istý (doterajší)": "pevný a jistý (dosavadní)",
  "pi": "pá",
  "piatok": "pátek",
  "plátok": "plátek",
  "po": "po",
  "pondelok": "pondělí",
  "ponuku prehliadača": "nabídku prohlížeče",
  "potom otváraj z ikony na ploche.": "pak otevírej z ikony na ploše.",
  "pôvodná": "původní",
  "pôvodná fotka": "původní fotka",
  "recept": "recept",
  "receptov": "receptů",
  "sacharidy": "sacharidy",
  "septembra": "září",
  "septembri": "září",
  "so": "so",
  "sobota": "sobota",
  "st": "st",
  "streda": "středa",
  "strán": "stran",
  "strúčik": "stroužek",
  "svieži a ľahký": "svěží a lehký",
  "teplý": "teplý",
  "tri bodky": "tři tečky",
  "tuky": "tuky",
  "ukážka, vidíš ju len ty": "ukázka, vidíš ji jen ty",
  "upozornenia vypnuté": "upozornění vypnutá",
  "ut": "út",
  "utorok": "úterý",
  "v Bille": "v Bille",
  "v Tescu": "v Tescu",
  "vytvorené": "vytvořeno",
  "včera": "včera",
  "z ikony na ploche.": "z ikony na ploše.",
  "z kuchárky": "z kuchařky",
  "zrelý": "zralý",
  "· bez odtlačku ·": "· bez otisku ·",
  "· najnovšia": "· nejnovější",
  "· odhad AI": "· odhad AI",
  "· ručne": "· ručně",
  "· v nákupe": "· v nákupu",
  "· ťukni na hviezdičku": "· klepni na hvězdičku",
  "Údeniny": "Uzeniny",
  "Úprava receptu": "Úprava receptu",
  "Úprava receptu zlyhala.": "Úprava receptu selhala.",
  "Úvod": "Úvod",
  "Účet a nastavenia": "Účet a nastavení",
  "Účty v appke": "Účty v appce",
  "ČL": "lžič.",
  "Čas prípravy (min)": "Čas přípravy (min)",
  "Čas prípravy (najkratšie prvé)": "Čas přípravy (nejkratší první)",
  "Čas prípravy:": "Čas přípravy:",
  "Časti správy": "Části správy",
  "Čo sme dlho nevarili?": "Co jsme dlouho nevařili?",
  "Čo sme mali": "Co jsme měli",
  "Čo treba kúpiť?": "Co je potřeba koupit?",
  "Čo uvariť na obed?": "Co uvařit k obědu?",
  "Ďalej": "Dále",
  "Ďalej: postup": "Dále: postup",
  "Ďalej: postup a fotka": "Dále: postup a fotka",
  "Ďalej: suroviny": "Dále: suroviny",
  "Ďalšie možnosti": "Další možnosti",
  "št": "čt",
  "štipka": "špetka",
  "štvrtok": "čtvrtek",
  "šálka": "hrnek",
  "Ťukneš na mikrofón a povieš, čo potrebuješ. Nájdem recept, poviem ti, čo v ňom je a kedy ste ho varili, alebo poradím, čo uvariť. Odpoviem aj nahlas.": "Klepneš na mikrofon a řekneš, co potřebuješ. Najdu recept, řeknu ti, co v něm je a kdy jste ho vařili, nebo poradím, co uvařit. Odpovím i nahlas.",
  "Ťukneš na mikrofón a povieš, čo potrebuješ. Nájdem recept, pridám suroviny do nákupu alebo zapíšem, že ste varili. Odpoviem aj nahlas.": "Klepneš na mikrofon a řekneš, co potřebuješ. Najdu recept, přidám suroviny do nákupu nebo zapíšu, že jste vařili. Odpovím i nahlas.",
  "Ťukni do poľa nižšie a nadiktuj to mikrofónom na klávesnici.": "Klepni do pole níže a nadiktuj to mikrofonem na klávesnici.",
  "Ťukni dole na": "Klepni dole na",
  "Ťukni hore vedľa adresy na": "Klepni nahoře vedle adresy na",
  "Ťukni na": "Klepni na",
  "Ťukni na mikrofón a hovor.": "Klepni na mikrofon a mluv.",
  "Ťukni na reproduktor pri odpovedi a prečítam ju.": "Klepni na reproduktor u odpovědi a přečtu ji.",
  "Ťukni na zvýraznené miesto": "Klepni na zvýrazněné místo",
  "Ťukni na ▶ a vypočuj si ukážku. Vybraný hlas platí pre všetkých v appke.": "Klepni na ▶ a poslechni si ukázku. Vybraný hlas platí pro všechny v appce.",
  "— bez kategórie —": "— bez kategorie —",
  "— naposledy": "— naposledy",
  "— nové sa spracujú samy (cez cron), alebo tlačidlom nižšie. Z internetu sa k nim nikto nedostane.": "— nové se zpracují samy (přes cron), nebo tlačítkem níže. Z internetu se k nim nikdo nedostane.",
  "— skontroluj aktualizácie v Nastavenia → Všeobecné → Aktualizácia softvéru.": "— zkontroluj aktualizace v Nastavení → Obecné → Aktualizace softwaru.",
  "— skús iné slovo alebo kategóriu Všetko": "— zkus jiné slovo nebo kategorii Vše",
  "„Chcem pridať nový recept.“": "„Chci přidat nový recept.“",
  "„Daj suroviny na guláš do nákupu.“": "„Dej suroviny na guláš do nákupu.“",
  "„Kedy sme naposledy robili sviečkovú?“": "„Kdy jsme naposledy dělali svíčkovou?“",
  "„Nájdi recept na bábovku a ulož ho do Evidencie receptov.“": "„Najdi recept na bábovku a ulož ho do Evidence receptů.“",
  "„Ukáž mi recept na palacinky.“": "„Ukaž mi recept na palačinky.“",
  "„Zapíš, že sme dnes varili rizoto.“": "„Zapiš, že jsme dnes vařili rizoto.“",
  "„Čo sme dlho nevarili?“": "„Co jsme dlouho nevařili?“",
  "„Čo treba kúpiť?“": "„Co je potřeba koupit?“",
  "„Čo uvariť na obed?“": "„Co uvařit k obědu?“",
  "Tip na dnešný obed z webu": "Tip na dnešní oběd z webu",
  "Uložiť do appky": "Uložit do appky",
  "Prepisujem recept…": "Přepisuji recept…",
  "Recept sa teraz nepodarilo načítať. Skús to znova.": "Recept se teď nepodařilo načíst. Zkus to znovu.",
  "Recept sa nepodarilo prepísať.": "Recept se nepodařilo přepsat.",
  "Recept sa teraz nepodarilo prepísať. Skús to o chvíľu znova.": "Recept se teď nepodařilo přepsat. Zkus to za chvíli znovu.",
  "Kuchárske weby": "Kuchařské weby",
  "Weby": "Weby",
  "Názov webu": "Název webu",
  "Adresa webu": "Adresa webu",
  "Poradie webov": "Pořadí webů",
  "Vyskúšať recept": "Vyzkoušet recept",
  "Vyskúšať": "Vyzkoušet",
  "Zapnutý": "Zapnutý",
  "Vypnutý": "Vypnutý",
  "Vypnúť": "Vypnout",
  "Zmazať web": "Smazat web",
  "Bez názvu": "Bez názvu",
  "Web pridaný na koniec poradia.": "Web přidán na konec pořadí.",
  "Web zmazaný.": "Web smazán.",
  "Zatiaľ tu nie je žiadny web. Pridaj ho vyššie.": "Zatím tu není žádný web. Přidej ho výše.",
  "Žiadny web nie je zapnutý, appka teraz na weboch nehľadá.": "Žádný web není zapnutý, appka teď na webech nehledá.",
  "Vlož odkaz na jeden recept z niektorého zapnutého webu a appka ukáže, čo z neho prečíta. Na tip na obed treba, aby našla zoznam surovín.": "Vlož odkaz na jeden recept z některého zapnutého webu a appka ukáže, co z něj přečte. Pro tip na oběd je potřeba, aby našla seznam surovin.",
  "Tipy na obed z webov": "Tipy na oběd z webů",
  "Hľadať tipy znova": "Hledat tipy znovu",
  "Čo appka na weboch robila (záznam, najnovšie hore)": "Co appka na webech dělala (záznam, nejnovější nahoře)",
  "…alebo napíš otázku": "…nebo napiš otázku",
  "Ochrana súkromia — Evidencia receptov": "Ochrana soukromí — Evidence receptů",
  "Ochrana súkromia": "Ochrana soukromí",
  "Späť do appky": "Zpět do appky",
  "Evidencia receptov je rodinná appka. Tu je napísané, aké údaje o tebe ukladá, kto ich vidí a komu ich posiela.": "Evidence receptů je rodinná appka. Tady je napsáno, jaké údaje o tobě ukládá, kdo je vidí a komu je posílá.",
  "Kto appku spravuje": "Kdo appku spravuje",
  "Appku spravuje administrátor rodiny. S otázkami o tvojich údajoch sa obráť naňho:": "Appku spravuje administrátor rodiny. S otázkami o tvých údajích se obrať na něj:",
  "Čo appka ukladá": "Co appka ukládá",
  "Tvoje meno a prihlasovacie meno. Heslo len ako nečitateľný odtlačok, nie samotné heslo.": "Tvoje jméno a přihlašovací jméno. Heslo jen jako nečitelný otisk, ne samotné heslo.",
  "Recepty, fotky, hodnotenia, nákupný zoznam a kedy ste čo varili. Pri každom je meno toho, kto ho pridal.": "Recepty, fotky, hodnocení, nákupní seznam a kdy jste co vařili. U každého je jméno toho, kdo ho přidal.",
  "Objednané jedlo, ak ho do appky zapisuješ.": "Objednané jídlo, pokud ho do appky zapisuješ.",
  "Zariadenia, na ktorých si zostal prihlásený, a odber upozornení.": "Zařízení, na kterých jsi zůstal přihlášený, a odběr upozornění.",
  "Pri prihlásení odtlačkom prsta alebo Face ID len verejný kľúč zariadenia. Odtlačok prsta ani tvár appka nikdy nedostane.": "Při přihlášení otiskem prstu nebo Face ID jen veřejný klíč zařízení. Otisk prstu ani obličej appka nikdy nedostane.",
  "Neúspešné pokusy o prihlásenie (meno, IP adresa a čas), aby nikto nemohol hádať heslo. Mažú sa po 30 dňoch.": "Neúspěšné pokusy o přihlášení (jméno, IP adresa a čas), aby nikdo nemohl hádat heslo. Mažou se po 30 dnech.",
  "Všetko v appke vidia len prihlásení členovia rodiny.": "Všechno v appce vidí jen přihlášení členové rodiny.",
  "Čo appka ukladá v telefóne": "Co appka ukládá v telefonu",
  "Len to, čo potrebuje na fungovanie: prihlásenie, jazyk, tmavý motív, nastavenie hlasu a sprievodcu. Appka nemá reklamy ani sledovanie, preto nemá ani lištu so súhlasom s cookies.": "Jen to, co potřebuje k fungování: přihlášení, jazyk, tmavý motiv, nastavení hlasu a průvodce. Appka nemá reklamy ani sledování, proto nemá ani lištu se souhlasem s cookies.",
  "Umelá inteligencia": "Umělá inteligence",
  "Keď použiješ Varečku, recept z fotky, preklad do češtiny alebo AI hlas, appka pošle tvoju otázku, fotku alebo text jednej z týchto služieb:": "Když použiješ Vařečku, recept z fotky, překlad do češtiny nebo AI hlas, appka pošle tvou otázku, fotku nebo text jedné z těchto služeb:",
  "Väčšina týchto služieb je v USA, Mistral je v Európskej únii. V otázke môžu byť aj mená členov rodiny a história varenia. Fotky sa pred odoslaním zmenšia a odstráni sa z nich poloha.": "Většina těchto služeb je v USA, Mistral je v Evropské unii. V otázce mohou být i jména členů rodiny a historie vaření. Fotky se před odesláním zmenší a odstraní se z nich poloha.",
  "Varečka je umelá inteligencia. Môže sa pomýliť, preto si recept vždy skontroluj.": "Vařečka je umělá inteligence. Může se splést, proto si recept vždy zkontroluj.",
  "Ďalšie služby": "Další služby",
  "Vzhľad, písma a ikony sa načítajú zo služby jsDelivr. Tá vidí adresu tvojho pripojenia (IP adresu).": "Vzhled, písma a ikony se načítají ze služby jsDelivr. Ta vidí adresu tvého připojení (IP adresu).",
  "Upozornenia doručuje služba výrobcu tvojho prehliadača (Google, Apple, Mozilla alebo Microsoft).": "Upozornění doručuje služba výrobce tvého prohlížeče (Google, Apple, Mozilla nebo Microsoft).",
  "Recepty z kuchárskych webov appka číta len z verejných stránok a vždy uvedie odkaz na pôvodný recept.": "Recepty z kuchařských webů appka čte jen z veřejných stránek a vždy uvede odkaz na původní recept.",
  "Tvoje práva": "Tvoje práva",
  "Môžeš si stiahnuť všetky svoje údaje z appky.": "Můžeš si stáhnout všechny své údaje z appky.",
  "Opraviť meno alebo zmazať účet ti pomôže administrátor.": "Opravit jméno nebo smazat účet ti pomůže administrátor.",
  "Po zmazaní účtu appka zmaže tvoje prihlásenia, odtlačky, odber upozornení a záznamy o použití AI. Recepty a história varenia ostanú rodine, už bez tvojho mena.": "Po smazání účtu appka smaže tvá přihlášení, otisky, odběr upozornění a záznamy o použití AI. Recepty a historie vaření zůstanou rodině, už bez tvého jména.",
  "Stiahnuť moje údaje": "Stáhnout moje údaje",
  "Zdrojový kód": "Zdrojový kód",
  "Appka je otvorený softvér s licenciou AGPL. Zdrojový kód je na GitHube:": "Appka je otevřený software s licencí AGPL. Zdrojový kód je na GitHubu:",
  "Súkromie a moje údaje": "Soukromí a moje údaje",
  "Čo appka ukladá, stiahnuť údaje": "Co appka ukládá, stáhnout údaje",
  "Hovorím AI hlasom… ťukni na mikrofón, ak chceš hovoriť ty.": "Mluvím AI hlasem… klepni na mikrofon, pokud chceš mluvit ty.",
  "Používateľ zmazaný aj s prihláseniami a záznamami o použití AI. Recepty a história varenia ostali bez mena.": "Uživatel smazán i s přihlášeními a záznamy o použití AI. Recepty a historie vaření zůstaly bez jména.",
  "Tu je tip na obed z kuchárskych webov. Pri každom otvorení appky je iný.": "Tady je tip na oběd z kuchařských webů. Při každém otevření appky je jiný.",
  "Tlačidlom Uložiť do appky pridáš tip medzi vaše recepty, aj so surovinami a postupom.": "Tlačítkem Uložit do appky přidáš tip mezi vaše recepty, i se surovinami a postupem.",
  "Tu sú suroviny. Plusom a mínusom prepočítaš množstvá na viac alebo menej porcií.": "Tady jsou suroviny. Plusem a mínusem přepočítáš množství na více nebo méně porcí.",
  "Ahoj, tu Varečka. Čo dnes uvaríme? Pozriem do receptov aj na kuchárske weby.": "Ahoj, tady Varečka. Co dnes uvaříme? Podívám se do receptů i na kuchařské weby.",
  "Recept na webe nemá zoznam surovín, otvor ho v prehliadači.": "Recept na webu nemá seznam surovin, otevři ho v prohlížeči.",
  "Na úvode sa pri každom otvorení ukáže náhodne jeden z nich.": "Na úvodu se při každém otevření ukáže náhodně jeden z nich.",
  "Ešte sa nehľadalo.": "Ještě se nehledalo.",
  "Nenašiel sa žiadny recept na hlavné jedlo.": "Nenašel se žádný recept na hlavní jídlo.",
  "Nenašiel sa žiadny recept. Pozri záznam nižšie.": "Nenašel se žádný recept. Podívej se na záznam níže.",
  "Tipy z webov sa teraz hľadať nedajú (pozri upozornenie nižšie).": "Tipy z webů se teď hledat nedají (podívej se na upozornění níže).",
  "Dátum posledného varenia nie je platný alebo je v budúcnosti.": "Datum posledního vaření není platné nebo je v budoucnosti.",
  "Upraviť ju môže len ten, kto ju zapísal, alebo admin.": "Upravit ji může jen ten, kdo ji zapsal, nebo admin.",
  "Nastala neočakávaná chyba. Skús to znova o chvíľu.": "Nastala neočekávaná chyba. Zkus to znovu za chvíli.",
  "Prevod sa nepodarilo uložiť. Podrobnosti sú v debug-log.txt.": "Převod se nepodařilo uložit. Podrobnosti jsou v debug-log.txt.",
  "Prihlásenie biometriou zlyhalo. Skús to znova alebo sa prihlás heslom.": "Přihlášení biometrií selhalo. Zkus to znovu nebo se přihlas heslem.",
  "Nepodarilo sa uložiť biometriu. Skús to znova.": "Nepodařilo se uložit biometrii. Zkus to znovu.",
  "Správca appky": "Správce appky",
  "Správca appky (aj Správa)": "Správce appky (i Správa)",
  "Správca rodiny": "Správce rodiny",
  "Člen": "Člen",
  "Člen · Správca appky": "Člen · Správce appky",
  "Správca rodiny · Správca appky": "Správce rodiny · Správce appky",
  "Pozerateľ · Správca appky": "Divák · Správce appky",
  "Rodina": "Rodina",
  "Rodina:": "Rodina:",
  "Členovia a pozvánka": "Členové a pozvánka",
  "Členovia a pozvánka do rodiny": "Členové a pozvánka do rodiny",
  "Môj účet": "Můj účet",
  "Moje údaje, zmazať účet": "Moje údaje, smazat účet",
  "Registrácia": "Registrace",
  "Späť na prihlásenie": "Zpět na přihlášení",
  "Registrácia zatiaľ nie je zapnutá. Účet ti založí správca appky.": "Registrace zatím není zapnutá. Účet ti založí správce appky.",
  "Založ si účet. Potom si vytvoríš rodinu, alebo sa pripojíš k rodine, ktorá ťa pozvala.": "Založ si účet. Potom si vytvoříš rodinu, nebo se připojíš k rodině, která tě pozvala.",
  "Pozvánka do rodiny:": "Pozvánka do rodiny:",
  "Po registrácii budeš rovno v nej.": "Po registraci budeš rovnou v ní.",
  "Pozývací kód z odkazu už neplatí. Po registrácii zadáš nový.": "Zvací kód z odkazu už neplatí. Po registraci zadáš nový.",
  "Písmená bez diakritiky, číslice, bodka alebo pomlčka. Uvidia ho členovia rodiny.": "Písmena bez diakritiky, číslice, tečka nebo pomlčka. Uvidí ho členové rodiny.",
  "E-mail": "E-mail",
  "E-mail:": "E-mail:",
  "Nikto iný ho neuvidí. Bude slúžiť na obnovu hesla.": "Nikdo jiný ho neuvidí. Bude sloužit k obnově hesla.",
  "Aspoň 8 znakov.": "Alespoň 8 znaků.",
  "Heslo ešte raz": "Heslo ještě jednou",
  "Appka uloží len tieto údaje.": "Appka uloží jen tyto údaje.",
  "Zaregistrovať sa": "Zaregistrovat se",
  "Nemám účet — zaregistrovať sa": "Nemám účet — zaregistrovat se",
  "Prihlasovacie meno môže mať 3 až 64 znakov: písmená bez diakritiky, číslice, bodka, pomlčka, podčiarkovník.": "Přihlašovací jméno může mít 3 až 64 znaků: písmena bez diakritiky, číslice, tečka, pomlčka, podtržítko.",
  "E-mail nie je platný.": "E-mail není platný.",
  "Heslo musí mať aspoň 8 znakov.": "Heslo musí mít alespoň 8 znaků.",
  "Heslá sa nezhodujú.": "Hesla se neshodují.",
  "Z tohto pripojenia vzniklo veľa účtov naraz. Skús to o hodinu.": "Z tohoto připojení vzniklo mnoho účtů najednou. Zkus to za hodinu.",
  "Toto prihlasovacie meno už niekto má. Vyber si iné.": "Toto přihlašovací jméno už někdo má. Vyber si jiné.",
  "S týmto e-mailom už účet existuje. Prihlás sa.": "S tímto e-mailem už účet existuje. Přihlas se.",
  "Toto meno alebo e-mail už niekto používa.": "Toto jméno nebo e-mail už někdo používá.",
  "Registrácia zatiaľ nie je zapnutá.": "Registrace zatím není zapnutá.",
  "Účet je zmazaný.": "Účet je smazaný.",
  "Vaša rodina je v appke zablokovaná. Ozvi sa správcovi appky.": "Vaše rodina je v appce zablokovaná. Ozvi se správci appky.",
  "Zabudnuté heslo?": "Zapomenuté heslo?",
  "Obnovu hesla e-mailom pripravujeme. Zatiaľ napíš správcovi appky alebo sa ozvi správcovi rodiny.": "Obnovu hesla e-mailem připravujeme. Zatím napiš správci appky nebo se ozvi správci rodiny.",
  "Vyber si rodinu": "Vyber si rodinu",
  "Recepty, nákup a objednané jedlo zdieľaš s rodinou. Založ novú rodinu, alebo sa pripoj k tej, ktorá ťa pozvala.": "Recepty, nákup a objednané jídlo sdílíš s rodinou. Založ novou rodinu, nebo se připoj k té, která tě pozvala.",
  "Mám pozývací kód": "Mám zvací kód",
  "Pozývací kód": "Zvací kód",
  "Pripojiť sa k rodine": "Připojit se k rodině",
  "Založiť novú rodinu": "Založit novou rodinu",
  "Názov rodiny": "Název rodiny",
  "napr. Novákovci": "např. Novákovi",
  "Založiť rodinu": "Založit rodinu",
  "Pozvať do rodiny": "Pozvat do rodiny",
  "Pošli členovi odkaz. Kto ho otvorí, zaregistruje sa a bude rovno v rodine. Prihlásený člen môže zadať aj samotný kód.": "Pošli členovi odkaz. Kdo ho otevře, zaregistruje se a bude rovnou v rodině. Přihlášený člen může zadat i samotný kód.",
  "Odkaz na pozvánku": "Odkaz na pozvánku",
  "Vygenerovať nový kód": "Vygenerovat nový kód",
  "Členovia": "Členové",
  "(ty)": "(ty)",
  "Zmeniť rolu": "Změnit roli",
  "Vyhodiť": "Vyhodit",
  "Rodina je založená. Pošli členom pozvánku.": "Rodina je založená. Pošli členům pozvánku.",
  "Nový pozývací kód je hotový. Starý kód ani starý odkaz už neplatia.": "Nový zvací kód je hotový. Starý kód ani starý odkaz už neplatí.",
  "Rola je zmenená.": "Role je změněná.",
  "Člen už v rodine nie je.": "Člen už v rodině není.",
  "Na toto nemáš oprávnenie.": "Na tohle nemáš oprávnění.",
  "Vypršala platnosť formulára. Skús to znova.": "Vypršela platnost formuláře. Zkus to znovu.",
  "Rodiny ešte nie sú v databáze pripravené (sql/migracia-4.0.sql).": "Rodiny ještě nejsou v databázi připravené (sql/migracia-4.0.sql).",
  "Názov rodiny musí mať 2 až 80 znakov.": "Název rodiny musí mít 2 až 80 znaků.",
  "Už si v rodine.": "Už jsi v rodině.",
  "Pozývací kód nepoznám. Skontroluj ho, alebo si vypýtaj nový.": "Zvací kód neznám. Zkontroluj ho, nebo si vyžádej nový.",
  "Neznáma rola.": "Neznámá role.",
  "Tento člen v rodine nie je.": "Tento člen v rodině není.",
  "V rodine musí ostať aspoň jeden správca. Najprv urob správcom niekoho iného.": "V rodině musí zůstat alespoň jeden správce. Nejdřív udělej správcem někoho jiného.",
  "Seba vyhodiť nemôžeš.": "Sebe vyhodit nemůžeš.",
  "Správcu rodiny vyhodiť nejde. Najprv mu zmeň rolu.": "Správce rodiny vyhodit nejde. Nejdřív mu změň roli.",
  "Najprv si vyber rodinu.": "Nejdřív si vyber rodinu.",
  "Tento záznam sa nenašiel.": "Tento záznam se nenašel.",
  "Zmazať môj účet": "Smazat můj účet",
  "Appka zmaže tvoj účet, prihlásenia, odtlačky, odber upozornení a záznamy o použití AI. Vrátiť sa to nedá.": "Appka smaže tvůj účet, přihlášení, otisky, odběr upozornění a záznamy o použití AI. Vrátit se to nedá.",
  "Si posledný člen rodiny. Zmaže sa aj celá rodina so všetkými receptami, fotkami, nákupom a objednávkami.": "Jsi poslední člen rodiny. Smaže se i celá rodina se všemi recepty, fotkami, nákupem a objednávkami.",
  "Recepty a história varenia ostanú rodine, už bez tvojho mena.": "Recepty a historie vaření zůstanou rodině, už bez tvého jména.",
  "Na potvrdenie napíš svoje heslo": "Pro potvrzení napiš své heslo",
  "Áno, chcem účet natrvalo zmazať": "Ano, chci účet natrvalo smazat",
  "Zmazať účet": "Smazat účet",
  "Heslo nesedí. Účet ostal.": "Heslo nesedí. Účet zůstal.",
  "Zaškrtni, že chceš účet naozaj zmazať.": "Zaškrtni, že chceš účet opravdu smazat.",
  "Účet sa nenašiel.": "Účet se nenašel.",
  "Si jediný správca appky. Najprv v Správe urob správcom appky niekoho iného.": "Jsi jediný správce appky. Nejdřív ve Správě udělej správcem appky někoho jiného.",
  "Si jediný správca rodiny a sú v nej aj ďalší členovia. Najprv v časti Rodina urob správcom niekoho iného.": "Jsi jediný správce rodiny a jsou v ní i další členové. Nejdřív v části Rodina udělej správcem někoho jiného.",
  "Prihlasovacie meno:": "Přihlašovací jméno:",
  "Fotky môže mazať len správca rodiny.": "Fotky může mazat jen správce rodiny.",
  "Pripojenie k Claude môže vytvoriť len správca appky.": "Připojení ke Claude může vytvořit jen správce appky.",
  "Appku spravuje správca appky. S otázkami o tvojich údajoch sa obráť naňho alebo napíš na recepty@cambalik.eu:": "Appku spravuje správce appky. S otázkami o tvých údajích se obrať na něj nebo napiš na recepty@cambalik.eu:",
  "Prihlasovacie meno a e-mail. Celé meno appka nepýta. Heslo len ako nečitateľný odtlačok, nie samotné heslo.": "Přihlašovací jméno a e-mail. Celé jméno appka nechce. Heslo jen jako nečitelný otisk, ne samotné heslo.",
  "Rodinu, v ktorej si, a tvoju rolu v nej.": "Rodinu, ve které jsi, a tvou roli v ní.",
  "Recepty, nákup a objednané jedlo vidia len členovia tvojej rodiny. Iné rodiny ich nevidia. Tvoj e-mail nevidí nikto z rodiny.": "Recepty, nákup a objednané jídlo vidí jen členové tvé rodiny. Jiné rodiny je nevidí. Tvůj e-mail nevidí nikdo z rodiny.",
  "Účet si môžeš sám zmazať v časti Môj účet.": "Účet si můžeš sám smazat v části Můj účet.",
  "Keď si posledný člen rodiny, zmaže sa aj celá rodina so všetkými receptami a fotkami.": "Když jsi poslední člen rodiny, smaže se i celá rodina se všemi recepty a fotkami.",
  "Rodiny": "Rodiny",
  "Zablokovaná rodina sa do appky neprihlási. Jej recepty ostanú.": "Zablokovaná rodina se do appky nepřihlásí. Její recepty zůstanou.",
  "Zablokovaná": "Zablokovaná",
  "Tvoja": "Tvoje",
  "Zablokovať": "Zablokovat",
  "Odblokovať": "Odblokovat",
  "Rodina je zablokovaná.": "Rodina je zablokovaná.",
  "Rodina je odblokovaná.": "Rodina je odblokovaná.",
  "Vlastnú rodinu zablokovať nemôžeš.": "Vlastní rodinu zablokovat nemůžeš.",
  "bez rodiny": "bez rodiny",
  "Ľudia sa vedia zaregistrovať aj sami. Účet vytvorený tu bude v tvojej rodine.": "Lidé se umí zaregistrovat i sami. Účet vytvořený tady bude ve tvé rodině.",
  "Správca appky má Správu: AI hlas, suroviny, weby a rodiny. Pozerateľa nastavuje správca rodiny v časti Rodina.": "Správce appky má Správu: AI hlas, suroviny, weby a rodiny. Diváka nastavuje správce rodiny v části Rodina.",
  "Neskôr": "Později",
  "Nikdy": "Nikdy",
  "Varečka v kuchárkach rodiny hľadá recepty. Nahraj PDF s textom (nie sken).": "Varečka v kuchařkách rodiny hledá recepty. Nahraj PDF s textem (ne sken).",
  "bez textu (sken)": "bez textu (sken)",
  "nepodarilo sa prečítať": "nepodařilo se přečíst",
  "Kuchárka (PDF)": "Kuchařka (PDF)",
  "Nahrať kuchárku": "Nahrát kuchařku",
  "Kuchárka je nahratá. Varečka v nej už vie hľadať.": "Kuchařka je nahraná. Varečka v ní už umí hledat.",
  "Kuchárka sa nenašla.": "Kuchařka se nenašla.",
  "Limity rodiny": "Limity rodiny",
  "Limity nastavuje správca appky. Ak potrebujete viac, ozvi sa mu.": "Limity nastavuje správce appky. Pokud potřebujete víc, ozvi se mu.",
  "bez limitu": "bez limitu",
  "Recept z fotky": "Recept z fotky",
  "Varečka": "Varečka",
  "Preklad do češtiny": "Překlad do češtiny",
  "fotiek na človeka za deň": "fotek na člověka za den",
  "otázok na človeka za deň": "otázek na člověka za den",
  "nových zvukov na človeka za deň": "nových zvuků na člověka za den",
  "prekladov na človeka za deň": "překladů na člověka za den",
  "receptov v rodine": "receptů v rodině",
  "kuchárok v rodine": "kuchařek v rodině",
  "členov v rodine": "členů v rodině",
  "Limity": "Limity",
  "Uložiť limity": "Uložit limity",
  "(vidíš ju len ty)": "(vidíš ji jen ty)",
  "napr. podporili projekt": "např. podpořili projekt",
  "Limity rodiny sú uložené. Platia hneď.": "Limity rodiny jsou uložené. Platí hned.",
  "Otvoriť Rodiny": "Otevřít Rodiny",
  "Rodina sa nenašla.": "Rodina se nenašla.",
  "Všetky rodiny, ich limity AI, receptov, kuchárok a členov a zablokovanie.": "Všechny rodiny, jejich limity AI, receptů, kuchařek a členů a zablokování.",
  "Všetky rodiny v appke. Pri každej nastavíš limity: prázdne pole = predvolené pre všetky rodiny, 0 = bez limitu. Limity AI sú na jedného človeka za deň, celá rodina spolu môže najviac dvojnásobok. Zablokovaná rodina sa do appky neprihlási, jej recepty ostanú.": "Všechny rodiny v appce. U každé nastavíš limity: prázdné pole = výchozí pro všechny rodiny, 0 = bez limitu. Limity AI jsou na jednoho člověka za den, celá rodina dohromady může nejvýš dvojnásobek. Zablokovaná rodina se do appky nepřihlásí, její recepty zůstanou.",
  "Zablokovať túto rodinu? Jej členovia sa neprihlásia.": "Zablokovat tuto rodinu? Její členové se nepřihlásí.",
  "predvolené bez limitu": "výchozí bez limitu",
  "Nový pozývací kód sa nepodarilo vytvoriť.": "Nový zvací kód se nepodařilo vytvořit.",
  "Odkaz je skopírovaný.": "Odkaz je zkopírovaný.",
  "Pozerateľ appku a recepty len pozerá — nič nepridá, neupraví ani neohodnotí.": "Divák appku a recepty jen prohlíží — nic nepřidá, neupraví ani neohodnotí.",
  "Verejná registrácia nie je, účty vytváraš tu.": "Veřejná registrace není, účty vytváříš tady.",
  "Pozvánka do rodiny": "Pozvánka do rodiny",
  "Pridaj sa k našej rodine v appke Recepty:": "Přidej se k naší rodině v appce Recepty:",
  "Tvoja rodina je v appke zablokovaná. Ozvi sa správcovi appky.": "Tvoje rodina je v appce zablokovaná. Ozvi se správci appky.",
  "Písmená bez diakritiky, číslice, bodka, pomlčka alebo podčiarkovník": "Písmena bez diakritiky, číslice, tečka, pomlčka nebo podtržítko",
  "Písmená bez diakritiky, číslice, bodka, pomlčka alebo podčiarkovník. Uvidia ho členovia rodiny.": "Písmena bez diakritiky, číslice, tečka, pomlčka nebo podtržítko. Uvidí ho členové rodiny.",
  "Pozývací kód:": "Zvací kód:",
  "Rola pre:": "Role pro:",
  "Odkaz je označený. Podrž na ňom prst a vyber Kopírovať.": "Odkaz je označený. Podrž na něm prst a vyber Kopírovat.",
  "Nikdy viac neponúkať prehliadku": "Už nikdy nenabízet prohlídku",
  "Späť na Rodinu": "Zpět na Rodinu",
  "Správcu appky z rodiny vyhodiť nejde.": "Správce appky z rodiny vyhodit nejde.",
  "Používateľ zmazaný. Bol posledný v rodine, preto sa zmazala aj celá rodina s receptami.": "Uživatel smazán. Byl poslední v rodině, proto se smazala i celá rodina s recepty."
 },
 "vzory": [
  [
   "Recept z {x} je vo formulári. Skontroluj ho a ťukni na Uložiť recept.",
   "Recept z {x} je ve formuláři. Zkontroluj ho a ťukni na Uložit recept."
  ],
  [
   "Nájdené: {n} z {n} receptov — skús iné slovo alebo kategóriu Všetko",
   "Nalezeno: {n} z {n} receptů — zkus jiné slovo nebo kategorii Vše"
  ],
  [
   "Nájdené: {n} z {n} receptov",
   "Nalezeno: {n} z {n} receptů"
  ],
  [
   "Nájdené: {n} z {n} recepty",
   "Nalezeno: {n} z {n} receptů"
  ],
  [
   "Nájdené: {n} z {n} recept",
   "Nalezeno: {n} z {n} receptu"
  ],
  [
   "{n} receptov · klikni na recept pre postup, suroviny a fotky",
   "{n} receptů · klikni na recept pro postup, suroviny a fotky"
  ],
  [
   "{n} recepty · klikni na recept pre postup, suroviny a fotky",
   "{n} recepty · klikni na recept pro postup, suroviny a fotky"
  ],
  [
   "{n} recept · klikni na recept pre postup, suroviny a fotky",
   "{n} recept · klikni na recept pro postup, suroviny a fotky"
  ],
  [
   "{n} receptov",
   "{n} receptů"
  ],
  [
   "{n} recepty",
   "{n} recepty"
  ],
  [
   "{n} recept",
   "{n} recept"
  ],
  [
   "Pred {n} dňami — čas na opakovanie!",
   "Před {n} dny — čas to zopakovat!"
  ],
  [
   "Pred {n} dňami",
   "Před {n} dny"
  ],
  [
   "pred {n} dňami",
   "před {n} dny"
  ],
  [
   "pred {n} mesiacmi",
   "před {n} měsíci"
  ],
  [
   "pred {n} týždňami",
   "před {n} týdny"
  ],
  [
   "pred {n} rokmi",
   "před {n} lety"
  ],
  [
   "pred rokom",
   "před rokem"
  ],
  [
   "pred mesiacom",
   "před měsícem"
  ],
  [
   "pred týždňom",
   "před týdnem"
  ],
  [
   "pred dňom",
   "před dnem"
  ],
  [
   "Pred {n} dňom",
   "Před {n} dnem"
  ],
  [
   "dní) — naposledy {n}. {t}",
   "dní) — naposledy {n}. {t}"
  ],
  [
   "V {t} nič",
   "V {t} nic"
  ],
  [
   "{x} € / mes.",
   "{x} € / měs."
  ],
  [
   "{n} porcia",
   "{n} porce"
  ],
  [
   "{n} porcie",
   "{n} porce"
  ],
  [
   "{n} porcií",
   "{n} porcí"
  ],
  [
   "Pôvodne: {t}.",
   "Původně: {t}."
  ],
  [
   "Pôvodne: {t}",
   "Původně: {t}"
  ],
  [
   "{n} ks",
   "{n} ks"
  ],
  [
   "{x} PL",
   "{x} lž."
  ],
  [
   "{x} ČL",
   "{x} lžič."
  ],
  [
   "{x} plátok",
   "{x} plátek"
  ],
  [
   "{x} plátky",
   "{x} plátky"
  ],
  [
   "{x} plátkov",
   "{x} plátků"
  ],
  [
   "{x} strúčik",
   "{x} stroužek"
  ],
  [
   "{x} strúčiky",
   "{x} stroužky"
  ],
  [
   "{x} strúčikov",
   "{x} stroužků"
  ],
  [
   "{x} štipka",
   "{x} špetka"
  ],
  [
   "{x} štipky",
   "{x} špetky"
  ],
  [
   "{x} šálka",
   "{x} hrnek"
  ],
  [
   "{x} šálky",
   "{x} hrnky"
  ],
  [
   "{x} balenie",
   "{x} balení"
  ],
  [
   "{x} balenia",
   "{x} balení"
  ],
  [
   "Hodnotiť: {n} z 5",
   "Hodnotit: {n} z 5"
  ],
  [
   "Hodnotiť: {n}/5",
   "Hodnotit: {n}/5"
  ],
  [
   "Tvoje {n} ★ · {x}",
   "Tvoje {n} ★ · {x}"
  ],
  [
   "{x} ★ ({n})",
   "{x} ★ ({n})"
  ],
  [
   "Fotiek v galérii: {n}",
   "Fotek v galerii: {n}"
  ],
  [
   "Fotka: {x}",
   "Fotka: {x}"
  ],
  [
   "Zmazať fotku z {x}",
   "Smazat fotku z {x}"
  ],
  [
   "Naozaj natrvalo zmazať fotku z {x}?",
   "Opravdu natrvalo smazat fotku z {x}?"
  ],
  [
   "Uloží sa: {x}",
   "Uloží se: {x}"
  ],
  [
   "· pridal(a) {x}",
   "· přidal(a) {x}"
  ],
  [
   "Pridal(a): {x}",
   "Přidal(a): {x}"
  ],
  [
   "Naozaj natrvalo vymazať „{x}“?",
   "Opravdu natrvalo smazat „{x}“?"
  ],
  [
   "Dnes môžeš poslať ešte {n} fotku.",
   "Dnes můžeš poslat ještě {n} fotku."
  ],
  [
   "Dnes môžeš poslať ešte {n} fotky.",
   "Dnes můžeš poslat ještě {n} fotky."
  ],
  [
   "Dnes môžeš poslať ešte {n} fotiek.",
   "Dnes můžeš poslat ještě {n} fotek."
  ],
  [
   "Krok {n} z {n}",
   "Krok {n} z {n}"
  ],
  [
   "Krok {n}: {t}",
   "Krok {n}: {t}"
  ],
  [
   "Späť na krok {t}",
   "Zpět na krok {t}"
  ],
  [
   "Jednotka: {x}",
   "Jednotka: {x}"
  ],
  [
   "Množstvo: {x}",
   "Množství: {x}"
  ],
  [
   "Poznámka: {x}",
   "Poznámka: {x}"
  ],
  [
   "Odstrániť surovinu {x}",
   "Odstranit surovinu {x}"
  ],
  [
   "Použiť ako surovinu: {x}",
   "Použít jako surovinu: {x}"
  ],
  [
   "Surovina pre riadok: {x}",
   "Surovina pro řádek: {x}"
  ],
  [
   "Pridané: {n} surovina",
   "Přidáno: {n} surovina"
  ],
  [
   "Pridané: {n} suroviny",
   "Přidáno: {n} suroviny"
  ],
  [
   "Pridané: {n} surovín",
   "Přidáno: {n} surovin"
  ],
  [
   "Surovinu „{x}“ ešte potvrď výberom zo zoznamu, alebo pole vymaž.",
   "Surovinu „{x}“ ještě potvrď výběrem ze seznamu, nebo pole vymaž."
  ],
  [
   "Pridať „{x}“ ako novú surovinu",
   "Přidat „{x}“ jako novou surovinu"
  ],
  [
   "„{x}“ už v recepte je",
   "„{x}“ už v receptu je"
  ],
  [
   "Nemysleli ste „{x}“?",
   "Nemysleli jste „{x}“?"
  ],
  [
   "Upraviť množstvo: {x}, teraz {x}",
   "Upravit množství: {x}, teď {x}"
  ],
  [
   "Upraviť množstvo: {x}",
   "Upravit množství: {x}"
  ],
  [
   "Odstrániť zo zoznamu: {x}",
   "Odstranit ze seznamu: {x}"
  ],
  [
   "Položiek na kúpenie: {n}",
   "Položek ke koupi: {n}"
  ],
  [
   "Kúpené ({n})",
   "Koupené ({n})"
  ],
  [
   "Pridať „{x}“ na zoznam",
   "Přidat „{x}“ na seznam"
  ],
  [
   "Pridané do nákupu ({n}).",
   "Přidáno do nákupu ({n})."
  ],
  [
   "{x} a ďalšie ({n})",
   "{x} a další ({n})"
  ],
  [
   "Ahoj {x}! Som {x}, tvoja pomocníčka v kuchyni. Prejdeme si appku spolu. Keď ťa poprosím, ťukni na miesto, ktoré ti ukážem.",
   "Ahoj {x}! Jsem {x}, tvoje pomocnice v kuchyni. Projdeme si appku spolu. Když tě poprosím, klepni na místo, které ti ukážu."
  ],
  [
   "Ahoj! Som {x}, tvoja pomocníčka v kuchyni. Prejdeme si appku spolu. Keď ťa poprosím, ťukni na miesto, ktoré ti ukážem.",
   "Ahoj! Jsem {x}, tvoje pomocnice v kuchyni. Projdeme si appku spolu. Když tě poprosím, klepni na místo, které ti ukážu."
  ],
  [
   "{x} ti ukáže, čo kde v appke nájdeš. Bude pri tom hovoriť, tak si zapni zvuk. Je to niekoľko krátkych častí, po každej môžeš prestať.",
   "{x} ti ukáže, co kde v appce najdeš. Bude u toho mluvit, tak si zapni zvuk. Je to několik krátkých částí, po každé můžeš přestat."
  ],
  [
   "{x} ti to ukáže, zaberie to chvíľu.",
   "{x} ti to ukáže, zabere to chvilku."
  ],
  [
   "{n} riadkov",
   "{n} řádků"
  ],
  [
   "Ďalej je: {t}.",
   "Dále je: {t}."
  ],
  [
   "Ďalšia časť: {t}.",
   "Další část: {t}."
  ],
  [
   "Pokračovať: {t}",
   "Pokračovat: {t}"
  ],
  [
   "{t} · krok {n} z {n}",
   "{t} · krok {n} z {n}"
  ],
  [
   "Tlačidlo AI znamená umelá inteligencia. To som ja, {x}. Ťukni na mňa.",
   "Tlačítko AI znamená umělá inteligence. To jsem já, {x}. Klepni na mě."
  ],
  [
   "Ahoj {x}, tu {x}. Čo ideme dnes robiť?",
   "Ahoj {x}, tady {x}. Co dnes budeme dělat?"
  ],
  [
   "Ahoj, {x}",
   "Ahoj, {x}"
  ],
  [
   "{x} · nastavenia",
   "{x} · nastavení"
  ],
  [
   "krok {n} z {n}",
   "krok {n} z {n}"
  ],
  [
   "{t} {n} · {n} objednávka · {x}",
   "{t} {n} · {n} objednávka · {x}"
  ],
  [
   "{t} {n} · {n} objednávky · {x}",
   "{t} {n} · {n} objednávky · {x}"
  ],
  [
   "{t} {n} · {n} objednávok · {x}",
   "{t} {n} · {n} objednávek · {x}"
  ],
  [
   "{t} {n} · {n} objednávka",
   "{t} {n} · {n} objednávka"
  ],
  [
   "{t} {n} · {n} objednávky",
   "{t} {n} · {n} objednávky"
  ],
  [
   "{t} {n} · {n} objednávok",
   "{t} {n} · {n} objednávek"
  ],
  [
   "Zobraziť: {t} {x}",
   "Zobrazit: {t} {x}"
  ],
  [
   "{t} {n}. {n}. · {t} · {x}",
   "{t} {n}. {n}. · {t} · {x}"
  ],
  [
   "{t} {n}. {n}. {n} · {t} · {x}",
   "{t} {n}. {n}. {n} · {t} · {x}"
  ],
  [
   "{x} · {x} · {t} {n}. {n}.",
   "{x} · {x} · {t} {n}. {n}."
  ],
  [
   "{t} {n}. {n}.",
   "{t} {n}. {n}."
  ],
  [
   "Naposledy „{x}“",
   "Naposledy „{x}“"
  ],
  [
   "Naposledy cez {x}",
   "Naposledy přes {x}"
  ],
  [
   "Zrušiť pripojenie „{x}\"? Asistent s touto adresou sa už do appky nedostane.",
   "Zrušit připojení „{x}\"? Asistent s touto adresou se už do appky nedostane."
  ],
  [
   "z toho cukry {x} g · nasýtené tuky {x} g · vláknina {x} g · soľ {x} g",
   "z toho cukry {x} g · nasycené tuky {x} g · vláknina {x} g · sůl {x} g"
  ],
  [
   "Názov kategórie {t}",
   "Název kategorie {t}"
  ],
  [
   "Posunúť nižšie: {t}",
   "Posunout níž: {t}"
  ],
  [
   "Posunúť vyššie: {t}",
   "Posunout výš: {t}"
  ],
  [
   "Zmazať kategóriu {t}",
   "Smazat kategorii {t}"
  ],
  [
   "Nové heslo pre {x}",
   "Nové heslo pro {x}"
  ],
  [
   "Rola pre {x}",
   "Role pro {x}"
  ],
  [
   "používateľa {x}",
   "uživatele {x}"
  ],
  [
   "Naozaj zmazať používateľa {x}?",
   "Opravdu smazat uživatele {x}?"
  ],
  [
   "Rola zmenená na {t}.",
   "Role změněna na {t}."
  ],
  [
   "Používa ju {n} recept, najprv im zmeň kategóriu",
   "Používá ji {n} recept, nejdřív mu změň kategorii"
  ],
  [
   "Používa ju {n} recepty, najprv im zmeň kategóriu",
   "Používají ji {n} recepty, nejdřív jim změň kategorii"
  ],
  [
   "Používa ju {n} receptov, najprv im zmeň kategóriu",
   "Používá ji {n} receptů, nejdřív jim změň kategorii"
  ],
  [
   "Bez kategórie ({n})",
   "Bez kategorie ({n})"
  ],
  [
   "Doplniť chýbajúce cez AI ({n} z {n})",
   "Doplnit chybějící přes AI ({n} z {n})"
  ],
  [
   "Zostáva previesť: {n}",
   "Zbývá převést: {n}"
  ],
  [
   "Nahrať PDF (najviac {x} na súbor)",
   "Nahrát PDF (nejvýš {x} na soubor)"
  ],
  [
   "· od {x}",
   "· od {x}"
  ],
  [
   "upozornenia na {n} zariadení",
   "upozornění na {n} zařízení"
  ],
  [
   "upozornenia na {n} zariadeniach",
   "upozornění na {n} zařízeních"
  ],
  [
   "odtlačok na {n} zariadení",
   "otisk na {n} zařízení"
  ],
  [
   "odtlačok na {n} zariadeniach",
   "otisk na {n} zařízeních"
  ],
  [
   "Varečka bude hovoriť hlasom {x}. Pozdrav a sprievodca sa novým hlasom pripravia pri ďalšom otvorení appky.",
   "Varečka bude mluvit hlasem {x}. Pozdrav a průvodce se novým hlasem připraví při dalším otevření appky."
  ],
  [
   "Vypočuť hlas {x}",
   "Poslechnout hlas {x}"
  ],
  [
   "{x} pridal(a) recept „{t}\" (cez {x})",
   "{x} přidal(a) recept „{t}\" (přes {x})"
  ],
  [
   "{x} pridal(a) recept „{t}\"",
   "{x} přidal(a) recept „{t}\""
  ],
  [
   "{x} dal(a) tvojmu receptu „{t}\" {n} ★",
   "{x} dal(a) tvému receptu „{t}\" {n} ★"
  ],
  [
   "{x} dal(a) objednávke „{t}\" {n} ★",
   "{x} dal(a) objednávce „{t}\" {n} ★"
  ],
  [
   "{x} zapísal(a) objednávku „{t}\" ({x})",
   "{x} zapsal(a) objednávku „{t}\" ({x})"
  ],
  [
   "{x} zapísal(a) objednávku „{t}\"",
   "{x} zapsal(a) objednávku „{t}\""
  ],
  [
   "{x} včera uvaril(a) „{t}\" — naposledy {t} (cez {x})",
   "{x} včera uvařil(a) „{t}\" — naposledy {t} (přes {x})"
  ],
  [
   "{x} včera uvaril(a) „{t}\" — naposledy {t}",
   "{x} včera uvařil(a) „{t}\" — naposledy {t}"
  ],
  [
   "{x} včera uvaril(a) „{t}\" — prvýkrát (cez {x})",
   "{x} včera uvařil(a) „{t}\" — poprvé (přes {x})"
  ],
  [
   "{x} včera uvaril(a) „{t}\" — prvýkrát",
   "{x} včera uvařil(a) „{t}\" — poprvé"
  ],
  [
   "{x} uvaril(a) „{t}\" — naposledy {t} (cez {x})",
   "{x} uvařil(a) „{t}\" — naposledy {t} (přes {x})"
  ],
  [
   "{x} uvaril(a) „{t}\" — naposledy {t}",
   "{x} uvařil(a) „{t}\" — naposledy {t}"
  ],
  [
   "{x} uvaril(a) „{t}\" — prvýkrát (cez {x})",
   "{x} uvařil(a) „{t}\" — poprvé (přes {x})"
  ],
  [
   "{x} uvaril(a) „{t}\" — prvýkrát",
   "{x} uvařil(a) „{t}\" — poprvé"
  ],
  [
   "{x} pridal(a) do nákupu suroviny na „{t}\" ({n}) (cez {x})",
   "{x} přidal(a) do nákupu suroviny na „{t}\" ({n}) (přes {x})"
  ],
  [
   "{x} pridal(a) do nákupu suroviny na „{t}\" ({n})",
   "{x} přidal(a) do nákupu suroviny na „{t}\" ({n})"
  ],
  [
   "{x} pridal(a) do nákupu suroviny na „{t}\" (cez {x})",
   "{x} přidal(a) do nákupu suroviny na „{t}\" (přes {x})"
  ],
  [
   "{x} pridal(a) do nákupu suroviny na „{t}\"",
   "{x} přidal(a) do nákupu suroviny na „{t}\""
  ],
  [
   "{x} pridal(a) do nákupu: {x} (cez {x})",
   "{x} přidal(a) do nákupu: {x} (přes {x})"
  ],
  [
   "{x} pridal(a) do nákupu: {x}",
   "{x} přidal(a) do nákupu: {x}"
  ],
  [
   "„{t}\" ste naposledy varili pred {n} dňami. Čo tak si ho zopakovať?",
   "„{t}\" jste naposledy vařili před {n} dny. Co si ho zopakovat?"
  ],
  [
   "Skús „{t}\" 🛒",
   "Zkus „{t}\" 🛒"
  ],
  [
   "Akcie sú prečítané ({n}).",
   "Akce jsou přečtené ({n})."
  ],
  [
   "Suroviny na „{t}\" už máš v nákupe.",
   "Suroviny na „{t}\" už máš v nákupu."
  ],
  [
   "Pozeráš recepty uložené v zariadení ({t}). Pridávať a upravovať sa dá, až keď bude internet.",
   "Prohlížíš recepty uložené v zařízení ({t}). Přidávat a upravovat půjde, až bude internet."
  ],
  [
   "dnes o {x}",
   "dnes v {x}"
  ],
  [
   "včera o {x}",
   "včera v {x}"
  ],
  [
   "{n}. {n}. o {x}",
   "{n}. {n}. v {x}"
  ],
  [
   "Neplatná odpoveď servera (status {x}): {x}",
   "Neplatná odpověď serveru (status {x}): {x}"
  ],
  [
   "Chyba pripojenia k serveru ({x}). Skús to znova.",
   "Chyba připojení k serveru ({x}). Zkus to znovu."
  ],
  [
   "Nastala neočakávaná chyba: {x}",
   "Nastala neočekávaná chyba: {x}"
  ],
  [
   "Nepodarilo sa nastaviť biometriu: {x}",
   "Nepodařilo se nastavit biometrii: {x}"
  ],
  [
   "Recept z upozornenia sa nepodarilo otvoriť: {x}",
   "Recept z upozornění se nepodařilo otevřít: {x}"
  ],
  [
   "Chyba pri spracovaní dát receptu: {x}",
   "Chyba při zpracování dat receptu: {x}"
  ],
  [
   "Uloženie sa nepodarilo (stav {x}).",
   "Uložení se nepodařilo (stav {x})."
  ],
  [
   "Server odpovedal neočakávane (stav {x}).",
   "Server odpověděl neočekávaně (stav {x})."
  ],
  [
   "{x} nedovoľuje, aby recepty čítali programy, otvor ho v prehliadači.",
   "{x} nedovoluje, aby recepty četly programy, otevři ho v prohlížeči."
  ],
  [
   "Do nákupu som pridala suroviny na „{x}“ ({n}).",
   "Do nákupu jsem přidala suroviny na „{x}“ ({n})."
  ],
  [
   "Appka raz za týždeň nájde na weboch hore až {n} receptov na hlavné jedlo.",
   "Appka jednou týdně najde na webech nahoře až {n} receptů na hlavní jídlo."
  ],
  [
   "Hľadalo sa {x} (pre iné weby, bude sa hľadať znova).",
   "Hledalo se {x} (pro jiné weby, bude se hledat znovu)."
  ],
  [
   "Hľadalo sa {x}.",
   "Hledalo se {x}."
  ],
  [
   "Hotovo, receptov na tip: {n}. Podrobnosti sú nižšie.",
   "Hotovo, receptů na tip: {n}. Podrobnosti jsou níže."
  ],
  [
   "AI zlyhala: {x}",
   "AI selhala: {x}"
  ],
  [
   "Prihlásenie biometriou zlyhalo: {x}",
   "Přihlášení biometrií selhalo: {x}"
  ],
  [
   "Nepodarilo sa uložiť biometriu: {x}",
   "Nepodařilo se uložit biometrii: {x}"
  ],
  [
   "Vitaj v rodine „{x}“.",
   "Vítej v rodině „{x}“."
  ],
  [
   "{n} strán",
   "{n} stran"
  ],
  [
   "predvolené {n}",
   "výchozí {n}"
  ],
  [
   "Rodina má najviac receptov, koľko môže mať ({n}). Ozvi sa správcovi appky.",
   "Rodina má nejvíc receptů, kolik může mít ({n}). Ozvi se správci appky."
  ],
  [
   "Rodina má najviac kuchárok, koľko môže mať ({n}). Ozvi sa správcovi appky.",
   "Rodina má nejvíc kuchařek, kolik může mít ({n}). Ozvi se správci appky."
  ],
  [
   "Rodina je plná, môže mať najviac {n} členov. Ozvi sa správcovi appky.",
   "Rodina je plná, může mít nejvíc {n} členů. Ozvi se správci appky."
  ],
  [
   "Limit „{x}\" musí byť celé číslo (0 = bez limitu).",
   "Limit „{x}\" musí být celé číslo (0 = bez limitu)."
  ]
 ]
};
