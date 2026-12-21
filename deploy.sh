#!/usr/bin/env bash
# =============================================================================
#  Beschwerdeportal – Installation und Update mit Docker Compose
#
#  Erstinstallation (frisches System, keine .env vorhanden):
#     git clone https://github.com/Creepers1312/beschwerdeportal.git /opt/beschwerdeportal
#     cd /opt/beschwerdeportal && ./deploy.sh
#     -> fragt die wichtigsten Einstellungen ab, legt .env an, erzeugt Passwörter und Schlüssel,
#        legt den ersten Administrator an
#
#  Update (später, im selben Ordner):
#     ./deploy.sh        Sicherung -> git pull -> neu bauen -> starten -> aufräumen
#
#  Weitere Befehle:
#     ./deploy.sh backup [notiz]     Datenbank jetzt sichern (backups/*.sql.gz, verschlüsselt *.sql.gz.age)
#     ./deploy.sh restore DATEI      Sicherung zurückspielen (fragt nach, sichert vorher)
#     ./deploy.sh schluessel [age1…] Sicherungen verschlüsseln: Schlüsselpaar erzeugen oder
#                                    eigenen öffentlichen Schlüssel eintragen (siehe README)
#     ./deploy.sh config             Einstellungen ändern: Betriebsart, Reverse Proxy, Ports, Adressen
#     ./deploy.sh admin [E-MAIL]     Administrator anlegen bzw. Passwort eines Kontos neu setzen
#     ./deploy.sh mail-test ADRESSE  Testmail über den eingestellten Mailserver senden
#     ./deploy.sh import DUMP [--probe]
#                                    Daten aus dem alten Beschwerdeportal übernehmen (siehe README)
#     ./deploy.sh status             Container und Erreichbarkeit
#     ./deploy.sh logs [dienst]      Logs verfolgen (intern, extern, worker, db)
#     ./deploy.sh stop               Container stoppen (Daten bleiben erhalten)
#     ./deploy.sh checkmk            Zustand im Format eines Checkmk-„Local Check“ ausgeben
#     ./deploy.sh checkmk installieren | entfernen
#                                    beim Checkmk-Agenten dieses Servers ein-/austragen (alle 5 Minuten)
#
#  Optionen:
#     -y, --yes       keine Rückfragen (Standardwerte bzw. Umgebungsvariablen)
#     --no-pull       Git-Update überspringen
#     --no-build      Images nicht neu bauen
#     --no-backup     keine Sicherung vor dem Update (nicht empfohlen)
#     --no-prune      alte Images/Build-Cache und Sicherungen nicht aufräumen
#     -h, --help      diese Hilfe
#
#  Betriebsarten:
#     port   eigene Ports (INTERN_PORT, EXTERN_PORT), ohne Proxy oder mit Proxy auf einem anderen Rechner
#            -> im Proxy als Ziel http://<server-ip>:<INTERN_PORT> bzw. :<EXTERN_PORT> eintragen
#     proxy  im Docker-Netz eines vorhandenen Reverse Proxys auf diesem Server
#            -> im Proxy als Ziel http://<projekt>-intern:8080 bzw. http://<projekt>-extern:8080
#
#  Ohne Rückfragen, z. B.:
#     ADMIN_EMAIL=it@example.com APP_URL=https://beschwerde-intern.example.com EXTERN_URL=https://beschwerde.example.com ./deploy.sh --yes
# =============================================================================
set -Eeuo pipefail
cd "$(dirname "$(readlink -f "$0")")"

SCRIPT_VERSION=1.0.0

# --- Ausgabe ------------------------------------------------------------------
if [ -t 1 ]; then B=$'\e[1m'; G=$'\e[32m'; Y=$'\e[33m'; R=$'\e[31m'; N=$'\e[0m'; else B='' G='' Y='' R='' N=''; fi
step() { echo; echo "${B}==> $*${N}"; }
ok()   { echo "  ${G}✓${N} $*"; }
warn() { echo "  ${Y}!${N} $*"; }
die()  { echo; echo "${R}FEHLER:${N} $*" >&2; exit 1; }

