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
 * \file    admin/protocol_admin.php
 * \ingroup checks5
 * \brief   Admin page for protocol management - can delete validated/locked protocols
 */

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../main.inc.php")) {
    $res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
    $res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
    $res = @include "../../../main.inc.php";
}
if (!$res) {
    die("Main include failed");
}

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
require_once DOL_DOCUMENT_ROOT.'/projet/class/project.class.php';
dol_include_once('/checks5/class/protocol.class.php');
dol_include_once('/checks5/class/template.class.php');
dol_include_once('/checks5/lib/checks5.lib.php');

// Load translation files
$langs->loadLangs(array("admin", "checks5@checks5"));

// Get parameters
$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$id = GETPOST('id', 'int');

// Security check - Admin only
if (!$user->admin) {
    accessforbidden();
}

// Search filters
$search_ref = GETPOST("search_ref", 'alpha');
$search_template = GETPOST("search_template", 'int');
$search_project = GETPOST("search_project", 'int');
$search_serial = GETPOST("search_serial", 'alpha');
$search_status = GETPOST("search_status", 'int');

// Initialize technical objects
$object = new Checks5Protocol($db);
$template = new Checks5Template($db);
$project = new Project($db);
$form = new Form($db);

$page_name = "ProtocolAdministration";
llxHeader('', $langs->trans($page_name));

/*
 * Actions
 */

// Delete action - ADMIN CAN DELETE ANY PROTOCOL (including validated/locked)
if ($action == 'confirm_delete' && $confirm == 'yes' && $user->admin) {
    $object->fetch($id);
    
    $db->begin();
    
    $delete_success = true;
    
    // 1. Delete all uploaded files (physical files + database records)
    $sql_files = "SELECT rowid, filepath FROM ".MAIN_DB_PREFIX."checks5_protocol_files WHERE fk_protocol = ".((int) $id);
    $resql_files = $db->query($sql_files);
    if ($resql_files && $db->num_rows($resql_files) > 0) {
        while ($obj_file = $db->fetch_object($resql_files)) {
            // Delete physical file
            $file_path = DOL_DATA_ROOT.'/checks5/protocols/'.$object->ref.'/'.$obj_file->filepath;
            if (file_exists($file_path)) {
                @unlink($file_path);
            }
        }
        // Delete all file records from database
        $sql_del_files = "DELETE FROM ".MAIN_DB_PREFIX."checks5_protocol_files WHERE fk_protocol = ".((int) $id);
        if (!$db->query($sql_del_files)) {
            setEventMessages("Error deleting protocol files: ".$db->lasterror(), null, 'errors');
            $delete_success = false;
        }
    }
    
    // 2. Delete all checkpoint answers
    if ($delete_success) {
        $sql = "DELETE FROM ".MAIN_DB_PREFIX."checks5_protocol_answer WHERE fk_protocol = ".((int) $id);
        $resql = $db->query($sql);
        
        if (!$resql) {
            setEventMessages("Error deleting protocol answers: ".$db->lasterror(), null, 'errors');
            $delete_success = false;
        }
    }
    
    // 3. Delete the protocol itself
    if ($delete_success) {
        $result = $object->delete($user);
        if ($result > 0) {
            // Try to delete the protocol directory (if empty)
            $protocol_dir = DOL_DATA_ROOT.'/checks5/protocols/'.$object->ref;
            if (is_dir($protocol_dir)) {
                @rmdir($protocol_dir); // Only removes if empty
            }
            
            $db->commit();
            setEventMessages("Protocol deleted successfully (including all files and answers)", null, 'mesgs');
            header("Location: ".$_SERVER["PHP_SELF"]);
            exit;
        } else {
            setEventMessages($object->error, $object->errors, 'errors');
            $delete_success = false;
        }
    }
    
    if (!$delete_success) {
        $db->rollback();
    }
}

/*
 * View
 */

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans("BackToModuleList").'</a>';
print load_fiche_titre($langs->trans($page_name), $linkback, 'title_setup');

