-- Rollen statt Admin-Häkchen, Einstellungen und Logo aus der Oberfläche
--
--   mitglied       Beschwerden lesen und bearbeiten
--   einstellungen  zusätzlich E-Mail-Versand und Erscheinungsbild (Logo, Farbe)
--   admin          zusätzlich Mitglieder und Protokoll
ALTER TABLE mitglied ADD COLUMN rolle text NOT NULL DEFAULT 'mitglied'
    CHECK (rolle IN ('mitglied', 'einstellungen', 'admin'));
UPDATE mitglied SET rolle = 'admin' WHERE admin;
ALTER TABLE mitglied DROP COLUMN admin;

-- Was in der Oberfläche eingestellt wird (E-Mail-Versand, Akzentfarbe). Fehlt ein Eintrag, gilt die .env.
-- Das SMTP-Passwort liegt nur verschlüsselt hier (Schlüssel APP_KEY, nur intern und worker).
-- Getrennt von der Tabelle einstellung, die nur migrate aus der .env schreibt.
CREATE TABLE konfiguration (
    name           text        PRIMARY KEY,
    wert           text        NOT NULL,
    geaendert      timestamptz NOT NULL DEFAULT now(),
    geaendert_von  bigint      REFERENCES mitglied (id) ON DELETE SET NULL
);

-- Logo: beim Hochladen neu kodiertes PNG ohne Metadaten
CREATE TABLE bild (
    art            text        PRIMARY KEY CHECK (art IN ('logo')),
    daten          bytea       NOT NULL,
    breite         integer     NOT NULL,
    hoehe          integer     NOT NULL,
    geaendert      timestamptz NOT NULL DEFAULT now(),
    geaendert_von  bigint      REFERENCES mitglied (id) ON DELETE SET NULL
);

-- Für das öffentliche Formular: nur Akzentfarbe und Logo, sonst nichts (Rolle extern liest keine Tabellen)
CREATE FUNCTION erscheinungsbild() RETURNS TABLE (farbe text, logo_version bigint)
    LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp AS $$
    SELECT (SELECT wert FROM konfiguration WHERE name = 'farbe'),
           (SELECT extract(epoch FROM geaendert)::bigint FROM bild WHERE art = 'logo')
$$;

CREATE FUNCTION logo_lesen() RETURNS bytea
    LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp AS $$
    SELECT daten FROM bild WHERE art = 'logo'
$$;
