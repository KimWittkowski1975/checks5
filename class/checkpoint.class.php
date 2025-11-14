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
 * Class for Checkpoint
 */
class Checks5Checkpoint extends CommonObject
{
    /**
     * @var string ID of module.
     */
    public $module = 'checks5';

    /**
     * @var string ID to identify managed object
     */
    public $element = 'checks5_checkpoint';

    /**
     * @var string Name of table without prefix where object is stored
     */
    public $table_element = 'checks5_checkpoint';

    /**
     * @var int Category ID
     */
    public $fk_category;

    /**
     * @var string Label of checkpoint
     */
    public $label;

    /**
     * @var string Description
     */
    public $description;

    /**
     * @var string Answer type (boolean, text, multiple_choice)
     */
    public $answer_type;

    /**
     * @var string Options for select type (comma-separated values)
     */
    public $options;

    /**
     * @var int Position
     */
    public $position;

    /**
     * @var bool Is mandatory
     */
    public $is_mandatory;

    /**
     * @var bool Allow images
     */
    public $allow_images;

    /**
     * @var bool Allow multiple selection from list
     */
    public $allow_multiple_selection;

    /**
     * @var bool Allow file upload
     */
    public $allow_file_upload;

    /**
     * @var bool Mark as stopper (requires action)
     */
    public $is_stopper;

    /**
     * @var string Field type (standard, textarea, multi_select, file_upload)
     */
    public $field_type;

    /**
     * @var int Status
     */
    public $active;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        global $conf;
        
        $this->db = $db;
        $this->entity = $conf->entity;
        