# --- Optionen -----------------------------------------------------------------
ASSUME_YES=false; BUILD=true; GIT_PULL=true; BACKUP=true; PRUNE=true
COMMAND=deploy; ARGS=()
while [ $# -gt 0 ]; do
  case "$1" in
    -y|--yes)    ASSUME_YES=true ;;
    --no-pull)   GIT_PULL=false ;;
    --no-build)  BUILD=false ;;
    --no-backup) BACKUP=false ;;
    --no-prune)  PRUNE=false ;;
    --probe)     ARGS+=("--probe") ;;
    -h|--help)   sed -n '2,46p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
    -*)          die "Unbekannte Option: $1 (siehe --help)" ;;
    *)           if [ "$COMMAND" = deploy ] && [ ${#ARGS[@]} -eq 0 ] && [[ "$1" =~ ^(deploy|update|config|backup|restore|schluessel|admin|mail-test|import|status|logs|stop|checkmk|version)$ ]]
                 then COMMAND=$1; else ARGS+=("$1"); fi ;;
  esac
  shift
done
[ "$COMMAND" = update ] && COMMAND=deploy

# --- Hilfsfunktionen ------------------------------------------------------------
interaktiv() { ! $ASSUME_YES && [ -t 0 ]; }
ask() {  # ask "Frage" "Standard" -> Antwort
  local a
  if ! interaktiv; then echo "$2"; return; fi
  read -r -p "  $1 [$2]: " a </dev/tty
  echo "${a:-$2}"
}
confirm() {  # Standard ja; ohne Terminal und ohne --yes: nein
  $ASSUME_YES && return 0
  [ -t 0 ] || return 1
  local a; read -r -p "  $1 [J/n]: " a </dev/tty
  [[ ! "$a" =~ ^[nN] ]]
}
random() {  # zufällige Zeichenkette A-Za-z0-9
  local s=""
  while [ "${#s}" -lt "$1" ]; do s+=$(head -c 256 /dev/urandom | LC_ALL=C tr -dc 'A-Za-z0-9'); done
  printf '%s' "${s:0:$1}"
}
# .env lesen/schreiben, ohne sie als Shell-Skript auszuführen
env_get() { [ -f .env ] && grep -E "^$1=" .env | tail -n1 | cut -d= -f2- || true; }
env_set() {
  if grep -qE "^$1=" .env; then
    local esc; esc=$(printf '%s' "$2" | sed 's/[&|\\]/\\&/g')
    sed -i "s|^$1=.*|$1=$esc|" .env
  else
    printf '%s=%s\n' "$1" "$2" >> .env
  fi
}
env_del() { [ -f .env ] && sed -i "/^$1=/d" .env || true; }
port_in_use() {  # belegt – und nicht von diesem Projekt selbst?
  [ -f .env ] && compose ps --format '{{.Ports}}' 2>/dev/null | grep -q ":$1->" && return 1
  if command -v ss >/dev/null; then ss -ltnH "sport = :$1" 2>/dev/null | grep -q .
  else (exec 3<>"/dev/tcp/127.0.0.1/$1") 2>/dev/null; fi
}
primaer_ip() { local ip; ip=$(hostname -I 2>/dev/null | awk '{print $1}') || true; echo "${ip:-localhost}"; }
projektname() { local p; p=$(env_get COMPOSE_PROJECT_NAME); echo "${p:-$(basename "$PWD")}"; }

# --- Docker ---------------------------------------------------------------------
SUDO=""; DOCKER=(docker)
docker_pruefen() {
  [ -f docker-compose.yml ] || die "deploy.sh muss im Projektordner liegen (docker-compose.yml fehlt)."
  if [ "$(id -u)" -ne 0 ]; then
    command -v sudo >/dev/null || die "Bitte als root ausführen oder sudo installieren."
    SUDO=sudo
  fi
  if ! command -v docker >/dev/null; then
    warn "Docker ist nicht installiert."
    command -v apt-get >/dev/null || die "Bitte Docker installieren: https://docs.docker.com/engine/install/"
    confirm "Docker jetzt aus den Paketquellen installieren (docker.io, docker-compose-v2)?" \
      || die "Ohne Docker geht es nicht."
    $SUDO apt-get update -qq && $SUDO apt-get install -y -qq docker.io docker-compose-v2
    $SUDO systemctl enable --now docker 2>/dev/null || true
  fi
  if ! docker info >/dev/null 2>&1; then
    $SUDO systemctl start docker 2>/dev/null || true
    if ! docker info >/dev/null 2>&1; then
      [ -n "$SUDO" ] && $SUDO docker info >/dev/null 2>&1 || die "Der Docker-Dienst läuft nicht."
      DOCKER=(sudo docker)
      warn "Docker läuft nur mit sudo (Benutzer ist nicht in der Gruppe 'docker')."
    fi
  fi
  "${DOCKER[@]}" compose version >/dev/null 2>&1 || die "Docker Compose v2 fehlt (Paket docker-compose-v2 oder docker-compose-plugin)."
  ok "Docker $("${DOCKER[@]}" version --format '{{.Server.Version}}'), Compose $("${DOCKER[@]}" compose version --short)"
}
compose() { "${DOCKER[@]}" compose "$@"; }
installiert() { [ -f .env ] || die "Keine Installation gefunden (.env fehlt) – zuerst ./deploy.sh"; }

# Docker-Netz eines laufenden Reverse-Proxy-Containers (Nginx Proxy Manager, Traefik, nginx-proxy, Caddy)
proxy_netz_erkennen() {
  local c
  c=$("${DOCKER[@]}" ps --format '{{.Names}} {{.Image}}' 2>/dev/null \
    | awk 'tolower($2) ~ /nginx-proxy-manager|traefik|nginx-proxy|caddy|jc21/ {print $1; exit}') || true
  [ -n "$c" ] || return 0
  "${DOCKER[@]}" inspect "$c" --format '{{range $k, $v := .NetworkSettings.Networks}}{{$k}} {{end}}' 2>/dev/null \
    | tr ' ' '\n' | grep -vxE 'bridge|host|none|' | head -n1 || true
}
netz_subnetze() {  # Netzname -> Subnetze, mit Komma getrennt
  [ -n "${1:-}" ] || return 0
  "${DOCKER[@]}" network inspect "$1" --format '{{range .IPAM.Config}}{{.Subnet}},{{end}}' 2>/dev/null | sed 's/,$//' || true
}
netze_auflisten() {
  "${DOCKER[@]}" network ls --format '{{.Name}}' 2>/dev/null | grep -vxE 'bridge|host|none' | grep -v "^$(projektname)_" | tr '\n' ' '
}
port_fragen() {  # port_fragen "Frage" Vorgabe [nicht_gleich] -> freier Port
  local p; p=$(ask "$1" "$2")
  [[ "$p" =~ ^[0-9]+$ ]] && [ "$p" -ge 1 ] && [ "$p" -le 65535 ] || die "Port: Zahl von 1 bis 65535"
  while port_in_use "$p" || [ "$p" = "${3:-}" ]; do
    warn "Port $p ist schon belegt."
    if interaktiv; then p=$(ask "Anderen Port wählen" "$((p + 1))"); else p=$((p + 1)); fi
  done
  echo "$p"
}

# Betriebsart, Proxy-Netz, Ports abfragen. Vorgaben: Umgebung -> .env -> erkannt.
# Setzt MODUS NETZ PORT_I PORT_E BIND_I BIND_E VERTRAUT.
betrieb_fragen() {
  local erkannt vorgabe
  erkannt=$(proxy_netz_erkennen)
  vorgabe=${DEPLOY_MODE:-$(env_get DEPLOY_MODE)}
  if [ -z "$vorgabe" ]; then [ -n "$erkannt" ] && [ ! -f .env ] && vorgabe=proxy || vorgabe=port; fi
  [ -z "$erkannt" ] || ok "Reverse Proxy in Docker gefunden (Netz ${B}$erkannt${N})"
  echo "  Betriebsart:  port  = eigene Ports (ohne Proxy, oder Proxy auf einem anderen Rechner)"
  echo "                proxy = im Docker-Netz eines Reverse Proxys auf diesem Server (Nginx Proxy Manager, Traefik …)"
  MODUS=$(ask "Betriebsart (port/proxy)" "$vorgabe")
  [[ "$MODUS" =~ ^(port|proxy)$ ]] || die "Betriebsart: port oder proxy"

  NETZ=""
  if [ "$MODUS" = proxy ]; then
    vorgabe=${PROXY_NETWORK:-$(env_get PROXY_NETWORK)}
    NETZ=$(ask "Docker-Netz des Reverse Proxys" "${vorgabe:-$erkannt}")
    [ -n "$NETZ" ] && "${DOCKER[@]}" network inspect "$NETZ" >/dev/null 2>&1 \
      || die "Docker-Netz '${NETZ}' gibt es nicht. Vorhanden: $(netze_auflisten)"
  fi

  local zusatz=""; [ "$MODUS" = proxy ] && zusatz=" (nur lokal, für Prüfungen)"
  vorgabe=${INTERN_PORT:-$(env_get INTERN_PORT)}
  PORT_I=$(port_fragen "Port des internen Bereichs (Betriebsrat)$zusatz" "${vorgabe:-8080}")
  vorgabe=${EXTERN_PORT:-$(env_get EXTERN_PORT)}
  PORT_E=$(port_fragen "Port des öffentlichen Formulars$zusatz" "${vorgabe:-$((PORT_I + 1))}" "$PORT_I")

  if [ "$MODUS" = proxy ]; then
    BIND_I=${INTERN_BIND:-127.0.0.1}; BIND_E=${EXTERN_BIND:-127.0.0.1}
    # Der Proxy kommt aus dem Subnetz seines Docker-Netzes – nur ihm wird X-Forwarded-For geglaubt
    VERTRAUT=$(netz_subnetze "$NETZ")
  else
    BIND_I=${INTERN_BIND:-0.0.0.0}; BIND_E=${EXTERN_BIND:-0.0.0.0}
    if [ "$(env_get DEPLOY_MODE)" = proxy ]; then vorgabe=${TRUSTED_PROXIES:-}; else vorgabe=${TRUSTED_PROXIES-$(env_get TRUSTED_PROXIES)}; fi
    VERTRAUT=$(ask "IP des Reverse Proxys auf einem anderen Rechner (leer = keiner)" "$vorgabe")
  fi
  [[ "$VERTRAUT" =~ ^[0-9a-fA-F:./,\ ]*$ ]] || die "IP des Proxys: nur Adressen/Netze, mit Komma getrennt (z. B. 10.0.0.5 oder 172.18.0.0/16)"
}
betrieb_schreiben() {
  env_set DEPLOY_MODE "$MODUS"
  env_set PROXY_NETWORK "$NETZ"
  env_set INTERN_PORT "$PORT_I"
  env_set EXTERN_PORT "$PORT_E"
  env_set INTERN_BIND "$BIND_I"
  env_set EXTERN_BIND "$BIND_E"
  env_set TRUSTED_PROXIES "$VERTRAUT"
  # COMPOSE_FILE ergibt sich aus der Betriebsart – nicht von Hand pflegen
  if [ "$MODUS" = proxy ]; then env_set COMPOSE_FILE "docker-compose.yml:deploy/compose.proxy.yml"; else env_del COMPOSE_FILE; fi
}
host_von() { local h=${1#*://}; h=${h%%/*}; echo "${h%%:*}"; }
proxy_hinweis() {
  local hi he; hi=$(host_von "$(env_get APP_URL)"); he=$(host_von "$(env_get EXTERN_URL)")
  if [ "$(env_get DEPLOY_MODE)" = proxy ]; then
    echo "  Proxy:        Im Reverse Proxy zwei Proxy Hosts anlegen (Schema http, SSL-Zertifikat, Force SSL, HSTS):"
    echo "                ${B}$he${N} -> $(projektname)-extern:8080   (öffentlich)"
    echo "                ${B}$hi${N} -> $(projektname)-intern:8080   (${Y}nur Firmennetz: Access List!${N})"
  else
    echo "  Proxy:        Im Reverse Proxy (z. B. Nginx Proxy Manager) zwei Proxy Hosts anlegen, SSL-Zertifikat zuweisen:"
    echo "                ${B}$he${N} -> http://$(primaer_ip):$(env_get EXTERN_PORT)   (öffentlich)"
    echo "                ${B}$hi${N} -> http://$(primaer_ip):$(env_get INTERN_PORT)   (${Y}nur Firmennetz: Access List!${N})"
    [ -n "$(env_get TRUSTED_PROXIES)" ] || echo "                Echte Client-IPs im internen Bereich: IP des Proxys mit ./deploy.sh config eintragen."
  fi
  echo "                Beim Proxy Host des Formulars das Zugriffsprotokoll abschalten (Anonymität), siehe README."
}
laeuft() { [ -n "$(compose ps -q --status running "$1" 2>/dev/null)" ]; }
db_starten() {
  laeuft db && return 0
  daten_ordner   # nie mit leerem Ordner starten, solange die Daten noch im alten Volume liegen
  compose up -d --wait db >/dev/null || die "Datenbank startet nicht (docker compose logs db)."
}
url_intern() { echo "http://127.0.0.1:$(env_get INTERN_PORT)"; }
url_extern() { echo "http://127.0.0.1:$(env_get EXTERN_PORT)"; }
http_code() {
  if command -v curl >/dev/null; then curl --noproxy '*' -s -o /dev/null -w '%{http_code}' "$1" 2>/dev/null || true
  else echo "?"; fi
}
antwortet() {  # beide Bereiche erreichbar? bis zu 60 s warten
  local i e
  command -v curl >/dev/null || { laeuft intern && laeuft extern; return; }
  for _ in $(seq 1 30); do
    i=$(http_code "$(url_intern)/login"); e=$(http_code "$(url_extern)/")
    [ "$i" = 200 ] && [ "$e" = 200 ] && return 0
    sleep 2
  done
  return 1
}

# --- Schlüssel für die Inhalte ---------------------------------------------------
# X25519-Schlüsselpaar mit openssl – entspricht libsodium crypto_box (privat: 32 Byte, öffentlich: 32 Byte)
inhalt_schluessel_erzeugen() {
  command -v openssl >/dev/null || die "openssl fehlt (sudo apt install openssl)."
  local pem; pem=$(openssl genpkey -algorithm X25519 2>/dev/null) || die "openssl kann keine X25519-Schlüssel erzeugen (zu alt?)."
  INHALT_SK=$(printf '%s\n' "$pem" | openssl pkey -outform DER 2>/dev/null | tail -c 32 | base64 | tr -d '\n')
  INHALT_PK=$(printf '%s\n' "$pem" | openssl pkey -pubout -outform DER 2>/dev/null | tail -c 32 | base64 | tr -d '\n')
  pem=""
  [ "${#INHALT_SK}" -eq 44 ] && [ "${#INHALT_PK}" -eq 44 ] || die "Schlüssel konnte nicht erzeugt werden."
}

# --- Sicherung ------------------------------------------------------------------
daten_dir() { local d; d=$(env_get DATEN_DIR); echo "${d:-./daten}"; }
# Datenbankordner anlegen; eine ältere Installation mit Docker-Volume einmalig dorthin umziehen.
daten_ordner() {
  local dir abs vol rc=0
  dir=$(daten_dir)
  mkdir -p "$dir/postgres" && chmod 700 "$dir" || die "Datenordner $dir lässt sich nicht anlegen."
  vol="$(projektname)_db-data"
  "${DOCKER[@]}" volume inspect "$vol" >/dev/null 2>&1 || return 0
  abs=$(cd "$dir/postgres" && pwd)
  # Schon Daten im Ordner? Dann nichts tun (geprüft im Container – der Ordner gehört dem Datenbank-Benutzer).
  "${DOCKER[@]}" run --rm --network none -v "$abs":/nach postgres:17-alpine sh -c '[ -z "$(ls -A /nach)" ]' >/dev/null 2>&1 || return 0
  step "Datenbank in den Projektordner umziehen"
  compose stop >/dev/null 2>&1 || true
  "${DOCKER[@]}" run --rm --network none -v "$vol":/von:ro -v "$abs":/nach postgres:17-alpine \
    sh -c '[ -z "$(ls -A /nach)" ] && cp -a /von/. /nach/' || rc=$?
  [ $rc -eq 0 ] || die "Umzug der Datenbank fehlgeschlagen. Die Daten liegen unverändert im Docker-Volume $vol."
  ok "Datenbank nach $dir/postgres kopiert"
  ok "Das alte Docker-Volume bleibt als Reserve – nach erfolgreicher Prüfung entfernen: docker volume rm $vol"
}

# Der Dienst „sicherung“ schreibt in den Sicherungsordner – als dessen Besitzer, damit die Dateien hier lesbar bleiben
sicherung_vorbereiten() {
  local dir; dir=$(backup_dir)
  backup_ordner || die "Sicherungsordner $dir lässt sich nicht anlegen."
  env_set SICHERUNG_UID "$(stat -c %u "$dir")"
  env_set SICHERUNG_GID "$(stat -c %g "$dir")"
  env_set SICHERUNG_PRAEFIX "$(projektname)"
}
backup_dir() { local d; d=$(env_get BACKUP_DIR); echo "${d:-./backups}"; }
backup_ordner() { local dir; dir=$(backup_dir); mkdir -p "$dir" && chmod 700 "$dir"; }
schluessel_liste() { env_get BACKUP_SCHLUESSEL | tr ',' ' '; }
verschluesseln() {  # stdin -> stdout, an alle Schlüssel aus BACKUP_SCHLUESSEL
  local args=() k
  for k in $(schluessel_liste); do args+=(-r "$k"); done
  age "${args[@]}"
}
backup_anlegen() {  # backup_anlegen "notiz" -> legt Datei an, gibt Pfad aus
  local dir notiz datei
  dir=$(backup_dir)
  backup_ordner || return 1
  notiz=$(printf '%s' "${1:-manuell}" | tr -cs 'A-Za-z0-9._-' '-' | sed 's/^-*//; s/-*$//' | cut -c1-40)
  datei="$dir/$(projektname)_$(date +%F_%H%M%S)${notiz:+_$notiz}.sql.gz"
  if [ -n "$(schluessel_liste)" ]; then
    command -v age >/dev/null || { echo "  age fehlt: sudo apt install age (oder BACKUP_SCHLUESSEL leeren)" >&2; return 1; }
    datei+=".age"
  fi
  db_starten
  # Zugangsdaten aus dem db-Container, damit sie nicht in der Prozessliste stehen.
  # awk schlägt fehl, wenn der Dump nicht vollständig ist (Prüfung vor dem Verschlüsseln).
  if ( set -o pipefail; umask 077
       compose exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" --clean --if-exists --no-owner' \
         | awk '{ print } /PostgreSQL database dump complete/ { ok = 1 } END { exit ok ? 0 : 3 }' \
         | gzip \
         | if [[ "$datei" == *.age ]]; then verschluesseln; else cat; fi > "$datei" ) && [ -s "$datei" ]; then
    chmod 600 "$datei"
    echo "$datei"
  else
    rm -f "$datei"
    return 1
  fi
}
backups_aufraeumen() {  # die Sicherungen vor Updates rotieren (tägliche: Dienst „sicherung“, Anzahl in der Oberfläche)
  local keep dir
  keep=$(env_get BACKUP_KEEP); keep=${keep:-14}
  dir=$(backup_dir)
  [ -d "$dir" ] || return 0
  { ls -1t "$dir/$(projektname)"_[0-9][0-9][0-9][0-9]-*_vor-Update.sql.gz "$dir/$(projektname)"_[0-9][0-9][0-9][0-9]-*_vor-Update.sql.gz.age 2>/dev/null || true; } \
    | tail -n +"$((keep + 1))" | while read -r f; do rm -f "$f"; done
  # (ls endet mit Fehler, wenn ein Muster nichts findet – mit pipefail würde das Skript sonst abbrechen)
}

# =============================================================================
erstinstallation() {
  step "Erstinstallation – Einstellungen"
  echo "  Keine .env gefunden. Die wichtigsten Einstellungen werden jetzt abgefragt,"
  echo "  alles andere steht in .env und kann später geändert werden (danach ./deploy.sh)."
  echo

  local projekt name url_i url_e mail domain
  projekt=$(ask "Projektname (eindeutig auf diesem Server)" "${COMPOSE_PROJECT_NAME:-$(basename "$PWD" | tr 'A-Z' 'a-z' | tr -c 'a-z0-9_\n-' '-')}")
  [[ "$projekt" =~ ^[a-z0-9][a-z0-9_-]*$ ]] || die "Projektname: nur Kleinbuchstaben, Ziffern, - und _."
  if compose ls -a --format json 2>/dev/null | grep -q "\"Name\":\"$projekt\""; then
    die "Es gibt bereits ein Compose-Projekt '$projekt' auf diesem Server. Anderen Namen wählen."
  fi

  betrieb_fragen
  domain=$(hostname -d 2>/dev/null || true); [[ "$domain" == *.* ]] || domain=example.com
  name=$(ask "Name des Portals (Kopfzeile)" "${APP_NAME:-Beschwerdeportal}")
  url_e=$(ask "Adresse des öffentlichen Formulars" "${EXTERN_URL:-https://beschwerde.$domain}")
  url_i=$(ask "Adresse des internen Bereichs (Betriebsrat)" "${APP_URL:-https://beschwerde-intern.$domain}")
  url_e=${url_e%/}; url_i=${url_i%/}
  [[ "$url_e" =~ ^https?://[^/[:space:]]+$ && "$url_i" =~ ^https?://[^/[:space:]]+$ ]] || die "Adresse: http(s)://name[:port], ohne Pfad"
  [[ "$url_i" == https://* ]] || warn "Ohne https:// wird das Sitzungs-Cookie auch unverschlüsselt übertragen – nur für Tests."
  ADMIN_LOGIN=$(ask "E-Mail des ersten Administrators" "${ADMIN_EMAIL:-admin@$domain}")
  [[ "$ADMIN_LOGIN" == ?*@?*.?* ]] || die "E-Mail ungültig: $ADMIN_LOGIN"
  mail=$(ask "Zentraler Mailserver für Benachrichtigungen (leer = keine Mails)" "${MAIL_HOST:-}")

  cp .env.example .env
  chmod 600 .env
  trap 'rm -f .env; echo "  (unvollständige .env entfernt – einfach erneut starten)" >&2' EXIT
  env_set COMPOSE_PROJECT_NAME "$projekt"
  env_set APP_ENV prod
  betrieb_schreiben
  env_set APP_NAME "$name"
  env_set APP_URL "$url_i"
  env_set EXTERN_URL "$url_e"
  env_set DB_PASSWORD "$(random 32)"
  env_set DB_INTERN_PASSWORD "$(random 32)"
  env_set DB_EXTERN_PASSWORD "$(random 32)"
  inhalt_schluessel_erzeugen
  env_set INHALT_SCHLUESSEL "$INHALT_SK"
  env_set INHALT_OEFFENTLICH "$INHALT_PK"
  env_set APP_KEY "$(random 48)"
  env_set MAIL_HOST "$mail"
  if [ -n "$mail" ]; then
    local from user pw="" port
    port=$(ask "Port des Mailservers" "${MAIL_PORT:-25}")
    env_set MAIL_PORT "$port"
    env_set MAIL_SICHERHEIT "$(ask "Verschlüsselung (auto/starttls/ssl/keine)" "${MAIL_SICHERHEIT:-$([ "$port" = 465 ] && echo ssl || echo auto)}")"
    from=$(ask "Absenderadresse" "${MAIL_FROM:-beschwerdeportal@$domain}")
    [[ "$from" == ?*@?*.?* ]] || die "Absenderadresse ungültig: $from"
    env_set MAIL_FROM "$from"
    user=$(ask "Benutzer am Mailserver (leer = ohne Anmeldung)" "${MAIL_USER:-}")
    if [ -n "$user" ]; then
      if interaktiv; then read -r -s -p "  Passwort für $user (wird nicht angezeigt): " pw </dev/tty; echo
      else pw=${MAIL_PASSWORD:-}; fi
    fi
    env_set MAIL_USER "$user"
    # In einfachen Anführungszeichen: Compose deutet sonst $ im Passwort als Variable
    [[ "$pw" != *"'"* ]] || die "Das Mail-Passwort darf kein ' enthalten – bitte später direkt in .env eintragen."
    local q="'"
    env_set MAIL_PASSWORD "${pw:+$q$pw$q}"
  fi
  ok ".env angelegt (Passwörter und Schlüssel zufällig, Datei nur für den Besitzer lesbar)"
  trap - EXIT
}

# Privaten Schlüssel einmal zeigen: ohne ihn sind die Beschwerden nach einem Serververlust nicht lesbar
schluessel_zeigen() {
  echo
  echo "  ${Y}Schlüssel für die Inhalte der Beschwerden (steht in .env als INHALT_SCHLUESSEL):${N}"
  echo
  echo "      ${B}$(env_get INHALT_SCHLUESSEL)${N}"
  echo
  echo "  Zusätzlich im Passwort-Manager (z. B. Bitwarden) oder ausgedruckt im Tresor ablegen."
  echo "  ${R}Geht die .env verloren, sind alle Beschwerden – auch in den Sicherungen – unlesbar.${N}"
  if interaktiv; then
    local a=""
    read -r -p "  Schlüssel sicher abgelegt? Zum Bestätigen GESICHERT eingeben (Enter = später): " a </dev/tty
    [ "$a" = GESICHERT ] && { clear 2>/dev/null || true; ok "Danke – der Schlüssel bleibt in .env."; }
  fi
}

# Einstellungen, die in neueren Versionen dazugekommen sind, mit Standardwert ergänzen
env_ergaenzen() {
  local key val neu=()
  while IFS='=' read -r key val; do
    [[ "$key" =~ ^[A-Z_][A-Z0-9_]*$ ]] || continue
    # Projektname nie nachträglich setzen (Container- und Netznamen hängen daran)
    [ "$key" = COMPOSE_PROJECT_NAME ] && continue
    grep -qE "^$key=" .env && continue
    [[ "$key" =~ PASSWORD|SCHLUESSEL|OEFFENTLICH ]] && val=""
    printf '%s=%s\n' "$key" "$val" >> .env
    neu+=("$key")
  done < .env.example
  [ ${#neu[@]} -eq 0 ] || ok "Neue Einstellungen mit Standardwert ergänzt: ${neu[*]}"
  local k
  for k in DB_INTERN_PASSWORD DB_EXTERN_PASSWORD APP_KEY; do
    [ -n "$(env_get $k)" ] || { env_set $k "$(random 32)"; ok "$k angelegt"; }
  done
  [ -n "$(env_get INHALT_SCHLUESSEL)" ] && [ -n "$(env_get INHALT_OEFFENTLICH)" ] \
    || die "INHALT_SCHLUESSEL/INHALT_OEFFENTLICH fehlen in .env. Bitte aus dem Passwort-Manager eintragen – ein neuer Schlüssel würde alle Beschwerden unlesbar machen."
}

git_update() {
  $GIT_PULL || return 0
  [ -d .git ] && command -v git >/dev/null || { warn "Kein Git-Checkout – Code-Update übersprungen."; return 0; }
  if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    warn "Lokale Änderungen im Projektordner – Git-Update übersprungen (git status)."
    return 0
  fi
  git rev-parse --abbrev-ref '@{u}' >/dev/null 2>&1 || { warn "Kein Upstream-Branch – Git-Update übersprungen."; return 0; }
  local vorher nachher skript
  vorher=$(git rev-parse --short HEAD)
  skript=$(git hash-object deploy.sh)
  git pull --ff-only --quiet || die "git pull fehlgeschlagen (lokaler Stand weicht ab?). Sicherung liegt in $(backup_dir)."
  nachher=$(git rev-parse --short HEAD)
  if [ "$vorher" = "$nachher" ]; then ok "Code ist aktuell ($nachher)"; return 0; fi
  ok "Code aktualisiert: $vorher -> $nachher"
  git --no-pager log --oneline --no-decorate "$vorher..$nachher" | head -n 10 | sed 's/^/      /'
  if [ "$skript" != "$(git hash-object deploy.sh)" ]; then
    ok "deploy.sh wurde aktualisiert – neue Version übernimmt"
    local opts=(--no-pull)
    export DEPLOY_BACKUP_DONE=1
    $ASSUME_YES && opts+=(--yes); $BUILD || opts+=(--no-build); $PRUNE || opts+=(--no-prune)
    exec bash ./deploy.sh "${opts[@]}"
  fi
}

# Container mit den Einstellungen aus .env (neu) starten
starten() {
  # Ab hier gilt nur .env: Umgebungsvariablen waren nur Vorgaben für die Fragen.
  while IFS='=' read -r key _; do [[ "$key" =~ ^[A-Z_][A-Z0-9_]*$ ]] && unset "$key"; done < .env
  if [ "$(env_get DEPLOY_MODE)" = proxy ]; then
    "${DOCKER[@]}" network inspect "$(env_get PROXY_NETWORK)" >/dev/null 2>&1 \
      || die "Das Docker-Netz '$(env_get PROXY_NETWORK)' des Reverse Proxys gibt es nicht (mehr) – ./deploy.sh config"
  fi
  compose config -q || die "Konfiguration ungültig (siehe Meldung oben, ./deploy.sh config)."
  if $BUILD; then
    compose build --pull >/dev/null 2>&1 || compose build || die "Bauen fehlgeschlagen."
    ok "Images gebaut (intern, extern)"
  fi
  mkdir -p inhalte
  daten_ordner
  sicherung_vorbereiten
  compose up -d --remove-orphans --wait intern extern worker sicherung \
    || { compose ps -a; compose logs --tail 30 migrate 2>/dev/null || true; die "Nicht alle Dienste laufen (./deploy.sh logs)."; }
  ok "Container laufen, Datenbank eingerichtet"
  antwortet || die "Die Anwendung antwortet nicht auf $(url_intern)/login bzw. $(url_extern)/ (./deploy.sh logs)."
  ok "Interner Bereich und Formular antworten"
}

admin_anlegen() {  # admin_anlegen email -> zeigt Passwort einmal an
  local pw; pw=$(random 16)
  compose exec -T intern php bin/create-admin.php "$1" "$pw" >/dev/null || die "Anlegen des Administrators fehlgeschlagen."
  ADMIN_PW=$pw
}

deploy() {
  step "Voraussetzungen prüfen"
  docker_pruefen
  [ -f .env.example ] || die ".env.example fehlt – ist das der Projektordner?"

  local erstmal=false
  if [ -f .env ]; then
    step "Bestehende Installation – Update"
    ok "Projekt: $(projektname) · Einstellungen aus .env bleiben erhalten"
    if [ -n "${DEPLOY_BACKUP_DONE:-}" ]; then
      ok "Sicherung wurde eben angelegt"
    elif $BACKUP && [ -n "$(compose ps -aq db 2>/dev/null)" ]; then
      local f
      f=$(backup_anlegen "vor Update") || die "Sicherung fehlgeschlagen – Update abgebrochen (docker compose logs db, oder --no-backup)."
      ok "Datenbank gesichert: $f ($(du -h "$f" | cut -f1))"
    elif ! $BACKUP; then
      warn "Ohne Sicherung (--no-backup)"
    fi
    step "Code aktualisieren"
    git_update
    env_ergaenzen
  else
    erstinstallation
    erstmal=true
  fi

  step "Bauen und starten"
  starten

  ADMIN_PW=""
  if $erstmal; then
    admin_anlegen "$ADMIN_LOGIN"
    ok "Administrator angelegt"
  fi

  step "Aufräumen"
  if $PRUNE; then
    # Nur Abfall: unbenutzte, unbenannte Images (alte Versionen) und Build-Cache älter als 7 Tage.
    local img cache
    img=$("${DOCKER[@]}" image prune -f 2>/dev/null | sed -n 's/^Total reclaimed space: //p' || true)
    cache=$("${DOCKER[@]}" builder prune -f --filter until=168h 2>/dev/null | sed -n 's/^Total:[[:space:]]*//p' || true)
    backups_aufraeumen
    ok "Alte Images entfernt (${img:-0B}), Build-Cache älter als 7 Tage (${cache:-0B})"
  else
    ok "Übersprungen (--no-prune)"
  fi

  step "Fertig"
  echo "  Formular:     ${B}$(env_get EXTERN_URL)${N}   (lokal: $(url_extern))"
  echo "  Intern:       ${B}$(env_get APP_URL)${N}   (lokal: $(url_intern))"
  proxy_hinweis
  if [ -n "$ADMIN_PW" ]; then
    echo "  Anmeldung:    ${B}$ADMIN_LOGIN${N} / ${B}$ADMIN_PW${N}"
    echo "                ${Y}Jetzt notieren – das Passwort wird nicht gespeichert. Nach der ersten Anmeldung unter „Mein Konto“ ändern.${N}"
  fi
  [ -n "$(env_get MAIL_HOST)" ] || echo "  Mails:        ${Y}aus${N} (MAIL_HOST in .env setzen, dann ./deploy.sh) – Einladungen dann als Link"
  echo "  Datenbank:    $(daten_dir)/postgres"
  echo "  Sicherungen:  $(backup_dir)   (täglich, einstellbar unter Einstellungen › Sicherungen)"
  if [ -n "$(schluessel_liste)" ]; then echo "                verschlüsselt (age)"
  else echo "                ${Y}unverschlüsselt – einrichten mit ./deploy.sh schluessel${N}"; fi
  echo "  Update:       ./deploy.sh"
  $erstmal && schluessel_zeigen
  return 0
}

# Einstellungen nachträglich ändern
konfigurieren() {
  docker_pruefen
  installiert
  step "Einstellungen ändern"
  echo "  Enter übernimmt den aktuellen Wert in [Klammern]."
  echo
  local name url_i url_e
  betrieb_fragen
  name=$(ask "Name des Portals (Kopfzeile)" "${APP_NAME:-$(env_get APP_NAME)}")
  url_e=$(ask "Adresse des öffentlichen Formulars" "${EXTERN_URL:-$(env_get EXTERN_URL)}")
  url_i=$(ask "Adresse des internen Bereichs" "${APP_URL:-$(env_get APP_URL)}")
  url_e=${url_e%/}; url_i=${url_i%/}
  [[ "$url_e" =~ ^https?://[^/[:space:]]+$ && "$url_i" =~ ^https?://[^/[:space:]]+$ ]] || die "Adresse: http(s)://name[:port], ohne Pfad"
  betrieb_schreiben
  env_set APP_NAME "$name"
  env_set APP_URL "$url_i"
  env_set EXTERN_URL "$url_e"
  ok ".env gespeichert"
  echo
  if confirm "Jetzt übernehmen (Container neu starten, ohne Update)?"; then
    BUILD=false
    step "Neu starten"
    starten
    step "Fertig"
    proxy_hinweis
  else
    ok "Übernehmen mit: ./deploy.sh"
  fi
}

restore() {
  local datei="${ARGS[0]:-}"
  [ -n "$datei" ] && [ -f "$datei" ] || die "Aufruf: ./deploy.sh restore backups/$(projektname)_….sql.gz(.age)"
  docker_pruefen
  installiert
  local geheim=""
  entpacken() { if [ -n "$geheim" ]; then age -d -i <(printf '%s\n' "$geheim") "$datei" | gzip -dc; else gzip -dc "$datei"; fi; }
  if [[ "$datei" == *.age ]]; then
    command -v age >/dev/null || die "Zum Entschlüsseln wird age auf dem Server gebraucht: sudo apt install age"
    if [ -n "${BACKUP_PRIVAT:-}" ] && [ -f "$BACKUP_PRIVAT" ]; then
      geheim=$(grep -m1 '^AGE-SECRET-KEY-' "$BACKUP_PRIVAT")
    elif [ -t 0 ]; then
      read -r -s -p "  Privaten Schlüssel einfügen (AGE-SECRET-KEY-…, wird nicht angezeigt): " geheim </dev/tty; echo
    fi
    [[ "$geheim" == AGE-SECRET-KEY-* ]] || die "Kein privater Schlüssel (einfügen oder BACKUP_PRIVAT=/pfad/zur/schluesseldatei)."
  fi
  ( set +o pipefail; entpacken | head -c 4000 | grep -q 'PostgreSQL database dump' ) 2>/dev/null \
    || die "$datei lässt sich nicht lesen (falscher Schlüssel oder beschädigte Datei)."
  echo
  warn "Die aktuelle Datenbank wird durch ${B}$datei${N} ersetzt."
  warn "Die Beschwerden darin sind nur mit dem INHALT_SCHLUESSEL lesbar, der damals galt."
  local a=""
  if $ASSUME_YES; then a=JA; elif [ -t 0 ]; then read -r -p "  Zum Bestätigen JA eingeben: " a </dev/tty; fi
  [ "$a" = JA ] || die "Abgebrochen."
  local f
  f=$(backup_anlegen "vor Wiederherstellung") || die "Sicherung des aktuellen Stands fehlgeschlagen – abgebrochen."
  ok "Aktueller Stand gesichert: $f"
  compose stop intern extern worker sicherung >/dev/null
  ( set -o pipefail; entpacken | compose exec -T db sh -c 'psql -q -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"' >/dev/null ) \
    || { compose up -d intern extern worker sicherung >/dev/null; die "Wiederherstellung fehlgeschlagen. Vorheriger Stand: $f"; }
  geheim=""
  # migrate gleicht Rollen und Rechte wieder ab
  compose up -d --wait --force-recreate migrate intern extern worker sicherung >/dev/null 2>&1 || true
  antwortet && ok "Wiederhergestellt, Anwendung antwortet" || warn "Wiederhergestellt, aber die Anwendung antwortet nicht (./deploy.sh logs)."
}

# Sicherungen verschlüsseln: Schlüssel eintragen bzw. erzeugen, vorhandene Sicherungen umwandeln
schluessel() {
  docker_pruefen
  installiert
  command -v age >/dev/null || die "age fehlt: sudo apt install age"
  local pub="${ARGS[*]:-}" alt f; alt=$(env_get BACKUP_SCHLUESSEL)
  step "Verschlüsselte Sicherungen"
  if [ -n "$alt" ] && [ -z "$pub" ]; then
    ok "Sicherungen werden bereits verschlüsselt für: $alt"
    confirm "Neues Schlüsselpaar erzeugen und den bisherigen Schlüssel ersetzen?" || { alte_verschluesseln; return 0; }
  fi
  if [ -n "$pub" ]; then
    local k
    for k in ${pub//,/ }; do [[ "$k" =~ ^age1[0-9a-z]{58}$ ]] || die "Kein öffentlicher age-Schlüssel: $k (beginnt mit age1…)"; done
  else
    local paar geheim
    paar=$(age-keygen 2>/dev/null)
    geheim=$(printf '%s\n' "$paar" | grep -m1 '^AGE-SECRET-KEY-')
    pub=$(printf '%s\n' "$paar" | sed -n 's/^# public key: //p')
    [ -n "$geheim" ] && [ -n "$pub" ] || die "Schlüssel konnte nicht erzeugt werden."
    echo
    echo "  ${Y}Privater Schlüssel für die Sicherungen – nur jetzt sichtbar, wird NICHT auf dem Server gespeichert:${N}"
    echo
    echo "      ${B}$geheim${N}"
    echo
    echo "  Im Passwort-Manager und am besten zusätzlich ausgedruckt im Tresor ablegen."
    echo "  ${R}Ohne diesen Schlüssel lassen sich die Sicherungen nicht mehr zurückspielen.${N}"
    geheim=""; paar=""
    if interaktiv; then
      local a=""
      read -r -p "  Schlüssel sicher abgelegt? Zum Bestätigen GESICHERT eingeben: " a </dev/tty
      [ "$a" = GESICHERT ] || die "Abgebrochen – nichts geändert."
      clear 2>/dev/null || true
    fi
  fi
  env_set BACKUP_SCHLUESSEL "$pub"
  ok "Neue Sicherungen werden verschlüsselt für: $pub"
  alte_verschluesseln
  f=$(backup_anlegen "nach Schluesselwechsel") && ok "Probe-Sicherung verschlüsselt: $f" || die "Probe-Sicherung fehlgeschlagen."
}
alte_verschluesseln() {  # vorhandene unverschlüsselte Sicherungen dieser Instanz umwandeln
  local dir n=0 f liste; dir=$(backup_dir)
  [ -d "$dir" ] || return 0
  liste=$(find "$dir" -maxdepth 1 -type f -name "$(projektname)_*.sql.gz" | sort)
  [ -n "$liste" ] || return 0
  confirm "$(printf '%s\n' "$liste" | wc -l) unverschlüsselte Sicherung(en) jetzt verschlüsseln (die Originale werden gelöscht)?" || return 0
  while read -r f; do
    if ( set -o pipefail; umask 077; verschluesseln < "$f" > "$f.age" ) && [ -s "$f.age" ]; then
      touch -r "$f" "$f.age"
      if command -v shred >/dev/null; then shred -u "$f"; else rm -f "$f"; fi
      n=$((n + 1))
    else
      rm -f "$f.age"; warn "Nicht verschlüsselt: $f"
    fi
  done <<< "$liste"
  ok "$n Sicherung(en) verschlüsselt"
}

admin() {
  docker_pruefen
  installiert
  laeuft intern || die "Der interne Bereich läuft nicht (./deploy.sh)."
  local login
  login=$(ask "E-Mail des Kontos" "${ARGS[0]:-}")
  [[ "$login" == ?*@?*.?* ]] || die "E-Mail fehlt oder ist ungültig."
  admin_anlegen "$login"
  ok "Administrator ${B}$login${N} / ${B}$ADMIN_PW${N} – jetzt notieren, wird nicht gespeichert."
  echo "  (Bestand das Konto schon, ist das jetzt sein neues Passwort; andere Sitzungen werden beendet.)"
}

mail_test() {
  docker_pruefen
  installiert
  laeuft intern || die "Der interne Bereich läuft nicht (./deploy.sh)."
  [ -n "${ARGS[0]:-}" ] || die "Aufruf: ./deploy.sh mail-test adresse@example.com"
  compose exec -T intern php bin/mail-test.php "${ARGS[0]}"
}

# Übernahme aus dem alten Portal: Dump in eine eigene Datenbank laden, übernehmen, wieder löschen
importieren() {
  local dump="${ARGS[0]:-}" probe=""
  [[ " ${ARGS[*]:-} " == *" --probe "* ]] && probe="--probe"
  [ -n "$dump" ] && [ "$dump" != "--probe" ] && [ -f "$dump" ] || die "Aufruf: ./deploy.sh import /pfad/zum/alten-dump.sql [--probe]  (siehe README)"
  docker_pruefen
  installiert
  [ -f import/properties.php ] || [ -f import/entschluesseln.php ] \
    || warn "import/properties.php fehlt – nötig, wenn die alten Beschwerdetexte verschlüsselt sind (siehe README)."
  laeuft intern || die "Das Portal läuft nicht – zuerst ./deploy.sh"
  step "Übernahme aus dem alten Beschwerdeportal${probe:+ (Probe)}"
  if [ -z "$probe" ]; then
    local f; f=$(backup_anlegen "vor Import") || die "Sicherung fehlgeschlagen – abgebrochen."
    ok "Aktueller Stand gesichert: $f"
  fi
  local sql='psql -q -U "$POSTGRES_USER" -d postgres'
  compose exec -T db sh -c "$sql -c 'DROP DATABASE IF EXISTS alt_import' -c 'CREATE DATABASE alt_import'" >/dev/null \
    || die "Hilfsdatenbank alt_import lässt sich nicht anlegen."
  aufraeumen_import() { compose exec -T db sh -c 'psql -q -U "$POSTGRES_USER" -d postgres -c "DROP DATABASE IF EXISTS alt_import"' >/dev/null 2>&1 || true; }
  trap aufraeumen_import EXIT
  local auspacken=cat
  [[ "$dump" == *.gz ]] && auspacken="gzip -dc"
  if $auspacken "$dump" | head -c 5 | grep -q '^PGDMP'; then
    $auspacken "$dump" | compose exec -T db sh -c 'pg_restore --no-owner --no-acl -U "$POSTGRES_USER" -d alt_import' 2>/dev/null || true
  else
    # Rollen/Eigentümer des alten Servers gibt es hier nicht – diese Fehler sind unkritisch
    $auspacken "$dump" | grep -vE '^(ALTER .* OWNER TO|GRANT |REVOKE |CREATE ROLE|ALTER ROLE)' \
      | compose exec -T db sh -c 'psql -q -U "$POSTGRES_USER" -d alt_import' >/dev/null 2>&1 || true
  fi
  ok "Alter Datenbestand geladen"
  mkdir -p import
  compose run --rm --no-deps -T -v "$PWD/import:/import:ro" -e ALT_DB=alt_import migrate php bin/import-alt.php $probe \
    || die "Übernahme fehlgeschlagen – es wurde nichts geändert."
  aufraeumen_import; trap - EXIT
  [ -n "$probe" ] && { ok "Probe erfolgreich – übernehmen mit: ./deploy.sh import $dump"; return 0; }
  ok "Übernahme abgeschlossen. Bisherige Mitglieder melden sich mit ihrem alten Passwort an."
  echo "  Bitte import/properties.php jetzt löschen (enthält den alten Schlüssel): rm -rf import"
}

# --- Checkmk ------------------------------------------------------------------------
# Local Check: jede Zeile „Status "Dienst" Messwerte Text“. Der Agent ruft das im Hintergrund alle
# 5 Minuten auf (Unterordner local/300). Gibt nur Zustände und Zahlen aus, keine Inhalte.
checkmk_name() { local p; p=$(projektname); [ "$p" = beschwerdeportal ] && echo "Beschwerdeportal" || echo "Beschwerdeportal $p"; }
checkmk_web() {
  local name=$1 dienst=$2 container=$3 pfad=$4 text=$5 antwort code zeit
  if [[ "$fehlt" == *"$container"* ]]; then echo "2 \"$name $dienst\" - $text: Container läuft nicht"; return 0; fi
  antwort=$(compose exec -T "$container" curl -s -o /dev/null -m 10 -w '%{http_code} %{time_total}' "http://127.0.0.1:8080$pfad" 2>/dev/null || true)
  code=${antwort%% *}; zeit=$(awk -v t="${antwort##* }" 'BEGIN{printf "%.3f", t+0}')
  if [ "$code" = 200 ]; then
    echo "$(awk -v t="$zeit" 'BEGIN{print (t>5)?1:0}') \"$name $dienst\" antwortzeit=$zeit;5;10 $text antwortet in $zeit s"
  else
    echo "2 \"$name $dienst\" antwortzeit=$zeit;5;10 $text antwortet nicht (HTTP ${code:-–})"
  fi
}
checkmk_ausgeben() {
  local name dienst status fehlt="" alter stufen warn crit neueste
  name=$(checkmk_name)
  if [ ! -f .env ] || ! docker info >/dev/null 2>&1; then
    echo "2 \"$name Container\" - Docker läuft nicht oder keine Installation in $PWD"; return 0
  fi
  for dienst in db intern extern worker sicherung; do
    status=$(docker inspect -f '{{.State.Status}} {{if .State.Health}}{{.State.Health.Status}}{{end}}' "$(compose ps -aq "$dienst" 2>/dev/null | head -n1)" 2>/dev/null || true)
    [[ "$status" == running* && "$status" != *unhealthy ]] || fehlt+="${fehlt:+, }$dienst: ${status:-fehlt}"
  done
  if [ -n "$fehlt" ]; then echo "2 \"$name Container\" - $fehlt"; else echo "0 \"$name Container\" - intern, extern, worker, sicherung und Datenbank laufen"; fi

  stufen=$(env_get CHECKMK_SICHERUNG_STUNDEN); stufen=${stufen:-30;72}
  warn=${stufen%%;*}; crit=${stufen##*;}
  [[ "$warn" =~ ^[0-9]+$ && "$crit" =~ ^[0-9]+$ ]] || { warn=30; crit=72; }
  neueste=$(find "$(backup_dir)" -maxdepth 1 -type f \( -name "$(projektname)_*.sql.gz" -o -name "$(projektname)_*.sql.gz.age" \) -printf '%T@ %f\n' 2>/dev/null | sort -rn | head -n1 || true)  # Ordner fehlt evtl. noch
  if [ -z "$neueste" ]; then
    echo "2 \"$name Sicherung\" - keine Sicherung gefunden – täglich sichern, siehe README"
  else
    alter=$(( ($(date +%s) - ${neueste%%.*}) / 3600 ))
    status=0; [ "$alter" -ge "$warn" ] && status=1; [ "$alter" -ge "$crit" ] && status=2
    echo "$status \"$name Sicherung\" alter=$alter;$warn;$crit letzte Sicherung vor $alter h ($([[ "$neueste" == *.age ]] && echo verschlüsselt || echo unverschlüsselt))"
  fi

  # Web und Formular: Seite direkt im Container abrufen (ohne Sitzung; extern ohne Zugriffsprotokoll).
  # /datenschutz liest Logo/Farbe aus der Datenbank, /login prüft PHP und Sitzungen.
  checkmk_web "$name" Web intern /login "interner Bereich"
  checkmk_web "$name" Formular extern /datenschutz Formular

  if [[ "$fehlt" == *intern* ]] || ! compose exec -T intern php bin/checkmk.php "$name" 2>/dev/null; then
    for dienst in Datenbank Schluessel Hintergrunddienst Mailversand Beschwerden Einreichungen Anmeldungen; do
      echo "3 \"$name $dienst\" - unbekannt – interner Container läuft nicht"
    done
  fi
}
checkmk_datei() { echo "${MK_LIBDIR:-/usr/lib/check_mk_agent}/local/300/beschwerdeportal_$(projektname)"; }
checkmk_einrichten() {
  local f; f=$(checkmk_datei)
  case "${ARGS[0]:-}" in
    "") checkmk_ausgeben ;;
    installieren)
      [ "$(id -u)" -eq 0 ] || die "Bitte als root ausführen."
      [ -d "${MK_LIBDIR:-/usr/lib/check_mk_agent}" ] || die "Checkmk-Agent nicht gefunden (${MK_LIBDIR:-/usr/lib/check_mk_agent} fehlt) – zuerst den Agenten installieren."
      # Der Agent ruft deploy.sh als root auf: Ordner und Skript dürfen nur root gehören und nur für root beschreibbar sein
      local pfad
      for pfad in "$PWD" "$PWD/deploy.sh"; do
        [ "$(stat -c %u "$pfad")" = 0 ] && [ -z "$(find "$pfad" -maxdepth 0 -perm /022)" ] \
          || die "$pfad muss root gehören und darf nur für root beschreibbar sein (chown root: … && chmod go-w …) – sonst könnte jemand über Checkmk Befehle als root ausführen."
      done
      mkdir -p "$(dirname "$f")"
      printf '#!/bin/sh\n# Beschwerdeportal – Checkmk Local Check, angelegt von deploy.sh (entfernen: %s checkmk entfernen)\nexec %s checkmk\n' \
        "$PWD/deploy.sh" "$PWD/deploy.sh" > "$f"
      chmod 755 "$f"
      ok "Eingetragen: $f (läuft alle 5 Minuten im Hintergrund)"
      echo "  In Checkmk beim Host die Service-Erkennung ausführen – neue Dienste: „$(checkmk_name) …“"
      echo; checkmk_ausgeben ;;
    entfernen) rm -f "$f"; ok "Ausgetragen: $f" ;;
    *) die "Unbekannt: checkmk ${ARGS[0]} (ohne Angabe, installieren oder entfernen)" ;;
  esac
}

main() {
  case "$COMMAND" in
    deploy)    deploy ;;
    config)    konfigurieren ;;
    backup)    docker_pruefen >/dev/null; installiert
               f=$(backup_anlegen "${ARGS[*]:-manuell}") || die "Sicherung fehlgeschlagen (docker compose logs db)."
               ok "Gesichert: $f ($(du -h "$f" | cut -f1))" ;;
    restore)   restore ;;
    schluessel) schluessel ;;
    admin)     admin ;;
    mail-test) mail_test ;;
    import)    importieren ;;
    status)    docker_pruefen; installiert; compose ps -a
               antwortet && ok "Formular ($(url_extern)) und interner Bereich ($(url_intern)) antworten" || warn "Anwendung antwortet nicht" ;;
    logs)      docker_pruefen >/dev/null; compose logs -f --tail 100 ${ARGS[0]:-intern extern worker} ;;
    checkmk)   checkmk_einrichten ;;
    stop)      docker_pruefen; compose stop; ok "Gestoppt – Daten und Sicherungen bleiben erhalten (Start: ./deploy.sh)" ;;
    version)   echo "deploy.sh $SCRIPT_VERSION" ;;
  esac
}

# In einer Zeile: bash liest das Skript nicht weiter, falls git pull es während des Laufs ersetzt.
{ main; exit $?; }
