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

// Load Dolibarr environment
require '../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
require_once DOL_DOCUMENT_ROOT.'/projet/class/project.class.php';
require_once './class/protocol.class.php';
require_once './class/template.class.php';

// Load translation files required by the page
$langs->loadLangs(array("checks5@checks5"));

// Get parameters
$action = GETPOST('action', 'aZ09');
$massaction = GETPOST('massaction', 'alpha');
$confirm = GETPOST('confirm', 'alpha');
$toselect = GETPOST('toselect', 'array');
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : 'protocollist';

// Security check
if (!$user->rights->checks5->read) accessforbidden();

// Initialize missing variables
$optioncss = GETPOST('optioncss', 'alpha');
$sortfield = GETPOST('sortfield', 'aZ09comma');
$sortorder = GETPOST('sortorder', 'aZ09comma');
$page = GETPOST('page', 'int');
$param = '';
$massactionbutton = '';
$nbtotalofrecords = 0;
$limit = GETPOST('limit', 'int') ? GETPOST('limit', 'int') : $conf->liste_limit;
$moreforfilter = '';

if (empty($page) || $page == -1) { $page = 0; }
$offset = $limit * $page;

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

$hookmanager->initHooks(array('checks5protocollist'));

/*
 * Actions
 */

if ($massaction == 'delete' && $confirm == 'yes' && $user->rights->checks5->write) {
    $db->begin();
    $error = 0;

    foreach ($toselect as $protocolid) {
        $object->fetch($protocolid);
        $result = $object->delete($user);
        if ($result < 0) {
            setEventMessages($object->error, $object->errors, 'errors');
            $error++;
            break;
        }
    }

    if (!$error) {
        $db->commit();
        setEventMessages($langs->trans("RecordsDeleted"), null, 'mesgs');
    } else {
        $db->rollback();
    }
}

/*
 * View
 */

$title = $langs->trans("Protocols");
$help_url = '';

llxHeader('', $title, $help_url);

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

// Count total records for pagination (without limit)
$sqlforcount = str_replace('SELECT p.rowid, p.ref, p.fk_template, p.fk_project, p.serial_number, p.date_creation, p.status, t.label as template_label, pr.ref as project_ref, pr.title as project_title', 'SELECT COUNT(p.rowid) as nb', $sql);
$resqlcount = $db->query($sqlforcount);
if ($resqlcount) {
    $objcount = $db->fetch_object($resqlcount);
    $nbtotalofrecords = $objcount->nb;
} else {
    $nbtotalofrecords = 0;
}

$sql .= $db->plimit($limit, $offset);

$resql = $db->query($sql);
if (!$resql) {
    dol_print_error($db);
    exit;
}
$num = $db->num_rows($resql);

// Output page
$title = $langs->trans('Protocols');

print '<form method="POST" id="searchFormList" action="'.$_SERVER["PHP_SELF"].'">';
if ($optioncss != '') print '<input type="hidden" name="optioncss" value="'.$optioncss.'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="formfilteraction" id="formfilteraction" value="list">';
print '<input type="hidden" name="action" value="list">';
print '<input type="hidden" name="sortfield" value="'.$sortfield.'">';
print '<input type="hidden" name="sortorder" value="'.$sortorder.'">';
print '<input type="hidden" name="contextpage" value="'.$contextpage.'">';

// Add new button
if ($user->rights->checks5->write) {
    print '<a class="butActionNew" href="'.DOL_URL_ROOT.'/custom/checks5/protocol_card.php?action=create"><span class="fa fa-plus-circle valignmiddle paddingright" title="'.$langs->trans('New').'"></span>'.$langs->trans('New').'</a>';
}

print_barre_liste($title, $page, $_SERVER["PHP_SELF"], $param, $sortfield, $sortorder, $massactionbutton, $num, $nbtotalofrecords, 'checks5@checks5', 0, '', '', $limit, 0, 0, 1);

print '<div class="div-table-responsive">';
print '<table class="tagtable liste'.($moreforfilter ? " listwithfilterbefore" : "").'">'."\n";

// Fields title
print '<tr class="liste_titre_filter">';

// Ref
print '<td class="liste_titre">';
print '<input class="flat" size="8" type="text" name="search_ref" value="'.$search_ref.'">';
print '</td>';

// Template
print '<td class="liste_titre">';
// Get templates for dropdown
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
// Get projects for dropdown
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

print '<tr class="liste_titre">';
print_liste_field_titre("Ref", $_SERVER["PHP_SELF"], "p.ref", "", "", "", $sortfield, $sortorder);
print_liste_field_titre("Template", $_SERVER["PHP_SELF"], "t.label", "", "", "", $sortfield, $sortorder);
print_liste_field_titre("Product", $_SERVER["PHP_SELF"], "pr.ref", "", "", "", $sortfield, $sortorder);
print_liste_field_titre("SerialNumber", $_SERVER["PHP_SELF"], "p.serial_number", "", "", "", $sortfield, $sortorder);
print_liste_field_titre("Date", $_SERVER["PHP_SELF"], "p.date_creation", "", "", '', $sortfield, $sortorder, 'center ');
print_liste_field_titre("Status", $_SERVER["PHP_SELF"], "p.status", "", "", '', $sortfield, $sortorder, 'center ');
print_liste_field_titre('', $_SERVER["PHP_SELF"], "", '', '', '', $sortfield, $sortorder, 'center maxwidthsearch ');
print "</tr>\n";

if ($num > 0) {
    $i = 0;
    while ($i < min($num, $limit)) {
        $obj = $db->fetch_object($resql);
        if (!$obj) {
            break;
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

        // Action column
        print '<td class="center">';
        if ($user->rights->checks5->write) {
            // Only allow edit/delete for draft protocols (status = 0)
            if ($obj->status == 0) {
                print '<a class="editfielda" href="'.DOL_URL_ROOT.'/custom/checks5/protocol_card.php?id='.$obj->rowid.'&action=edit&token='.newToken().'">';
                print img_edit();
                print '</a>';
                print ' ';
                if ($user->rights->checks5->delete) {
                    print '<a class="paddingleft" href="'.DOL_URL_ROOT.'/custom/checks5/protocol_card.php?id='.$obj->rowid.'&action=delete&token='.newToken().'">';
                    print img_delete();
                    print '</a>';
                }
            } else {
                // Show locked icon for non-draft protocols
                print '<span class="opacitymedium" title="Protocol is locked and cannot be edited">';
                print img_picto('', 'lock', 'class="paddingright"');
                print 'Locked</span>';
            }
        }
        // Always show view link
        print ' <a href="'.DOL_URL_ROOT.'/custom/checks5/protocol_card.php?id='.$obj->rowid.'" title="View">';
        print img_picto('', 'eye');
        print '</a>';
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

// End of page
llxFooter();
$db->close();
