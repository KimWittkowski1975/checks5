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
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
require_once DOL_DOCUMENT_ROOT.'/projet/class/project.class.php';
require_once './class/protocol.class.php';
require_once './class/template.class.php';

// Load translation files required by the page
$langs->loadLangs(array("checks5@checks5"));

// Get parameters
$action = GETPOST('action', 'aZ09');
$massaction = GETPOST('massaction', 'alpha');
$show_files = GETPOSTINT('show_files');
$confirm = GETPOST('confirm', 'alpha');
$cancel = GETPOST('cancel', 'alpha');
$toselect = GETPOST('toselect', 'array');
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : 'checks5index';

// Security check
if (!$user->rights->checks5->read) accessforbidden();

// Initialize objects
$object = new Checks5Protocol($db);
$form = new Form($db);
$formfile = new FormFile($db);

// Initialize technical object to manage hooks of page
$hookmanager->initHooks(array('checks5index', 'globalcard'));

/*
 * Actions
 */

$parameters = array();
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');

// None for index page

/*
 * View
 */

$title = $langs->trans("Checks5");
$help_url = '';
llxHeader('', $title, $help_url);

print load_fiche_titre($title, '', 'checks5@checks5');

// Show statistics boxes
print '<div class="fichecenter">';
print '<div class="fichethirdleft">';

// Recent protocols box
print load_fiche_titre($langs->trans("RecentProtocols"), '', '', '', '', '', '', -1);
print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th>'.$langs->trans("Ref").'</th>';
print '<th>'.$langs->trans("Product").'</th>';
print '<th>'.$langs->trans("SerialNumber").'</th>';
print '<th>'.$langs->trans("Date").'</th>';
print '<th>'.$langs->trans("Status").'</th>';
print '</tr>';

$protocols = $object->fetchAll('DESC', 'date_creation', 5);
if (is_array($protocols)) {
    foreach ($protocols as $protocol) {
        $product = new Product($db);
        $product->fetch($protocol->fk_project);

        print '<tr class="oddeven">';
        print '<td><a href="protocol_card.php?id='.$protocol->id.'">'.$protocol->ref.'</a></td>';
        print '<td>'.$product->ref.'</td>';
        print '<td>'.$protocol->serial_number.'</td>';
        print '<td>'.dol_print_date($protocol->date_creation, 'dayhour').'</td>';
        print '<td>'.$object->getLibStatut($protocol->status, 2).'</td>';
        print '</tr>';
    }
} else {
    print '<tr><td colspan="5"><span class="opacitymedium">'.$langs->trans("None").'</span></td></tr>';
}
print '</table>';
print '</div>';

print '</div>';
print '<div class="fichetwothirdright">';

// Search form
print load_fiche_titre($langs->trans("Search"), '', '', '', '', '', '', -1);
print '<form method="POST" action="protocol_list.php">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<table class="noborder centpercent">';
print '<tr>';
print '<td>'.$langs->trans("SerialNumber").':</td>';
print '<td><input type="text" class="flat" name="search_serial" size="18"></td>';
print '<td>'.$langs->trans("Product").':</td>';
print '<td>';
print $form->select_produits('', 'search_product', '', 0);
print '</td>';
print '<td><input type="submit" class="button" value="'.$langs->trans("Search").'"></td>';
print '</tr>';
print '</table>';
print '</form>';

// Quick links
print load_fiche_titre($langs->trans("QuickLinks"), '', '', '', '', '', '', -1);
print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr>';
print '<td class="center" width="33%">';
print '<a class="button" href="protocol_card.php?action=create">'.$langs->trans("NewProtocol").'</a>';
print '</td>';
print '<td class="center" width="33%">';
print '<a class="button" href="template_list.php">'.$langs->trans("ManageTemplates").'</a>';
print '</td>';
print '<td class="center" width="33%">';
print '<a class="button" href="category_list.php">'.$langs->trans("ManageCategories").'</a>';
print '</td>';
print '</tr>';
print '</table>';
print '</div>';

print '</div>';
print '</div>';

// End of page
llxFooter();
$db->close();
