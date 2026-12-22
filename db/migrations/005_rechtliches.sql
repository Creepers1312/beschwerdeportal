-- Rechtliche Angaben für das Formular (Impressum-Link, Verantwortlicher, Datenschutzkontakt).
-- Gepflegt unter Einstellungen › Rechtliche Angaben (konfiguration, Namen recht.*). Der externe Teil liest sie nur
-- über diese Funktion (SECURITY DEFINER) – er hat weiterhin keinen Zugriff auf Tabellen.
CREATE FUNCTION rechtliches() RETURNS TABLE (name text, wert text)
    LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp AS $$
    SELECT name, wert FROM konfiguration WHERE name LIKE 'recht.%'
$$;
