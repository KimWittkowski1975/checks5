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

CREATE TABLE llx_checks5_template(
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
