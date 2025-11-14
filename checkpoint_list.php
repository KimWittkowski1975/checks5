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
dol_include_once('/checks5/class/checkpoint.class.php');
dol_include_once('/checks5/class/category.class.php');

// Load translation files required by the page
$langs->loadLangs(array("checks5@checks5"));

// Get parameters
$action = GETPOST('action', 'aZ09');
$massaction = GETPOST('massaction', 'alpha');
$confirm = GETPOST('confirm', 'alpha');
$toselect = GETPOST('toselect', 'array');
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : 'checkpointlist';
$category_id = GETPOST('category_id', 'int');

// Security check
if (!$user->rights->checks5->read) accessforbidden();

// Initialize technical objects
$object = new Checks5Checkpoint($db);
$category = new Checks5Category($db);
$form = new Form($db);

$hookmanager->initHooks(array('checks5checkpointlist'));

// Initialize variables
$optioncss = GETPOST('optioncss', 'alpha');
$moreforfilter = '';
$massactionbutton = '';
$arrayfields = array();
$param = '';

$sortfield = GETPOST('sortfield', 'aZ09comma');
$sortorder = GETPOST('sortorder', 'aZ09comma');
$page = GETPOSTISSET('pageplusone') ? (GETPOST('pageplusone') - 1) : GETPOST("page", 'int');
if (empty($page) || $page < 0 || GETPOST('button_search', 'alpha') || GETPOST('button_removefilter', 'alpha')) { $page = 0; }
$limit = GETPOST('limit', 'int') ? GETPOST('limit', 'int') : $conf->liste_limit;
$offset = $limit * $page;
$pageprev = $page - 1;
$pagenext = $page + 1;

/*
 * Actions
 */

