-- DRAFT ONLY: verify live table types, back up, and test before import.
-- Adds appointment tables; existing Tiparii tables and records remain unchanged.
CREATE TABLE tiparii_booking_slots (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  brand_id INT UNSIGNED NOT NULL,
  starts_at_utc DATETIME NOT NULL,
  ends_at_utc DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tiparii_slot (brand_id, starts_at_utc),
  CONSTRAINT fk_tiparii_slot_brand FOREIGN KEY (brand_id) REFERENCES brands(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tiparii_booking_rate_limits (
  bucket_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  hits INT UNSIGNED NOT NULL,
  expires_at_utc DATETIME NOT NULL,
  KEY idx_tiparii_rate_expiry (expires_at_utc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tiparii_bookings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  brand_id INT UNSIGNED NOT NULL,
  lead_id BIGINT UNSIGNED NOT NULL,
  slot_id BIGINT UNSIGNED NOT NULL,
  booking_reference VARCHAR(40) NOT NULL,
  idempotency_key CHAR(64) NOT NULL,
  status ENUM('confirmed','completed','cancelled','no_show') NOT NULL DEFAULT 'confirmed',
  active_lead_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status = 'confirmed' THEN lead_id ELSE NULL END) STORED,
  seat_count TINYINT UNSIGNED NOT NULL DEFAULT 1,
  email VARCHAR(190) NULL,
  occupation VARCHAR(120) NOT NULL,
  region VARCHAR(80) NOT NULL,
  investment_readiness VARCHAR(100) NOT NULL,
  business_experience VARCHAR(100) NOT NULL,
  start_timeline VARCHAR(100) NOT NULL,
  additional_queries TEXT NULL,
  no_show_reason VARCHAR(120) NULL,
  meeting_outcome VARCHAR(120) NULL,
  meeting_remarks TEXT NULL,
  consented_at_utc DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tiparii_booking_reference (booking_reference),
  UNIQUE KEY uq_tiparii_booking_idempotency (idempotency_key),
  KEY idx_tiparii_slot_status (slot_id, status),
  UNIQUE KEY uq_tiparii_active_lead (brand_id, active_lead_id),
  KEY idx_tiparii_booking_lead (lead_id),
  CONSTRAINT fk_tiparii_booking_brand FOREIGN KEY (brand_id) REFERENCES brands(id),
  CONSTRAINT fk_tiparii_booking_lead FOREIGN KEY (lead_id) REFERENCES leads(id),
  CONSTRAINT fk_tiparii_booking_slot FOREIGN KEY (slot_id) REFERENCES tiparii_booking_slots(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tiparii_booking_audit (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id BIGINT UNSIGNED NOT NULL,
  admin_user_id INT UNSIGNED NOT NULL,
  previous_status VARCHAR(30) NOT NULL,
  new_status VARCHAR(30) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_tiparii_booking_audit_booking (booking_id, created_at),
  CONSTRAINT fk_tiparii_booking_audit_booking FOREIGN KEY (booking_id) REFERENCES tiparii_bookings(id),
  CONSTRAINT fk_tiparii_booking_audit_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tiparii_booking_admin_roles (
  admin_user_id INT UNSIGNED NOT NULL,
  brand_id INT UNSIGNED NOT NULL,
  role ENUM('super_admin','admin','viewer') NOT NULL DEFAULT 'viewer',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (admin_user_id, brand_id),
  CONSTRAINT fk_tiparii_booking_role_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users(id),
  CONSTRAINT fk_tiparii_booking_role_brand FOREIGN KEY (brand_id) REFERENCES brands(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WhatsApp work is committed with the booking. No messages are sent until the
-- provider transport, approved templates, credentials and worker are configured.
CREATE TABLE tiparii_booking_notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id BIGINT UNSIGNED NOT NULL,
  notification_type ENUM('confirmation','reminder_24h','reminder_2h') NOT NULL,
  due_at_utc DATETIME NOT NULL,
  status ENUM('awaiting_configuration','pending','processing','accepted','delivered','failed','manual_review','skipped') NOT NULL DEFAULT 'awaiting_configuration',
  attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  provider_message_id VARCHAR(255) NULL,
  last_error_code VARCHAR(100) NULL,
  locked_at_utc DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tiparii_booking_notification (booking_id, notification_type),
  KEY idx_tiparii_notifications_due (status, due_at_utc),
  CONSTRAINT fk_tiparii_notification_booking FOREIGN KEY (booking_id) REFERENCES tiparii_bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
