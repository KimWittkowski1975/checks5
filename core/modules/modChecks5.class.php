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
 * Description of modChecks5
 * Check Protocol Module for Projects
 */
include_once DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';

class modChecks5 extends DolibarrModules
{
    /**
     * Constructor.
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        global $langs, $conf;
        $this->db = $db;

        // Id for module (must be unique).
        $this->numero = 8000026;

        // Key text used to identify module (for permissions, menus, etc...)
        $this->rights_class = 'checks5';

        // Family can be 'base' (core modules),'crm','financial','hr','projects','products','ecm','technic' (transverse modules),'interface' (link with external tools),'other','...'
        // It is used to group modules by family in module setup page
        $this->family = "projects";

        // Module position in the family on 2 digits ('01', '10', '20', ...)
        $this->module_position = '90';

        // Module label (no space allowed), used if translation string 'ModuleChecks5Name' not found
        $this->name = preg_replace('/^mod/i', '', get_class($this));

        // Module description, used if translation string 'ModuleChecks5Desc' not found
        $this->description = "Check Protocol Module for Projects";

        // Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated' or a version string like 'x.y.z'
        $this->version = '1.0.9';
        
        // Key used in llx_const table to save module status enabled/disabled
        $this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);

        // Name of image file used for this module.
        $this->picto = 'checks5@checks5';

        // Define some features supported by module
        $this->module_parts = array(
            'triggers' => 1,
            'login' => 0,
            'substitutions' => 0,
            'menus' => 1,
            'tpl' => 0,
            'barcode' => 0,
            'models' => 1,
            'theme' => 0,
            'css' => array(),
            'js' => array(),
            'dir' => array(),
            'workflow' => array()
        );

        // Data directories to create when module is enabled
        $this->dirs = array(
            '/checks5/temp',
            '/checks5/images',
        );

        // Config pages
        $this->config_page_url = array("setup.php@checks5");

        // Dependencies
        $this->hidden = false;
        $this->depends = array('modProjet');
        $this->requiredby = array();
        $this->conflictwith = array();
        $this->phpmin = array(7,4);
        $this->need_dolibarr_version = array(16,0);
        $this->langfiles = array("checks5@checks5");

        // Constants
        $this->const = array();

        // Array to add new pages in new tabs
        $this->tabs = array();
        $this->tabs[] = array(
            'data' => 'project:+protokolle:Protokolle,Checks5Protocol,/checks5/class/protocol.class.php,countProtocolsForProject:checks5@checks5:$user->hasRight(\'projet\', \'lire\'):/custom/checks5/project_protocols.php?id=__ID__'
        );

        // Dictionaries
        $this->dictionaries = array();

        // Boxes/Widgets
        $this->boxes = array();

        // Permissions
        $this->rights = array();
        $r = 0;

        // Read permission
        $this->rights[$r][0] = $this->numero . '01';
        $this->rights[$r][1] = 'Read checks and templates';
        $this->rights[$r][3] = 0;
        $this->rights[$r][4] = 'read';
        $this->rights[$r][5] = '';
        $r++;

        // Create/Update permission
        $this->rights[$r][0] = $this->numero . '02';
        $this->rights[$r][1] = 'Create/Update checks and templates';
        $this->rights[$r][3] = 0;
        $this->rights[$r][4] = 'write';
        $this->rights[$r][5] = '';
        $r++;

        // Delete permission
        $this->rights[$r][0] = $this->numero . '03';
        $this->rights[$r][1] = 'Delete checks and templates';
        $this->rights[$r][3] = 0;
        $this->rights[$r][4] = 'delete';
        $this->rights[$r][5] = '';
        $r++;

        // Main menu entries
        $this->menu = array();
        $r = 0;

        // Add here entries to declare new menus
        $this->menu[$r++] = array(
            'fk_menu' => 'fk_mainmenu=project',
            'type' => 'left',
            'titre' => 'Checks5',
            'prefix' => img_picto('', $this->picto, 'class="paddingright pictofixedwidth valignmiddle"'),
            'mainmenu' => 'project',
            'leftmenu' => 'checks5',
            'url' => '/custom/checks5/index.php',
            'langs' => 'checks5@checks5',
            'position' => 100,
            'enabled' => '$conf->checks5->enabled',
            'perms' => '$user->rights->checks5->read',
            'target' => '',
            'user' => 0
        );

        // Submenu entries
        $this->menu[$r++] = array(
            'fk_menu' => 'fk_mainmenu=project,fk_leftmenu=checks5',
            'type' => 'left',
            'titre' => 'Categories',
            'url' => '/custom/checks5/category_list.php',
            'langs' => 'checks5@checks5',
            'position' => 110,
            'enabled' => '$conf->checks5->enabled',
            'perms' => '$user->rights->checks5->read',
            'target' => '',
            'user' => 0
        );

        $this->menu[$r++] = array(
            'fk_menu' => 'fk_mainmenu=project,fk_leftmenu=checks5',
            'type' => 'left',
            'titre' => 'Checkpoints',
            'url' => '/custom/checks5/checkpoint_list.php',
            'langs' => 'checks5@checks5',
            'position' => 120,
            'enabled' => '$conf->checks5->enabled',
            'perms' => '$user->rights->checks5->read',
            'target' => '',
            'user' => 0
        );

        $this->menu[$r++] = array(
            'fk_menu' => 'fk_mainmenu=project,fk_leftmenu=checks5',
            'type' => 'left',
            'titre' => 'Templates',
            'url' => '/custom/checks5/template_list.php',
            'langs' => 'checks5@checks5',
            'position' => 125,
            'enabled' => '$conf->checks5->enabled',
            'perms' => '$user->rights->checks5->read',
            'target' => '',
            'user' => 0
        );

        $this->menu[$r++] = array(
            'fk_menu' => 'fk_mainmenu=project,fk_leftmenu=checks5',
            'type' => 'left',
            'titre' => 'Protocols',
            'url' => '/custom/checks5/protocol_list.php',
            'langs' => 'checks5@checks5',
            'position' => 130,
            'enabled' => '$conf->checks5->enabled',
            'perms' => '$user->rights->checks5->read',
            'target' => '',
            'user' => 0
        );

        // Exports
        $this->export_code = array();
        $this->export_label = array();
        $this->export_permission = array();
        $this->export_fields_array = array();
        $this->export_TypeFields_array = array();
        $this->export_entities_array = array();
    }

    /**
     *  Function called when module is enabled.
     *  The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
     *  It also creates data directories
     *
     *  @param      string  $options    Options when enabling module ('', 'noboxes')
     *  @return     int                 1 if OK, 0 if KO
     */
    public function init($options = '')
    {
        global $conf, $db, $langs;
        
        $sql = array();

        // Permissions
        $this->remove($options);

        // Load all SQL tables - first try with _load_tables
        $result = $this->_load_tables('/checks5/sql/');
        
        if ($result < 0) {
            // If _load_tables fails, try loading the main SQL file directly
            dol_syslog("checks5: _load_tables failed, trying direct SQL execution", LOG_WARNING);
            
            $sqlfile = DOL_DOCUMENT_ROOT.'/custom/checks5/sql/llx_checks5.sql';
            if (file_exists($sqlfile)) {
                $sql_content = file_get_contents($sqlfile);
                if ($sql_content) {
                    // Split by semicolon and execute each statement
                    $statements = array_filter(array_map('trim', explode(';', $sql_content)));
                    foreach ($statements as $statement) {
                        if (!empty($statement) && !preg_match('/^\s*--/', $statement)) {
                            $resql = $db->query($statement);
                            if (!$resql) {
                                dol_syslog("checks5: Error executing SQL: ".$db->lasterror(), LOG_ERR);
                            }
                        }
                    }
                }
            }
        }
        
        // Create necessary directories for file uploads
        require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
        
        $upload_dir = DOL_DATA_ROOT.'/checks5';
        if (!dol_is_dir($upload_dir)) {
            dol_mkdir($upload_dir);
        }
        
        $protocols_dir = DOL_DATA_ROOT.'/checks5/protocols';
        if (!dol_is_dir($protocols_dir)) {
            dol_mkdir($protocols_dir);
        }
        
        // Set proper permissions
        if (is_dir($upload_dir)) {
            @chmod($upload_dir, 0755);
        }
        if (is_dir($protocols_dir)) {
            @chmod($protocols_dir, 0755);
        }

        return $this->_init($sql, $options);
    }

    /**
     *  Function called when module is disabled.
     *  Remove from database constants, boxes and permissions from Dolibarr database.
     *  Data directories are not deleted
     *
     *  @param      string    $options    Options when enabling module ('', 'noboxes')
     *  @return     int                   1 if OK, 0 if KO
     */
    public function remove($options = '')
    {
        $sql = array();

        return $this->_remove($sql, $options);
    }
}
