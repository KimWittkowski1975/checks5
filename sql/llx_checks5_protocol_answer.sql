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

CREATE TABLE llx_checks5_protocol_answer(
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
