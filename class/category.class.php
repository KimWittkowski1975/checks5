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

require_once DOL_DOCUMENT_ROOT . '/core/class/commonobject.class.php';

/**
 * Class for Category
 */
class Checks5Category extends CommonObject
{
    /**
     * @var string ID of module.
     */
    public $module = 'checks5';

    /**
     * @var string ID to identify managed object
     */
    public $element = 'checks5_category';

    /**
     * @var string Name of table without prefix where object is stored
     */
    public $table_element = 'checks5_category';

    /**
     * @var string Label of category
     */
    public $label;

    /**
     * @var string Description
     */
    public $description;

    /**
     * @var int Position
     */
    public $position;

    /**
     * @var int Status
     */
    public $active;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    /**
     * @var array Array with all fields and their property
     */
    public $fields = array(
        'rowid' => array('type'=>'integer', 'label'=>'ID', 'enabled'=>1, 'position'=>1, 'notnull'=>1, 'visible'=>0, 'noteditable'=>'1', 'index'=>1, 'comment'=>"Id"),
        'label' => array('type'=>'varchar(255)', 'label'=>'Label', 'enabled'=>1, 'position'=>10, 'notnull'=>1, 'visible'=>1, 'searchall'=>1, 'css'=>'minwidth300', 'help'=>"Label", 'showoncombobox'=>'1'),
        'description' => array('type'=>'text', 'label'=>'Description', 'enabled'=>1, 'position'=>60, 'notnull'=>0, 'visible'=>3),
        'position' => array('type'=>'integer', 'label'=>'Position', 'enabled'=>1, 'position'=>100, 'notnull'=>0, 'visible'=>1),
        'active' => array('type'=>'tinyint(4)', 'label'=>'Status', 'enabled'=>1, 'position'=>200, 'notnull'=>0, 'visible'=>1, 'default'=>'1', 'index'=>1),
        'date_creation' => array('type'=>'datetime', 'label'=>'DateCreation', 'enabled'=>1, 'position'=>500, 'notnull'=>1, 'visible'=>-2),
        'tms' => array('type'=>'timestamp', 'label'=>'DateModification', 'enabled'=>1, 'position'=>501, 'notnull'=>0, 'visible'=>-2),
        'fk_user_creat' => array('type'=>'integer:User:user/class/user.class.php', 'label'=>'UserAuthor', 'enabled'=>1, 'position'=>510, 'notnull'=>1, 'visible'=>-2, 'foreignkey'=>'user.rowid'),
        'entity' => array('type'=>'integer', 'label'=>'Entity', 'default'=>1, 'enabled'=>1, 'visible'=>0, 'notnull'=>1, 'position'=>1000, 'index'=>1),
        'import_key' => array('type'=>'varchar(14)', 'label'=>'ImportId', 'enabled'=>1, 'visible'=>-2, 'notnull'=>0, 'index'=>0, 'position'=>1100),
    );

    public function __construct($db)
    {
        global $conf;
        
        $this->db = $db;
        $this->entity = $conf->entity;
        
        // List of fields in table
        $this->fields = array(
            'rowid' => array('type'=>'integer', 'label'=>'ID', 'enabled'=>1, 'position'=>1, 'notnull'=>1, 'visible'=>0),
            'label' => array('type'=>'varchar(255)', 'label'=>'Label', 'enabled'=>1, 'position'=>10, 'notnull'=>1, 'visible'=>1),
            'description' => array('type'=>'text', 'label'=>'Description', 'enabled'=>1, 'position'=>60, 'notnull'=>0, 'visible'=>3),
            'position' => array('type'=>'integer', 'label'=>'Position', 'enabled'=>1, 'position'=>100, 'notnull'=>0, 'visible'=>1),
            'active' => array('type'=>'tinyint(4)', 'label'=>'Status', 'enabled'=>1, 'position'=>200, 'notnull'=>0, 'visible'=>1, 'default'=>'1'),
            'date_creation' => array('type'=>'datetime', 'label'=>'DateCreation', 'enabled'=>1, 'position'=>500, 'notnull'=>1, 'visible'=>-2),
            'tms' => array('type'=>'timestamp', 'label'=>'DateModification', 'enabled'=>1, 'position'=>501, 'notnull'=>0, 'visible'=>-2),
            'fk_user_creat' => array('type'=>'integer', 'label'=>'UserAuthor', 'enabled'=>1, 'position'=>510, 'notnull'=>1, 'visible'=>-2),
            'entity' => array('type'=>'integer', 'label'=>'Entity', 'default'=>1, 'enabled'=>1, 'visible'=>0, 'notnull'=>1, 'position'=>1000)
        );
    }

