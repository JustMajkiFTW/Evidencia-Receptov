/* ========================================================================
   Skúšobný Rozhovor (4.5) — spracovanie mikrofónu mimo hlavného vlákna.
   Zvuk z mikrofónu (44,1 alebo 48 kHz) zmenší na 16 kHz, 16-bit, mono
   (tvar, ktorý chce Gemini Live) a posiela ho po kúskoch asi 40 ms.
   ======================================================================== */
const CIEL_HZ = 16000;
const KUSOK = 640; // vzoriek pri 16 kHz = 40 ms

class RozhovorMikrofon extends AudioWorkletProcessor {
    constructor() {
        super();
        this.krok = sampleRate / CIEL_HZ; // koľko vstupných vzoriek pripadá na jednu výstupnú
        this.sucet = 0;
        this.pocet = 0;
        this.faza = 0;
        this.vystup = new Int16Array(KUSOK);
        this.dlzka = 0;
    }

    process(vstupy) {
        const kanal = vstupy[0] && vstupy[0][0];
        if (!kanal) return true;
        for (let i = 0; i < kanal.length; i++) {
            // priemer vstupných vzoriek = jednoduchý filter proti skresleniu pri zmenšení
            this.sucet += kanal[i];
            this.pocet++;
            this.faza++;
            if (this.faza < this.krok) continue;
            this.faza -= this.krok;
            const vzorka = Math.max(-1, Math.min(1, this.sucet / this.pocet));
            this.sucet = 0;
            this.pocet = 0;
            this.vystup[this.dlzka++] = vzorka < 0 ? vzorka * 0x8000 : vzorka * 0x7fff;
            if (this.dlzka === KUSOK) {
                this.port.postMessage(this.vystup.buffer, [this.vystup.buffer]);
                this.vystup = new Int16Array(KUSOK);
                this.dlzka = 0;
            }
        }
        return true;
    }
}

registerProcessor('rozhovor-mikrofon', RozhovorMikrofon);
