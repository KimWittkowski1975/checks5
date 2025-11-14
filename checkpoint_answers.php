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
require_once './class/checkpoint.class.php';

// Load translation files required by the page
$langs->loadLangs(array("checks5@checks5"));

// Get parameters
$checkpoint_id = GETPOST('checkpoint_id', 'int');
$action = GETPOST('action', 'aZ09');
$cancel = GETPOST('cancel', 'alpha');

// Security check
if (!$user->rights->checks5->write) accessforbidden();

// Initialize technical objects
$checkpoint = new Checks5Checkpoint($db);
$form = new Form($db);

if ($checkpoint_id > 0) {
    $checkpoint->fetch($checkpoint_id);
}

/*
 * Actions
 */

if ($action == 'add_answer' && !empty($user->rights->checks5->write)) {
    $answer_value = GETPOST('answer_value', 'alpha');
    $answer_label = GETPOST('answer_label', 'alpha');
    $is_pass = GETPOST('is_pass', 'int') ? 1 : 0;
    
    if (!empty($answer_value) && !empty($answer_label)) {
        // Get next position
        $sql = "SELECT MAX(position) as max_pos FROM ".MAIN_DB_PREFIX."checks5_checkpoint_answer WHERE fk_checkpoint = ".$checkpoint_id;
        $resql = $db->query($sql);
        $position = 1;
        if ($resql && $obj = $db->fetch_object($resql)) {
            $position = ($obj->max_pos ? $obj->max_pos : 0) + 1;
        }
        
        $sql = "INSERT INTO ".MAIN_DB_PREFIX."checks5_checkpoint_answer";
        $sql .= " (fk_checkpoint, answer_value, answer_label, is_pass, position, date_creation, fk_user_creat, entity)";
        $sql .= " VALUES (".$checkpoint_id.", '".$db->escape($answer_value)."', '".$db->escape($answer_label)."', ".$is_pass.", ".$position.", '".$db->idate(dol_now())."', ".$user->id.", ".$conf->entity.")";
        
        $result = $db->query($sql);
        if ($result) {
            setEventMessages($langs->trans("AnswerAdded"), null, 'mesgs');
        } else {
            setEventMessages($db->lasterror(), null, 'errors');
        }
    }
}

if ($action == 'delete_answer' && !empty($user->rights->checks5->write)) {
    $answer_id = GETPOST('answer_id', 'int');
    $sql = "DELETE FROM ".MAIN_DB_PREFIX."checks5_checkpoint_answer WHERE rowid = ".$answer_id;
    $result = $db->query($sql);
    if ($result) {
        setEventMessages($langs->trans("AnswerDeleted"), null, 'mesgs');
    } else {
        setEventMessages($db->lasterror(), null, 'errors');
    }
}

/*
 * View
 */

$title = $langs->trans("CheckpointAnswers");
$help_url = '';

llxHeader('', $title, $help_url);

if ($checkpoint_id <= 0) {
    print '<div class="error">'.$langs->trans("CheckpointRequired").'</div>';
    llxFooter();
    exit;
}

print load_fiche_titre($langs->trans("CheckpointAnswers").' - '.$checkpoint->label, '', 'checks5@checks5');

// Show checkpoint info
print '<table class="border centpercent">'."\n";
print '<tr><td class="titlefield">'.$langs->trans("Checkpoint").'</td><td>'.$checkpoint->label.'</td></tr>';
print '<tr><td>'.$langs->trans("Description").'</td><td>'.$checkpoint->description.'</td></tr>';
print '<tr><td>'.$langs->trans("AnswerType").'</td><td>'.$checkpoint->answer_type.'</td></tr>';
print '</table>';

print '<br>';

// Add new answer form
print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'?checkpoint_id='.$checkpoint_id.'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="add_answer">';

print load_fiche_titre($langs->trans("AddNewAnswer"), '', '');

print '<table class="border centpercent tableforfieldcreate">'."\n";

// Answer Value
print '<tr><td class="titlefield fieldrequired">'.$langs->trans("AnswerValue").'</td><td>';
print '<input class="flat" type="text" size="20" name="answer_value" value="">';
print '</td></tr>';

// Answer Label
print '<tr><td class="fieldrequired">'.$langs->trans("AnswerLabel").'</td><td>';
print '<input class="flat" type="text" size="40" name="answer_label" value="">';
print '</td></tr>';

// Is Pass
print '<tr><td>'.$langs->trans("IsPass").'</td><td>';
print '<input type="checkbox" name="is_pass" value="1" checked>';
print ' <span class="opacitymedium">'.$langs->trans("IsPassHelp").'</span>';
print '</td></tr>';

print '</table>';

print '<div class="center">';
print '<input type="submit" class="button" name="add" value="'.$langs->trans("Add").'">';
print '</div>';

print '</form>';

print '<br>';

// List existing answers
$sql = "SELECT rowid, answer_value, answer_label, is_pass, position FROM ".MAIN_DB_PREFIX."checks5_checkpoint_answer";
$sql .= " WHERE fk_checkpoint = ".$checkpoint_id;
$sql .= " ORDER BY position";

$resql = $db->query($sql);
if ($resql) {
    $num = $db->num_rows($resql);
    
    print load_fiche_titre($langs->trans("ExistingAnswers").' ('.$num.')', '', '');
    
    if ($num > 0) {
        print '<table class="border centpercent">'."\n";
        print '<tr class="liste_titre">';
        print '<td>'.$langs->trans("Position").'</td>';
        print '<td>'.$langs->trans("AnswerValue").'</td>';
        print '<td>'.$langs->trans("AnswerLabel").'</td>';
        print '<td>'.$langs->trans("IsPass").'</td>';
        print '<td>'.$langs->trans("Actions").'</td>';
        print '</tr>';
        
        $i = 0;
        while ($obj = $db->fetch_object($resql)) {
            print '<tr class="oddeven">';
            print '<td>'.$obj->position.'</td>';
            print '<td><code>'.$obj->answer_value.'</code></td>';
            print '<td>'.$obj->answer_label.'</td>';
            print '<td>';
            if ($obj->is_pass) {
                print '<span class="badge badge-status4 badge-status">'.$langs->trans("Pass").'</span>';
            } else {
                print '<span class="badge badge-status8 badge-status">'.$langs->trans("Fail").'</span>';
            }
            print '</td>';
            print '<td>';
            print '<a href="'.$_SERVER["PHP_SELF"].'?checkpoint_id='.$checkpoint_id.'&action=delete_answer&answer_id='.$obj->rowid.'&token='.newToken().'" class="delete">';
            print img_delete();
            print '</a>';
            print '</td>';
            print '</tr>';
            $i++;
        }
        print '</table>';
    } else {
        print '<div class="opacitymedium">'.$langs->trans("NoAnswersYet").'</div>';
    }
}

print '<br>';
print '<div class="center">';
print '<a href="checkpoint_card.php?id='.$checkpoint_id.'" class="button">'.$langs->trans("BackToCheckpoint").'</a>';
print '</div>';

llxFooter();
$db->close();
