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
dol_include_once('/checks5/lib/checks5.lib.php');
dol_include_once('/checks5/class/category.class.php');

// Load translation files required by the page
$langs->loadLangs(array("checks5@checks5"));

// Get parameters
$id = GETPOST('id', 'int');
$ref = GETPOST('ref', 'alpha');
$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$cancel = GETPOST('cancel', 'aZ09');
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : 'categorycard';
$backtopage = GETPOST('backtopage', 'alpha');

// Initialize technical objects
$object = new Checks5Category($db);
$form = new Form($db);

$hookmanager->initHooks(array('checks5categorycard', 'globalcard'));

// Load object
if ($id > 0) {
    $result = $object->fetch($id);
    if ($result < 0) {
        dol_print_error($db, $object->error);
        exit;
    }
}

// Security check
if (!$user->rights->checks5->read) accessforbidden();
if ($user->socid > 0) accessforbidden();

/*
 * Actions
 */

$permissiontoadd = $user->rights->checks5->write;
$permissiontodelete = $user->rights->checks5->write;

if ($cancel) {
    if (!empty($backtopage)) {
        header("Location: ".$backtopage);
        exit;
    }
    // Default redirect to category list
    header("Location: ".dol_buildpath('/checks5/category_list.php', 1));
    exit;
}

// Actions to create or update a category
if (($action == 'add' || $action == 'update') && !empty($permissiontoadd)) {
    if ($action == 'add') {
        $object->label = GETPOST('label');
        $object->description = GETPOST('description');
        $object->position = GETPOST('position', 'int');
        $object->active = GETPOST('active', 'int');
        $object->date_creation = dol_now();
        $object->fk_user_creat = $user->id;
        $object->entity = $conf->entity;
    } elseif ($action == 'update' && $id > 0) {
        $object->label = GETPOST('label');
        $object->description = GETPOST('description');
        $object->position = GETPOST('position', 'int');
        $object->active = GETPOST('active', 'int');
    }

    if (empty($object->label)) {
        setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentities("Label")), null, 'errors');
        $action = ($action == 'add' ? 'create' : 'edit');
    } else {
        $result = ($action == 'add' ? $object->create($user) : $object->update($user));
        if ($result > 0) {
            // Creation/update OK
            setEventMessages($langs->trans('RecordSaved'), null, 'mesgs');
            $urltogo = $backtopage ? $backtopage : dol_buildpath('/checks5/category_list.php', 1);
            header("Location: ".$urltogo);
            exit;
        } else {
            // Creation/update KO
            if (!empty($object->errors)) setEventMessages(null, $object->errors, 'errors');
            else setEventMessages($object->error, null, 'errors');
            $action = ($action == 'add' ? 'create' : 'edit');
        }
    }
}

// Action to delete
if ($action == 'confirm_delete' && $confirm == 'yes' && $permissiontodelete) {
    $result = $object->delete($user);
    if ($result > 0) {
        // Deletion OK
        setEventMessages($langs->trans('RecordDeleted'), null, 'mesgs');
        header("Location: ".dol_buildpath('/checks5/category_list.php', 1));
        exit;
    } else {
        // Deletion KO
        if (!empty($object->errors)) setEventMessages(null, $object->errors, 'errors');
        else setEventMessages($object->error, null, 'errors');
    }
}

/*
 * View
 */

$title = $langs->trans("Category");
$help_url = '';

llxHeader('', $title, $help_url);

// Create/Edit Mode
if ($action == 'create' || $action == 'edit') {
    print load_fiche_titre($action == 'create' ? $langs->trans("NewCategory") : $langs->trans("EditCategory"), '', 'object_category');

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="'.($action == 'create' ? 'add' : 'update').'">';
    if ($backtopage) print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
    if ($action == 'edit') print '<input type="hidden" name="id" value="'.$object->id.'">';

    print dol_get_fiche_head();

    print '<table class="border centpercent tableforfield">'."\n";

    // Label
    print '<tr><td class="fieldrequired">'.$langs->trans("Label").'</td><td>';
    print '<input type="text" name="label" class="flat" value="'.(GETPOST('label') ? GETPOST('label') : $object->label).'" size="32" maxlength="255">';
    print '</td></tr>';

    // Description
    print '<tr><td class="tdtop">'.$langs->trans("Description").'</td><td>';
    print '<textarea class="flat" name="description" rows="3" cols="80">';
    print (GETPOST('description') ? GETPOST('description') : $object->description);
    print '</textarea>';
    print '</td></tr>';

    // Position
    print '<tr><td>'.$langs->trans("Position").'</td><td>';
    print '<input type="text" name="position" class="flat" value="'.(GETPOST('position') ? GETPOST('position') : $object->position).'" size="5">';
    print '</td></tr>';

    // Status
    print '<tr><td>'.$langs->trans("Status").'</td><td>';
    print $form->selectarray('active', array('0' => $langs->trans("Disabled"), '1' => $langs->trans("Enabled")), (GETPOST('active') !== '' ? GETPOST('active') : $object->active));
    print '</td></tr>';

    print '</table>';

    print dol_get_fiche_end();

    print '<div class="center">';
    print '<input type="submit" class="button" value="'.$langs->trans("Save").'">';
    print '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
    print '<input type="submit" class="button button-cancel" name="cancel" value="'.$langs->trans("Cancel").'">';
    print '</div>';

    print '</form>';
}

// View Mode
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
    $head = array();
    $head[0][0] = dol_buildpath("/checks5/category_card.php", 1).'?id='.$object->id;
    $head[0][1] = $langs->trans("Card");
    $head[0][2] = 'card';

    print dol_get_fiche_head($head, 'card', $langs->trans("Category"), -1, 'category');

    $formconfirm = '';

    // Confirmation to delete
    if ($action == 'delete') {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('DeleteCategory'), $langs->trans('ConfirmDeleteCategory'), 'confirm_delete', '', 0, 1);
    }

    // Print form confirm
    print $formconfirm;

    print '<table class="border centpercent tableforfield">'."\n";

    // Label
    print '<tr><td class="titlefield">'.$langs->trans("Label").'</td><td>'.$object->label.'</td></tr>';

    // Description
    print '<tr><td class="tdtop">'.$langs->trans("Description").'</td><td>';
    print nl2br($object->description);
    print '</td></tr>';

    // Position
    print '<tr><td>'.$langs->trans("Position").'</td><td>'.$object->position.'</td></tr>';

    // Status
    print '<tr><td>'.$langs->trans("Status").'</td><td>';
    print $object->active ? $langs->trans("Enabled") : $langs->trans("Disabled");
    print '</td></tr>';

    print '</table>';

    print dol_get_fiche_end();

    /*
     * Action Buttons
     */

    print '<div class="tabsAction">'."\n";

    // Edit
    if ($permissiontoadd) {
        print '<a class="butAction" href="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'&action=edit&token='.newToken().'">';
        print $langs->trans('Modify');
        print '</a>';
    } else {
        print '<a class="butActionRefused classfortooltip" href="#" title="'.dol_escape_htmltag($langs->trans("NotEnoughPermissions")).'">';
        print $langs->trans('Modify');
        print '</a>';
    }

    // Delete
    if ($permissiontodelete) {
        print '<a class="butActionDelete" href="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'&action=delete&token='.newToken().'">';
        print $langs->trans('Delete');
        print '</a>';
    } else {
        print '<a class="butActionRefused classfortooltip" href="#" title="'.dol_escape_htmltag($langs->trans("NotEnoughPermissions")).'">';
        print $langs->trans('Delete');
        print '</a>';
    }

    print '</div>';
}

// End of page
llxFooter();
$db->close();
