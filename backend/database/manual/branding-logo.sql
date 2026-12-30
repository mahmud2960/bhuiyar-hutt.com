-- Add the optional storefront branding logo settings.
-- Run this once in the live database before enabling the deployment workflow input.

ALTER TABLE general_settings
    ADD COLUMN branding_logo VARCHAR(255) NULL,
    ADD COLUMN branding_logo_enabled TINYINT(1) NOT NULL DEFAULT 1;
