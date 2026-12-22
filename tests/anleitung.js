// Erzeugt Screenshots und kurze Videos mit Sprecher für die Anwenderanleitung (docs/anleitung/).
// NUR gegen eine Testinstanz: spielt vorher erfundene Beispieldaten ein (tests/demo.php löscht alle Beschwerden).
//
//   ANLEITUNG_DEMO=1 PIPER=/pfad/zu/piper STIMME=/pfad/zu/de_DE-thorsten-high.onnx node tests/anleitung.js
//
// Umgebung: INTERN_URL (http://127.0.0.1:8080), EXTERN_URL (http://127.0.0.1:8081), NUR=bilder|videos,
// VIDEOS=name,name (nur diese Videos neu erzeugen),
// COMPOSE_FILE wie für docker compose. Braucht ffmpeg und Playwright mit Chromium. Ohne PIPER/STIMME entstehen
// die Videos ohne Sprecher und ohne Untertitel. Alle Namen und Inhalte sind frei erfunden.
const { chromium, devices } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

if (process.env.ANLEITUNG_DEMO !== '1') {
  console.error('Nur für Testinstanzen: ANLEITUNG_DEMO=1 setzen (tests/demo.php löscht alle Beschwerden).');
  process.exit(2);
}
const INT = (process.env.INTERN_URL || 'http://127.0.0.1:8080').replace(/\/$/, '');
const EXT = (process.env.EXTERN_URL || 'http://127.0.0.1:8081').replace(/\/$/, '');
const PW = 'Anleitung-2026';                      // Passwort der Beispielmitglieder (tests/demo.php)
const ANNA = 'anna.becker@example.com';           // Administratorin in den Beispieldaten
const ZIEL = path.join(__dirname, '..', 'docs', 'anleitung', 'medien');
const ROH = path.join(ZIEL, 'roh');
fs.mkdirSync(ROH, { recursive: true });
const NUR = process.env.NUR || '';

const pause = (ms) => new Promise((r) => setTimeout(r, ms));
const docker = (args, input) => execFileSync('docker', ['compose', ...args], { input, maxBuffer: 64 * 1024 * 1024 });
const beispieldaten = () => docker(['exec', '-T', '-e', 'ANLEITUNG_DEMO=1', 'intern', 'php'], fs.readFileSync(path.join(__dirname, 'demo.php')));

// Sichtbarer Mauszeiger mit Klick-Kreis für die Videos (nur CSSOM, verträgt die Content-Security-Policy)
const ZEIGER = () => {
  addEventListener('DOMContentLoaded', () => {
    const z = document.createElement('div');
    Object.assign(z.style, { position: 'fixed', left: '0', top: '0', width: '22px', height: '22px', marginLeft: '-11px', marginTop: '-11px',
      borderRadius: '50%', background: 'rgba(214,18,126,.35)', border: '2px solid #d6127e', zIndex: 2147483647, pointerEvents: 'none',
      transition: 'transform .12s', transform: 'translate(-100px,-100px)' });
    document.documentElement.append(z);
    let x = -100, y = -100;
    addEventListener('mousemove', (e) => { x = e.clientX; y = e.clientY; z.style.transform = `translate(${x}px,${y}px)`; }, true);
    addEventListener('mousedown', () => { z.style.transform = `translate(${x}px,${y}px) scale(.7)`; z.style.background = 'rgba(214,18,126,.7)'; }, true);
    addEventListener('mouseup', () => { z.style.transform = `translate(${x}px,${y}px)`; z.style.background = 'rgba(214,18,126,.35)'; }, true);
  });
};

