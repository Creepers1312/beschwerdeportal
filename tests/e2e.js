// Browser-Test des ganzen Ablaufs – NUR gegen eine Testinstanz (legt Beschwerden und ein Testmitglied an).
//
//   ADMIN_EMAIL=… ADMIN_PASSWORT=… node tests/e2e.js
//
// Umgebung (Vorgaben in Klammern):
//   INTERN_URL (http://127.0.0.1:8080), EXTERN_URL (http://127.0.0.1:8081)
//   SESSION_CMD  liest eine Sitzungsdatei des Formulars, {id} = Sitzungskennung
//                (docker compose exec -T extern cat /tmp/sess_{id}); OHNE_JS=0 überspringt diesen Teil
//   BILDER       Ordner für Screenshots (leer = keine)
// Voraussetzung: Playwright mit Chromium (npm i playwright && npx playwright install chromium), kein Mailserver
// in der Testinstanz (dann zeigt die Oberfläche Einladungslinks direkt an).
const { chromium } = require('playwright');
const { execSync } = require('child_process');

const INT = (process.env.INTERN_URL || 'http://127.0.0.1:8080').replace(/\/$/, '');
const EXT = (process.env.EXTERN_URL || 'http://127.0.0.1:8081').replace(/\/$/, '');
const ADMIN = process.env.ADMIN_EMAIL, PW = process.env.ADMIN_PASSWORT;
const SESSION_CMD = process.env.SESSION_CMD || 'docker compose exec -T extern cat /tmp/sess_{id}';
const BILDER = process.env.BILDER || '';
if (!ADMIN || !PW) { console.error('ADMIN_EMAIL und ADMIN_PASSWORT setzen (Konto einer Testinstanz).'); process.exit(2); }

const T = Date.now().toString(36);                 // eindeutige Kennung dieses Laufs
const ok = (c, m) => { if (!c) { console.error('FEHLER: ' + m); process.exitCode = 1; } else console.log('ok  ' + m); };
const bild = async (p, name, voll = true) => { if (BILDER) await p.screenshot({ path: `${BILDER}/${name}.png`, fullPage: voll }); };

