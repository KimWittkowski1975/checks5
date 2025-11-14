-- Copyright (C) 2024 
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

CREATE TABLE llx_checks5_checkpoint(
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
