/*
 * Automatische Sicherheitsprüfung (Proof of Work) für das Beschwerdeformular.
 * Der Browser sucht eine Zahl, deren SHA-256 zusammen mit der Aufgabe der Sitzung mit einer festen Anzahl
 * Null-Bits beginnt. Das dauert meist unter einer Sekunde und läuft, während man schreibt.
 * Die Texte (Deutsch/Englisch) kommen aus data-Attributen der Seite.
 * Keine Daten verlassen den Browser außer der gefundenen Zahl; keine Dienste von Dritten.
 * Eigene SHA-256-Umsetzung, weil crypto.subtle ohne HTTPS (z. B. im Firmennetz über Port) fehlt.
 */
(function () {
    'use strict';
    var box = document.getElementById('pruefung');
    if (!box) { return; }
    var form = box.closest('form');
    var feld = form.querySelector('input[name=pow]');
    var text = box.querySelector('.pruefung-text');
    var knopf = form.querySelector('button[type=submit]');
    var salz = box.getAttribute('data-salz') || '';
    var bits = parseInt(box.getAttribute('data-bits'), 10) || 18;
    var fertig = false, wartet = false;
    var texte = { laeuft: box.getAttribute('data-text-laeuft'), ok: box.getAttribute('data-text-ok'), warten: box.getAttribute('data-text-warten') };

    box.hidden = false;

    var K = new Int32Array([
        0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
        0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
        0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
        0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
        0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
        0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
        0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
        0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2
    ]);
    var W = new Int32Array(64);
    var M = new Uint8Array(64);
    for (var s = 0; s < salz.length; s++) { M[s] = salz.charCodeAt(s) & 0xff; }

    /* Erstes 32-Bit-Wort des SHA-256 von salz + nonce (Nachricht passt immer in einen Block: < 56 Bytes). */
    function ersteWort(nonce) {
        var n = String(nonce), len = salz.length + n.length, i;
        for (i = 0; i < n.length; i++) { M[salz.length + i] = n.charCodeAt(i); }
        M[len] = 0x80;
        for (i = len + 1; i < 64; i++) { M[i] = 0; }
        var bitlen = len * 8;
        M[62] = (bitlen >>> 8) & 0xff; M[63] = bitlen & 0xff;
        for (i = 0; i < 16; i++) { W[i] = (M[4 * i] << 24) | (M[4 * i + 1] << 16) | (M[4 * i + 2] << 8) | M[4 * i + 3]; }
        for (i = 16; i < 64; i++) {
            var w15 = W[i - 15], w2 = W[i - 2];
            var s0 = ((w15 >>> 7) | (w15 << 25)) ^ ((w15 >>> 18) | (w15 << 14)) ^ (w15 >>> 3);
            var s1 = ((w2 >>> 17) | (w2 << 15)) ^ ((w2 >>> 19) | (w2 << 13)) ^ (w2 >>> 10);
            W[i] = (W[i - 16] + s0 + W[i - 7] + s1) | 0;
        }
        var a = 0x6a09e667, b = 0xbb67ae85 | 0, c = 0x3c6ef372, d = 0xa54ff53a | 0,
            e = 0x510e527f, f = 0x9b05688c | 0, g = 0x1f83d9ab, h = 0x5be0cd19;
        for (i = 0; i < 64; i++) {
            var S1 = ((e >>> 6) | (e << 26)) ^ ((e >>> 11) | (e << 21)) ^ ((e >>> 25) | (e << 7));
            var t1 = (h + S1 + ((e & f) ^ (~e & g)) + K[i] + W[i]) | 0;
            var S0 = ((a >>> 2) | (a << 30)) ^ ((a >>> 13) | (a << 19)) ^ ((a >>> 22) | (a << 10));
            var t2 = (S0 + ((a & b) ^ (a & c) ^ (b & c))) | 0;
            h = g; g = f; f = e; e = (d + t1) | 0; d = c; c = b; b = a; a = (t1 + t2) | 0;
        }
        return (a + 0x6a09e667) >>> 0;
    }

    var nonce = 0, grenze = Math.pow(2, 32 - bits);
    function rechnen() {
        var ende = Date.now() + 40;           // in kleinen Häppchen, damit die Seite flüssig bleibt
        while (Date.now() < ende) {
            for (var j = 0; j < 2000; j++, nonce++) {
                if (ersteWort(nonce) < grenze) { return geschafft(); }
            }
        }
        setTimeout(rechnen, 0);
    }
    function geschafft() {
        fertig = true;
        feld.value = String(nonce);
        box.classList.add('ok');
        text.textContent = texte.ok;
        if (wartet) { HTMLFormElement.prototype.submit.call(form); }
    }

    form.addEventListener('submit', function (ev) {
        if (fertig) { return; }
        ev.preventDefault();                  // Prüfung läuft noch: kurz warten und dann automatisch absenden
        wartet = true;
        if (knopf) { knopf.disabled = true; knopf.classList.add('laeuft'); }
        text.textContent = texte.warten;
    });

    text.textContent = texte.laeuft;
    setTimeout(rechnen, 50);
}());
