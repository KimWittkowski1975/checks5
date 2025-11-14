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
 * Class for Template
 */
class Checks5Template extends CommonObject
{
    /**
     * @var string ID of module.
     */
    public $module = 'checks5';

    /**
     * @var string ID to identify managed object
     */
    public $element = 'checks5_template';

    /**
     * @var string Name of table without prefix where object is stored
     */
    public $table_element = 'checks5_template';

    /**
     * @var string Reference
     */
    public $ref;

    /**
     * @var string Version number
     */
    public $version;

    /**
     * @var string Label of template
     */
    public $label;

    /**
     * @var string Description
     */
    public $description;

    /**
     * @var int Status
     */
    public $active;

    /**
     * @var int Project ID (deprecated - use $products array)
     */
    public $fk_project;

    /**
     * @var array Array of project IDs assigned to this template
     */
    public $products = array();

    /**
     * @var array Array of checkpoints
     */
    public $checkpoints = array();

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
     * Generate next reference number for template
     *
     * @return string Reference number
     */
    public function getNextNumRef()
    {
        global $conf;
        
        // Get next number
        $sql = "SELECT MAX(CAST(SUBSTRING(ref, 5) AS UNSIGNED)) as max_num";
        $sql .= " FROM " . MAIN_DB_PREFIX . $this->table_element;
        $sql .= " WHERE ref LIKE 'TPL-%'";
        
        $result = $this->db->query($sql);
        if ($result) {
            $obj = $this->db->fetch_object($result);
            $max_num = $obj->max_num ? $obj->max_num : 0;
            $next_num = $max_num + 1;
            return sprintf('TPL-%04d', $next_num);
        } else {
            return 'TPL-0001';
        }
    }

    /**
     * Create template in database
     *
     * @param   User    $user       User that creates
     * @param   bool    $notrigger  false=launch triggers after, true=disable triggers
     * @return  int                 <0 if KO, Id of created object if OK
     */
    public function create(User $user, $notrigger = false)
    {
        global $conf;
        
        $error = 0;
        
        $this->date_creation = dol_now();
        $this->fk_user_creat = $user->id;
        $this->entity = $conf->entity;
        
        // Clean parameters
        $this->ref = trim($this->ref);
        $this->label = trim($this->label);
        $this->description = trim($this->description);
        
        if (empty($this->ref)) {
            $this->ref = $this->getNextNumRef();
        }
        
        $this->db->begin();
        
        // Insert main record
        $sql = "INSERT INTO ".MAIN_DB_PREFIX.$this->table_element;
        $sql .= " (ref, version, label, description, active, fk_project, date_creation, fk_user_creat, entity)";
        $sql .= " VALUES (";
        $sql .= "'".$this->db->escape($this->ref)."'";
        $sql .= ", '".$this->db->escape($this->version)."'";
        $sql .= ", '".$this->db->escape($this->label)."'";
        $sql .= ", ".($this->description ? "'".$this->db->escape($this->description)."'" : "null");
        $sql .= ", ".($this->active ? "1" : "0");
        $sql .= ", ".($this->fk_project > 0 ? $this->fk_project : "null");
        $sql .= ", '".$this->db->idate($this->date_creation)."'";
        $sql .= ", ".$this->fk_user_creat;
        $sql .= ", ".$this->entity;
        $sql .= ")";
        
        $resql = $this->db->query($sql);
        if ($resql) {
            $this->id = $this->db->last_insert_id(MAIN_DB_PREFIX.$this->table_element);
            
            // Create checkpoint associations
            if (!empty($this->checkpoints) && is_array($this->checkpoints)) {
                $position = 1;
                foreach ($this->checkpoints as $checkpoint_id) {
                    $sql = "INSERT INTO " . MAIN_DB_PREFIX . "checks5_template_checkpoint";
                    $sql .= " (fk_template, fk_checkpoint, position)";
                    $sql .= " VALUES (" . $this->id . ", " . intval($checkpoint_id) . ", " . $position . ")";
                    
                    $resql2 = $this->db->query($sql);
                    if (!$resql2) {
                        $this->error = $this->db->lasterror();
                        $error++;
                        break;
                    }
                    $position++;
                }
            }
            
            if (!$error) {
                $this->db->commit();
                return $this->id;
            } else {
                $this->db->rollback();
                return -1;
            }
        } else {
            $this->error = $this->db->lasterror();
            $this->db->rollback();
            return -1;
        }
    }

