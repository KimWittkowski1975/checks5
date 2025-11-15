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
require_once DOL_DOCUMENT_ROOT . '/projet/class/project.class.php';
require_once __DIR__ . '/template.class.php';

/**
 * Class for Protocol
 */
class Checks5Protocol extends CommonObject
{
    /**
     * @var string ID of module.
     */
    public $module = 'checks5';

    /**
     * @var string ID to identify managed object
     */
    public $element = 'checks5_protocol';

    /**
     * @var string Name of table without prefix where object is stored
     */
    public $table_element = 'checks5_protocol';

    /**
     * @var string Reference
     */
    public $ref;

    /**
     * @var int Template ID
     */
    public $fk_template;

    /**
     * @var string Template version
     */
    public $fk_template_version;

    /**
     * @var int Project ID
     */
    public $fk_project;

    /**
     * @var string Serial number
     */
    public $serial_number;

    /**
     * @var int Status - 0=Draft, 1=Validated, 2=InProgress, 3=Completed, 9=Cancelled
     */
    public $status;

    /**
     * @var bool Result (pass/fail)
     */
    public $result;

    /**
     * @var string Private note
     */
    public $note_private;

    /**
     * @var string Public note
     */
    public $note_public;

    /**
     * @var string Signature name
     */
    public $signature_name;

    /**
     * @var string Signature data (base64 PNG)
     */
    public $signature_data;

    /**
     * @var string Signature date
     */
    public $signature_date;

    /**
     * @var string Signature IP address
     */
    public $signature_ip;

    /**
     * @var int User who created
     */
    public $fk_user_creat;

    /**
     * @var int User who modified
     */
    public $fk_user_modif;

    /**
     * @var string Date creation
     */
    public $date_creation;

    /**
     * @var string Date modification
     */
    public $tms;

    /**
     * @var string Last main document
     */
    public $last_main_doc;

    /**
     * @var string PDF model
     */
    public $model_pdf;

    /**
     * @var string Import key
     */
    public $import_key;

    /**
     * @var int Entity
     */
    public $entity;

    /**
     * @var array Array of answers
     */
    public $answers = array();

    /**
     * @var array Array of files
     */
    public $files = array();

