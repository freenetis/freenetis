Create docker-compose.yml:

```yaml
services:
  proxy:
    image: nginxproxy/nginx-proxy
    container_name: freenetis_proxy
    ports:
    - 80:80
    - 443:443
    volumes:
    - /var/run/docker.sock:/tmp/docker.sock:ro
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
    env_file: .env
  database:
    image: mariadb:10.1
    container_name: freenetis_database
    environment:
      MYSQL_ROOT_PASSWORD: ${MYSQL_ROOT_PASSWORD}
      MYSQL_DATABASE: ${FREENETIS_DB_NAME}
      MYSQL_USER: ${FREENETIS_DB_USER}
      MYSQL_PASSWORD: ${FREENETIS_DB_PASSWORD}
```

Create .env file (change values):

```bash
FREENETIS_DOMAIN=freenetis.example.com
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