    /**
     * Find template by product ID
     *
     * @param   int     $product_id     Project ID
     * @return  int                     Template ID if found, 0 if not found, <0 if error
     */
    public function fetchByProject($product_id)
    {
        // Updated to use new template_product table
        $sql = "SELECT DISTINCT t.rowid FROM ".MAIN_DB_PREFIX.$this->table_element." t";
        $sql .= " JOIN ".MAIN_DB_PREFIX."checks5_template_product tp ON t.rowid = tp.fk_template";
        $sql .= " WHERE tp.fk_project = ".((int) $product_id);
        $sql .= " AND t.active = 1";
        $sql .= " ORDER BY t.version DESC LIMIT 1";
        
        $result = $this->db->query($sql);
        if ($result) {
            if ($this->db->num_rows($result)) {
                $obj = $this->db->fetch_object($result);
                return $this->fetch($obj->rowid);
            }
            return 0; // No template found for this product
        } else {
            $this->error = $this->db->lasterror();
            return -1;
        }
    }

    /**
     * Fetch all checkpoints assigned to this template
     *
     * @return  int     <0 if error, >=0 if success
     */
    public function fetchCheckpoints()
    {
        if (empty($this->id)) {
            return -1;
        }

        $this->checkpoints = array();
        
        $sql = "SELECT tc.fk_checkpoint, tc.position, c.label, c.description, c.answer_type, c.fk_category";
        $sql .= " FROM ".MAIN_DB_PREFIX."checks5_template_checkpoint tc";
        $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_checkpoint c ON tc.fk_checkpoint = c.rowid";
        $sql .= " WHERE tc.fk_template = ".$this->id;
        $sql .= " ORDER BY tc.position ASC";
        
        $result = $this->db->query($sql);
        if ($result) {
            while ($obj = $this->db->fetch_object($result)) {
                $checkpoint = new stdClass();
                $checkpoint->id = $obj->fk_checkpoint;
                $checkpoint->label = $obj->label;
                $checkpoint->description = $obj->description;
                $checkpoint->answer_type = $obj->answer_type;
                $checkpoint->fk_category = $obj->fk_category;
                $checkpoint->position = $obj->position;
                $this->checkpoints[] = $checkpoint;
            }
            return count($this->checkpoints);
        } else {
            $this->error = $this->db->lasterror();
            return -1;
        }
    }

    /**
     * Load template from database
     *
     * @param   int     $id     Id of template
     * @param   string  $ref    Reference of template
     * @return  int             <0 if KO, 0 if not found, >0 if OK
     */
    public function fetch($id, $ref = '')
    {
        dol_syslog("Template fetch called with ID: " . $id . ", Ref: " . $ref);
        
        $sql = "SELECT rowid, ref, version, label, description, active, fk_project,";
        $sql .= " date_creation, tms, fk_user_creat, fk_user_modif, entity";
        $sql .= " FROM " . MAIN_DB_PREFIX . $this->table_element;
        $sql .= " WHERE ";
        
        if (!empty($id)) {
            $sql .= "rowid = " . ((int) $id);
        } else if (!empty($ref)) {
            $sql .= "ref = '" . $this->db->escape($ref) . "'";
        } else {
            return 0;
        }
        
        $result = $this->db->query($sql);
        if ($result) {
            if ($this->db->num_rows($result)) {
                $obj = $this->db->fetch_object($result);
                
                $this->id = $obj->rowid;
                $this->ref = $obj->ref;
                $this->version = $obj->version;
                $this->label = $obj->label;
                $this->description = $obj->description;
                $this->active = $obj->active;
                $this->fk_project = $obj->fk_project;
                $this->date_creation = $obj->date_creation;
                $this->tms = $obj->tms;
                $this->fk_user_creat = $obj->fk_user_creat;
                $this->fk_user_modif = $obj->fk_user_modif;
                $this->entity = $obj->entity;
                
                // Load checkpoints
                $sql = "SELECT c.rowid";
                $sql .= " FROM " . MAIN_DB_PREFIX . "checks5_checkpoint as c";
                $sql .= " JOIN " . MAIN_DB_PREFIX . "checks5_template_checkpoint as tc ON tc.fk_checkpoint = c.rowid";
                $sql .= " WHERE tc.fk_template = " . $this->id;
                $sql .= " ORDER BY tc.position ASC";

                $resql = $this->db->query($sql);
                if ($resql) {
                    $this->checkpoints = array();
                    while ($obj = $this->db->fetch_object($resql)) {
                        $this->checkpoints[] = $obj->rowid;
                    }
                }
                
                dol_syslog("Template fetched successfully - ID: " . $this->id . ", Ref: " . $this->ref);
                return 1;
            } else {
                dol_syslog("Template not found - ID: " . $id . ", Ref: " . $ref);
                return 0;
            }
        } else {
            $this->error = $this->db->lasterror();
            dol_syslog("Template fetch error: " . $this->error, LOG_ERR);
            return -1;
        }
    }