    /**
     * Status constants - Dolibarr standard
     */
    const STATUS_DRAFT = 0;
    const STATUS_VALIDATED = 1;
    const STATUS_INPROGRESS = 2;
    const STATUS_COMPLETED = 3;
    const STATUS_CANCELLED = 9;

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
     * Generate next reference
     *
     * @return  string  Next reference
     */
    public function getNextNumRef()
    {
        global $db, $conf;
        
        $sql = "SELECT MAX(CAST(SUBSTRING(ref, 5) AS UNSIGNED)) as maxref FROM ".MAIN_DB_PREFIX."checks5_protocol WHERE ref LIKE 'PROT%'";
        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            $max = ($obj->maxref ? $obj->maxref : 0);
            $nextnum = $max + 1;
            return sprintf("PROT%04d", $nextnum);
        }
        return "PROT0001";
    }

    /**
     * Create protocol in database
     *
     * @param   User    $user       User that creates
     * @param   bool    $notrigger  false=launch triggers after, true=disable triggers
     * @return  int                 <0 if KO, Id of created object if OK
     */
    public function create(User $user, $notrigger = false)
    {
        global $conf;

        $this->db->begin();

        // Generate reference if not provided
        if (empty($this->ref)) {
            $this->ref = $this->getNextNumRef();
        }

        // Set creation data
        $this->date_creation = dol_now();
        $this->fk_user_creat = $user->id;
        $this->status = self::STATUS_DRAFT;
        $this->entity = $conf->entity;
        
        // Insert protocol directly
        $sql = "INSERT INTO " . MAIN_DB_PREFIX . $this->table_element;
        $sql .= " (ref, fk_template, fk_template_version, fk_project, serial_number, date_creation, fk_user_creat, status, entity)";
        $sql .= " VALUES (";
        $sql .= "'" . $this->db->escape($this->ref) . "', ";
        $sql .= $this->fk_template . ", ";
        $sql .= "'" . $this->db->escape($this->fk_template_version) . "', ";
        $sql .= $this->fk_project . ", ";
        $sql .= "'" . $this->db->escape($this->serial_number) . "', ";
        $sql .= "'" . $this->db->idate($this->date_creation) . "', ";
        $sql .= $this->fk_user_creat . ", ";
        $sql .= $this->status . ", ";
        $sql .= $this->entity;
        $sql .= ")";
        
        $result = $this->db->query($sql);
        if (!$result) {
            $this->error = "Error inserting protocol: " . $this->db->lasterror();
            $this->db->rollback();
            return -1;
        }
        
        $this->id = $this->db->last_insert_id(MAIN_DB_PREFIX . $this->table_element);
        
        // Create answers (only if there are any)
        if (!empty($this->answers)) {
            foreach ($this->answers as $checkpoint_id => $answer) {
                $sql_ans = "INSERT INTO " . MAIN_DB_PREFIX . "checks5_protocol_answer";
                $sql_ans .= " (fk_protocol, fk_checkpoint, answer_value, date_creation, fk_user_creat)";
                $sql_ans .= " VALUES (" . $this->id . ", " . $checkpoint_id . ", ";
                $sql_ans .= "'" . $this->db->escape($answer) . "', ";
                $sql_ans .= "'" . $this->db->idate(dol_now()) . "', ";
                $sql_ans .= $user->id . ")";

                $resql = $this->db->query($sql_ans);
                if (!$resql) {
                    $this->error = $this->db->lasterror();
                    $this->db->rollback();
                    return -1;
                }
            }
        }

        $this->db->commit();
        return $this->id;
        if (!empty($this->files)) {
            $upload_dir = $conf->checks5->dir_output . '/' . dol_sanitizeFileName($this->ref);
            if (!dol_mkdir($upload_dir)) {
                $this->error = 'Failed to create upload directory';
                $this->db->rollback();
                return -1;
            }

            foreach ($this->files as $checkpoint_id => $file) {
                $filename = $file['name'];
                $filepath = $upload_dir . '/' . dol_sanitizeFileName($filename);

                if (!dol_move_uploaded_file($file['tmp_name'], $filepath, 1, 0, 0)) {
                    $this->error = 'Failed to move uploaded file';
                    $this->db->rollback();
                    return -1;
                }

                $sql = "INSERT INTO " . MAIN_DB_PREFIX . "checks5_protocol_files";
                $sql .= " (fk_protocol, fk_checkpoint, filename, filesize, filepath,";
                $sql .= " date_creation, fk_user_creat)";
                $sql .= " VALUES (" . $result . ", " . $checkpoint_id . ", ";
                $sql .= "'" . $this->db->escape($filename) . "', ";
                $sql .= "'" . $file['size'] . "', ";
                $sql .= "'" . $this->db->escape($filepath) . "', ";
                $sql .= "'" . $this->db->idate(dol_now()) . "', ";
                $sql .= $user->id . ")";

                $resql = $this->db->query($sql);
                if (!$resql) {
                    $this->error = $this->db->lasterror();
                    $this->db->rollback();
                    return -1;
                }
            }
        }

        $this->db->commit();
        return $result;
    }

    /**
     * Load protocol from database
     *
     * @param   int     $id     Id of protocol
     * @return  int             <0 if KO, 0 if not found, >0 if OK
     */
    public function fetch($id)
    {
        global $conf;

        if (empty($id)) return -1;

        $sql = "SELECT rowid, ref, fk_template, fk_template_version, fk_project, serial_number, status, note_private, note_public";
        $sql .= ", signature_name, signature_data, signature_date, signature_ip, date_creation, tms";
        $sql .= " FROM " . MAIN_DB_PREFIX . "checks5_protocol";
        $sql .= " WHERE rowid = " . ((int) $id);

        $resql = $this->db->query($sql);
        if ($resql) {
            $obj = $this->db->fetch_object($resql);
            if ($obj) {
                $this->id = $obj->rowid;
                $this->rowid = $obj->rowid;
                $this->ref = $obj->ref;
                $this->fk_template = $obj->fk_template;
                $this->fk_template_version = $obj->fk_template_version;
                $this->fk_project = $obj->fk_project;
                $this->serial_number = $obj->serial_number;
                $this->status = $obj->status;
                $this->note_private = $obj->note_private;
                $this->note_public = $obj->note_public;
                $this->signature_name = $obj->signature_name;
                $this->signature_data = $obj->signature_data;
                $this->signature_date = $obj->signature_date;
                $this->signature_ip = $obj->signature_ip;
                $this->date_creation = $this->db->jdate($obj->date_creation);
                $this->tms = $this->db->jdate($obj->tms);

                // Load answers
                $sql = "SELECT pa.fk_checkpoint, pa.answer_value as answer";
                $sql .= " FROM " . MAIN_DB_PREFIX . "checks5_protocol_answer as pa";
                $sql .= " WHERE pa.fk_protocol = " . $id;

                $resql_answers = $this->db->query($sql);
                if ($resql_answers) {
                    while ($obj_answer = $this->db->fetch_object($resql_answers)) {
                        $this->answers[$obj_answer->fk_checkpoint] = array(
                            'answer' => $obj_answer->answer,
                            'comments' => '' // comments column doesn't exist yet
                        );
                    }
                }

                // Load files
                $sql = "SELECT pf.rowid, pf.fk_checkpoint, pf.filename, pf.filesize, pf.filepath";
                $sql .= " FROM " . MAIN_DB_PREFIX . "checks5_protocol_files as pf";
                $sql .= " WHERE pf.fk_protocol = " . $id;

                $resql_files = $this->db->query($sql);
                if ($resql_files) {
                    while ($obj_file = $this->db->fetch_object($resql_files)) {
                        $this->files[$obj_file->fk_checkpoint] = array(
                            'id' => $obj_file->rowid,
                            'name' => $obj_file->filename,
                            'size' => $obj_file->filesize,
                            'path' => $obj_file->filepath
                        );
                    }
                }

                return 1;
            } else {
                return 0;
            }
        } else {
            $this->error = $this->db->lasterror();
            return -1;
        }
    }

    /**
     * Update protocol in database
     * Note: Only draft protocols can be updated
     *
     * @param   User    $user       User that modifies
     * @param   bool    $notrigger  false=launch triggers after, true=disable triggers
     * @return  int                 <0 if KO, >0 if OK
     */
    public function update(User $user, $notrigger = false)
    {
        if ($this->status != self::STATUS_DRAFT) {
            $this->error = 'Cannot update non-draft protocol';
            return -1;
        }

        return $this->updateCommon($user, $notrigger);
    }

    /**
     * Delete protocol from database
     * Note: Only draft protocols can be deleted
     *
     * @param   User    $user       User that deletes
     * @param   bool    $notrigger  false=launch triggers after, true=disable triggers
     * @return  int                 <0 if KO, >0 if OK
     */
    public function delete(User $user, $notrigger = false)
    {
        if ($this->status != self::STATUS_DRAFT) {
            $this->error = 'Cannot delete non-draft protocol';
            return -1;
        }

        $this->db->begin();

        // Delete answers
        $sql = "DELETE FROM " . MAIN_DB_PREFIX . "checks5_protocol_answer";
        $sql .= " WHERE fk_protocol = " . $this->id;
        
        $resql = $this->db->query($sql);
        if (!$resql) {
            $this->error = $this->db->lasterror();
            $this->db->rollback();
            return -1;
        }

        // Delete files from database and filesystem
        $sql = "SELECT filepath FROM " . MAIN_DB_PREFIX . "checks5_protocol_files";
        $sql .= " WHERE fk_protocol = " . $this->id;
        
        $resql = $this->db->query($sql);
        if ($resql) {
            while ($obj = $this->db->fetch_object($resql)) {
                if (file_exists($obj->filepath)) {
                    unlink($obj->filepath);
                }
            }
        }

        $sql = "DELETE FROM " . MAIN_DB_PREFIX . "checks5_protocol_files";
        $sql .= " WHERE fk_protocol = " . $this->id;
        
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
     * Validate protocol
     * This locks the protocol and prevents further modifications
     *
     * @param   User    $user       User that validates
     * @return  int                 <0 if KO, >0 if OK
     */
    public function validate(User $user)
    {
        if ($this->status != self::STATUS_DRAFT) {
            $this->error = 'Protocol is not in draft status';
            return -1;
        }

        $this->status = self::STATUS_VALIDATED;
        return $this->update($user);
    }

    /**
     * Generate the next reference for a protocol
     * Format: PP-YYYYMMDD-NNNN
     *
     * @return string Next reference
     */
    protected function getNextReference()
    {
        $date = dol_print_date(dol_now(), '%Y%m%d');
        
        $sql = "SELECT MAX(CAST(SUBSTRING(ref, 12) AS SIGNED)) as max_num";
        $sql .= " FROM " . MAIN_DB_PREFIX . $this->table_element;
        $sql .= " WHERE ref LIKE 'PP-" . $date . "-%'";

        $resql = $this->db->query($sql);
        if ($resql) {
            $obj = $this->db->fetch_object($resql);
            $num = intval($obj->max_num) + 1;
            return sprintf("PP-%s-%04d", $date, $num);
        }

        return sprintf("PP-%s-%04d", $date, 1);
    }

    /**
     * Load list of protocols
     *
     * @param   string  $sortorder          Sort Order
     * @param   string  $sortfield          Sort field
     * @param   int     $limit              Limit
     * @param   int     $offset             Offset
     * @param   array   $filter             Filter array
     * @return  array                       Array of protocols
     */
    public function fetchAll($sortorder = '', $sortfield = '', $limit = 0, $offset = 0, array $filter = array())
    {
        $sql = "SELECT p.rowid, p.ref, p.fk_template, p.fk_template_version,";
        $sql .= " p.fk_project, p.serial_number, p.status, p.result,";
        $sql .= " p.note_private, p.note_public,";
        $sql .= " p.date_creation, p.tms, p.fk_user_creat";
        $sql .= " FROM " . MAIN_DB_PREFIX . $this->table_element . " as p";
        $sql .= " WHERE 1 = 1";

        if (count($filter) > 0) {
            foreach ($filter as $key => $value) {
                if ($key == 'rowid') $sql .= " AND p.rowid = " . ((int) $value);
                if ($key == 'ref') $sql .= " AND p.ref LIKE '%" . $this->db->escape($value) . "%'";
                if ($key == 'fk_project') $sql .= " AND p.fk_project = " . ((int) $value);
                if ($key == 'serial_number') $sql .= " AND p.serial_number LIKE '%" . $this->db->escape($value) . "%'";
                if ($key == 'status') $sql .= " AND p.status = " . ((int) $value);
                if ($key == 'result') $sql .= " AND p.result = " . ((int) $value);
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
            $protocols = array();
            while ($i < $num) {
                $obj = $this->db->fetch_object($result);
                $protocol = new Checks5Protocol($this->db);
                $protocol->setVarsFromFetchObj($obj);
                $protocols[] = $protocol;
                $i++;
            }
            return $protocols;
        }
        
        $this->error = $this->db->lasterror();
        return -1;
    }

    /**
     * Search protocols
     *
     * @param   string  $serial     Serial number to search for
     * @param   int     $product    Project ID to search for
     * @return  array               Array of protocols
     */
    public function search($serial = '', $product = 0)
    {
        $filter = array();
        if (!empty($serial)) {
            $filter['serial_number'] = $serial;
        }
        if (!empty($product)) {
            $filter['fk_project'] = $product;
        }
        return $this->fetchAll('DESC', 'date_creation', 0, 0, $filter);
    }

    /**
     * Count protocols for a project (used for project tab badge)
     *
     * @param  int    $project_id    Project ID
     * @param  object $obj           Object (not used but required by interface)
     * @return int                   Number of protocols
     */
    public function countProtocolsForProject($project_id, $obj = null)
    {
        $sql = "SELECT COUNT(rowid) as nb";
        $sql .= " FROM " . MAIN_DB_PREFIX . "checks5_protocol";
        $sql .= " WHERE fk_project = " . ((int) $project_id);
        
        $resql = $this->db->query($sql);
        if ($resql) {
            $obj_count = $this->db->fetch_object($resql);
            $this->db->free($resql);
            return $obj_count->nb;
        }
        return 0;
    }
}
