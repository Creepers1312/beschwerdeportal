-- Beschwerdeportal – Grundschema
--
-- Vertrauliche Texte (Betreff, Beschwerde, Kommentare) liegen nur verschlüsselt in der Datenbank
-- (libsodium „sealed box“). Verschlüsseln kann jeder mit dem öffentlichen Schlüssel (externer Teil),
-- lesen nur der interne Teil mit dem privaten Schlüssel. Ein Datenbank-Abzug allein verrät nichts.
--
-- Rollen (legt bin/migrate.php bei jedem Start an bzw. gleicht sie ab):
--   <DB_USER>         Eigentümer, nur für Migrationen, Sicherungen, Import
--   <DB_USER>_intern  interner Teil: Lesen/Schreiben der Tabellen, keine Schemaänderungen
--   <DB_USER>_extern  externer Teil: darf ausschließlich beschwerde_einreichen() aufrufen

CREATE TABLE mitglied (
    id              bigserial PRIMARY KEY,
    vorname         text        NOT NULL,
    nachname        text        NOT NULL,
    email           text        NOT NULL,
    passwort_hash   text,                       -- NULL = Einladung noch nicht angenommen
    admin           boolean     NOT NULL DEFAULT false,
    aktiv           boolean     NOT NULL DEFAULT true,
    benachrichtigen boolean     NOT NULL DEFAULT true,  -- Mail bei neuen Beschwerden
    erstellt        timestamptz NOT NULL DEFAULT now(),
    letzter_login   timestamptz,
    abmelden_vor    timestamptz                 -- Sitzungen, die vorher begonnen haben, enden (Passwortwechsel)
);
CREATE UNIQUE INDEX mitglied_email ON mitglied (lower(email));

-- Eingang nur als Datum (keine Uhrzeit): erschwert Rückschlüsse auf die einreichende Person
CREATE TABLE beschwerde (
    id                bigserial   PRIMARY KEY,
    eingang           date        NOT NULL DEFAULT current_date,
    betreff           bytea       NOT NULL,
    inhalt            bytea       NOT NULL,
    status            text        NOT NULL DEFAULT 'offen' CHECK (status IN ('offen', 'abgeschlossen')),
    zustaendig_id     bigint      REFERENCES mitglied (id) ON DELETE SET NULL,
    abgeschlossen_am  timestamptz,
    benachrichtigt    boolean     NOT NULL DEFAULT false,
    quelle            text        NOT NULL DEFAULT 'portal' CHECK (quelle IN ('portal', 'import'))
);
CREATE INDEX beschwerde_status ON beschwerde (status, id);
CREATE INDEX beschwerde_offen_mail ON beschwerde (id) WHERE NOT benachrichtigt;

CREATE TABLE beschwerde_gelesen (
    beschwerde_id bigint      NOT NULL REFERENCES beschwerde (id) ON DELETE CASCADE,
    mitglied_id   bigint      NOT NULL REFERENCES mitglied (id) ON DELETE CASCADE,
    zeit          timestamptz NOT NULL DEFAULT now(),
    PRIMARY KEY (beschwerde_id, mitglied_id)
);

CREATE TABLE kommentar (
    id            bigserial   PRIMARY KEY,
    beschwerde_id bigint      NOT NULL REFERENCES beschwerde (id) ON DELETE CASCADE,
    mitglied_id   bigint      REFERENCES mitglied (id) ON DELETE SET NULL,
    text          bytea       NOT NULL,           -- verschlüsselt wie die Beschwerde
    erstellt      timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX kommentar_beschwerde ON kommentar (beschwerde_id, id);

-- Einmal-Links für „Passwort vergessen“ und Einladungen: in der Datenbank steht nur der SHA-256 des Tokens
CREATE TABLE passwort_link (
    id           bigserial   PRIMARY KEY,
    mitglied_id  bigint      NOT NULL REFERENCES mitglied (id) ON DELETE CASCADE,
    token_hash   bytea       NOT NULL UNIQUE,
    zweck        text        NOT NULL CHECK (zweck IN ('reset', 'einladung')),
    gueltig_bis  timestamptz NOT NULL,
    benutzt      timestamptz,
    erstellt     timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE anmeldeversuch (
    id       bigserial   PRIMARY KEY,
    zeit     timestamptz NOT NULL DEFAULT now(),
    ip       inet,
    kennung  text        NOT NULL,
    erfolg   boolean     NOT NULL
);
CREATE INDEX anmeldeversuch_kennung ON anmeldeversuch (kennung, zeit);
CREATE INDEX anmeldeversuch_ip ON anmeldeversuch (ip, zeit);

-- Protokoll: wer hat wann was getan – nie mit Inhalten der Beschwerden
CREATE TABLE protokoll (
    id          bigserial   PRIMARY KEY,
    zeit        timestamptz NOT NULL DEFAULT now(),
    mitglied_id bigint      REFERENCES mitglied (id) ON DELETE SET NULL,
    aktion      text        NOT NULL,
    objekt      text,
    objekt_id   bigint,
    details     jsonb
);
CREATE INDEX protokoll_zeit ON protokoll (zeit DESC);

-- Flutbremse für das Einreichen (nur Zähler je Stunde, ohne Bezug zu einer Beschwerde oder Person)
CREATE TABLE einreichung_zaehler (
    stunde  timestamptz PRIMARY KEY,
    anzahl  integer     NOT NULL DEFAULT 0
);

-- Einstellungen, die der externe Teil nicht beeinflussen darf (setzt bin/migrate.php aus der .env)
CREATE TABLE einstellung (
    name  text PRIMARY KEY,
    wert  text NOT NULL
);

-- Zustand des Hintergrunddienstes (Benachrichtigung, Aufräumen) – für Checkmk und die Verwaltung
CREATE TABLE dienst_status (
    name        text        PRIMARY KEY,
    zeit        timestamptz NOT NULL DEFAULT now(),
    ok          boolean     NOT NULL,
    meldung     text
);

-- Einziger Weg für den externen Teil in die Datenbank. SECURITY DEFINER: läuft mit den Rechten des
-- Eigentümers, der externe Teil selbst hat auf keine Tabelle Zugriff (auch nicht lesend).
CREATE FUNCTION beschwerde_einreichen(p_betreff bytea, p_inhalt bytea)
RETURNS boolean
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_anzahl integer;
    v_limit  integer;
BEGIN
    IF p_betreff IS NULL OR p_inhalt IS NULL
       OR octet_length(p_betreff) NOT BETWEEN 49 AND 4096
       OR octet_length(p_inhalt) NOT BETWEEN 49 AND 262144 THEN
        RAISE EXCEPTION 'ungültige Einreichung';
    END IF;
    INSERT INTO einreichung_zaehler (stunde, anzahl) VALUES (date_trunc('hour', now()), 1)
        ON CONFLICT (stunde) DO UPDATE SET anzahl = einreichung_zaehler.anzahl + 1
        RETURNING anzahl INTO v_anzahl;
    -- Obergrenze je Stunde aus der Datenbank, nicht vom Aufrufer
    SELECT wert::integer INTO v_limit FROM einstellung WHERE name = 'einreichung_limit_stunde';
    IF coalesce(v_limit, 30) > 0 AND v_anzahl > coalesce(v_limit, 30) THEN
        RETURN false;  -- Zähler bleibt erhöht, die Beschwerde wird nicht gespeichert
    END IF;
    INSERT INTO beschwerde (betreff, inhalt) VALUES (p_betreff, p_inhalt);
    RETURN true;
END
$$;
