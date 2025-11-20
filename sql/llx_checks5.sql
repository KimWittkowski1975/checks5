-- Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program.  If not, see https://www.gnu.org/licenses/.

-- ============================================================================
-- Complete SQL Installation Script for Checks5 Module
-- Creates all required tables in correct order
-- ============================================================================

-- Table 1: Categories
CREATE TABLE IF NOT EXISTS llx_checks5_category(
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    label varchar(255) NOT NULL,
    description text,
    position integer DEFAULT 0,
    date_creation datetime NOT NULL,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fk_user_creat integer NOT NULL,
    active tinyint DEFAULT 1,
    entity integer DEFAULT 1
) ENGINE=innodb;

-- Table 2: Checkpoints
CREATE TABLE IF NOT EXISTS llx_checks5_checkpoint(
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    fk_category integer NOT NULL,
    label varchar(255) NOT NULL,
    description text,
    answer_type varchar(20) NOT NULL,
    options text,
    position integer DEFAULT 0,
    is_mandatory tinyint DEFAULT 0,
    allow_images tinyint DEFAULT 0,
    allow_multiple_selection tinyint DEFAULT 0,
    allow_file_upload tinyint DEFAULT 0,
    is_stopper tinyint DEFAULT 0,
    field_type varchar(50) DEFAULT 'standard',
    date_creation datetime NOT NULL,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fk_user_creat integer NOT NULL,
    active tinyint DEFAULT 1,
    entity integer DEFAULT 1,
    CONSTRAINT fk_checks5_checkpoint_category FOREIGN KEY (fk_category) REFERENCES llx_checks5_category(rowid)
) ENGINE=innodb;

-- Table 3: Checkpoint Answers (predefined answer options)
CREATE TABLE IF NOT EXISTS llx_checks5_checkpoint_answer(
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    fk_checkpoint integer NOT NULL,
    answer_value varchar(255) NOT NULL,
    answer_label varchar(255) NOT NULL,
    is_pass tinyint DEFAULT 1,
    position integer DEFAULT 0,
    date_creation datetime NOT NULL,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fk_user_creat integer NOT NULL,
    active tinyint DEFAULT 1,
    entity integer DEFAULT 1,
    CONSTRAINT fk_checks5_checkpoint_answer_checkpoint FOREIGN KEY (fk_checkpoint) REFERENCES llx_checks5_checkpoint(rowid)
) ENGINE=innodb;

-- Table 4: Templates
CREATE TABLE IF NOT EXISTS llx_checks5_template(
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    ref varchar(128) NOT NULL,
    version varchar(10) NOT NULL,
    label varchar(255) NOT NULL,
    description text,
    fk_project integer,
    active tinyint DEFAULT 1,
    date_creation datetime NOT NULL,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fk_user_creat integer NOT NULL,
    fk_user_modif integer,
    entity integer DEFAULT 1,
    UNIQUE KEY uk_checks5_template_ref (ref, version, entity),
    UNIQUE KEY uk_checks5_template_project (fk_project, entity),
    CONSTRAINT fk_checks5_template_project FOREIGN KEY (fk_project) REFERENCES llx_projet(rowid)
) ENGINE=innodb;

-- Table 5: Template-Checkpoint Relation
CREATE TABLE IF NOT EXISTS llx_checks5_template_checkpoint(
    fk_template integer NOT NULL,
    fk_checkpoint integer NOT NULL,
    position integer DEFAULT 0,
    PRIMARY KEY (fk_template, fk_checkpoint),
    CONSTRAINT fk_checks5_template_checkpoint_template FOREIGN KEY (fk_template) REFERENCES llx_checks5_template(rowid),
    CONSTRAINT fk_checks5_template_checkpoint_checkpoint FOREIGN KEY (fk_checkpoint) REFERENCES llx_checks5_checkpoint(rowid)
) ENGINE=innodb;

-- Table 6: Template-Project Relation
CREATE TABLE IF NOT EXISTS llx_checks5_template_project(
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    fk_template integer NOT NULL,
    fk_project integer NOT NULL,
    date_creation datetime NOT NULL,
    fk_user_creat integer NOT NULL,
    position integer DEFAULT 1,
    UNIQUE KEY uk_checks5_template_project (fk_template, fk_project),
    CONSTRAINT fk_checks5_tp_template FOREIGN KEY (fk_template) REFERENCES llx_checks5_template(rowid) ON DELETE CASCADE,
    CONSTRAINT fk_checks5_tp_project FOREIGN KEY (fk_project) REFERENCES llx_projet(rowid) ON DELETE CASCADE
) ENGINE=innodb;

-- Table 7: Protocols (actual check executions)
CREATE TABLE IF NOT EXISTS llx_checks5_protocol(
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    ref varchar(128) NOT NULL,
    fk_template integer NOT NULL,
    fk_template_version varchar(10) NOT NULL,
    fk_project integer NOT NULL,
    serial_number varchar(255),
    date_creation datetime NOT NULL,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fk_user_creat integer NOT NULL,
    status integer DEFAULT 0,
    result tinyint,
    note_private text,
    note_public text,
    signature_name varchar(255),
    signature_data longtext,
    signature_date datetime,
    signature_ip varchar(50),
    entity integer DEFAULT 1,
    UNIQUE KEY uk_checks5_protocol_ref (ref, entity),
    CONSTRAINT fk_checks5_protocol_template FOREIGN KEY (fk_template) REFERENCES llx_checks5_template(rowid),
    CONSTRAINT fk_checks5_protocol_project FOREIGN KEY (fk_project) REFERENCES llx_projet(rowid)
) ENGINE=innodb;

-- Table 8: Protocol Answers (actual answers in protocols)
CREATE TABLE IF NOT EXISTS llx_checks5_protocol_answer(
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    fk_protocol integer NOT NULL,
    fk_checkpoint integer NOT NULL,
    answer_value text,
    date_creation datetime NOT NULL,
    date_modification datetime,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fk_user_creat integer NOT NULL,
    CONSTRAINT fk_checks5_protocol_answer_protocol FOREIGN KEY (fk_protocol) REFERENCES llx_checks5_protocol(rowid),
    CONSTRAINT fk_checks5_protocol_answer_checkpoint FOREIGN KEY (fk_checkpoint) REFERENCES llx_checks5_checkpoint(rowid)
) ENGINE=innodb;

-- Table 9: Protocol Files (uploaded files)
CREATE TABLE IF NOT EXISTS llx_checks5_protocol_files(
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    fk_protocol integer NOT NULL,
    fk_checkpoint integer NOT NULL,
    filename varchar(255) NOT NULL,
    filesize integer,
    filepath varchar(512),
    date_creation datetime NOT NULL,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fk_user_creat integer NOT NULL,
    entity integer DEFAULT 1,
    CONSTRAINT fk_checks5_protocol_files_protocol FOREIGN KEY (fk_protocol) REFERENCES llx_checks5_protocol(rowid),
    CONSTRAINT fk_checks5_protocol_files_checkpoint FOREIGN KEY (fk_checkpoint) REFERENCES llx_checks5_checkpoint(rowid)
) ENGINE=innodb;
