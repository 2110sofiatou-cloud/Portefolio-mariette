-- Schéma Postgres (Neon, sur Vercel). Même structure que schema.sql (MySQL, en local).
CREATE TABLE IF NOT EXISTS users (
  id SERIAL PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  recovery_hash VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP(0) NOT NULL
);

CREATE TABLE IF NOT EXISTS login_attempts (
  id SERIAL PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  attempted_at TIMESTAMP(0) NOT NULL
);
CREATE INDEX IF NOT EXISTS login_attempts_ip_date ON login_attempts (ip, attempted_at);

CREATE TABLE IF NOT EXISTS posts (
  id SERIAL PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  excerpt VARCHAR(300) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  cover VARCHAR(120) NOT NULL DEFAULT '',
  cover_alt VARCHAR(200) NOT NULL DEFAULT '',
  status VARCHAR(10) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'published')),
  published_at TIMESTAMP(0) NULL,
  created_at TIMESTAMP(0) NOT NULL,
  updated_at TIMESTAMP(0) NOT NULL
);
CREATE INDEX IF NOT EXISTS posts_status_date ON posts (status, published_at);

CREATE TABLE IF NOT EXISTS images (
  name VARCHAR(40) NOT NULL PRIMARY KEY,
  mime VARCHAR(20) NOT NULL,
  data TEXT NOT NULL,
  created_at TIMESTAMP(0) NOT NULL
);

CREATE TABLE IF NOT EXISTS sessions (
  id VARCHAR(128) PRIMARY KEY,
  data TEXT NOT NULL,
  seen INTEGER NOT NULL
)
