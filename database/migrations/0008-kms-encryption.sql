BEGIN;

ALTER TABLE capsules
    ADD COLUMN IF NOT EXISTS message_ciphertext TEXT,
    ADD COLUMN IF NOT EXISTS message_encrypted_key TEXT,
    ADD COLUMN IF NOT EXISTS message_iv TEXT,
    ADD COLUMN IF NOT EXISTS message_tag TEXT;

COMMIT;
