-- Sicherheitsprüfung (Dezember 2026)

-- 1. „Passwort vergessen“: Mails verschickt der Hintergrunddienst. So antwortet die Seite gleich schnell,
--    ob es das Konto gibt oder nicht (sonst verrät die Antwortzeit vorhandene Adressen).
--    daten = Link, verschlüsselt mit APP_KEY (wie das SMTP-Passwort); wird nach dem Versand gelöscht.
CREATE TABLE mail_ausgang (
    id          bigserial   PRIMARY KEY,
    erstellt    timestamptz NOT NULL DEFAULT now(),
    mitglied_id bigint      NOT NULL REFERENCES mitglied (id) ON DELETE CASCADE,
    art         text        NOT NULL CHECK (art IN ('reset')),
    daten       text        NOT NULL
);

-- 2. Bremse für „Passwort vergessen“ je IP-Adresse (interner Bereich; der externe Teil speichert nie IPs)
CREATE TABLE anfrage (
    zeit  timestamptz NOT NULL DEFAULT now(),
    ip    inet,
    art   text        NOT NULL
);
CREATE INDEX anfrage_art_ip ON anfrage (art, ip, zeit);

-- 3. Anonymität: Der Zähler der Flutbremse behält nur die laufende Stunde. Ältere Stunden würden zusammen
--    mit der fortlaufenden Nummer verraten, zu welcher Uhrzeit eine Beschwerde einging.
DELETE FROM einreichung_zaehler WHERE stunde < date_trunc('hour', now());

CREATE OR REPLACE FUNCTION beschwerde_einreichen(p_betreff bytea, p_inhalt bytea)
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
    DELETE FROM einreichung_zaehler WHERE stunde < date_trunc('hour', now());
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