    /**
     * Update template in database
     *
     * @param   User    $user       User that modifies
     * @param   bool    $notrigger  false=launch triggers after, true=disable triggers
     * @return  int                 <0 if KO, >0 if OK
     */
    public function update(User $user, $notrigger = false)
    {
        $error = 0;
        
        // Debug: Check ID before update
        dol_syslog("Template update - ID: " . $this->id . ", Ref: " . $this->ref);
        
        if (empty($this->id)) {
            $this->error = "Cannot update template: ID is empty";
            return -1;
        }
        
        $this->db->begin();

        // Update main table directly instead of using updateCommon
        $sql = "UPDATE " . MAIN_DB_PREFIX . $this->table_element . " SET";
        $sql .= " label = '" . $this->db->escape($this->label) . "'";
        $sql .= ", description = " . ($this->description ? "'" . $this->db->escape($this->description) . "'" : "null");
        $sql .= ", fk_project = " . ($this->fk_project > 0 ? $this->fk_project : "null");
        $sql .= ", active = " . ($this->active ? "1" : "0");
        $sql .= ", fk_user_modif = " . $user->id;
        $sql .= ", tms = '" . $this->db->idate(dol_now()) . "'";
        $sql .= " WHERE rowid = " . $this->id;
        
        $resql = $this->db->query($sql);
        if ($resql) {
            // Update checkpoint associations
            $sql = "DELETE FROM " . MAIN_DB_PREFIX . "checks5_template_checkpoint";
            $sql .= " WHERE fk_template = " . $this->id;
            
            $resql = $this->db->query($sql);
            if (!$resql) {
                $this->error = $this->db->lasterror();
                $this->db->rollback();
                return -1;
            }

            if (!empty($this->checkpoints) && is_array($this->checkpoints)) {
                $position = 1;
                foreach ($this->checkpoints as $checkpoint_id) {
                    $sql = "INSERT INTO " . MAIN_DB_PREFIX . "checks5_template_checkpoint";
                    $sql .= " (fk_template, fk_checkpoint, position)";
                    $sql .= " VALUES (" . $this->id . ", " . intval($checkpoint_id) . ", " . $position . ")";
                    
                    $resql = $this->db->query($sql);
                    if (!$resql) {
                        $this->error = $this->db->lasterror();
                        $this->db->rollback();
                        return -1;
                    }
                    $position++;
                }
            }

            $this->db->commit();
            return 1;
        } else {
            $this->error = $this->db->lasterror();
            $this->db->rollback();
            return -1;
        }
    }

    /**
     * Delete template from database
     *
     * @param   User    $user       User that deletes
     * @param   bool    $notrigger  false=launch triggers after, true=disable triggers
     * @return  int                 <0 if KO, >0 if OK
     */
    public function delete(User $user, $notrigger = false)
    {
        $this->db->begin();

        // Delete checkpoint associations
        $sql = "DELETE FROM " . MAIN_DB_PREFIX . "checks5_template_checkpoint";
        $sql .= " WHERE fk_template = " . $this->id;
        
        $resql = $this->db->query($sql);
        if (!$resql) {
            $this->error = $this->db->lasterror();
            $this->db->rollback();
            return -1;
        }

        $result = $this->deleteCommon($user, $notrigger);
        if ($result > 0) {
            $this->db->commit();
            return 1;
        }

        $this->db->rollback();
        return -1;
    }

    /**
     * Clone a template
     *
     * @param   User    $user       User that clones
     * @param   string  $newref     New reference for cloned template
     * @return  int                 <0 if KO, Id of created object if OK
     */
    public function createClone(User $user, $newref = '')
    {
        $clone = new Checks5Template($this->db);

        $clone->ref = empty($newref) ? $this->ref . '-COPY' : $newref;
        $clone->version = '1.0';
        $clone->label = $this->label . ' (copy)';
        $clone->description = $this->description;
        $clone->active = 1;
        $clone->checkpoints = $this->checkpoints;

        return $clone->create($user);
    }