// Setup tabs
$head = checks5AdminPrepareHead();
print dol_get_fiche_head($head, 'protocols', $langs->trans("Module8000026Name"), -1, 'checks5@checks5');

print '<div class="info">';
print '<strong>'.$langs->trans("Warning").':</strong> ';
print 'This is an administrative page. You can delete ANY protocol here, including validated and locked ones. Use with caution!';
print '</div>';
print '<br>';

// Build and execute select
$sql = "SELECT p.rowid, p.ref, p.fk_template, p.fk_project, p.serial_number, p.date_creation, p.status,";
$sql .= " t.label as template_label,";
$sql .= " pr.ref as project_ref, pr.title as project_title";
$sql .= " FROM ".MAIN_DB_PREFIX."checks5_protocol as p";
$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_template as t ON p.fk_template = t.rowid";
$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."projet as pr ON p.fk_project = pr.rowid";
$sql .= " WHERE 1 = 1";

if ($search_ref) $sql .= " AND p.ref LIKE '%".$db->escape($search_ref)."%'";
if ($search_template > 0) $sql .= " AND p.fk_template = ".$search_template;
if ($search_project > 0) $sql .= " AND p.fk_project = ".$search_project;
if ($search_serial) $sql .= " AND p.serial_number LIKE '%".$db->escape($search_serial)."%'";
if ($search_status !== '' && $search_status >= 0) $sql .= " AND p.status = ".$search_status;

$sql .= " ORDER BY p.date_creation DESC";

$resql = $db->query($sql);
if (!$resql) {
    dol_print_error($db);
    exit;
}
$num = $db->num_rows($resql);

print '<form method="POST" id="searchFormList" action="'.$_SERVER["PHP_SELF"].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="list">';

print '<div class="div-table-responsive">';
print '<table class="tagtable liste">'."\n";

// Fields title search
print '<tr class="liste_titre_filter">';

// Ref
print '<td class="liste_titre">';
print '<input class="flat" size="8" type="text" name="search_ref" value="'.$search_ref.'">';
print '</td>';

// Template
print '<td class="liste_titre">';
$templates_array = array();
$sql_tpl = "SELECT rowid, ref, label FROM ".MAIN_DB_PREFIX."checks5_template WHERE active = 1 ORDER BY ref";
$resql_tpl = $db->query($sql_tpl);
if ($resql_tpl) {
    while ($obj_tpl = $db->fetch_object($resql_tpl)) {
        $templates_array[$obj_tpl->rowid] = $obj_tpl->ref . ' - ' . $obj_tpl->label;
    }
}
print $form->selectarray('search_template', $templates_array, $search_template, 1);
print '</td>';

// Project
print '<td class="liste_titre">';
$projects_array = array();
$sql_proj = "SELECT rowid, ref, title FROM ".MAIN_DB_PREFIX."projet WHERE entity IN (".getEntity('project').") ORDER BY ref";
$resql_proj = $db->query($sql_proj);
if ($resql_proj) {
    while ($obj_proj = $db->fetch_object($resql_proj)) {
        $projects_array[$obj_proj->rowid] = $obj_proj->ref . ' - ' . $obj_proj->title;
    }
}
print $form->selectarray('search_project', $projects_array, $search_project, 1);
print '</td>';

// Serial Number
print '<td class="liste_titre">';
print '<input class="flat" size="8" type="text" name="search_serial" value="'.$search_serial.'">';
print '</td>';

// Date
print '<td class="liste_titre">';
print '</td>';

// Status
print '<td class="liste_titre center">';
$status_options = array(
    '' => '',
    '0' => $langs->trans('Draft'),
    '1' => $langs->trans('Validated'),
    '2' => $langs->trans('Locked')
);
print $form->selectarray('search_status', $status_options, $search_status, 1);
print '</td>';

