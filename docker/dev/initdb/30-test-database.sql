-- Testy běží proti vlastní databázi, aby `migrate:fresh` nemazal data, nad
-- kterými se zrovna zkouší převod staré instalace.
--
-- Rozšíření (`postgis`, `citext`) tady nejsou schválně: schéma vzniká jen
-- z migrací (5.8), takže si je zapne baseline v obou databázích stejně.
CREATE DATABASE freenetis_test OWNER freenetis;
