-- Diagnostic NEXT : tables. À importer une fois (phpMyAdmin d'Hostinger → Importer).

CREATE TABLE IF NOT EXISTS diagnostics (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jeton         CHAR(32)     NOT NULL COMMENT 'Clé du lien du rapport (aléatoire, 128 bits)',
  nom           VARCHAR(150) NOT NULL,
  telephone     VARCHAR(40)  NOT NULL,
  ecole         VARCHAR(150) NOT NULL DEFAULT '',
  email         VARCHAR(150) NOT NULL DEFAULT '',
  reponses      LONGTEXT     NOT NULL COMMENT 'JSON : clés 0–14',
  question      TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Dernière question atteinte (0–14)',
  statut        ENUM('commence','en_cours','termine') NOT NULL DEFAULT 'commence',
  score         TINYINT UNSIGNED NULL COMMENT 'Sur 20, recalculé par le serveur',
  profil        VARCHAR(20)  NULL COMMENT 'rouge | fragile | bonne',
  cree_le       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  termine_le    DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_jeton (jeton),
  KEY idx_cree_le (cree_le),
  KEY idx_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tentatives de connexion à l'administration (blocage après 5 échecs en 15 min)
CREATE TABLE IF NOT EXISTS connexions_admin (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip        VARCHAR(45)  NOT NULL,
  reussie   TINYINT(1)   NOT NULL DEFAULT 0,
  le        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ip_le (ip, le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
