-- Complete the fresh-install baseline used by the internal portal.
-- Apply only after 0001_internal_schema.sql through 0004_newsletter_subscribers.sql.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS contact_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL,
  phone VARCHAR(50) DEFAULT NULL,
  subject VARCHAR(255) DEFAULT NULL,
  category VARCHAR(100) DEFAULT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_contact_requests_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO directions (name) VALUES
  ('Direction Générale'),
  ('Direction Administrative'),
  ('Direction Financière'),
  ('Direction de l''Intendance'),
  ('Direction de la Bibliothèque'),
  ('Direction de l''Animation et de la Préservation culturelle');

INSERT IGNORE INTO permissions (name, description) VALUES
  ('activites.create', 'Créer des activités'),
  ('projets.create', 'Créer des projets'),
  ('espaces.create', 'Créer des espaces'),
  ('partenaires.create', 'Créer des partenaires'),
  ('culture-arts.create', 'Créer des fiches artistes'),
  ('bibliotheque.create', 'Créer des éléments de bibliothèque'),
  ('intendance.create', 'Créer des éléments d’intendance'),
  ('patrimoine.create', 'Créer des éléments de patrimoine');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name = 'administrateur'
  AND p.name IN (
    'activites.create',
    'projets.create',
    'espaces.create',
    'partenaires.create',
    'culture-arts.create',
    'bibliotheque.create',
    'intendance.create',
    'patrimoine.create'
  );
