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
 * \file    lib/checks5.lib.php
 * \ingroup checks5
 * \brief   Library files with common functions for Checks5
 */

/**
 * Prepare tabs for category
 *
 * @param   Checks5Category    $object     Category object
 * @return  array                          Array of tabs
 */
function checks5_prepare_head($object)
{
    global $db, $langs, $conf;

    $h = 0;
    $head = array();

    $head[$h][0] = dol_buildpath("/checks5/category_card.php", 1).'?id='.$object->id;
    $head[$h][1] = $langs->trans("Card");
    $head[$h][2] = 'card';
    $h++;

    // Show more tabs from modules
    // Entries must be declared in modules descriptor with line
    // $this->tabs = array('entity:+tabname:Title:@checks5:/checks5/mypage.php?id=__ID__');   to add new tab
    // $this->tabs = array('entity:-tabname);   												to remove a tab
    complete_head_from_modules($conf, $langs, $object, $head, $h, 'checks5category');

    complete_head_from_modules($conf, $langs, $object, $head, $h, 'checks5category', 'remove');

    return $head;
}

/**
 * Prepare tabs for checkpoint
 *
 * @param   Checks5Checkpoint  $object     Checkpoint object
 * @return  array                         Array of tabs
 */
function checkpointPrepareHead($object)
{
    global $db, $langs, $conf;

    $h = 0;
    $head = array();

    $head[$h][0] = dol_buildpath("/checks5/checkpoint_card.php", 1).'?id='.$object->id;
    $head[$h][1] = $langs->trans("Card");
    $head[$h][2] = 'card';
    $h++;

    // Show more tabs from modules
    complete_head_from_modules($conf, $langs, $object, $head, $h, 'checks5checkpoint');

    complete_head_from_modules($conf, $langs, $object, $head, $h, 'checks5checkpoint', 'remove');

    return $head;
}

/**
 * Prepare admin tabs
 *
 * @return array Array of tabs
 */
function checks5AdminPrepareHead()
{
    global $langs, $conf;

    $h = 0;
    $head = array();

    $head[$h][0] = dol_buildpath("/checks5/admin/setup.php", 1);
    $head[$h][1] = $langs->trans("Settings");
    $head[$h][2] = 'settings';
    $h++;

    $head[$h][0] = dol_buildpath("/checks5/admin/protocol_admin.php", 1);
    $head[$h][1] = $langs->trans("Protocols");
    $head[$h][2] = 'protocols';
    $h++;

    $head[$h][0] = dol_buildpath("/checks5/admin/pdf_templates.php", 1);
    $head[$h][1] = $langs->trans("PDFTemplates");
    $head[$h][2] = 'pdftemplates';
    $h++;

    // Show more tabs from modules
    complete_head_from_modules($conf, $langs, null, $head, $h, 'checks5admin');
    complete_head_from_modules($conf, $langs, null, $head, $h, 'checks5admin', 'remove');

    return $head;
}

/**
 * Prepare tabs for template
 *
 * @param   Checks5Template    $object     Template object
 * @return  array                          Array of tabs
 */
function templatePrepareHead($object)
{
    global $db, $langs, $conf;

    $h = 0;
    $head = array();

    $head[$h][0] = dol_buildpath("/checks5/template_card.php", 1).'?id='.$object->id;
    $head[$h][1] = $langs->trans("Card");
    $head[$h][2] = 'card';
    $h++;

    // Show more tabs from modules
    complete_head_from_modules($conf, $langs, $object, $head, $h, 'checks5template');
    complete_head_from_modules($conf, $langs, $object, $head, $h, 'checks5template', 'remove');

    return $head;
}

/**
 * Prepare tabs for protocol
 *
 * @param   Checks5Protocol    $object     Protocol object
 * @return  array                          Array of tabs
 */
function protocolPrepareHead($object)
{
    global $db, $langs, $conf;

    $h = 0;
    $head = array();

    $head[$h][0] = dol_buildpath("/checks5/protocol_card.php", 1).'?id='.$object->id;
    $head[$h][1] = $langs->trans("Card");
    $head[$h][2] = 'card';
    $h++;

    // Show more tabs from modules
    complete_head_from_modules($conf, $langs, $object, $head, $h, 'checks5protocol');
    complete_head_from_modules($conf, $langs, $object, $head, $h, 'checks5protocol', 'remove');

    return $head;
}
