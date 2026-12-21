-- Verwaltung: Web-Symbol (Favicon) aus der Oberfläche und Sicherungen durch den Dienst „sicherung“

-- 1. Web-Symbol: wie das Logo ein neu kodiertes PNG (quadratisch)
ALTER TABLE bild DROP CONSTRAINT bild_art_check;
ALTER TABLE bild ADD CONSTRAINT bild_art_check CHECK (art IN ('logo', 'symbol'));

-- Das öffentliche Formular erfährt nur Farbe und Bildversionen (Rolle extern liest keine Tabellen)
DROP FUNCTION erscheinungsbild();
CREATE FUNCTION erscheinungsbild() RETURNS TABLE (farbe text, logo_version bigint, symbol_version bigint)
    LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp AS $$
    SELECT (SELECT wert FROM konfiguration WHERE name = 'farbe'),
           (SELECT extract(epoch FROM geaendert)::bigint FROM bild WHERE art = 'logo'),
           (SELECT extract(epoch FROM geaendert)::bigint FROM bild WHERE art = 'symbol')
$$;

CREATE FUNCTION symbol_lesen() RETURNS bytea
    LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp AS $$
    SELECT daten FROM bild WHERE art = 'symbol'
$$;

-- 2. Sicherungen: der Dienst „sicherung“ (Eigentümer-Rolle, schreibt in BACKUP_DIR) trägt hier ein,
--    welche Dateien im Sicherungsordner liegen. Der interne Bereich liest nur (Rechte in migrate.php).
--    Zeitplan, Anzahl und „Jetzt sichern“ stehen in konfiguration (sicherung.*).
CREATE TABLE sicherung (
    datei           text        PRIMARY KEY,
    erstellt        timestamptz NOT NULL,
    groesse         bigint      NOT NULL,
    verschluesselt  boolean     NOT NULL
);