// Action column
print '<td class="liste_titre maxwidthsearch">';
$searchpicto = $form->showFilterButtons();
print $searchpicto;
print '</td>';

print '</tr>'."\n";

// Column headers
print '<tr class="liste_titre">';
print '<th>'.$langs->trans("Ref").'</th>';
print '<th>'.$langs->trans("Template").'</th>';
print '<th>'.$langs->trans("Project").'</th>';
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

        // Confirmation to delete
        if ($action == 'delete' && $id == $obj->rowid) {
            print '<tr class="oddeven highlight">';
            print '<td colspan="7" class="center">';
            print $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$obj->rowid, $langs->trans('Delete'), $langs->trans('ConfirmDeleteProtocol').'<br><strong>Status: '.$status_options[$obj->status].'</strong>', 'confirm_delete', '', 0, 1);
            print '</td>';
            print '</tr>';
        }

        print '<tr class="oddeven">';

        // Ref
        print '<td class="nowrap">';
        print '<a href="'.DOL_URL_ROOT.'/custom/checks5/protocol_card.php?id='.$obj->rowid.'">'.$obj->ref.'</a>';
        print '</td>';

        // Template
        print '<td>';
        print $obj->template_label;
        print '</td>';

        // Project
        print '<td>';
        if ($obj->fk_project > 0) {
            $project_temp = new Project($db);
            $project_temp->fetch($obj->fk_project);
            print $project_temp->getNomUrl(1);
        }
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
        $status_label = isset($status_options[$obj->status]) ? $status_options[$obj->status] : $obj->status;
        $status_class = '';
        if ($obj->status == 0) $status_class = 'badge badge-status0';
        elseif ($obj->status == 1) $status_class = 'badge badge-status4';
        elseif ($obj->status == 2) $status_class = 'badge badge-status8';
        print '<span class="'.$status_class.'">'.$status_label.'</span>';
        print '</td>';

        // Action column - ADMIN CAN DELETE EVERYTHING
        print '<td class="center">';
        
        // View
        print '<a href="'.DOL_URL_ROOT.'/custom/checks5/protocol_card.php?id='.$obj->rowid.'" title="'.$langs->trans('View').'">';
        print img_picto('', 'eye');
        print '</a>';
        
        print ' ';
        
        // Delete - Always available for admin
        print '<a class="paddingleft" href="'.$_SERVER["PHP_SELF"].'?id='.$obj->rowid.'&action=delete&token='.newToken().'" title="'.$langs->trans('Delete').'">';
        print img_delete();
        print '</a>';
        
        // Show warning for validated/locked
        if ($obj->status > 0) {
            print ' <span class="opacitymedium" style="color: orange;" title="This protocol is '.$status_options[$obj->status].'">';
            print img_picto('', 'warning', 'class="paddingleft"');
            print '</span>';
        }
        
        print '</td>';

        print "</tr>\n";
        $i++;
    }
} else {
    print '<tr><td colspan="7"><span class="opacitymedium">'.$langs->trans("NoRecordFound").'</span></td></tr>';
}

print '</table>';
print '</div>';
print '</form>';

print dol_get_fiche_end();

// Statistics
print '<br>';
print '<div class="info">';
print '<strong>Statistics:</strong> ';
$sql_stats = "SELECT status, COUNT(*) as count FROM ".MAIN_DB_PREFIX."checks5_protocol GROUP BY status";
$resql_stats = $db->query($sql_stats);
if ($resql_stats) {
    $stats = array();
    while ($obj_stats = $db->fetch_object($resql_stats)) {
        $stats[$obj_stats->status] = $obj_stats->count;
    }
    print 'Draft: '.($stats[0] ?? 0).' | ';
    print 'Validated: '.($stats[1] ?? 0).' | ';
    print 'Locked: '.($stats[2] ?? 0).' | ';
    print '<strong>Total: '.array_sum($stats).'</strong>';
}
print '</div>';

// End of page
llxFooter();
$db->close();