(async () => {
  const browser = await chromium.launch();
  const fehler = [];
  const neu = async (opts = {}) => {
    const c = await browser.newContext({ viewport: { width: 1280, height: 900 }, locale: 'de-DE', ...opts });
    const p = await c.newPage();
    // Fehlerseiten mit 4xx sind Teil des Tests, alles andere (z. B. CSP-Verstöße) nicht
    p.on('console', m => { if (m.type() === 'error' && !/status of 4\d\d/.test(m.text())) fehler.push(m.text()); });
    p.on('pageerror', e => fehler.push(e.message));
    return [c, p];
  };
  const betreff = { eins: `Test ${T}: Lüftung`, zwei: `Test ${T}: Schichtplan`, drei: `Test ${T}: ohne JavaScript` };

  // ---------- Formular ----------
  const [ce, pe] = await neu();
  const geprueft = () => pe.waitForSelector('#pruefung.ok', { timeout: 60000 });
  await pe.goto(EXT + '/');
  await bild(pe, 'extern-formular');
  await pe.fill('#betreff', betreff.eins);
  await pe.fill('#beschwerde', 'Die Lüftung ist defekt.\n<script>alert(1)</script>');
  await pe.check('input[name=datenschutz]');
  await geprueft();
  ok((await pe.locator('.pruefung-text').innerText()).includes('Bestätigt'), 'Sicherheitsprüfung läuft automatisch durch');
  await pe.evaluate(() => { document.querySelector('input[name=pow]').value = '1'; });
  await pe.waitForTimeout(3200);
  await pe.click('button[type=submit]');
  ok(await pe.locator('.meldung.fehler').isVisible(), 'manipulierte Prüfung wird abgelehnt');
  ok((await pe.inputValue('#beschwerde')).includes('Lüftung'), 'Text bleibt nach Fehler erhalten');
  await pe.check('input[name=datenschutz]');
  await geprueft();
  await pe.click('button[type=submit]');
  await pe.waitForURL(/\/danke$/);
  ok(true, 'Beschwerde eingereicht');
  await bild(pe, 'extern-danke', false);
  ok(!(await ce.cookies(EXT)).some(c => c.name === 'bp_extern'), 'Sitzungs-Cookie nach dem Absenden gelöscht');

  await pe.goto(EXT + '/');
  await pe.fill('#betreff', 'Spam'); await pe.fill('#beschwerde', 'Spam');
  await pe.evaluate(() => { document.querySelector('#website').value = 'http://spam.example'; });
  await pe.check('input[name=datenschutz]'); await geprueft();
  await pe.waitForTimeout(3200); await pe.click('button[type=submit]');
  ok(await pe.locator('.meldung.fehler').isVisible(), 'Fallenfeld greift');

  await pe.fill('#betreff', betreff.zwei); await pe.fill('#beschwerde', 'Zu kurzfristig.');
  await pe.check('input[name=datenschutz]');
  await pe.click('button[type=submit]');                   // sofort: das Formular wartet selbst auf die Prüfung
  await pe.waitForURL(/\/danke$/, { timeout: 60000 });
  ok(true, 'Absenden wartet auf die Prüfung');

  // Sprache: Browser auf Englisch -> Formular auf Englisch, Umschalten behält die Wahl über alle Seiten
  {
    const [cs, ps] = await neu({ locale: 'en-US' });
    await ps.goto(EXT + '/');
    ok(await ps.locator('html').getAttribute('lang') === 'en' && await ps.locator('button[type=submit]').innerText() === 'Send message', 'englischer Browser: Formular auf Englisch');
    await ps.click('.sprachen a[hreflang=de]');
    ok(await ps.locator('button[type=submit]').innerText() === 'Nachricht senden', 'auf Deutsch umgeschaltet');
    await ps.click('.fuss a[href*="datenschutz"]');
    ok(await ps.locator('h1').innerText() === 'Datenschutzhinweise', 'Sprachwahl bleibt beim Wechsel der Seite');
    await ps.click('.sprachen a[hreflang=en]');
    ok(await ps.locator('h1').innerText() === 'Privacy notice', 'Datenschutzhinweise auf Englisch');
    await ps.goto(EXT + '/?sprache=de');
    await ps.fill('#betreff', `Test ${T}: Sprache`); await ps.fill('#beschwerde', 'Text'); await ps.check('input[name=datenschutz]');
    await ps.waitForSelector('#pruefung.ok', { timeout: 60000 });
    ok((await ps.locator('.pruefung-text').innerText()).includes('Bestätigt'), 'Sicherheitsprüfung spricht die gewählte Sprache');
    await ps.waitForTimeout(3200);
    await ps.click('button[type=submit]');
    await ps.waitForURL(/\/danke\?sprache=de$/);
    ok((await ps.locator('.meldung.ok').innerText()).includes('erfolgreich'), 'nach dem Absenden weiter in der gewählten Sprache');
    await cs.close();
  }

  if (process.env.OHNE_JS !== '0') {
    const [cn, pn] = await neu({ javaScriptEnabled: false });
    const summe = async () => {
      const sid = decodeURIComponent((await cn.cookies(EXT)).find(c => c.name === 'bp_extern').value);
      const s = execSync(SESSION_CMD.replace('{id}', sid)).toString();
      const m = s.match(/frage\|a:2:\{i:0;i:(\d);i:1;i:(\d);\}/);
      return +m[1] + +m[2];
    };
    await pn.goto(EXT + '/');
    ok(await pn.locator('#antwort').isVisible(), 'ohne JavaScript erscheint die Rechenfrage');
    await pn.fill('#betreff', betreff.drei); await pn.fill('#beschwerde', 'Text'); await pn.check('input[name=datenschutz]');
    await pn.fill('#antwort', String((await summe()) + 1)); await pn.waitForTimeout(3200); await pn.click('button[type=submit]');
    ok(await pn.locator('.meldung.fehler').isVisible(), 'falsche Antwort wird abgelehnt');
    await pn.check('input[name=datenschutz]'); await pn.fill('#antwort', String(await summe())); await pn.click('button[type=submit]');
    ok(pn.url().endsWith('/danke'), 'ohne JavaScript eingereicht');
    await cn.close();
  }

  // ---------- Interner Bereich ----------
  const [, pi] = await neu();
  await pi.goto(INT + '/');
  ok(pi.url().endsWith('/login'), 'ohne Anmeldung -> Anmeldeseite');
  await bild(pi, 'intern-login', false);
  await pi.fill('#email', ADMIN); await pi.fill('#passwort', PW + 'x'); await pi.click('button.btn.primaer');
  ok(await pi.locator('.meldung.fehler').isVisible(), 'falsches Passwort abgelehnt');
  await pi.fill('#email', ADMIN.toUpperCase()); await pi.fill('#passwort', PW); await pi.click('button.btn.primaer');
  ok(await pi.locator('h1').innerText() === 'Beschwerden', 'Anmeldung (E-Mail ohne Groß-/Kleinschreibung)');
  {
    // Hilfe: Anleitung mit Bildern und Videos
    await pi.goto(INT + '/hilfe');
    ok((await pi.locator('h1').innerText()).includes('So funktioniert'), 'Hilfe zeigt die Anleitung');
    const src = await pi.locator('video').first().getAttribute('src');
    const v = await pi.request.get(INT + src, { headers: { Range: 'bytes=0-99' } });
    ok(src.startsWith('/hilfe-dateien/') && v.status() === 206 && v.headers()['content-type'] === 'video/mp4', 'Video der Anleitung abspielbar');
    await pi.goto(INT + '/');
  }
  const zeile = (b) => pi.locator('a.fall', { hasText: b });
  ok(await zeile(betreff.eins).evaluate(a => a.closest('tr').classList.contains('ungelesen')), 'neue Beschwerde als ungelesen markiert');
  await bild(pi, 'intern-uebersicht');
  await pi.goto(INT + '/?q=' + encodeURIComponent(`Test ${T}`));
  ok(await pi.locator('a.fall').count() >= 2, 'Suche nach Betreff');
  await zeile(betreff.eins).click();
  const nr = pi.url().split('/').pop();
  ok((await pi.locator('.fall-text .text').innerText()).includes('<script>alert(1)</script>'), 'Inhalt entschlüsselt und sicher ausgegeben');
  await pi.click('button:has-text("Übernehmen")');
  ok((await pi.locator('.zustaendig-gross').innerText()).includes('(Sie)'), 'übernommen');
  await pi.fill('#text', 'Mit dem Hausmeister gesprochen.'); await pi.click('button:has-text("Kommentar speichern")');
  ok(await pi.locator('.eintrag').count() === 1, 'Kommentar gespeichert');
  await bild(pi, 'intern-beschwerde');
  await pi.goto(INT + '/?filter=meine');
  ok(await zeile(betreff.eins).count() === 1, 'Filter „Mir zugewiesen“');
  await pi.goto(INT + '/beschwerden/' + nr);
  await pi.click('button:has-text("Abschließen")');
  await pi.goto(INT + '/?status=abgeschlossen');
  ok(await zeile(betreff.eins).count() === 1, 'abgeschlossen');
  await zeile(betreff.eins).click();
  await pi.click('summary'); await pi.check('input[name=bestaetigt]'); await pi.click('button:has-text("Endgültig löschen")');
  ok((await pi.locator('.meldung.ok').innerText()).includes('endgültig gelöscht'), 'endgültig gelöscht');

  // Mitglied einladen (ohne Mailserver: Link wird angezeigt)
  const mail = `test-${T}@example.test`;
  await pi.goto(INT + '/mitglieder/0');
  await pi.fill('#vorname', 'Test'); await pi.fill('#nachname', 'Mitglied ' + T); await pi.fill('#email', mail); await pi.selectOption('#rolle', 'einstellungen');
  await pi.click('button:has-text("Anlegen")');
  const mitglied = pi.url().split('/').pop();
  const roh = await pi.locator('.link-feld').inputValue().catch(() => '');
  // Der Link enthält die öffentliche Adresse (APP_URL); der Test ruft ihn über INTERN_URL auf
  const link = roh ? INT + new URL(roh).pathname + new URL(roh).search : '';
  ok(link.includes('/passwort/neu?t='), 'Einladungslink angezeigt (Testinstanz ohne Mailserver)');
  await pi.goto(INT + '/mitglieder'); await bild(pi, 'intern-mitglieder');
  const admins = await pi.locator('.rolle-admin').count();
  if (admins === 1) {
    const eigen = await pi.locator('tr', { hasText: ADMIN.toLowerCase() }).locator('a.person-name').getAttribute('href');
    await pi.goto(INT + eigen); await pi.selectOption('#rolle', 'mitglied'); await pi.click('button:has-text("Speichern")');
    ok((await pi.locator('.meldung.fehler').innerText()).includes('mindestens ein aktiver Administrator'), 'letzter Administrator geschützt');
  }

  const [, pb] = await neu();
  await pb.goto(link);
  await pb.fill('#passwort', 'TestPasswort-' + T); await pb.fill('#passwort2', 'TestPasswort-' + T); await pb.click('button.btn.primaer');
  ok(pb.url().endsWith('/login'), 'Passwort über Einladung gesetzt');
  await pb.goto(link); ok(pb.url().endsWith('/passwort/vergessen'), 'Einladungslink nur einmal nutzbar');
  await pb.goto(INT + '/login'); await pb.fill('#email', mail); await pb.fill('#passwort', 'TestPasswort-' + T); await pb.click('button.btn.primaer');
  ok(await pb.locator('h1').innerText() === 'Beschwerden', 'Mitglied angemeldet');
  ok(await pb.locator('a.fall', { hasText: betreff.zwei }).evaluate(a => a.closest('tr').classList.contains('ungelesen')), 'Mitglied sieht die Beschwerde als ungelesen');
  ok((await pb.goto(INT + '/mitglieder')).status() === 403, 'Rolle Einstellungen: Mitgliederverwaltung gesperrt (403)');
  ok((await pb.goto(INT + '/einstellungen')).status() === 200, 'Rolle Einstellungen: Einstellungen erreichbar');
  ok(await pb.locator('a.kachel', { hasText: 'Erscheinungsbild' }).count() === 1 && await pb.locator('a.kachel', { hasText: 'Sicherungen' }).count() === 0,
    'Rolle Einstellungen: Kachel Erscheinungsbild, keine Kachel Sicherungen');
  ok((await pb.goto(INT + '/einstellungen/sicherungen')).status() === 403 && (await pb.goto(INT + '/einstellungen/mail')).status() === 403,
    'Rolle Einstellungen: Sicherungen und Mailserver gesperrt (403)');
  {
    await pb.goto(INT + '/einstellungen/erscheinungsbild');
    const tok = await pb.locator('#logo input[name=_csrf]').first().inputValue();
    ok((await pb.request.post(INT + '/einstellungen/sicherungen/jetzt', { form: { _csrf: tok }, maxRedirects: 0 })).status() === 403, 'Rolle Einstellungen: „Jetzt sichern“ gesperrt (403)');
    const r = await pb.request.post(INT + '/einstellungen/mail', { form: { _csrf: tok, host: 'mail.angreifer.example', port: '25', sicherheit: 'keine' }, maxRedirects: 0 });
    ok(r.status() === 403 && !(await pb.locator('#host').count()), 'Rolle Einstellungen: Mailserver nur für Administratoren (403)');
  }
  const zweiNr = (await pb.goto(INT + '/?q=' + encodeURIComponent(betreff.zwei)), await pb.locator('a.fall').first().getAttribute('href')).split('/').pop();
  ok((await pb.request.post(`${INT}/beschwerden/${zweiNr}/abschliessen`, { form: { _csrf: 'falsch' } })).status() === 403, 'CSRF-Schutz greift (403)');
  await pb.goto(INT + '/konto');
  await pb.fill('#alt', 'TestPasswort-' + T); await pb.fill('#passwort', 'NeuesPasswort-' + T); await pb.fill('#passwort2', 'NeuesPasswort-' + T);
  await pb.click('button:has-text("Passwort ändern")');
  ok((await pb.locator('.meldung.ok').innerText()).includes('Passwort geändert'), 'Passwort geändert, Sitzung bleibt');
  await pi.goto(INT + '/mitglieder/' + mitglied); await pi.uncheck('input[name=aktiv]'); await pi.click('button:has-text("Speichern")');
  await pb.goto(INT + '/'); ok(pb.url().endsWith('/login'), 'deaktiviertes Konto sofort abgemeldet');

  // Einstellungen: Logo, Farbe, E-Mail (danach wieder zurückgesetzt)
  const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', 'base64');
  await pi.goto(INT + '/einstellungen'); await bild(pi, 'intern-einstellungen');
  ok(await pi.locator('a.kachel').count() >= 7, 'Einstellungen: Übersicht mit Kacheln');
  await pi.click('a.kachel:has-text("Erscheinungsbild")');
  ok(pi.url().endsWith('/einstellungen/erscheinungsbild'), 'Kachel öffnet die Seite');
  await pi.setInputFiles('#logo-datei', { name: 'logo.png', mimeType: 'image/png', buffer: png });
  await pi.click('button:has-text("Hochladen")');
  ok((await pi.locator('.meldung.ok').innerText()).includes('Logo gespeichert'), 'Logo hochgeladen');
  await pi.setInputFiles('#logo-datei', { name: 'kein-bild.png', mimeType: 'image/png', buffer: Buffer.from('<svg onload=alert(1)>') });
  await pi.click('button:has-text("Hochladen")');
  ok(await pi.locator('.meldung.fehler').isVisible(), 'Datei ohne gültiges Bild abgelehnt');
  const logoExtern = await pe.request.get(EXT + '/logo.png');
  ok(logoExtern.status() === 200 && logoExtern.headers()['content-type'] === 'image/png', 'Logo im Formular ausgeliefert');
  await pi.setInputFiles('#symbol-datei', { name: 'symbol.png', mimeType: 'image/png', buffer: png });
  await pi.click('#symbol button:has-text("Hochladen")');
  ok((await pi.locator('.meldung.ok').innerText()).includes('Web-Symbol gespeichert'), 'Web-Symbol hochgeladen');
  ok((await pi.locator('link[rel=icon]').getAttribute('href')).startsWith('/symbol.png?v='), 'Web-Symbol im internen Bereich eingebunden');
  {
    const seite = await (await pe.request.get(EXT + '/')).text();
    const s = await pe.request.get(EXT + '/symbol.png');
    ok(seite.includes('href="/symbol.png?v=') && s.status() === 200 && s.headers()['content-type'] === 'image/png', 'Web-Symbol im Formular ausgeliefert');
  }
  await pi.fill('#farbe-wert', '#7a1f5c'); await pi.click('#farbe button.btn.primaer');
  ok((await (await pe.request.get(EXT + '/farbe.css?v=' + T)).text()).includes('#7a1f5c'), 'Akzentfarbe im Formular übernommen');
  await pi.goto(INT + '/einstellungen/mail');
  await pi.fill('#host', 'mail.example.test'); await pi.fill('#port', '587'); await pi.selectOption('#sicherheit', 'starttls');
  await pi.click('#mail button.btn.primaer');
  ok((await pi.locator('.meldung.ok').innerText()).includes('E-Mail-Einstellungen gespeichert'), 'E-Mail-Einstellungen gespeichert');
  ok(await pi.inputValue('#host') === 'mail.example.test', 'E-Mail-Einstellungen bleiben erhalten');
  await pi.fill('#user', 'konto@example.test'); await pi.fill('#smtp_passwort', 'Geheim-' + T); await pi.click('#mail button.btn.primaer');
  ok((await pi.getAttribute('#smtp_passwort', 'placeholder')).includes('gespeichert'), 'SMTP-Passwort gespeichert');
  await pi.fill('#host', 'mail2.example.test'); await pi.click('#mail button.btn.primaer');
  ok(!(await pi.getAttribute('#smtp_passwort', 'placeholder')).includes('gespeichert'), 'anderer Mailserver: altes Passwort wird nicht mitgeschickt');
  await pi.click('button:has-text("Werte aus der .env verwenden")');
  await pi.goto(INT + '/einstellungen/erscheinungsbild');
  await pi.click('#farbe button:has-text("Standard")');
  await pi.click('button:has-text("Web-Symbol entfernen")');
  await pi.click('button:has-text("Logo entfernen")');
  ok((await pi.locator('.meldung.ok').innerText()).includes('Logo entfernt'), 'Einstellungen zurückgesetzt');
  ok((await pi.locator('link[rel=icon]').getAttribute('href')) === '/assets/icon.svg', 'Web-Symbol zurückgesetzt');

  // Rechtliche Angaben: Impressum-Link und Verantwortlicher erscheinen im Formular (danach zurückgesetzt)
  {
    await pi.goto(INT + '/einstellungen/rechtliches');
    const felder = ['stelle', 'betreiber', 'anschrift', 'kontakt', 'dsb', 'impressum_url'];
    const alt = {}; for (const f of felder) alt[f] = await pi.inputValue('#' + f);
    await pi.fill('#impressum_url', 'javascript:alert(1)'); await pi.locator('#impressum_url').evaluate(e => e.type = 'text');
    await pi.click('#rechtliches button.btn.primaer');
    ok(await pi.locator('.meldung.fehler').isVisible(), 'Impressum: nur http(s)-Links');
    await pi.fill('#stelle', 'Prüfstelle ' + T); await pi.fill('#betreiber', 'Muster <b>GmbH</b>');
    await pi.fill('#anschrift', 'Musterstraße 1\n12345 Musterstadt'); await pi.fill('#kontakt', 'datenschutz@example.com');
    await pi.fill('#dsb', ''); await pi.fill('#impressum_url', 'https://www.example.com/impressum');
    await pi.click('#rechtliches button.btn.primaer');
    ok((await pi.locator('.meldung.ok').innerText()).includes('gespeichert'), 'Rechtliche Angaben gespeichert');
    await pe.goto(EXT + '/?sprache=de');
    ok(await pe.locator('.fuss a', { hasText: 'Impressum' }).getAttribute('href') === 'https://www.example.com/impressum', 'Impressum-Link im Fuß des Formulars');
    await pe.goto(EXT + '/datenschutz?sprache=de');
    const text = await pe.locator('main').innerText();
    ok(text.includes('Muster <b>GmbH</b>') && text.includes('12345 Musterstadt') && text.includes('Prüfstelle ' + T), 'Datenschutzhinweise nennen Verantwortlichen und Empfänger (Text maskiert)');
    ok(!/Betriebsrat/.test(await (await pe.request.get(EXT + '/?sprache=de')).text()), 'Formular nennt keine internen Stellen');
    await pi.goto(INT + '/einstellungen/rechtliches');
    for (const f of felder) await pi.fill('#' + f, alt[f]);
    await pi.click('#rechtliches button.btn.primaer');
  }

  // Sicherungen: Zeitplan speichern, „Jetzt sichern“ – der Dienst „sicherung“ legt die Datei an und meldet sie
  await pi.goto(INT + '/einstellungen/sicherungen');
  const altZeit = await pi.inputValue('#zeit'), altAnzahl = await pi.inputValue('#aufheben');
  await pi.locator('#aufheben').evaluate(e => e.removeAttribute('min'));  // Prüfung im Browser umgehen: der Server muss ablehnen
  await pi.fill('#aufheben', '1'); await pi.click('#zeitplan button.btn.primaer');
  ok(await pi.locator('.meldung.fehler').isVisible(), 'Sicherungen: zu wenige aufheben abgelehnt');
  await pi.fill('#zeit', '03:15'); await pi.fill('#aufheben', '10'); await pi.click('#zeitplan button.btn.primaer');
  ok((await pi.locator('.meldung.ok').innerText()).includes('Zeitplan gespeichert') && await pi.inputValue('#zeit') === '03:15', 'Sicherungen: Zeitplan gespeichert');
  await pi.fill('#zeit', altZeit); await pi.fill('#aufheben', altAnzahl); await pi.click('#zeitplan button.btn.primaer');
  const vorher = await pi.locator('table.liste tbody tr').count();
  await pi.click('button:has-text("Jetzt sichern")');
  ok((await pi.locator('.meldung.ok').innerText()).includes('Sicherung angefordert'), 'Sicherung angefordert');
  let angelegt = false;
  for (let i = 0; i < 30 && !angelegt; i++) {
    await pi.waitForTimeout(3000); await pi.goto(INT + '/einstellungen/sicherungen');
    angelegt = await pi.locator('table.liste tbody tr').count() > vorher && await pi.locator('table.liste tbody tr').first().innerText().then(t => t.includes('über die Oberfläche'));
  }
  ok(angelegt, 'Sicherung über die Oberfläche angelegt und gelistet');
  await bild(pi, 'intern-sicherungen');

  // Aufräumen: übrige Testbeschwerden abschließen und löschen (das deaktivierte Testmitglied bleibt)
  for (const b of [betreff.zwei, betreff.drei]) {
    await pi.goto(INT + '/?q=' + encodeURIComponent(b));
    if (await zeile(b).count() === 0) continue;
    await zeile(b).click(); await pi.click('button:has-text("Abschließen")');
    await pi.goto(INT + '/?status=abgeschlossen&q=' + encodeURIComponent(b)); await zeile(b).click();
    await pi.click('summary'); await pi.check('input[name=bestaetigt]'); await pi.click('button:has-text("Endgültig löschen")');
  }

  ok(fehler.length === 0, 'keine Fehler in der Browser-Konsole (z. B. Content-Security-Policy) ' + fehler.join(' | '));
  await browser.close();
})().catch(e => { console.error(e); process.exit(1); });
