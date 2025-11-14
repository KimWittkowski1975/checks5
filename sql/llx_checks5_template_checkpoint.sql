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

CREATE TABLE llx_checks5_template_checkpoint(
    fk_template integer NOT NULL,
    fk_checkpoint integer NOT NULL,
    position integer DEFAULT 0,
    PRIMARY KEY (fk_template, fk_checkpoint),
    CONSTRAINT fk_checks5_template_checkpoint_template FOREIGN KEY (fk_template) REFERENCES llx_checks5_template(rowid),
    CONSTRAINT fk_checks5_template_checkpoint_checkpoint FOREIGN KEY (fk_checkpoint) REFERENCES llx_checks5_checkpoint(rowid)
) ENGINE=innodb;
