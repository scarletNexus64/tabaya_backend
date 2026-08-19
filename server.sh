#!/usr/bin/env bash
#
# TABAYA backend - lance le serveur Laravel seul.
#
#   ./server.sh              lance sur le port 8001
#   ./server.sh 8080         lance sur un autre port
#
# Pour lancer backend + frontend ensemble: ../server.sh

set -u

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PORT="${1:-8001}"

if [ -t 1 ]; then
  BLUE=$'\033[94m'; GREEN=$'\033[92m'; YELLOW=$'\033[93m'
  RED=$'\033[91m'; BOLD=$'\033[1m'; RESET=$'\033[0m'
else
  BLUE=''; GREEN=''; YELLOW=''; RED=''; BOLD=''; RESET=''
fi

info() { echo "${BLUE}==>${RESET} $*"; }
ok()   { echo "${GREEN}OK ${RESET} $*"; }
warn() { echo "${YELLOW}!  ${RESET} $*"; }
fail() { echo "${RED}ERR${RESET} $*" >&2; }

# PID des processus qui ECOUTENT sur un port.
# Important: 'lsof -ti:PORT' sans -sTCP:LISTEN retourne aussi les clients
# connectes au port (VS Code, Chrome...), ce qui faussait la detection.
listeners_on() {
  lsof -nP -ti:"$1" -sTCP:LISTEN 2>/dev/null
}

port_is_used() {
  [ -n "$(listeners_on "$1")" ]
}

cd "$DIR" || exit 1

command -v php >/dev/null 2>&1 || { fail "'php' introuvable dans le PATH."; exit 1; }

# --- Verifications -----------------------------------------------------------

if [ ! -d vendor ]; then
  warn "Dependances absentes, installation..."
  command -v composer >/dev/null 2>&1 || { fail "'composer' introuvable."; exit 1; }
  composer install --no-interaction || { fail "Echec de composer install."; exit 1; }
fi

if [ ! -f .env ]; then
  warn "Fichier .env absent, creation depuis .env.example..."
  cp .env.example .env
  php artisan key:generate
fi

# Cle applicative presente ?
if ! grep -qE '^APP_KEY=base64:' .env 2>/dev/null; then
  warn "APP_KEY absente, generation..."
  php artisan key:generate
fi

# Base SQLite
if grep -qE '^DB_CONNECTION=sqlite' .env 2>/dev/null; then
  if [ ! -f database/database.sqlite ]; then
    warn "Base SQLite absente, creation + migrations..."
    touch database/database.sqlite
    php artisan migrate --force || { fail "Echec des migrations."; exit 1; }
  fi
fi

# Lien storage (images uploadees)
if [ ! -e public/storage ]; then
  warn "Lien storage absent, creation..."
  php artisan storage:link
fi

# Port occupe ?
if port_is_used "$PORT"; then
  warn "Le port $PORT est deja utilise."
  answer=""
  if [ -t 0 ]; then
    printf "    Liberer le port ? [o/N] "
    read -r answer || answer=""
  elif (: </dev/tty) 2>/dev/null; then
    printf "    Liberer le port ? [o/N] "
    read -r answer </dev/tty || answer=""
  else
    fail "Pas de terminal pour demander. Liberez le port avec:"
    fail "  lsof -ti:$PORT | xargs kill -9"
    exit 1
  fi
  case "$answer" in
    [oOyY]*)
      listeners_on "$PORT" | xargs kill -9 2>/dev/null
      sleep 1
      ok "Port $PORT libere."
      ;;
    *)
      fail "Port $PORT occupe, arret."
      exit 1
      ;;
  esac
fi

# --- Lancement ---------------------------------------------------------------

echo
echo "${BOLD}  TABAYA backend${RESET}"
echo "  ${GREEN}API${RESET}    http://localhost:$PORT/api"
echo "  ${GREEN}Admin${RESET}  http://localhost:$PORT/admin"
echo
echo "  ${BOLD}Ctrl+C${RESET} pour arreter"
echo

# php artisan serve lance un processus PHP enfant qui survit parfois au Ctrl+C:
# on nettoie le port a la sortie.
cleanup() {
  listeners_on "$PORT" | xargs kill -9 2>/dev/null
  exit 0
}
trap cleanup INT TERM

php artisan serve --host=0.0.0.0 --port="$PORT" &
SERVER_PID=$!
wait "$SERVER_PID"
