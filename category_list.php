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
require_once './class/category.class.php';

// Load translation files required by the page
$langs->loadLangs(array("checks5@checks5"));

// Get parameters
$action = GETPOST('action', 'aZ09');
$massaction = GETPOST('massaction', 'alpha');
$confirm = GETPOST('confirm', 'alpha');
$toselect = GETPOST('toselect', 'array');
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : 'categorylist';

// Initialize technical objects
$object = new Checks5Category($db);
$form = new Form($db);

$hookmanager->initHooks(array('checks5categorylist'));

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
$offset = $conf->liste_limit * $page;
$pageprev = $page - 1;
$pagenext = $page + 1;

// Security check
if (!$user->rights->checks5->read) accessforbidden();

/*
 * Actions
 */

if ($massaction == 'delete' && $confirm == 'yes' && $user->rights->checks5->write) {
    $db->begin();
    $error = 0;

    foreach ($toselect as $categoryid) {
        $object->fetch($categoryid);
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

$title = $langs->trans("Categories");
$help_url = '';

llxHeader('', $title, $help_url);

// Add new button
if ($user->rights->checks5->write) {
    $newcardbutton = dolGetButtonTitle($langs->trans('NewCategory'), '', 'fa fa-plus-circle', DOL_URL_ROOT.'/custom/checks5/category_card.php?action=create', '', $user->rights->checks5->write);
    print $newcardbutton;
}

// Build and execute select
$sql = "SELECT c.rowid, c.label, c.description, c.position, c.active, c.date_creation";
$sql .= " FROM ".MAIN_DB_PREFIX."checks5_category as c";
$sql .= " WHERE 1 = 1";

// Search filters
$search_label = GETPOST("search_label", 'alpha');
$search_active = GETPOST("search_active", 'int');

if ($search_label) $sql .= natural_search('c.label', $search_label);
if ($search_active !== '' && $search_active >= 0) $sql .= " AND c.active = ".$search_active;

$nbtotalofrecords = '';
if (empty($conf->global->MAIN_DISABLE_FULL_SCANLIST)) {
    $result = $db->query($sql);
    $nbtotalofrecords = $db->num_rows($result);
    if (($page * $conf->liste_limit) > $nbtotalofrecords) {	// if total resultset is smaller then paging size (filtering), goto and load page 0
        $page = 0;
        $offset = 0;
    }
}

$sql .= $db->order("c.position, c.label", $sortorder);
$sql .= $db->plimit($conf->liste_limit + 1, $offset);

$resql = $db->query($sql);
if (!$resql) {
    dol_print_error($db);
    exit;
}
$num = $db->num_rows($resql);

print '<form method="POST" id="searchFormList" action="'.$_SERVER["PHP_SELF"].'">';
if ($optioncss != '') print '<input type="hidden" name="optioncss" value="'.$optioncss.'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="formfilteraction" id="formfilteraction" value="list">';
print '<input type="hidden" name="action" value="list">';
print '<input type="hidden" name="sortfield" value="'.$sortfield.'">';
print '<input type="hidden" name="sortorder" value="'.$sortorder.'">';
print '<input type="hidden" name="page" value="'.$page.'">';
print '<input type="hidden" name="contextpage" value="'.$contextpage.'">';

print_barre_liste($title, $page, $_SERVER["PHP_SELF"], $param, $sortfield, $sortorder, $massactionbutton, $num, $nbtotalofrecords, 'object_category', 0, $newcardbutton, '', $conf->liste_limit, 0, 0, 1);

print '<div class="div-table-responsive">';
print '<table class="tagtable liste'.($moreforfilter ? " listwithfilterbefore" : "").'">'."\n";

// Fields title
print '<tr class="liste_titre_filter">';

// Label
print '<td class="liste_titre">';
print '<input class="flat" size="32" type="text" name="search_label" value="'.$search_label.'">';
print '</td>';

// Description
print '<td class="liste_titre">';
print '</td>';

// Position
print '<td class="liste_titre center">';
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
print_liste_field_titre("Label", $_SERVER["PHP_SELF"], "c.label", "", $param, "", $sortfield, $sortorder);
print_liste_field_titre("Description", $_SERVER["PHP_SELF"], "c.description", "", $param, "", $sortfield, $sortorder);
print_liste_field_titre("Position", $_SERVER["PHP_SELF"], "c.position", "", $param, '', $sortfield, $sortorder, 'center ');
print_liste_field_titre("Status", $_SERVER["PHP_SELF"], "c.active", "", $param, '', $sortfield, $sortorder, 'center ');
print_liste_field_titre('', $_SERVER["PHP_SELF"], "", '', '', '', $sortfield, $sortorder, 'center maxwidthsearch ');
print "</tr>\n";

if ($num > 0) {
    $i = 0;
    while ($i < min($num, $conf->liste_limit)) {
        $obj = $db->fetch_object($resql);

        print '<tr class="oddeven">';

        // Label
        print '<td class="nowrap">';
        print '<a href="'.DOL_URL_ROOT.'/custom/checks5/category_card.php?id='.$obj->rowid.'">'.$obj->label.'</a>';
        print '</td>';

        // Description
        print '<td>';
        print $obj->description;
        print '</td>';

        // Position
        print '<td class="center">';
        print $obj->position;
        print '</td>';

        // Status
        print '<td class="center">';
        print $obj->active ? $langs->trans("Enabled") : $langs->trans("Disabled");
        print '</td>';

        // Action column
        print '<td class="center nowrap">';
        if ($user->rights->checks5->write) {
            print '<a class="editfielda" href="'.DOL_URL_ROOT.'/custom/checks5/category_card.php?id='.$obj->rowid.'&action=edit&token='.newToken().'">';
            print img_edit();
            print '</a>';
            print ' ';
            print '<a class="paddingleft" href="'.DOL_URL_ROOT.'/custom/checks5/category_card.php?id='.$obj->rowid.'&action=delete&token='.newToken().'">';
            print img_delete();
            print '</a>';
        }
        print '</td>';

        print "</tr>\n";
        $i++;
    }
} else {
    print '<tr><td colspan="5"><span class="opacitymedium">'.$langs->trans("NoRecordFound").'</span></td></tr>';
}

print '</table>';
print '</div>';
print '</form>';

// End of page
llxFooter();
$db->close();
