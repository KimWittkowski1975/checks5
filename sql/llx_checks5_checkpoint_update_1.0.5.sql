-- Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
--
-- Update script for Checks5 Module v1.0.5
-- Adds new checkpoint features: multi-select, file upload, stopper, textarea
--

-- Add new fields to checkpoint table
ALTER TABLE llx_checks5_checkpoint 
ADD COLUMN allow_multiple_selection tinyint DEFAULT 0 COMMENT 'Allow multiple selections from list' AFTER allow_images;

ALTER TABLE llx_checks5_checkpoint 
ADD COLUMN allow_file_upload tinyint DEFAULT 0 COMMENT 'Allow file upload for this checkpoint' AFTER allow_multiple_selection;

ALTER TABLE llx_checks5_checkpoint 
ADD COLUMN is_stopper tinyint DEFAULT 0 COMMENT 'Mark checkpoint as stopper (requires action)' AFTER allow_file_upload;

ALTER TABLE llx_checks5_checkpoint 
ADD COLUMN field_type varchar(50) DEFAULT 'standard' COMMENT 'Field type: standard, textarea, multi_select, file_upload' AFTER is_stopper;
