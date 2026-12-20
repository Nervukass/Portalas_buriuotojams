-- Regatų organizatoriaus vaidmuo ir organizatorių regatų lentelė.
USE portalas_buriuotojams;

ALTER TABLE users
    MODIFY role ENUM('user', 'organizer', 'admin') NOT NULL DEFAULT 'user';

CREATE TABLE IF NOT EXISTS regattas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizer_id BIGINT UNSIGNED NOT NULL,
    region_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    min_wind_speed DECIMAL(5,2) NOT NULL,
    max_wind_speed DECIMAL(5,2) NOT NULL,
    preferred_wind_direction VARCHAR(3) NULL,
    PRIMARY KEY (id),
    KEY idx_regattas_organizer (organizer_id),
    KEY idx_regattas_region_period (region_id, starts_at, ends_at),
    CONSTRAINT fk_regattas_organizer
        FOREIGN KEY (organizer_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_regattas_region
        FOREIGN KEY (region_id) REFERENCES regions (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
