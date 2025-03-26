# Installation

This installation guide shows two setup methods: simple installation with only Freenetis container and complete installation with Nginx proxy server, TLS (Let's Encrypt) and MariaDB database.

## Simple installation

### Create docker-compose.yml:

```yaml
services:
  freenetis:
    image: registry.slavicin.unart.cz/freenetis/freenetis/enterprise
    container_name: freenetis
    volumes:
    - ./upload/:/var/www/html/upload/
    - ./logs/:/var/www/html/logs/
    - ./media/upload/:/var/www/html/media/upload/
    env_file: .env
```

### Create .env file (change values):

```bash
FREENETIS_DB_HOST=host
FREENETIS_DB_NAME=freenetis
FREENETIS_DB_USER=freenetis
FREENETIS_DB_PASSWORD=freenetis
FREENETIS_PHP_UPLOAD_MAX_FILESIZE=1024M
FREENETIS_PHP_POST_MAX_SIZE=1024M
FREENETIS_PHP_MEMORY_LIMIT=1024M
FREENETIS_PHP_MAX_EXECUTION_TIME=300
FREENETIS_PHP_MAX_INPUT_VARS=100000
FREENETIS_PHP_DISPLAY_STARTUP_ERRORS=On
```

### Run:
```bash
sudo docker compose up -d
```

## Complete installation with Nginx proxy, Let's encrypt and Mariadb

### Create docker-compose.yml:

```yaml
services:
  proxy:
    image: nginxproxy/nginx-proxy
    container_name: freenetis_proxy
    ports:
    - 80:80
    - 443:443
    volumes:
    - html:/usr/share/nginx/html
    - certs:/etc/nginx/certs:ro
    - /var/run/docker.sock:/tmp/docker.sock:ro
  acme:
    image: nginxproxy/acme-companion
    container_name: freenetis_acme
    volumes_from:
      - proxy
    volumes:
      - certs:/etc/nginx/certs:rw
      - acme:/etc/acme.sh
      - /var/run/docker.sock:/var/run/docker.sock:ro
  freenetis:
    image: registry.slavicin.unart.cz/freenetis/freenetis/enterprise
    container_name: freenetis
    volumes:
    - ./upload/:/var/www/html/upload/
    - ./logs/:/var/www/html/logs/
    - ./media/upload/:/var/www/html/media/upload/
    environment:
      FREENETIS_DB_HOST: database
      VIRTUAL_HOST: ${FREENETIS_DOMAIN}
      LETSENCRYPT_HOST: ${FREENETIS_DOMAIN}
      LETSENCRYPT_EMAIL: ${FREENETIS_EMAIL}
    env_file: .env
  database:
    image: mariadb:10.1
    container_name: freenetis_database
    environment:
      MYSQL_ROOT_PASSWORD: ${MYSQL_ROOT_PASSWORD}
      MYSQL_DATABASE: ${FREENETIS_DB_NAME}
      MYSQL_USER: ${FREENETIS_DB_USER}
      MYSQL_PASSWORD: ${FREENETIS_DB_PASSWORD}
volumes:
  html:
  certs:
  acme:
```

### Create .env file (change values):

```bash
FREENETIS_DOMAIN=freenetis.example.com
FREENETIS_EMAIL=freenetis@example.com
FREENETIS_DB_NAME=freenetis
FREENETIS_DB_USER=freenetis
FREENETIS_DB_PASSWORD=freenetis
FREENETIS_PHP_UPLOAD_MAX_FILESIZE=1024M
FREENETIS_PHP_POST_MAX_SIZE=1024M
FREENETIS_PHP_MEMORY_LIMIT=1024M
FREENETIS_PHP_MAX_EXECUTION_TIME=300
FREENETIS_PHP_MAX_INPUT_VARS=100000
FREENETIS_PHP_DISPLAY_STARTUP_ERRORS=On
MYSQL_ROOT_PASSWORD=1234
```

### Run:
```bash
sudo docker compose up -d
```