        // List of fields in table
        $this->fields = array(
            'rowid' => array('type'=>'integer', 'label'=>'ID', 'enabled'=>1, 'position'=>1, 'notnull'=>1, 'visible'=>0),
            'fk_category' => array('type'=>'integer', 'label'=>'Category', 'enabled'=>1, 'position'=>10, 'notnull'=>1, 'visible'=>1),
            'label' => array('type'=>'varchar(255)', 'label'=>'Label', 'enabled'=>1, 'position'=>20, 'notnull'=>1, 'visible'=>1),
            'description' => array('type'=>'text', 'label'=>'Description', 'enabled'=>1, 'position'=>30, 'notnull'=>0, 'visible'=>3),
            'answer_type' => array('type'=>'varchar(20)', 'label'=>'AnswerType', 'enabled'=>1, 'position'=>40, 'notnull'=>1, 'visible'=>1),
            'options' => array('type'=>'text', 'label'=>'Options', 'enabled'=>1, 'position'=>45, 'notnull'=>0, 'visible'=>1),
            'position' => array('type'=>'integer', 'label'=>'Position', 'enabled'=>1, 'position'=>50, 'notnull'=>0, 'visible'=>1),
            'is_mandatory' => array('type'=>'tinyint(4)', 'label'=>'IsMandatory', 'enabled'=>1, 'position'=>60, 'notnull'=>0, 'visible'=>1, 'default'=>'0'),
            'allow_images' => array('type'=>'tinyint(4)', 'label'=>'AllowImages', 'enabled'=>1, 'position'=>70, 'notnull'=>0, 'visible'=>1, 'default'=>'0'),
            'allow_multiple_selection' => array('type'=>'tinyint(4)', 'label'=>'AllowMultipleSelection', 'enabled'=>1, 'position'=>71, 'notnull'=>0, 'visible'=>1, 'default'=>'0'),
            'allow_file_upload' => array('type'=>'tinyint(4)', 'label'=>'AllowFileUpload', 'enabled'=>1, 'position'=>72, 'notnull'=>0, 'visible'=>1, 'default'=>'0'),
            'is_stopper' => array('type'=>'tinyint(4)', 'label'=>'IsStopper', 'enabled'=>1, 'position'=>73, 'notnull'=>0, 'visible'=>1, 'default'=>'0'),
            'field_type' => array('type'=>'varchar(50)', 'label'=>'FieldType', 'enabled'=>1, 'position'=>74, 'notnull'=>0, 'visible'=>1, 'default'=>'standard'),
            'active' => array('type'=>'tinyint(4)', 'label'=>'Status', 'enabled'=>1, 'position'=>200, 'notnull'=>0, 'visible'=>1, 'default'=>'1'),
            'date_creation' => array('type'=>'datetime', 'label'=>'DateCreation', 'enabled'=>1, 'position'=>500, 'notnull'=>1, 'visible'=>-2),
            'tms' => array('type'=>'timestamp', 'label'=>'DateModification', 'enabled'=>1, 'position'=>501, 'notnull'=>0, 'visible'=>-2),
            'fk_user_creat' => array('type'=>'integer', 'label'=>'UserAuthor', 'enabled'=>1, 'position'=>510, 'notnull'=>1, 'visible'=>-2),
            'entity' => array('type'=>'integer', 'label'=>'Entity', 'default'=>1, 'enabled'=>1, 'visible'=>0, 'notnull'=>1, 'position'=>1000)
        );
    }

    /**
     * Create checkpoint in database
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
        $this->answer_type = trim($this->answer_type);
        $this->date_creation = dol_now();
        $this->fk_user_creat = $user->id;
        $this->entity = $conf->entity;
        
        if (empty($this->fk_category) || $this->fk_category < 0) {
            $this->errors[] = 'ErrorCategoryRequired';
            return -1;
        }
        
        $sql = "INSERT INTO ".MAIN_DB_PREFIX.$this->table_element;
        $sql .= " (label, description, fk_category, answer_type, options, position, is_mandatory,";
        $sql .= " allow_images, allow_multiple_selection, allow_file_upload, is_stopper, field_type, active, date_creation, fk_user_creat, entity)";
        $sql .= " VALUES ('".$this->db->escape($this->label)."'";
        $sql .= ", ".($this->description ? "'".$this->db->escape($this->description)."'" : "null");
        $sql .= ", ".$this->fk_category;
        $sql .= ", '".$this->db->escape($this->answer_type)."'";
        $sql .= ", ".($this->options ? "'".$this->db->escape($this->options)."'" : "null");
        $sql .= ", ".($this->position > 0 ? $this->position : "0");
        $sql .= ", ".($this->is_mandatory ? "1" : "0");
        $sql .= ", ".($this->allow_images ? "1" : "0");
        $sql .= ", ".(!empty($this->allow_multiple_selection) ? "1" : "0");
        $sql .= ", ".(!empty($this->allow_file_upload) ? "1" : "0");
        $sql .= ", ".(!empty($this->is_stopper) ? "1" : "0");
        $sql .= ", ".(!empty($this->field_type) ? "'".$this->db->escape($this->field_type)."'" : "'standard'");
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
     * Load checkpoint from database
     *
     * @param   int     $id     Id of checkpoint
     * @return  int             <0 if KO, 0 if not found, >0 if OK
     */
    public function fetch($id)
    {
        return $this->fetchCommon($id);
    }

    /**
     * Update checkpoint in database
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
     * Delete checkpoint from database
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
     * Load list of checkpoints
     *
     * @param   string  $sortorder  Sort Order
     * @param   string  $sortfield  Sort field
     * @param   int     $limit      Limit
     * @param   int     $offset     Offset
     * @param   array   $filter     Filter array
     * @return  array               Array of checkpoints
     */
    public function fetchAll($sortorder = 'ASC', $sortfield = 't.position', $limit = 0, $offset = 0, array $filter = array())
    {
        global $conf, $user;
        
        dol_syslog(get_class($this)."::fetchAll sortorder=".$sortorder.", sortfield=".$sortfield, LOG_DEBUG);
        
        $sql = "SELECT t.rowid, t.fk_category, t.label, t.description, t.answer_type,";
        $sql .= " t.position, t.is_mandatory, t.allow_images, t.allow_multiple_selection,";
        $sql .= " t.allow_file_upload, t.is_stopper, t.field_type, t.active,";
        $sql .= " t.date_creation, t.tms, t.fk_user_creat, c.label as category_label";
        $sql .= " FROM " . MAIN_DB_PREFIX . $this->table_element . " as t";
        $sql .= " LEFT JOIN " . MAIN_DB_PREFIX . "checks5_category as c ON t.fk_category = c.rowid";
        $sql .= " WHERE 1 = 1";

        // Add filters
        if (count($filter) > 0) {
            foreach ($filter as $key => $value) {
                if ($key == 'rowid') $sql .= " AND t.rowid = " . ((int) $value);
                if ($key == 'fk_category') $sql .= " AND t.fk_category = " . ((int) $value);
                if ($key == 'label') $sql .= " AND t.label LIKE '%" . $this->db->escape($value) . "%'";
                if ($key == 'active') $sql .= " AND t.active = " . ((int) $value);
            }
        }

        if (!empty($sortfield)) {
            // Handle sortfield with table prefixes correctly
            if (strpos($sortfield, 'c.label') !== false) {
                $sql .= " ORDER BY c.label ASC, t.position ASC";
            } else {
                $sql .= $this->db->order($sortfield, $sortorder);
            }
        } else {
            $sql .= " ORDER BY c.label ASC, t.position ASC";
        }
        if (!empty($limit)) {
            $sql .= $this->db->plimit($limit, $offset);
        }

        $result = $this->db->query($sql);
        if ($result) {
            $num = $this->db->num_rows($result);
            $i = 0;
            $checkpoints = array();
            while ($i < $num) {
                $obj = $this->db->fetch_object($result);
                $checkpoint = new Checks5Checkpoint($this->db);
                
                // Manually set properties from database object
                $checkpoint->id = $obj->rowid;
                $checkpoint->ref = $obj->rowid; // Use rowid as ref since ref field doesn't exist
                $checkpoint->label = $obj->label;
                $checkpoint->description = $obj->description;
                $checkpoint->answer_type = $obj->answer_type;
                $checkpoint->fk_category = $obj->fk_category;
                $checkpoint->position = $obj->position;
                $checkpoint->is_mandatory = $obj->is_mandatory;
                $checkpoint->allow_images = $obj->allow_images;
                $checkpoint->allow_multiple_selection = $obj->allow_multiple_selection;
                $checkpoint->allow_file_upload = $obj->allow_file_upload;
                $checkpoint->is_stopper = $obj->is_stopper;
                $checkpoint->field_type = $obj->field_type;
                $checkpoint->active = $obj->active;
                
                $checkpoints[] = $checkpoint;
                $i++;
            }
            return $checkpoints;
        } else {
            $this->error = $this->db->lasterror();
            return -1;
        }
    }

    /**
     * Load all checkpoints linked to a template
     *
     * @param  int     $templateId    Template ID
     * @param  string  $sortorder     Sort Order
     * @param  string  $sortfield     Sort field
     * @param  int     $limit         offset limit
     * @param  int     $offset        offset limit
     * @param  array   $filter        filter array
     * @return int                    int <0 if KO, array of pages if OK
     */
    public function fetchAllByTemplate($templateId, $sortorder = 'ASC', $sortfield = 'c.position', $limit = 0, $offset = 0, array $filter = array())
    {
        global $conf;

        $checkpoints = array();

        $sql = 'SELECT c.rowid, c.label, c.description, c.answer_type, c.fk_category, c.position, c.is_mandatory, c.allow_images, c.allow_multiple_selection, c.allow_file_upload, c.is_stopper, c.field_type, c.active';
        $sql .= ' FROM '.MAIN_DB_PREFIX.'checks5_checkpoint as c';
        $sql .= ' INNER JOIN '.MAIN_DB_PREFIX.'checks5_template_checkpoint as tc ON c.rowid = tc.fk_checkpoint';
        $sql .= ' WHERE tc.fk_template = '.((int) $templateId);
        $sql .= ' AND c.entity IN ('.getEntity('checkpoint').')';

        // Manage filter
        foreach ($filter as $key => $value) {
            if ($key == 'c.label') $sql .= " AND c.label LIKE '%".$this->db->escape($value)."%'";
            if ($key == 'c.active') $sql .= " AND c.active = ".((int) $value);
        }

        $sql .= $this->db->order($sortfield, $sortorder);
        if (!empty($limit)) $sql .= $this->db->plimit($limit, $offset);

        dol_syslog(get_class($this)."::fetchAllByTemplate", LOG_DEBUG);
        $resql = $this->db->query($sql);
        if ($resql) {
            $num = $this->db->num_rows($resql);
            $i = 0;
            while ($i < $num) {
                $obj = $this->db->fetch_object($resql);

                $checkpoint = new Checks5Checkpoint($this->db);
                
                // Manually set properties from database object
                $checkpoint->id = $obj->rowid;
                $checkpoint->label = $obj->label;
                $checkpoint->description = $obj->description;
                $checkpoint->answer_type = $obj->answer_type;
                $checkpoint->fk_category = $obj->fk_category;
                $checkpoint->position = $obj->position;
                $checkpoint->is_mandatory = $obj->is_mandatory;
                $checkpoint->allow_images = $obj->allow_images;
                $checkpoint->allow_multiple_selection = $obj->allow_multiple_selection;
                $checkpoint->allow_file_upload = $obj->allow_file_upload;
                $checkpoint->is_stopper = $obj->is_stopper;
                $checkpoint->field_type = $obj->field_type;
                $checkpoint->active = $obj->active;
                
                $checkpoints[] = $checkpoint;
                $i++;
            }
            return $checkpoints;
        } else {
            $this->error = $this->db->lasterror();
            return -1;
        }
    }
}