(async () => {
  const browser = await chromium.launch({ args: ['--lang=de-DE'], env: { ...process.env, LANG: 'de_DE.UTF-8' } });
  const basis = { locale: 'de-DE', timezoneId: 'Europe/Berlin' };

  async function anmelden(p, email) {
    await p.goto(INT + '/login');
    await p.fill('#email', email);
    await p.fill('#passwort', PW);
    await Promise.all([p.waitForNavigation(), p.click('button.btn.primaer')]);
  }
  async function seite(email, opts = {}) {
    const ctx = await browser.newContext({ viewport: { width: 1280, height: 800 }, deviceScaleFactor: 2, ...basis, ...opts });
    const p = await ctx.newPage();
    if (email) await anmelden(p, email);
    return p;
  }
  const bild = async (p, name, opts = {}) => {
    await pause(300);
    await p.screenshot({ path: path.join(ZIEL, name + '.jpg'), type: 'jpeg', quality: 80, ...opts });
    console.log('Bild', name);
  };
  const ausschnitt = async (p, sel, name, rand = 16) => {
    const b = await p.locator(sel).first().boundingBox();
    await bild(p, name, { clip: { x: Math.max(0, b.x - rand), y: Math.max(0, b.y - rand), width: b.width + 2 * rand, height: b.height + 2 * rand } });
  };
  const fall = (p, betreff) => p.locator('a.fall', { hasText: betreff }).first();

  if (NUR !== 'videos') {
    beispieldaten();
    // ---------- Anmelden ----------
    {
      const p = await seite(null);
      await p.goto(INT + '/login');
      await bild(p, 'anmelden');
      await p.goto(INT + '/passwort/vergessen');
      await ausschnitt(p, '.login-karte', 'passwort-vergessen', 24);
      await p.context().close();
    }
    // ---------- Beschwerden ----------
    {
      const p = await seite(ANNA);
      await bild(p, 'uebersicht');
      await p.goto(INT + '/?filter=meine');
      await bild(p, 'filter-meine');
      await p.goto(INT + '/?status=abgeschlossen');
      await bild(p, 'abgeschlossen');
      await fall(p, 'Parkplätze').click();
      await p.click('details.gefahr summary');
      await bild(p, 'loeschen');
      await p.goto(INT + '/');
      await fall(p, 'Schichtplan').click();
      await p.setViewportSize({ width: 1280, height: 940 });
      await bild(p, 'beschwerde');
      await p.setViewportSize({ width: 1280, height: 800 });
      await p.goto(INT + '/konto');
      await bild(p, 'konto');
      // ---------- Einstellungen ----------
      for (const [url, name] of [['/einstellungen', 'einstellungen'], ['/mitglieder', 'mitglieder'], ['/einstellungen/erscheinungsbild', 'erscheinungsbild'],
        ['/einstellungen/sicherungen', 'sicherungen'], ['/einstellungen/datenschutz', 'datenschutz'], ['/einstellungen/rechtliches', 'rechtliches'], ['/protokoll', 'protokoll']]) {
        await p.goto(INT + url);
        await bild(p, name);
      }
      // E-Mail-Versand mit Beispielwerten im Formular (nicht gespeichert)
      await p.goto(INT + '/einstellungen/mail');
      await p.fill('#host', 'mail.example.com'); await p.fill('#port', '587'); await p.selectOption('#sicherheit', 'starttls');
      await p.fill('#from', 'beschwerdeportal@example.com');
      await bild(p, 'mail');
      // Mitglied einladen: ohne Mailserver zeigt die Testinstanz den Link an
      await p.goto(INT + '/mitglieder/0');
      await p.fill('#vorname', 'Jonas'); await p.fill('#nachname', 'Neumann'); await p.fill('#email', 'jonas.neumann@example.com');
      await bild(p, 'mitglied-neu');
      await Promise.all([p.waitForNavigation(), p.click('button:has-text("Anlegen")')]);
      await bild(p, 'einladung-link');
      await p.context().close();
    }
    {
      const p = await seite(ANNA, { colorScheme: 'dark' });
      await bild(p, 'dunkel');
      await p.context().close();
    }
    // ---------- So sieht die Benachrichtigung aus (gerendert wie im Mailprogramm, Logo eingebettet) ----------
    {
      const php = `<?php require '/var/www/intern/vendor/autoload.php';
        $r = new ReflectionClass(App\\Mailer::class);
        $l = $r->getMethod('logo'); $l->setAccessible(true); $logo = $l->invoke(null);
        $h = $r->getMethod('html'); $h->setAccessible(true);
        $html = $h->invoke(null, 'Neue Beschwerde eingegangen', 'Neue Beschwerde eingegangen',
          "Hallo Sabine,\\n\\nim " . app_name() . " ist eine neue Beschwerde eingegangen.\\n\\nMelden Sie sich an, um sie zu lesen und zu bearbeiten. Den Inhalt sehen Sie nur im internen Bereich.",
          'Beschwerden ansehen', 'https://beschwerde-intern.example.com/', 'Neue Beschwerde', $logo);
        echo $logo ? str_replace('cid:logo', 'data:image/png;base64,' . base64_encode($logo['daten']), $html) : $html;`;
      const html = docker(['exec', '-T', 'intern', 'php'], php).toString();
      const p = await seite(null, { viewport: { width: 760, height: 700 } });
      await p.setContent(html);
      await bild(p, 'benachrichtigung', { fullPage: true });
      await p.context().close();
    }
    // ---------- Formular für die Beschäftigten ----------
    {
      const p = await seite(null);
      await p.goto(EXT + '/');
      await p.waitForSelector('#pruefung.ok', { timeout: 60000 });
      await bild(p, 'formular', { fullPage: true });
      await p.goto(EXT + '/?sprache=en');
      await bild(p, 'formular-englisch');
      await p.goto(EXT + '/anonymitaet');
      await bild(p, 'anonymitaet');
      await p.context().close();
    }
    // ---------- Handy ----------
    {
      const handy = { ...devices['iPhone 13'], ...basis };
      const p = await seite(ANNA, handy);
      await bild(p, 'handy-uebersicht');
      await fall(p, 'Schichtplan').click();
      await bild(p, 'handy-beschwerde');
      await p.goto(INT + '/einstellungen');
      await bild(p, 'handy-einstellungen');
      await p.context().close();
      const f = await seite(null, handy);
      await f.goto(EXT + '/');
      await bild(f, 'handy-formular');
      await f.context().close();
    }
    {
      // zuletzt: legt eine Beschwerde an
      const p = await seite(null);
      await p.goto(EXT + '/');
      await p.fill('#betreff', 'Defekte Spinde in der Umkleide');
      await p.fill('#beschwerde', 'In der Umkleide der Halle 2 lassen sich seit Wochen mehrere Spinde nicht abschließen.');
      await p.check('input[name=datenschutz]');
      await p.waitForSelector('#pruefung.ok', { timeout: 60000 });
      await pause(3200);
      await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
      await bild(p, 'formular-danke');
      await p.context().close();
    }
  }

  // ---------- Videos ----------
  // Sprechertexte je Video, in der Reihenfolge der sprich()-Aufrufe. Die Stimme erzeugt Piper (offline, freie Stimme),
  // wenn PIPER (Programm) und STIMME (.onnx-Modell) gesetzt sind.
  const TEXTE = {
    'bearbeiten': [
      'Neue Beschwerden stehen fett in der Liste und sind mit „neu“ markiert. Ein Klick öffnet die Beschwerde.',
      'Betreff und Text sind nur hier im internen Bereich lesbar. Mit Übernehmen zeigen Sie den anderen, dass Sie sich kümmern.',
      'Was besprochen oder unternommen wurde, halten Sie als Kommentar fest. Kommentare sieht nur der Betriebsrat.',
      'Ist die Sache erledigt, schließen Sie die Beschwerde ab.',
      'Sie steht dann unter Abgeschlossen und lässt sich dort jederzeit wieder öffnen.',
    ],
    'einreichen': [
      'So wird eine Nachricht eingereicht. Das Formular ist ohne Anmeldung erreichbar, auch für Externe.',
      'Betreff und Nachricht eintragen. Ein Name ist nicht nötig, IP-Adresse und Uhrzeit werden nicht gespeichert.',
      'Dann bestätigen, dass die Datenschutzhinweise gelesen wurden. Die Sicherheitsprüfung gegen Spam erledigt der Browser von selbst.',
      'Nach dem Senden ist die Nachricht verschlüsselt gespeichert. Der Betriebsrat wird gesammelt benachrichtigt.',
    ],
    'suchen': [
      'Oben wechseln Sie zwischen offenen und abgeschlossenen Beschwerden. Die Filter darunter grenzen die Liste ein.',
      'Ungelesen zeigt, was Sie noch nicht geöffnet haben.',
      'Mir zugewiesen zeigt Ihre eigenen Fälle.',
      'Die Suche findet Beschwerden nach Betreff oder Nummer.',
      'Unter Abgeschlossen stehen die erledigten Beschwerden.',
    ],
    'mitglied-einladen': [
      'Neue Mitglieder lädt ein Administrator unter Einstellungen ein.',
      'Die Kachel Mitglieder und Rollen zeigt alle Konten.',
      'Name und E-Mail-Adresse eintragen und die Rolle wählen.',
      'Das neue Mitglied bekommt eine E-Mail mit einem Link und legt damit sein eigenes Passwort fest. Ohne Mailserver erscheint der Link hier zum Weitergeben.',
    ],
    'einstellungen': [
      'Unter Einstellungen liegen alle Verwaltungspunkte als Kacheln, jeweils mit dem aktuellen Stand.',
      'Im Erscheinungsbild legen Sie Logo, Web-Symbol und die Hausfarbe fest.',
      'Die neue Farbe gilt sofort, auch im öffentlichen Formular.',
      'Unter Sicherungen sehen Sie alle Sicherungen der Datenbank. Mit Jetzt sichern legen Sie sofort eine an.',
    ],
  };
  const PIPER = process.env.PIPER || '';
  const STIMME = process.env.STIMME || '';
  const dauer = (datei) => Number(execFileSync('ffprobe', ['-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', datei]).toString());
  function sprache(name) {
    if (!PIPER || !STIMME) return [];
    return (TEXTE[name] || []).map((text, i) => {
      const datei = path.join(ROH, `${name}-${i}.wav`);
      execFileSync(PIPER, ['-m', STIMME, '-f', datei, '--sentence_silence', '0.25'], { input: text, stdio: ['pipe', 'ignore', 'ignore'] });
      return { text, datei, dauer: dauer(datei) };
    });
  }

  async function video(name, email, ablauf) {
    if (process.env.VIDEOS && !process.env.VIDEOS.split(',').includes(name)) return;
    beispieldaten();   // jedes Video beginnt mit denselben Daten
    const saetze = sprache(name);
    const ctx = await browser.newContext({ viewport: { width: 1280, height: 720 }, ...basis, recordVideo: { dir: ROH, size: { width: 1280, height: 720 } } });
    await ctx.addInitScript(ZEIGER);
    const t0 = Date.now();
    const p = await ctx.newPage();
    // Anmeldung vorab: Sie wird beim Umwandeln abgeschnitten, das Video beginnt mit der eigentlichen Szene
    if (email) await anmelden(p, email);
    const v = p.video();
    const start = Date.now();
    const klick = async (sel, warten = 350) => {
      const l = typeof sel === 'string' ? p.locator(sel).first() : sel;
      await l.scrollIntoViewIfNeeded();
      const b = await l.boundingBox();
      await p.mouse.move(b.x + b.width / 2, b.y + b.height / 2, { steps: 18 });
      await pause(warten);
      await p.mouse.down(); await pause(90); await p.mouse.up();
      await pause(400);
    };
    const tippe = async (text) => { await p.keyboard.type(text, { delay: 60 }); await pause(400); };
    // Sprecher: ein Satz beginnt erst, wenn der vorige zu Ende ist; die Szene läuft währenddessen weiter
    let frei = 0, nr = 0;
    const gesprochen = [];
    const bisFrei = async () => { const rest = frei - Date.now(); if (rest > 0) await pause(rest); };
    const sprich = async () => {
      const s = saetze[nr++];
      if (!s) return;
      await bisFrei();
      gesprochen.push({ ...s, ab: (Date.now() - start) / 1000 });
      frei = Date.now() + s.dauer * 1000 + 300;
    };
    try {
      await ablauf(p, { klick, tippe, sprich, fertig: bisFrei });
    } catch (e) {
      await p.screenshot({ path: path.join(ROH, name + '-fehler.png') });
      throw e;
    }
    await bisFrei();
    await pause(1200);
    await ctx.close();
    const roh = path.join(ROH, name + '.webm');
    await v.saveAs(roh);
    umwandeln(name, roh, (start - t0) / 1000, gesprochen);
    console.log('Video', name);
  }

  // MP4 (H.264 + AAC) für alle Browser, Vorschaubild und Untertitel (WebVTT) aus den Sprechertexten
  function umwandeln(name, roh, schnitt, gesprochen) {
    const mp4 = path.join(ZIEL, `video-${name}.mp4`);
    const args = ['-loglevel', 'error', '-y', '-ss', schnitt.toFixed(2), '-i', roh];
    gesprochen.forEach((s) => args.push('-i', s.datei));
    const vid = ['-map', '0:v', '-c:v', 'libx264', '-preset', 'slow', '-crf', '26', '-pix_fmt', 'yuv420p', '-movflags', '+faststart'];
    if (gesprochen.length) {
      const spuren = gesprochen.map((s, i) => { const ms = Math.max(0, Math.round(s.ab * 1000)); return `[${i + 1}:a]adelay=${ms}|${ms}[a${i}]`; });
      const mix = gesprochen.map((_, i) => `[a${i}]`).join('') + `amix=inputs=${gesprochen.length}:normalize=0,loudnorm=I=-16:TP=-1.5,apad[ton]`;
      args.push('-filter_complex', [...spuren, mix].join(';'), ...vid, '-map', '[ton]', '-c:a', 'aac', '-b:a', '96k', '-shortest', mp4);
    } else {
      args.push(...vid, '-an', mp4);
    }
    execFileSync('ffmpeg', args);
    execFileSync('ffmpeg', ['-loglevel', 'error', '-y', '-ss', '1.2', '-i', mp4, '-frames:v', '1', '-q:v', '4', path.join(ZIEL, `video-${name}.jpg`)]);
    const zeit = (t) => new Date(Math.max(0, t) * 1000).toISOString().slice(11, 23);
    const vtt = path.join(ZIEL, `video-${name}.vtt`);
    if (gesprochen.length) {
      fs.writeFileSync(vtt, 'WEBVTT\n\n' + gesprochen.map((s, i) => `${i + 1}\n${zeit(s.ab)} --> ${zeit(s.ab + s.dauer)}\n${s.text}\n`).join('\n'));
    } else if (fs.existsSync(vtt)) {
      fs.unlinkSync(vtt);
    }
  }

  if (NUR !== 'bilder') {
    await video('bearbeiten', ANNA, async (p, { klick, tippe, sprich, fertig }) => {
      await p.goto(INT + '/');
      await pause(600);
      await sprich();
      await pause(2200);
      await Promise.all([p.waitForNavigation(), klick(fall(p, 'Lüftung'))]);
      await sprich();
      await pause(3500);
      await Promise.all([p.waitForNavigation(), klick('button:has-text("Übernehmen")')]);
      await fertig();
      await sprich();
      await klick('#text');
      await tippe('Mit der Haustechnik gesprochen: Der Motor wird am Donnerstag getauscht.');
      await Promise.all([p.waitForNavigation(), klick('button:has-text("Kommentar speichern")')]);
      await pause(800);
      await fertig();
      await sprich();
      await pause(800);
      await Promise.all([p.waitForNavigation(), klick('button:has-text("Abschließen")')]);
      await pause(800);
      await Promise.all([p.waitForNavigation(), klick('nav.tabs a:has-text("Abgeschlossen")')]);
      await sprich();
      await pause(2000);
    });

    await video('einreichen', null, async (p, { klick, tippe, sprich, fertig }) => {
      await p.goto(EXT + '/');
      await pause(600);
      await sprich();
      await pause(1500);
      await klick('#betreff');
      await sprich();
      await tippe('Defekte Spinde in der Umkleide');
      await klick('#beschwerde');
      await tippe('In der Umkleide der Halle 2 lassen sich seit Wochen mehrere Spinde nicht abschließen.');
      await fertig();
      await klick('input[name=datenschutz]');
      await sprich();
      await p.waitForSelector('#pruefung.ok', { timeout: 60000 });
      await pause(1500);
      await fertig();
      await Promise.all([p.waitForNavigation(), klick('button[type=submit]')]);
      await sprich();
      await pause(2500);
    });

    await video('suchen', ANNA, async (p, { klick, tippe, sprich, fertig }) => {
      await p.goto(INT + '/');
      await pause(600);
      await sprich();
      await pause(1500);
      await fertig();
      await Promise.all([p.waitForNavigation(), klick('a.chip:has-text("Ungelesen")')]);
      await sprich();
      await pause(1500);
      await fertig();
      await Promise.all([p.waitForNavigation(), klick('a.chip:has-text("Mir zugewiesen")')]);
      await sprich();
      await pause(1500);
      await fertig();
      await Promise.all([p.waitForNavigation(), klick('a.chip:has-text("Alle")')]);
      await klick('form.suche input[name=q]');
      await sprich();
      await tippe('Schicht');
      await Promise.all([p.waitForNavigation(), p.keyboard.press('Enter')]);
      await pause(1500);
      await fertig();
      await Promise.all([p.waitForNavigation(), klick('nav.tabs a:has-text("Abgeschlossen")')]);
      await sprich();
      await pause(2000);
    });

    await video('mitglied-einladen', ANNA, async (p, { klick, tippe, sprich, fertig }) => {
      await p.goto(INT + '/');
      await pause(600);
      await sprich();
      await Promise.all([p.waitForNavigation(), klick('.seite nav a:has-text("Einstellungen")')]);
      await pause(800);
      await Promise.all([p.waitForNavigation(), klick('a.kachel:has-text("Mitglieder")')]);
      await sprich();
      await pause(1500);
      await Promise.all([p.waitForNavigation(), klick('a.btn:has-text("Mitglied einladen")')]);
      await sprich();
      await klick('#vorname'); await tippe('Jonas');
      await klick('#nachname'); await tippe('Neumann');
      await klick('#email'); await tippe('jonas.neumann@example.com');
      await klick('#rolle');
      await p.selectOption('#rolle', 'mitglied');
      await pause(600);
      await fertig();
      await Promise.all([p.waitForNavigation(), klick('button:has-text("Anlegen")')]);
      await sprich();
      await pause(2500);
    });

    await video('einstellungen', ANNA, async (p, { klick, sprich, fertig }) => {
      await p.goto(INT + '/einstellungen');
      await pause(600);
      await sprich();
      await pause(2500);
      await fertig();
      await Promise.all([p.waitForNavigation(), klick('a.kachel:has-text("Erscheinungsbild")')]);
      await sprich();
      await pause(1500);
      await klick('#farbe-wert');
      await p.keyboard.press('Escape');
      await p.fill('#farbe-wert', '#7a1f5c');
      await pause(500);
      await Promise.all([p.waitForNavigation(), klick('#farbe button.btn.primaer')]);
      await sprich();
      await pause(1500);
      await fertig();
      await Promise.all([p.waitForNavigation(), klick('a.zurueck')]);
      await Promise.all([p.waitForNavigation(), klick('a.kachel:has-text("Sicherungen")')]);
      await sprich();
      await pause(1200);
      await Promise.all([p.waitForNavigation(), klick('button:has-text("Jetzt sichern")')]);
      await pause(2500);
    });
    beispieldaten();
    fs.rmSync(ROH, { recursive: true, force: true });
  }

  await browser.close();
})();
