USE portalas_buriuotojams;

CREATE TABLE IF NOT EXISTS user_profile_settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    preferred_region_id BIGINT UNSIGNED NOT NULL,
    forecast_hours SMALLINT UNSIGNED NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_profile_settings_user (user_id),
    KEY idx_user_profile_settings_region (preferred_region_id),
    CONSTRAINT fk_user_profile_settings_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_user_profile_settings_region
        FOREIGN KEY (preferred_region_id) REFERENCES regions (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_user_profile_settings_forecast_hours
        CHECK (forecast_hours > 0 AND forecast_hours <= 168)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
