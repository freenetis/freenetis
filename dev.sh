#!/usr/bin/env bash
#
# Starts the whole local development stack: MariaDB and the legacy Kohana
# backend in Docker, the Next.js frontend on the host.
#
# Everything this script creates it creates only when missing, so running it
# against a working checkout changes nothing. config.php and docker-compose.yml
# are both gitignored, which is why a fresh clone needs them seeded from the
# samples the repository does track.
#
# Why the frontend is developed on the host rather than as a compose service is
# explained in README.md, "Proč frontend (pro vývoj) neběží v containeru" (the
# compose file does carry a containerized frontend, but behind a profile).

set -euo pipefail

cd "$(dirname "$0")"

say() { printf '\033[1;34m==>\033[0m %s\n' "$1"; }

if ! docker info >/dev/null 2>&1; then
	echo "Docker neodpovídá. Spusť Docker Desktop (docker desktop start) a zkus to znovu." >&2
	exit 1
fi

if [ ! -f config.php ]; then
	say "config.php chybí, zakládám ho z config-sample.php"
	# The sample ships the values for a bare-metal install: the database on
	# localhost and the app served from the domain root. Under compose the
	# database answers as the `db` service and the backend is published on
	# port 1515, which is also the origin the frontend is told to talk to.
	sed \
		-e "s|\\\$config\\['domain'\\] = 'localhost';|\$config['domain'] = 'localhost:1515';|" \
		-e "s|\\\$config\\['db_host'\\] = 'localhost';|\$config['db_host'] = 'db';|" \
		-e "s|\\\$config\\['db_password'\\] = 'password';|\$config['db_password'] = 'freenetis';|" \
		-e "s|\\\$config\\['allowed_frontend_domain'\\] = \"\";.*|\$config['allowed_frontend_domain'] = 'http://localhost:3000';|" \
		config-sample.php > config.php
fi

if [ ! -f docker-compose.yml ]; then
	say "docker-compose.yml chybí, kopíruji docker-compose-example.yml"
	cp docker-compose-example.yml docker-compose.yml
fi

if [ ! -f frontend/.env.local ]; then
	say "frontend/.env.local chybí, kopíruji frontend/.env.example"
	cp frontend/.env.example frontend/.env.local
	echo "    Doplň do frontend/.env.local klíč NEXT_PUBLIC_MAPYCZ_API_KEY, jinak nepojedou mapy." >&2
fi

# `--wait` blocks until both services report healthy, so by the time the
# frontend starts the backend really answers instead of only having a container.
say "Startuji db + backend (docker compose up --wait)"
docker compose up -d --wait

say "Backend odpovídá na http://localhost:1515"

if [ ! -d frontend/node_modules ]; then
	say "frontend/node_modules chybí, instaluji (npm ci)"
	(cd frontend && npm ci)
fi

# `next dev` odmítne naběhnout, pokud už jeden vývojový server běží - i na jiném
# portu - a sám napíše PID toho stávajícího. Proto se tady nic nehlídá.
say "Startuji frontend na http://localhost:${PORT:-3000} (Ctrl-C ukončí)"
cd frontend
exec npm run dev