    /**
     * Create new version of template
     *
     * @param   User    $user       User that creates new version
     * @return  int                 <0 if KO, Id of created object if OK
     */
    public function createNewVersion(User $user)
    {
        // Parse current version and increment
        $version_parts = explode('.', $this->version);
        $new_version = $version_parts[0] . '.' . (intval($version_parts[1]) + 1);

        $newversion = new Checks5Template($this->db);
        $newversion->ref = $this->ref;
        $newversion->version = $new_version;
        $newversion->label = $this->label;
        $newversion->description = $this->description;
        $newversion->active = 1;
        $newversion->checkpoints = $this->checkpoints;

        // Deactivate old version
        $this->active = 0;
        $this->update($user);

        return $newversion->create($user);
    }

    /**
     * Load list of templates
     *
     * @param   string  $sortorder  Sort Order
     * @param   string  $sortfield  Sort field
     * @param   int     $limit      Limit
     * @param   int     $offset     Offset
     * @param   array   $filter     Filter array
     * @return  array               Array of templates
     */
    public function fetchAll($sortorder = '', $sortfield = '', $limit = 0, $offset = 0, array $filter = array())
    {
        $sql = "SELECT t.rowid, t.ref, t.version, t.label, t.description, t.active,";
        $sql .= " t.date_creation, t.tms, t.fk_user_creat, t.fk_user_modif";
        $sql .= " FROM " . MAIN_DB_PREFIX . $this->table_element . " as t";
        $sql .= " WHERE 1 = 1";

        if (count($filter) > 0) {
            foreach ($filter as $key => $value) {
                if ($key == 'rowid') $sql .= " AND t.rowid = " . ((int) $value);
                if ($key == 'ref') $sql .= " AND t.ref LIKE '%" . $this->db->escape($value) . "%'";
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
            $templates = array();
            while ($i < $num) {
                $obj = $this->db->fetch_object($result);
                $template = new Checks5Template($this->db);
                $template->setVarsFromFetchObj($obj);
                $templates[] = $template;
                $i++;
            }
            return $templates;
        }
        
        $this->error = $this->db->lasterror();
        return -1;
    }

    /**
     * Fetch all products linked to a template
     * @param int $templateId
     * @return array Array of project IDs (for backward compatibility)
     */
    public function fetchProjects($templateId)
    {
        global $db;
        
        // Check parameter
        if (empty($templateId) || $templateId <= 0) {
            dol_syslog("template.class.php::fetchProjects Error: templateId is empty or invalid: ".$templateId, LOG_ERR);
            return array();
        }
        
        // Use proper MAIN_DB_PREFIX instead of hardcoded llx_
        $sql = "SELECT fk_project FROM ".MAIN_DB_PREFIX."checks5_template_product WHERE fk_template = " . intval($templateId);
        
        dol_syslog("template.class.php::fetchProjects SQL: ".$sql, LOG_DEBUG);
        
        $resql = $db->query($sql);
        $products = [];
        
        if ($resql) {
            while ($obj = $db->fetch_object($resql)) {
                $products[] = $obj->fk_project;
            }
            dol_syslog("template.class.php::fetchProjects Found ".count($products)." products for template ".$templateId, LOG_DEBUG);
        } else {
            dol_syslog("template.class.php::fetchProjects Error: ".$db->lasterror(), LOG_ERR);
            dol_print_error($db);
        }
        
        return $products;
    }
    
    /**
     * Fetch all products linked to a template with complete information
     * @param int $templateId
     * @return array Array of product objects with all fields
     */
    public function fetchProjectsWithInfo($templateId)
    {
        global $db;
        
        // Check parameter
        if (empty($templateId) || $templateId <= 0) {
            dol_syslog("template.class.php::fetchProjectsWithInfo Error: templateId is empty or invalid: ".$templateId, LOG_ERR);
            return array();
        }
        
        // Use proper MAIN_DB_PREFIX instead of hardcoded llx_
        $sql = "SELECT * FROM ".MAIN_DB_PREFIX."checks5_template_product WHERE fk_template = " . intval($templateId) . " ORDER BY position ASC";
        
        dol_syslog("template.class.php::fetchProjectsWithInfo SQL: ".$sql, LOG_DEBUG);
        
        $resql = $db->query($sql);
        $products = [];
        
        if ($resql) {
            while ($obj = $db->fetch_object($resql)) {
                $productInfo = new stdClass();
                $productInfo->id = $obj->fk_project;
                $productInfo->position = $obj->position;
                $productInfo->date_creation = $obj->date_creation;
                $productInfo->fk_user_creat = $obj->fk_user_creat;
                $products[] = $productInfo;
            }
            dol_syslog("template.class.php::fetchProjectsWithInfo Found ".count($products)." products for template ".$templateId, LOG_DEBUG);
        } else {
            dol_syslog("template.class.php::fetchProjectsWithInfo Error: ".$db->lasterror(), LOG_ERR);
            dol_print_error($db);
        }
        
        return $products;
    }

    /**
     * Add a product to a template
     * @param int $templateId
     * @param int $productId
     * @param int $position Optional position, defaults to 1
     * @return bool
     */
    public function addProject($templateId, $productId, $position = 1)
    {
        global $db, $user;
        
        // Check parameters
        if (empty($templateId) || $templateId <= 0) {
            dol_syslog("template.class.php::addProject Error: templateId is empty or invalid: ".$templateId, LOG_ERR);
            $this->error = "Invalid template ID";
            return false;
        }
        if (empty($productId) || $productId <= 0) {
            dol_syslog("template.class.php::addProject Error: productId is empty or invalid: ".$productId, LOG_ERR);
            $this->error = "Invalid product ID";
            return false;
        }
        
        // Ensure user is defined
        if (empty($user) || empty($user->id)) {
            dol_syslog("template.class.php::addProject Warning: user is not defined, using admin ID", LOG_WARNING);
            $userId = 1; // Admin user as fallback
        } else {
            $userId = intval($user->id);
        }
        
        $now = dol_now();
        $position = intval($position) > 0 ? intval($position) : 1;
        
        $this->db->begin();
        
        try {
            // Use proper MAIN_DB_PREFIX instead of hardcoded llx_
            $sql = "INSERT INTO ".MAIN_DB_PREFIX."checks5_template_product "
                . "(fk_template, fk_project, date_creation, fk_user_creat, position) "
                . "VALUES (" 
                . intval($templateId) . ", " 
                . intval($productId) . ", '"
                . $db->idate($now) . "', " 
                . $userId . ", "
                . $position . ")";
                
            dol_syslog("template.class.php::addProject SQL: ".$sql, LOG_DEBUG);
            
            $resql = $db->query($sql);
            
            if (!$resql) {
                throw new Exception($db->lasterror());
            }
            
            $this->db->commit();
            dol_syslog("template.class.php::addProject Success adding product ".$productId." to template ".$templateId, LOG_DEBUG);
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            dol_syslog("template.class.php::addProject Error: ".$e->getMessage(), LOG_ERR);
            $this->error = $e->getMessage();
            dol_print_error($db);
            return false;
        }
    }

    /**
     * Remove a product from a template
     * @param int $templateId
     * @param int $productId
     * @return bool
     */
    public function removeProject($templateId, $productId)
    {
        global $db;
        
        // Check parameters
        if (empty($templateId) || $templateId <= 0) {
            dol_syslog("template.class.php::removeProject Error: templateId is empty or invalid: ".$templateId, LOG_ERR);
            $this->error = "Invalid template ID";
            return false;
        }
        if (empty($productId) || $productId <= 0) {
            dol_syslog("template.class.php::removeProject Error: productId is empty or invalid: ".$productId, LOG_ERR);
            $this->error = "Invalid product ID";
            return false;
        }
        
        // Use proper MAIN_DB_PREFIX instead of hardcoded llx_
        $sql = "DELETE FROM ".MAIN_DB_PREFIX."checks5_template_product WHERE fk_template = " . intval($templateId) . " AND fk_project = " . intval($productId);
        
        dol_syslog("template.class.php::removeProject SQL: ".$sql, LOG_DEBUG);
        
        $resql = $db->query($sql);
        
        if ($resql) {
            dol_syslog("template.class.php::removeProject Success removing product ".$productId." from template ".$templateId, LOG_DEBUG);
            return true;
        } else {
            dol_syslog("template.class.php::removeProject Error: ".$db->lasterror(), LOG_ERR);
            $this->error = $db->lasterror();
            dol_print_error($db);
            return false;
        }
    }
}
