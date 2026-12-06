BEGIN;

ALTER TABLE capsules
    ALTER COLUMN message_ciphertext SET NOT NULL,
    ALTER COLUMN message_encrypted_key SET NOT NULL,
    ALTER COLUMN message_iv SET NOT NULL,
    ALTER COLUMN message_tag SET NOT NULL;

ALTER TABLE capsules
    ADD CONSTRAINT capsules_no_plaintext
    CHECK (message = '');

COMMIT;
