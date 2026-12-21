-- Notifications are de-duplicated per preference and matching episode start.
-- source_key format used by ForecastUpdateService: SHA-256(preference_id:forecast_time).
-- uq_notifications_source_key is also required to enforce this in the database.

SET @has_source_key = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'notifications'
      AND column_name = 'source_key'
);

SET @add_source_key_sql = IF(
    @has_source_key = 0,
    'ALTER TABLE notifications ADD COLUMN source_key VARCHAR(64) NULL AFTER created_at',
    'SELECT 1'
);
PREPARE add_source_key_statement FROM @add_source_key_sql;
EXECUTE add_source_key_statement;
DEALLOCATE PREPARE add_source_key_statement;

SET @has_source_key_index = (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'notifications'
      AND index_name = 'uq_notifications_source_key'
);

SET @add_source_key_index_sql = IF(
    @has_source_key_index = 0,
    'CREATE UNIQUE INDEX uq_notifications_source_key ON notifications (source_key)',
    'SELECT 1'
);
PREPARE add_source_key_index_statement FROM @add_source_key_index_sql;
EXECUTE add_source_key_index_statement;
DEALLOCATE PREPARE add_source_key_index_statement;
