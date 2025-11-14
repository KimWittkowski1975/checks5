<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    core/hooks/HookManager.class.php
 * \ingroup checks5
 * \brief   Hook manager for checks5 module
 */

/**
 * Class ActionsChecks5
 */
class ActionsChecks5
{
    /**
     * @var DoliDB Database handler
     */
    public $db;

    /**
     * @var string Error code (or message)
     */
    public $error = '';

    /**
     * @var array Errors
     */
    public $errors = array();

    /**
     * @var array Hook results
     */
    public $results = array();

    /**
     * @var string String displayed by executeHook() immediately after return
     */
    public $resprints;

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
     * Complete head tabs for project
     *
     * @param array $parameters Hook parameters
     * @param object $object Current object
     * @param string $action Current action
     * @return int 0=OK, 1=Replace
     */
    public function completeTabsHead($parameters, &$object, &$action)
    {
        global $langs, $conf, $user;

        if (in_array('projectcard', explode(':', $parameters['context']))) {
            if (!empty($object->id) && $object->element == 'project') {
                $langs->load("checks5@checks5");
                
                $head = &$parameters['head'];
                
                // Count protocols for this project
                $sql = "SELECT COUNT(rowid) as nb FROM ".MAIN_DB_PREFIX."checks5_protocol";
                $sql .= " WHERE fk_project = ".((int) $object->id);
                $resql = $this->db->query($sql);
                $nb_protocols = 0;
                if ($resql) {
                    $obj = $this->db->fetch_object($resql);
                    $nb_protocols = $obj->nb;
                }
                
                // Add tab
                $head[] = array(
                    dol_buildpath('/custom/checks5/project_protocols.php', 1).'?id='.$object->id,
                    $langs->trans("Protocols").' ('.$nb_protocols.')',
                    'checks5protocols',
                    !empty($user->rights->checks5->read) ? '' : 'hidden'
                );
            }
        }

        return 0;
    }
}
