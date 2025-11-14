<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    project_protocols.php
 * \ingroup checks5
 * \brief   List protocols for a project
 */

// Load Dolibarr environment
require '../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/project.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
require_once DOL_DOCUMENT_ROOT.'/projet/class/project.class.php';
require_once './class/protocol.class.php';
require_once './class/template.class.php';

// Load translation files
$langs->loadLangs(array("checks5@checks5", "projects"));

// Get parameters
$id = GETPOST('id', 'int');
$action = GETPOST('action', 'aZ09');
$massaction = GETPOST('massaction', 'alpha');
$toselect = GETPOST('toselect', 'array');
$confirm = GETPOST('confirm', 'alpha');

// Security check
$socid = 0;
if ($user->socid > 0) $socid = $user->socid;
$result = restrictedArea($user, 'projet', $id);

// Initialize objects
$object = new Project($db);
$protocol = new Checks5Protocol($db);
$template = new Checks5Template($db);
$form = new Form($db);

// Load project
if ($id > 0) {
    $result = $object->fetch($id);
    if ($result < 0) {
        dol_print_error($db, $object->error);
        exit;
    }
}

/*
 * Actions
 */

// Generate combined report
if ($action == 'generate_report' && !empty($toselect)) {
    require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
    require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
    
    // Redirect to combined report generation
    $protocol_ids = implode(',', $toselect);
    header("Location: ".dol_buildpath('/custom/checks5/protocol_combined_report.php', 1).'?project_id='.$id.'&protocol_ids='.$protocol_ids);
    exit;
}

/*
 * View
 */

$title = $langs->trans("Project").' - '.$langs->trans("Protocols");
$help_url = '';

llxHeader('', $title, $help_url);

$head = project_prepare_head($object);

print dol_get_fiche_head($head, 'checks5protocols', $langs->trans("Project"), -1, 'project');

// Project card
$linkback = '<a href="'.DOL_URL_ROOT.'/projet/list.php?restore_lastsearch_values=1">'.$langs->trans("BackToList").'</a>';

dol_banner_tab($object, 'id', $linkback, 1, 'rowid', 'ref', '');

print '<div class="fichecenter">';
print '<div class="underbanner clearboth"></div>';

print dol_get_fiche_end();

// Actions
print '<div class="tabsAction">';

if ($user->rights->checks5->write) {
    print '<a class="butAction" href="'.DOL_URL_ROOT.'/custom/checks5/protocol_card.php?action=create&fk_project='.$object->id.'">';
    print $langs->trans('NewProtocol');
    print '</a>';
}

print '</div>';

// List protocols
print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'?id='.$id.'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="list">';
print '<input type="hidden" name="id" value="'.$id.'">';

print load_fiche_titre($langs->trans('Protocols'), '', '');

// Build SQL
$sql = "SELECT p.rowid, p.ref, p.fk_template, p.serial_number, p.date_creation, p.status,";
$sql .= " t.label as template_label";
$sql .= " FROM ".MAIN_DB_PREFIX."checks5_protocol as p";
$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_template as t ON p.fk_template = t.rowid";
$sql .= " WHERE p.fk_project = ".((int) $object->id);
$sql .= " ORDER BY p.date_creation DESC";

$resql = $db->query($sql);
if (!$resql) {
    dol_print_error($db);
    exit;
}

$num = $db->num_rows($resql);

print '<div class="div-table-responsive">';
print '<table class="tagtable liste">'."\n";

print '<tr class="liste_titre">';
print '<th class="center"></th>';
print '<th>'.$langs->trans("Ref").'</th>';
print '<th>'.$langs->trans("Template").'</th>';
print '<th>'.$langs->trans("SerialNumber").'</th>';
print '<th class="center">'.$langs->trans("Date").'</th>';
print '<th class="center">'.$langs->trans("Status").'</th>';
print '<th class="center">'.$langs->trans("Actions").'</th>';
print "</tr>\n";

if ($num > 0) {
    $i = 0;
    while ($i < $num) {
        $obj = $db->fetch_object($resql);
        if (!$obj) {
            break;
        }

        print '<tr class="oddeven">';
        
        // Checkbox for mass action
        print '<td class="center">';
        if ($obj->status > 0) {  // Only validated/locked protocols can be in report
            print '<input type="checkbox" class="checkformerge" name="toselect[]" value="'.$obj->rowid.'">';
        }
        print '</td>';

        // Ref
        print '<td>';
        print '<a href="'.DOL_URL_ROOT.'/custom/checks5/protocol_card.php?id='.$obj->rowid.'">'.$obj->ref.'</a>';
        print '</td>';

        // Template
        print '<td>';
        print $obj->template_label;
        print '</td>';

        // Serial Number
        print '<td>';
        print $obj->serial_number;
        print '</td>';

        // Date Creation
        print '<td class="center">';
        print dol_print_date($db->jdate($obj->date_creation), 'day');
        print '</td>';

        // Status
        print '<td class="center">';
        $status_labels = array(
            0 => $langs->trans('Draft'),
            1 => $langs->trans('Validated'), 
            2 => $langs->trans('Locked')
        );
        $status_label = isset($status_labels[$obj->status]) ? $status_labels[$obj->status] : $obj->status;
        $status_class = '';
        if ($obj->status == 0) $status_class = 'badge badge-status0';
        elseif ($obj->status == 1) $status_class = 'badge badge-status4';
        elseif ($obj->status == 2) $status_class = 'badge badge-status8';
        print '<span class="'.$status_class.'">'.$status_label.'</span>';
        print '</td>';

        // Actions
        print '<td class="center">';
        print '<a href="'.DOL_URL_ROOT.'/custom/checks5/protocol_card.php?id='.$obj->rowid.'">';
        print img_picto('', 'eye');
        print '</a>';
        print ' ';
        print '<a href="'.DOL_URL_ROOT.'/custom/checks5/protocol_print.php?id='.$obj->rowid.'" target="_blank">';
        print img_picto($langs->trans('PrintPDF'), 'pdf', 'class="paddingleft"');
        print '</a>';
        print '</td>';

        print "</tr>\n";
        $i++;
    }
    
    // Mass action buttons
    if ($num > 1) {
        print '<tr><td colspan="7" class="center" style="padding: 15px;">';
        print '<button type="submit" name="massaction" value="generate_report" class="button">';
        print '<span class="fa fa-file-pdf-o"></span> '.$langs->trans("GenerateCombinedReport");
        print '</button>';
        print '</td></tr>';
    }
} else {
    print '<tr><td colspan="7"><span class="opacitymedium">'.$langs->trans("NoProtocolsForThisProject").'</span></td></tr>';
}

print '</table>';
print '</div>';
print '</form>';

// End of page
llxFooter();
$db->close();
