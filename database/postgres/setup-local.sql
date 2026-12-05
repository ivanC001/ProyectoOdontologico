-- Setup of the LOCAL PostgreSQL roles and databases (development + testing).
-- Run it through database/postgres/setup-local.ps1 with a superuser account.
-- It is idempotent: running it again only refreshes the role passwords.
--
-- Roles are application owners WITHOUT superuser, CREATEDB, CREATEROLE,
-- replication or RLS bypass. Each environment has its own role.
-- Passwords are read from environment variables set by the PowerShell
-- wrapper (taken from .env and .env.testing); they are never stored here.

\set ON_ERROR_STOP on
\getenv dev_password ODONTOLOGIA_DEV_DB_PASSWORD
\getenv test_password ODONTOLOGIA_TEST_DB_PASSWORD

-- 1. Roles ------------------------------------------------------------------
SELECT 'CREATE ROLE odontologia_dev LOGIN'
WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'odontologia_dev')\gexec

ALTER ROLE odontologia_dev WITH LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE
    NOREPLICATION NOBYPASSRLS PASSWORD :'dev_password';

SELECT 'CREATE ROLE odontologia_test LOGIN'
WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'odontologia_test')\gexec

ALTER ROLE odontologia_test WITH LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE
    NOREPLICATION NOBYPASSRLS PASSWORD :'test_password';

-- 2. Databases ----------------------------------------------------------------
-- Prefer the ICU "es-PE" collation (correct Spanish ordering, identical on
-- Windows and Linux). Fall back to the server default when ICU is missing.
SELECT EXISTS (SELECT FROM pg_collation WHERE collname = 'es-PE-x-icu') AS has_icu \gset

\if :has_icu
    SELECT 'CREATE DATABASE odontologia OWNER odontologia_dev TEMPLATE template0 ENCODING ''UTF8'' LOCALE_PROVIDER icu ICU_LOCALE ''es-PE'''
    WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'odontologia')\gexec

    SELECT 'CREATE DATABASE odontologia_testing OWNER odontologia_test TEMPLATE template0 ENCODING ''UTF8'' LOCALE_PROVIDER icu ICU_LOCALE ''es-PE'''
    WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'odontologia_testing')\gexec
\else
    \echo 'ICU collation es-PE not available: using the server default locale.'

    SELECT 'CREATE DATABASE odontologia OWNER odontologia_dev TEMPLATE template0 ENCODING ''UTF8'''
    WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'odontologia')\gexec

    SELECT 'CREATE DATABASE odontologia_testing OWNER odontologia_test TEMPLATE template0 ENCODING ''UTF8'''
    WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'odontologia_testing')\gexec
\endif

-- 3. Least privilege ------------------------------------------------------------
-- Only the owning role may connect to each database.
REVOKE CONNECT, TEMPORARY ON DATABASE odontologia FROM PUBLIC;
REVOKE CONNECT, TEMPORARY ON DATABASE odontologia_testing FROM PUBLIC;
GRANT CONNECT, TEMPORARY ON DATABASE odontologia TO odontologia_dev;
GRANT CONNECT, TEMPORARY ON DATABASE odontologia_testing TO odontologia_test;

-- 4. Summary ---------------------------------------------------------------------
SELECT d.datname AS database,
       pg_get_userbyid(d.datdba) AS owner,
       d.datlocprovider AS locale_provider,
       COALESCE(d.datlocale, d.datcollate) AS locale
FROM pg_database d
WHERE d.datname IN ('odontologia', 'odontologia_testing')
ORDER BY d.datname;
