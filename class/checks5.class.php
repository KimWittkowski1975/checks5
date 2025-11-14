<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    class/checks5.class.php
 * \ingroup checks5
 * \brief   Class file for Checks5 module
 */

/**
 * Base class for Checks5 module
 */
class Checks5
{
    /**
     * @var DoliDB Database handler
     */
    public $db;

    /**
     * @var string Error code (or message)
     */
    public $error;

    /**
     * @var array Error codes (or messages)
     */
    public $errors = array();

    /**
     * @var string ID to identify managed object
     */
    public $element = 'checks5';

    /**
     * @var string Name of table without prefix where object is stored
     */
    public $table_element = 'checks5';

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Create object into database
     *
     * @param  User $user      User that creates
     * @param  bool $notrigger false=launch triggers after, true=disable triggers
     * @return int             <0 if KO, Id of created object if OK
     */
    public function create(User $user, $notrigger = false)
    {
        return $this->createCommon($user, $notrigger);
    }

    /**
     * Load object in memory from the database
     *
     * @param int    $id   Id object
     * @return int         <0 if KO, 0 if not found, >0 if OK
     */
    public function fetch($id)
    {
        return $this->fetchCommon($id);
    }

    /**
     * Update object into database
     *
     * @param  User $user      User that modifies
     * @param  bool $notrigger false=launch triggers after, true=disable triggers
     * @return int             <0 if KO, >0 if OK
     */
    public function update(User $user, $notrigger = false)
    {
        return $this->updateCommon($user, $notrigger);
    }

    /**
     * Delete object in database
     *
     * @param  User $user      User that deletes
     * @param  bool $notrigger false=launch triggers after, true=disable triggers
     * @return int             <0 if KO, >0 if OK
     */
    public function delete(User $user, $notrigger = false)
    {
        return $this->deleteCommon($user, $notrigger);
    }

    /**
     * Return the reference to use for a new record
     *
     * @return string Ref to use
     */
    public function getNextNumRef()
    {
        global $langs;
        $langs->load("checks5@checks5");

        if (preg_match('/^(.*)-(\d+)$/', $this->ref, $matches)) {
            $ref = $matches[1];
            $num = intval($matches[2]) + 1;
        } else {
            $ref = $this->ref;
            $num = 1;
        }

        return sprintf('%s-%04d', $ref, $num);
    }
}
