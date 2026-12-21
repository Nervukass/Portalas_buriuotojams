-- Išsaugojami esami naudotojai ir patvirtintos paskyros.
ALTER TABLE users
    ADD COLUMN verification_expires_at DATETIME NULL AFTER verification_token,
    ADD COLUMN verification_last_sent_at DATETIME NULL AFTER verification_expires_at;

-- Esami nepatvirtinti žetonai buvo saugomi tiesiogiai. Konvertuojame juos į SHA-256 hash.
UPDATE users
SET verification_token = SHA2(verification_token, 256),
    verification_expires_at = COALESCE(verification_expires_at, DATE_ADD(NOW(), INTERVAL 24 HOUR))
WHERE verification_token IS NOT NULL
  AND email_verified_at IS NULL;

-- Patvirtintoms paskyroms žetonų duomenų nereikia.
UPDATE users
SET verification_token = NULL,
    verification_expires_at = NULL
WHERE email_verified_at IS NOT NULL;