    /**
     * Create category in database
     *
     * @param   User    $user       User that creates
     * @param   bool    $notrigger  false=launch triggers after, true=disable triggers
     * @return  int                 <0 if KO, Id of created object if OK
     */
    public function create(User $user, $notrigger = false)
    {
        global $conf;
        
        // Clean parameters
        $this->label = trim($this->label);
        $this->description = trim($this->description);
        $this->date_creation = dol_now();
        $this->fk_user_creat = $user->id;
        $this->entity = $conf->entity;
        
        $sql = "INSERT INTO ".MAIN_DB_PREFIX.$this->table_element;
        $sql .= " (label, description, position, active, date_creation, fk_user_creat, entity)";
        $sql .= " VALUES ('".$this->db->escape($this->label)."'";
        $sql .= ", ".($this->description ? "'".$this->db->escape($this->description)."'" : "null");
        $sql .= ", ".($this->position > 0 ? $this->position : "0");
        $sql .= ", ".($this->active ? "1" : "0");
        $sql .= ", '".$this->db->idate($this->date_creation)."'";
        $sql .= ", ".$this->fk_user_creat;
        $sql .= ", ".$conf->entity;
        $sql .= ")";
        
        $this->db->begin();
        
        $resql = $this->db->query($sql);
        if (!$resql) {
            $error = "Error ".$this->db->lasterror();
            $this->errors[] = $error;
            $this->db->rollback();
            return -1;
        }
        
        $this->id = $this->db->last_insert_id(MAIN_DB_PREFIX.$this->table_element);
        
        $this->db->commit();
        return $this->id;
    }

    /**
     * Load category from database
     *
     * @param   int     $id     Id of category
     * @return  int             <0 if KO, 0 if not found, >0 if OK
     */
    public function fetch($id)
    {
        return $this->fetchCommon($id);
    }

    /**
     * Update category in database
     *
     * @param   User    $user       User that modifies
     * @param   bool    $notrigger  false=launch triggers after, true=disable triggers
     * @return  int                 <0 if KO, >0 if OK
     */
    public function update(User $user, $notrigger = false)
    {
        return $this->updateCommon($user, $notrigger);
    }

    /**
     * Delete category from database
     *
     * @param   User    $user       User that deletes
     * @param   bool    $notrigger  false=launch triggers after, true=disable triggers
     * @return  int                 <0 if KO, >0 if OK
     */
    public function delete(User $user, $notrigger = false)
    {
        return $this->deleteCommon($user, $notrigger);
    }

    /**
     * Load list of categories
     *
     * @param   string  $sortorder  Sort Order
     * @param   string  $sortfield  Sort field
     * @param   int     $limit      Limit
     * @param   int     $offset     Offset
     * @param   array   $filter     Filter array
     * @return  array               Array of categories
     */
    public function fetchAll($sortorder = '', $sortfield = '', $limit = 0, $offset = 0, array $filter = array())
    {
        $sql = "SELECT t.rowid, t.label, t.description, t.position, t.active,";
        $sql .= " t.date_creation, t.tms, t.fk_user_creat";
        $sql .= " FROM " . MAIN_DB_PREFIX . $this->table_element . " as t";
        $sql .= " WHERE 1 = 1";

        // Add filters
        if (count($filter) > 0) {
            foreach ($filter as $key => $value) {
                if ($key == 'rowid') $sql .= " AND t.rowid = " . ((int) $value);
                if ($key == 'label') $sql .= " AND t.label LIKE '%" . $this->db->escape($value) . "%'";
                if ($key == 'active') $sql .= " AND t.active = " . ((int) $value);
            }
        }

        if (!empty($sortfield)) {
            $sql .= $this->db->order($sortfield, $sortorder);
        }
        if (!empty($limit)) {
            $sql .= $this->db->plimit($limit, $offset);
        }

        $result = $this->db->query($sql);
        if ($result) {
            $num = $this->db->num_rows($result);
            $i = 0;
            $categories = array();
            while ($i < $num) {
                $obj = $this->db->fetch_object($result);
                $category = new Checks5Category($this->db);
                $category->setVarsFromFetchObj($obj);
                $categories[] = $category;
                $i++;
            }
            return $categories;
        } else {
            $this->error = $this->db->lasterror();
            return -1;
        }
    }
}
