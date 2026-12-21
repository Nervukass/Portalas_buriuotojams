-- Vidinių žinučių sistema „Portalas buriuotojams“
-- Nešalina arba nepakeičia esamų notifications įrašų. source_key naudojamas
-- dubliavimosi prevencijai be įrašų praradimo ir veikia su jau esančiomis lentelės eilutėmis.

ALTER TABLE notifications
    ADD COLUMN title VARCHAR(255) NULL AFTER weather_data_id,
    ADD COLUMN is_read BOOLEAN NOT NULL DEFAULT FALSE AFTER status,
    ADD COLUMN read_at DATETIME NULL AFTER is_read,
    ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER sent_at,
    ADD COLUMN source_key VARCHAR(64) NULL AFTER created_at;

CREATE UNIQUE INDEX uq_notifications_source_key ON notifications (source_key);

