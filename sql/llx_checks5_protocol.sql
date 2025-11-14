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

CREATE TABLE llx_checks5_protocol(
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
