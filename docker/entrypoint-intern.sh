#!/bin/sh
set -e
mkdir -p /tmp/apache2
# Hinter einem Reverse Proxy: echte Client-IP aus X-Forwarded-For übernehmen, aber nur von diesen Adressen
# (für den Anmeldeschutz und das Zugriffsprotokoll des internen Bereichs)
if [ -n "${TRUSTED_PROXIES:-}" ]; then
  proxies=$(printf '%s' "$TRUSTED_PROXIES" | tr ',' ' ' | tr -cd '0-9a-fA-F:./ ')
  printf 'RemoteIPHeader X-Forwarded-For\nRemoteIPInternalProxy %s\n' "$proxies" > /tmp/apache2/remoteip.conf
else
  rm -f /tmp/apache2/remoteip.conf
fi
exec "$@"