if ($massaction == 'delete' && $confirm == 'yes' && $user->rights->checks5->write) {
    $db->begin();
    $error = 0;

    foreach ($toselect as $checkpointid) {
        $object->fetch($checkpointid);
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

$title = $langs->trans("Checkpoints");
$help_url = '';

llxHeader('', $title, $help_url);

// Build and execute select
$sql = "SELECT p.rowid, p.label, p.description, p.answer_type, p.position, p.is_mandatory, p.active, p.fk_category,";
$sql .= " c.label as category_label";
$sql .= " FROM ".MAIN_DB_PREFIX."checks5_checkpoint as p";
$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_category as c ON p.fk_category = c.rowid";
$sql .= " WHERE 1 = 1";

// Search filters
$search_label = GETPOST("search_label", 'alpha');
$search_type = GETPOST("search_type", 'alpha');
$search_mandatory = GETPOST("search_mandatory", 'int');
$search_active = GETPOST("search_active", 'int');
$search_category = GETPOST("search_category", 'int');

if ($search_label) $sql .= " AND p.label LIKE '%".$db->escape($search_label)."%'";
if ($search_type) $sql .= " AND p.answer_type = '".$db->escape($search_type)."'";
if ($search_mandatory !== '' && $search_mandatory >= 0) $sql .= " AND p.is_mandatory = ".$search_mandatory;
if ($search_active !== '' && $search_active >= 0) $sql .= " AND p.active = ".$search_active;
if ($search_category > 0) $sql .= " AND p.fk_category = ".$search_category;
if ($category_id > 0) $sql .= " AND p.fk_category = ".$category_id;

$nbtotalofrecords = '';
if (empty($conf->global->MAIN_DISABLE_FULL_SCANLIST)) {
    $result = $db->query($sql);
    $nbtotalofrecords = $db->num_rows($result);
    if (($page * $limit) > $nbtotalofrecords) {	// if total resultset is smaller then paging size (filtering), goto and load page 0
        $page = 0;
        $offset = 0;
    }
}

$sql .= $db->order("c.label, p.position", $sortorder);
$sql .= $db->plimit($limit + 1, $offset);

$resql = $db->query($sql);
if (!$resql) {
    dol_print_error($db);
    exit;
}
$num = $db->num_rows($resql);

// Output page
$title = $langs->trans('Checkpoints');
if ($category_id > 0) {
    $category->fetch($category_id);
    $title .= ' - '.$category->label;
}

print '<form method="POST" id="searchFormList" action="'.$_SERVER["PHP_SELF"].'">';
if ($optioncss != '') print '<input type="hidden" name="optioncss" value="'.$optioncss.'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="formfilteraction" id="formfilteraction" value="list">';
print '<input type="hidden" name="action" value="list">';
print '<input type="hidden" name="sortfield" value="'.$sortfield.'">';
print '<input type="hidden" name="sortorder" value="'.$sortorder.'">';
print '<input type="hidden" name="contextpage" value="'.$contextpage.'">';
if ($category_id) print '<input type="hidden" name="category_id" value="'.$category_id.'">';

// Add new button
if ($user->rights->checks5->write) {
    $newcardbutton = '<a class="butActionNew" href="'.DOL_URL_ROOT.'/custom/checks5/checkpoint_card.php?action=create';
    if ($category_id) $newcardbutton .= '&category_id='.$category_id;
    $newcardbutton .= '"><span class="fa fa-plus-circle valignmiddle paddingright" title="'.$langs->trans('New').'"></span>';
    $newcardbutton .= $langs->trans('New');
    $newcardbutton .= '</a>';
    print $newcardbutton;
}

print_barre_liste($title, $page, $_SERVER["PHP_SELF"], $param, $sortfield, $sortorder, $massactionbutton, $num, $nbtotalofrecords, 'checks5@checks5', 0, '', '', $limit, 0, 0, 1);

print '<div class="div-table-responsive">';
print '<table class="tagtable liste'.($moreforfilter ? " listwithfilterbefore" : "").'">'."\n";

// Fields title
print '<tr class="liste_titre_filter">';

// Label
print '<td class="liste_titre">';
print '<input class="flat" size="32" type="text" name="search_label" value="'.$search_label.'">';
print '</td>';

// Category
print '<td class="liste_titre">';
$categories = $category->fetchAll();
$options = array('' => '');
foreach($categories as $cat) {
    $options[$cat->id] = $cat->label;
}
print $form->selectarray('search_category', $options, $search_category);
print '</td>';

// Type
print '<td class="liste_titre center">';
print $form->selectarray('search_type', array(
    '' => '',
    'text' => $langs->trans('Text'),
    'number' => $langs->trans('Number'),
    'boolean' => $langs->trans('Boolean'),
    'list' => $langs->trans('Select'),
    'image' => $langs->trans('Image')
), $search_type);
print '</td>';

// Position
print '<td class="liste_titre center">';
print '</td>';

// Mandatory
print '<td class="liste_titre center">';
print $form->selectarray('search_is_mandatory', array('-1'=>'', '0'=>$langs->trans("No"), '1'=>$langs->trans("Yes")), $search_mandatory);
print '</td>';

// Status
print '<td class="liste_titre center">';
print $form->selectarray('search_active', array('-1'=>'', '0'=>$langs->trans("Disabled"), '1'=>$langs->trans("Enabled")), $search_active);
print '</td>';

// Action column
print '<td class="liste_titre maxwidthsearch">';
$searchpicto = $form->showFilterButtons();
print $searchpicto;
print '</td>';

print '</tr>'."\n";

print '<tr class="liste_titre">';
print_liste_field_titre("Label", $_SERVER["PHP_SELF"], "p.label", "", "", "", $sortfield, $sortorder);
print_liste_field_titre("Category", $_SERVER["PHP_SELF"], "category_label", "", "", "", $sortfield, $sortorder);
print_liste_field_titre("Type", $_SERVER["PHP_SELF"], "p.type", "", "", '', $sortfield, $sortorder, 'center ');
print_liste_field_titre("Position", $_SERVER["PHP_SELF"], "p.position", "", "", '', $sortfield, $sortorder, 'center ');
print_liste_field_titre("Mandatory", $_SERVER["PHP_SELF"], "p.mandatory", "", "", '', $sortfield, $sortorder, 'center ');
print_liste_field_titre("Status", $_SERVER["PHP_SELF"], "p.active", "", "", '', $sortfield, $sortorder, 'center ');
print_liste_field_titre('', $_SERVER["PHP_SELF"], "", '', '', '', $sortfield, $sortorder, 'center maxwidthsearch ');
print "</tr>\n";

if ($num > 0) {
    $i = 0;
    while ($i < min($num, $limit)) {
        $obj = $db->fetch_object($resql);

        print '<tr class="oddeven">';

        // Label
        print '<td class="nowrap">';
        print '<a href="'.DOL_URL_ROOT.'/custom/checks5/checkpoint_card.php?id='.$obj->rowid.'">'.$obj->label.'</a>';
        print '</td>';

        // Category
        print '<td>';
        print $obj->category_label;
        print '</td>';

// Type
print '<td class="center">';
print $langs->trans(ucfirst($obj->answer_type));
print '</td>';

// Position
print '<td class="center">';
print $obj->position;
print '</td>';

// Mandatory
print '<td class="center">';
print yn($obj->is_mandatory);
print '</td>';        // Status
        print '<td class="center">';
        print $obj->active ? $langs->trans("Enabled") : $langs->trans("Disabled");
        print '</td>';

        // Action column
        print '<td class="center">';
        if ($user->rights->checks5->write) {
            print '<a class="editfielda" href="'.DOL_URL_ROOT.'/custom/checks5/checkpoint_card.php?id='.$obj->rowid.'&action=edit&token='.newToken().'">';
            print img_edit();
            print '</a>';
            print ' ';
            print '<a class="paddingleft" href="'.DOL_URL_ROOT.'/custom/checks5/checkpoint_card.php?id='.$obj->rowid.'&action=delete&token='.newToken().'">';
            print img_delete();
            print '</a>';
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

// End of page
llxFooter();
$db->close();
