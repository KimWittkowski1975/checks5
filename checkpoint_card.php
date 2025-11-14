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
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
dol_include_once('/checks5/lib/checks5.lib.php');
dol_include_once('/checks5/class/checkpoint.class.php');
dol_include_once('/checks5/class/category.class.php');

// Load translation files required by the page
$langs->loadLangs(array("checks5@checks5"));

// Get parameters
$id = GETPOST('id', 'int');
$rowid = GETPOST('rowid', 'int'); // For navigation arrows compatibility
if ($rowid > 0 && empty($id)) $id = $rowid; // Use rowid if id not set
$ref = GETPOST('ref', 'alpha');
$action = GETPOST('action', 'aZ09');
$cancel = GETPOST('cancel', 'alpha');
$backtopage = GETPOST('backtopage', 'alpha');
$category_id = GETPOST('category_id', 'int');

// Initialize technical objects
$object = new Checks5Checkpoint($db);
$category = new Checks5Category($db);
$extrafields = new ExtraFields($db);
$form = new Form($db);
$formfile = new FormFile($db);

// Initialize hooks
$hookmanager->initHooks(array('checks5checkpointcard', 'globalcard'));

// Fetch object
if ($id > 0 || !empty($ref)) {
    $result = $object->fetch($id, $ref);
    if ($result < 0) {
        dol_print_error($db, $object->error);
        exit;
    }
    $category->fetch($object->fk_category);
}

// Security check
if (!$user->rights->checks5->read) accessforbidden();
if ($user->socid > 0) accessforbidden();

/*
 * Actions
 */

$parameters = array();
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');

if (empty($reshook)) {
    $error = 0;

    // Clone checkpoint
    if ($action == 'clone' && $user->rights->checks5->write) {
        $db->begin();
        
        // Clone the checkpoint
        $clone = clone $object;
        $clone->id = 0;
        $clone->rowid = 0;
        $clone->label = $object->label.' (Copy)';
        $clone->date_creation = dol_now();
        $clone->fk_user_creat = $user->id;
        
        $newid = $clone->create($user);
        
        if ($newid > 0) {
            // Clone checkpoint answers if type is select
            if ($object->answer_type == 'select') {
                $sql = "SELECT answer_value, answer_label, is_pass, position FROM ".MAIN_DB_PREFIX."checks5_checkpoint_answer";
                $sql .= " WHERE fk_checkpoint = ".$object->id." AND active = 1";
                $sql .= " ORDER BY position";
                $resql = $db->query($sql);
                
                if ($resql) {
                    while ($obj = $db->fetch_object($resql)) {
                        $sql_insert = "INSERT INTO ".MAIN_DB_PREFIX."checks5_checkpoint_answer";
                        $sql_insert .= " (fk_checkpoint, answer_value, answer_label, is_pass, position, active, entity)";
                        $sql_insert .= " VALUES (".$newid.", '".$db->escape($obj->answer_value)."', '".$db->escape($obj->answer_label)."', ".$obj->is_pass.", ".$obj->position.", 1, ".$conf->entity.")";
                        $db->query($sql_insert);
                    }
                }
            }
            
            $db->commit();
            setEventMessages($langs->trans("CheckpointCloned"), null, 'mesgs');
            header("Location: ".$_SERVER["PHP_SELF"]."?id=".$newid);
            exit;
        } else {
            $db->rollback();
            setEventMessages($clone->error, $clone->errors, 'errors');
        }
    }

    // Delete checkpoint
    if ($action == 'confirm_delete' && GETPOST('confirm', 'alpha') == 'yes' && $user->rights->checks5->write) {
        $result = $object->delete($user);
        if ($result > 0) {
            header("Location: ".dol_buildpath('/checks5/checkpoint_list.php', 1).($category_id ? '?category_id='.$category_id : ''));
            exit;
        } else {
            setEventMessages($object->error, $object->errors, 'errors');
        }
    }

    if ($cancel) {
        if ($action != 'addline' && $action != 'editline') {
            $action = '';
        }
        if ($id > 0 || !empty($ref)) $urltogo = $backtopage ? $backtopage : dol_buildpath('/checks5/checkpoint_list.php', 1).'?category_id='.$category_id;
        else $urltogo = dol_buildpath('/checks5/checkpoint_list.php', 1).'?category_id='.$category_id;
        header("Location: ".$urltogo);
        exit;
    }

    // Actions when editing
    if ($action == 'update' && !empty($user->rights->checks5->write)) {
        if (!$error) {
            $object->label = GETPOST('label', 'alpha');
            $object->description = GETPOST('description', 'alpha');
            $object->position = GETPOST('position', 'int');
            $object->answer_type = GETPOST('type', 'alpha'); // Note: form sends 'type'
            $object->options = GETPOST('options', 'alphanohtml');
            $object->is_mandatory = GETPOST('mandatory', 'int') ? GETPOST('mandatory', 'int') : 0; // Note: form sends 'mandatory'
            $object->allow_images = GETPOST('allow_images', 'int') ? GETPOST('allow_images', 'int') : 0;
            $object->allow_multiple_selection = GETPOST('allow_multiple_selection', 'int') ? GETPOST('allow_multiple_selection', 'int') : 0;
            $object->allow_file_upload = GETPOST('allow_file_upload', 'int') ? GETPOST('allow_file_upload', 'int') : 0;
            $object->is_stopper = GETPOST('is_stopper', 'int') ? GETPOST('is_stopper', 'int') : 0;
            $object->field_type = GETPOST('field_type', 'alpha');
            $object->active = GETPOST('active', 'int');
            
            // Validation
            if (empty($object->answer_type)) {
                setEventMessages("Answer type is required", null, 'errors');
                $error++;
            }

            if (!$error) {
                $result = $object->update($user);
                if ($result > 0) {
                    setEventMessages($langs->trans("RecordSaved"), null, 'mesgs');
                    header("Location: ".$_SERVER['PHP_SELF'].'?id='.$object->id);
                    exit;
                } else {
                    $action = 'edit';
                    setEventMessages($object->error, $object->errors, 'errors');
                }
            }
        }
    }

    // Actions when creating
    if ($action == 'add' && !empty($user->rights->checks5->write)) {
        if (!$error) {
            $object->label = GETPOST('label', 'alpha');
            $object->description = GETPOST('description', 'alpha');
            $object->position = GETPOST('position', 'int');
            $object->answer_type = GETPOST('type', 'alpha'); // Note: form sends 'type', we store as 'answer_type'
            $object->options = GETPOST('options', 'alphanohtml');
            $object->is_mandatory = GETPOST('mandatory', 'int') ? GETPOST('mandatory', 'int') : 0; // Note: form sends 'mandatory'
            $object->allow_images = GETPOST('allow_images', 'int') ? GETPOST('allow_images', 'int') : 0;
            $object->allow_multiple_selection = GETPOST('allow_multiple_selection', 'int') ? GETPOST('allow_multiple_selection', 'int') : 0;
            $object->allow_file_upload = GETPOST('allow_file_upload', 'int') ? GETPOST('allow_file_upload', 'int') : 0;
            $object->is_stopper = GETPOST('is_stopper', 'int') ? GETPOST('is_stopper', 'int') : 0;
            $object->field_type = GETPOST('field_type', 'alpha');
            $object->active = 1;
            $object->fk_category = GETPOST('fk_category', 'int');

            // Debug: Show what we received
            dol_syslog("Checkpoint creation - answer_type: '".$object->answer_type."'", LOG_DEBUG);
            dol_syslog("Checkpoint creation - POST type: '".GETPOST('type', 'alpha')."'", LOG_DEBUG);
            dol_syslog("Checkpoint creation - POST keys: ".implode(', ', array_keys($_POST)), LOG_DEBUG);

            // Validation
            if (empty($object->answer_type)) {
                setEventMessages("Answer type is required. Received: '".$object->answer_type."'. POST data contains: ".implode(', ', array_keys($_POST)), null, 'errors');
                $error++;
                $action = 'create';
            }

            if (!$error) {
                $id = $object->create($user);
                if ($id > 0) {
                    // If type is 'select' and options are provided, automatically create answers
                    if ($object->answer_type == 'select' && !empty($object->options)) {
                        $options_string = is_array($object->options) ? implode(',', $object->options) : $object->options;
                        $options_array = explode(',', $options_string);
                        
                        $position = 1;
                        foreach ($options_array as $option) {
                            $option = trim($option);
                            if (!empty($option)) {
                                $sql = "INSERT INTO ".MAIN_DB_PREFIX."checks5_checkpoint_answer";
                                $sql .= " (fk_checkpoint, answer_value, answer_label, is_pass, position, date_creation, fk_user_creat, entity, active)";
                                $sql .= " VALUES (".$id.", '".$db->escape($option)."', '".$db->escape($option)."', 1, ".$position.", '".$db->idate(dol_now())."', ".$user->id.", ".$conf->entity.", 1)";
                                
                                $db->query($sql);
                                $position++;
                            }
                        }
                    }
                    
                    setEventMessages($langs->trans("CheckpointCreated"), null, 'mesgs');
                    $urltogo = $backtopage ? $backtopage : dol_buildpath('/custom/checks5/checkpoint_card.php', 1).'?id='.$id;
                    header("Location: ".$urltogo);
                    exit;
                } else {
                    setEventMessages($object->error, $object->errors, 'errors');
                    $action = 'create';
                }
            }
        }
    }
    
    // Actions for managing checkpoint answers - removed as answers are now auto-created from options field
}

/*
 * View
 */

$title = $langs->trans("Checkpoint");
$help_url = '';
llxHeader('', $title, $help_url);

// Part to create
if ($action == 'create' && $user->rights->checks5->write) {
    print load_fiche_titre($langs->trans("NewCheckpoint"), '', 'checks5@checks5');

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="add">';
    if ($backtopage) print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
    if ($category_id) print '<input type="hidden" name="category_id" value="'.$category_id.'">';

    print dol_get_fiche_head();

    print '<table class="border centpercent tableforfieldcreate">'."\n";

    // Category
    print '<tr><td class="fieldrequired">'.$langs->trans("Category").'</td><td>';
    $categories = $category->fetchAll('ASC', 'position');
    $options = array();
    foreach($categories as $cat) {
        $options[$cat->id] = $cat->label;
    }
    print $form->selectarray('fk_category', $options, $category_id);
    print '</td></tr>';

    // Label
    print '<tr><td class="fieldrequired">'.$langs->trans("Label").'</td><td>';
    print '<input class="flat" type="text" size="36" name="label" value="'.dol_escape_htmltag(GETPOST('label', 'alpha')).'">';
    print '</td></tr>';

    // Description
    print '<tr><td class="tdtop">'.$langs->trans("Description").'</td><td>';
    print '<textarea class="flat" name="description" rows="8" cols="72">';
    print dol_escape_htmltag(GETPOST('description', 'alpha'));
    print '</textarea>';
    print '</td></tr>';

    // Type
    print '<tr><td class="fieldrequired">'.$langs->trans("Type").'</td><td>';
    print $form->selectarray('type', array(
        'text' => $langs->trans('Text'),
        'number' => $langs->trans('Number'),
        'boolean' => $langs->trans('Boolean'),
        'select' => $langs->trans('Select'),
        'image' => $langs->trans('Image')
    ), GETPOST('type', 'alpha'));
    print '</td></tr>';

    // Options (for select type)
    print '<tr><td>'.$langs->trans("Options").'</td><td>';
    print '<input class="flat" type="text" size="48" name="options" value="'.dol_escape_htmltag(GETPOST('options', 'alpha')).'">';
    print ' '.$langs->trans("OptionsHelp");
    print '</td></tr>';

    // Mandatory
    print '<tr><td>'.$langs->trans("Mandatory").'</td><td>';
    print $form->selectarray('mandatory', array('0' => $langs->trans("No"), '1' => $langs->trans("Yes")), 1);
    print '</td></tr>';

    // Field Type
    print '<tr><td>'.$langs->trans("FieldType").'</td><td>';
    print $form->selectarray('field_type', array(
        'standard' => $langs->trans('Standard'),
        'textarea' => $langs->trans('LargeTextarea'),
        'multi_select' => $langs->trans('MultipleSelection'),
        'file_upload' => $langs->trans('FileUpload')
    ), GETPOST('field_type', 'alpha') ? GETPOST('field_type', 'alpha') : 'standard');
    print ' <span class="opacitymedium">'.$langs->trans("FieldTypeHelp").'</span>';
    print '</td></tr>';

    // Allow Multiple Selection
    print '<tr><td>'.$langs->trans("AllowMultipleSelection").'</td><td>';
    print $form->selectarray('allow_multiple_selection', array('0' => $langs->trans("No"), '1' => $langs->trans("Yes")), GETPOST('allow_multiple_selection', 'int'));
    print ' <span class="opacitymedium">'.$langs->trans("AllowMultipleSelectionHelp").'</span>';
    print '</td></tr>';

    // Allow File Upload
    print '<tr><td>'.$langs->trans("AllowFileUpload").'</td><td>';
    print $form->selectarray('allow_file_upload', array('0' => $langs->trans("No"), '1' => $langs->trans("Yes")), GETPOST('allow_file_upload', 'int'));
    print ' <span class="opacitymedium">'.$langs->trans("AllowFileUploadHelp").'</span>';
    print '</td></tr>';

    // Is Stopper
    print '<tr><td>'.$langs->trans("IsStopper").'</td><td>';
    print $form->selectarray('is_stopper', array('0' => $langs->trans("No"), '1' => $langs->trans("Yes")), GETPOST('is_stopper', 'int'));
    print ' <span class="opacitymedium">'.$langs->trans("IsStopperHelp").'</span>';
    print '</td></tr>';

    // Position
    print '<tr><td>'.$langs->trans("Position").'</td><td>';
    print '<input class="flat" type="text" size="5" name="position" value="'.dol_escape_htmltag(GETPOST('position', 'int')).'">';
    print '</td></tr>';

    print '</table>';

    print dol_get_fiche_end();

    print '<div class="center">';
    print '<input type="submit" class="button" name="add" value="'.$langs->trans("Create").'">';
    print '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
    print '<input type="submit" class="button button-cancel" name="cancel" value="'.$langs->trans("Cancel").'">';
    print '</div>';

    print '</form>';
}

// Part to edit record
if ($action == 'edit' && $user->rights->checks5->write) {
    print load_fiche_titre($langs->trans("Checkpoint"), '', 'checks5@checks5');

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="update">';
    print '<input type="hidden" name="id" value="'.$object->id.'">';
    if ($backtopage) print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';

    print dol_get_fiche_head();

    print '<table class="border centpercent tableforfieldedit">'."\n";

    // Category
    print '<tr><td class="fieldrequired">'.$langs->trans("Category").'</td><td>';
    $categories = $category->fetchAll('ASC', 'position');
    $options = array();
    foreach($categories as $cat) {
        $options[$cat->id] = $cat->label;
    }
    print $form->selectarray('fk_category', $options, $object->fk_category);
    print '</td></tr>';

    // Label
    print '<tr><td class="fieldrequired">'.$langs->trans("Label").'</td><td>';
    print '<input class="flat" type="text" size="36" name="label" value="'.$object->label.'">';
    print '</td></tr>';

    // Description
    print '<tr><td class="tdtop">'.$langs->trans("Description").'</td><td>';
    print '<textarea class="flat" name="description" rows="8" cols="72">';
    print $object->description;
    print '</textarea>';
    print '</td></tr>';

    // Type
    print '<tr><td class="fieldrequired">'.$langs->trans("Type").'</td><td>';
    print $form->selectarray('type', array(
        'text' => $langs->trans('Text'),
        'number' => $langs->trans('Number'),
        'boolean' => $langs->trans('Boolean'),
        'select' => $langs->trans('Select'),
        'image' => $langs->trans('Image')
    ), $object->answer_type, 0); // 0 = no empty option
    print '</td></tr>';

    // Options (for select type)
    print '<tr><td>'.$langs->trans("Options").'</td><td>';
    print '<input class="flat" type="text" size="48" name="options" value="'.$object->options.'">';
    print ' '.$langs->trans("OptionsHelp");
    print '</td></tr>';

    // Mandatory
    print '<tr><td>'.$langs->trans("Mandatory").'</td><td>';
    print $form->selectarray('mandatory', array('0' => $langs->trans("No"), '1' => $langs->trans("Yes")), $object->is_mandatory);
    print '</td></tr>';

    // Field Type
    print '<tr><td>'.$langs->trans("FieldType").'</td><td>';
    print $form->selectarray('field_type', array(
        'standard' => $langs->trans('Standard'),
        'textarea' => $langs->trans('LargeTextarea'),
        'multi_select' => $langs->trans('MultipleSelection'),
        'file_upload' => $langs->trans('FileUpload')
    ), $object->field_type ? $object->field_type : 'standard');
    print ' <span class="opacitymedium">'.$langs->trans("FieldTypeHelp").'</span>';
    print '</td></tr>';

    // Allow Multiple Selection
    print '<tr><td>'.$langs->trans("AllowMultipleSelection").'</td><td>';
    print $form->selectarray('allow_multiple_selection', array('0' => $langs->trans("No"), '1' => $langs->trans("Yes")), $object->allow_multiple_selection);
    print ' <span class="opacitymedium">'.$langs->trans("AllowMultipleSelectionHelp").'</span>';
    print '</td></tr>';

    // Allow File Upload
    print '<tr><td>'.$langs->trans("AllowFileUpload").'</td><td>';
    print $form->selectarray('allow_file_upload', array('0' => $langs->trans("No"), '1' => $langs->trans("Yes")), $object->allow_file_upload);
    print ' <span class="opacitymedium">'.$langs->trans("AllowFileUploadHelp").'</span>';
    print '</td></tr>';

    // Is Stopper
    print '<tr><td>'.$langs->trans("IsStopper").'</td><td>';
    print $form->selectarray('is_stopper', array('0' => $langs->trans("No"), '1' => $langs->trans("Yes")), $object->is_stopper);
    print ' <span class="opacitymedium">'.$langs->trans("IsStopperHelp").'</span>';
    print '</td></tr>';

    // Position
    print '<tr><td>'.$langs->trans("Position").'</td><td>';
    print '<input class="flat" type="text" size="5" name="position" value="'.$object->position.'">';
    print '</td></tr>';

    // Status
    print '<tr><td>'.$langs->trans("Status").'</td><td>';
    print $form->selectarray('active', array('0' => $langs->trans("Disabled"), '1' => $langs->trans("Enabled")), $object->active);
    print '</td></tr>';

    print '</table>';

    print dol_get_fiche_end();

    print '<div class="center"><input type="submit" class="button button-save" name="save" value="'.$langs->trans("Save").'">';
    print '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
    print '<input type="submit" class="button button-cancel" name="cancel" value="'.$langs->trans("Cancel").'">';
    print '</div>';

    print '</form>';
}

// Part to show record
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
    $res = $object->fetch_optionals();

    $head = array(); // Empty tabs for checkpoint view
    print dol_get_fiche_head($head, 'card', $langs->trans("Checkpoint"), -1, 'checks5@checks5');

    $linkback = '<a href="'.dol_buildpath('/checks5/checkpoint_list.php', 1).($category_id ? '?category_id='.$category_id : '').'">'.$langs->trans("BackToList").'</a>';
    
    // Set filter for navigation arrows (same category)
    $object->next_prev_filter = "fk_category = ".$object->fk_category;
    
    $shownav = 1;
    $morehtmlref = '<div class="refidno">ID: '.$object->id.'</div>';
    
    dol_banner_tab($object, 'rowid', $linkback, $shownav, 'rowid', 'rowid', $morehtmlref);

    $formconfirm = '';

    // Confirmation to delete
    if ($action == 'delete') {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('DeleteCheckpoint'), $langs->trans('ConfirmDeleteCheckpoint'), 'confirm_delete', '', 0, 1);
    }

    // Print form confirm
    print $formconfirm;

    print '<table class="border centpercent tableforfield">'."\n";

    // Category
    print '<tr><td class="titlefield">'.$langs->trans("Category").'</td><td>'.$category->label.'</td></tr>';

    // Label
    print '<tr><td>'.$langs->trans("Label").'</td><td>'.$object->label.'</td></tr>';

    // Description
    print '<tr><td class="tdtop">'.$langs->trans("Description").'</td><td>';
    print nl2br($object->description);
    print '</td></tr>';

    // Type
    print '<tr><td>'.$langs->trans("Type").'</td><td>';
    $types = array(
        'text' => $langs->trans('Text'),
        'number' => $langs->trans('Number'),
        'boolean' => $langs->trans('Boolean'),
        'select' => $langs->trans('Select'),
        'image' => $langs->trans('Image')
    );
    print isset($types[$object->answer_type]) ? $types[$object->answer_type] : $object->answer_type;
    print '</td></tr>';

    // Options
    if ($object->answer_type == 'select') {
        print '<tr><td>'.$langs->trans("Options").'</td><td>'.$object->options.'</td></tr>';
    }

    // Mandatory
    print '<tr><td>'.$langs->trans("Mandatory").'</td><td>';
    print $object->is_mandatory ? $langs->trans("Yes") : $langs->trans("No");
    print '</td></tr>';

    // Field Type
    print '<tr><td>'.$langs->trans("FieldType").'</td><td>';
    $field_types = array(
        'standard' => $langs->trans('Standard'),
        'textarea' => $langs->trans('LargeTextarea'),
        'multi_select' => $langs->trans('MultipleSelection'),
        'file_upload' => $langs->trans('FileUpload')
    );
    print isset($field_types[$object->field_type]) ? $field_types[$object->field_type] : $langs->trans('Standard');
    print '</td></tr>';

    // Allow Multiple Selection
    print '<tr><td>'.$langs->trans("AllowMultipleSelection").'</td><td>';
    print $object->allow_multiple_selection ? '<span class="badge badge-status4">'.$langs->trans("Yes").'</span>' : $langs->trans("No");
    print '</td></tr>';

    // Allow File Upload
    print '<tr><td>'.$langs->trans("AllowFileUpload").'</td><td>';
    print $object->allow_file_upload ? '<span class="badge badge-status4">'.$langs->trans("Yes").'</span>' : $langs->trans("No");
    print '</td></tr>';

    // Is Stopper
    print '<tr><td>'.$langs->trans("IsStopper").'</td><td>';
    print $object->is_stopper ? '<span class="badge badge-status8">⚠️ '.$langs->trans("Yes").'</span>' : $langs->trans("No");
    print '</td></tr>';

    // Position
    print '<tr><td>'.$langs->trans("Position").'</td><td>'.$object->position.'</td></tr>';

    // Status
    print '<tr><td>'.$langs->trans("Status").'</td><td>';
    print $object->active ? $langs->trans("Enabled") : $langs->trans("Disabled");
    print '</td></tr>';

    print '</table>';

    print dol_get_fiche_end();

    // Show checkpoint answers section for dropdown/select type
    if (($object->answer_type == 'dropdown' || $object->answer_type == 'select') && ($action == 'view' || empty($action))) {
        print '<br>';
        print load_fiche_titre($langs->trans("CheckpointAnswers"), '', 'checks5@checks5');
        
        print '<div class="div-table-responsive-no-min">';
        
        // List existing answers
        $sql = "SELECT rowid, answer_value, answer_label, is_pass, position FROM ".MAIN_DB_PREFIX."checks5_checkpoint_answer";
        $sql .= " WHERE fk_checkpoint = ".$object->id." AND active = 1";
        $sql .= " ORDER BY position";
        $resql = $db->query($sql);
        
        if ($resql) {
            $num = $db->num_rows($resql);
            if ($num > 0) {
                print '<table class="noborder centpercent">';
                print '<tr class="liste_titre">';
                print '<th>'.$langs->trans("Position").'</th>';
                print '<th>'.$langs->trans("Value").'</th>';
                print '<th>'.$langs->trans("Label").'</th>';
                print '<th class="center">'.$langs->trans("IsPass").'</th>';
                print '</tr>';
                
                $i = 0;
                while ($obj_answer = $db->fetch_object($resql)) {
                    $i++;
                    print '<tr class="oddeven">';
                    print '<td class="center">'.$obj_answer->position.'</td>';
                    print '<td>'.$obj_answer->answer_value.'</td>';
                    print '<td>'.$obj_answer->answer_label.'</td>';
                    print '<td class="center">'.($obj_answer->is_pass ? '✓' : '✗').'</td>';
                    print '</tr>';
                }
                print '</table>';
            } else {
                print '<div class="opacitymedium">'.$langs->trans("NoAnswersDefined").' - '.$langs->trans("AddFirstAnswer").'</div>';
            }
        } else {
            print '<div class="error">SQL Error: '.$db->lasterror().'</div>';
        }
        
        print '</div>';
    }

    /*
     * Buttons
     */

    print '<div class="tabsAction">'."\n";

    // Edit
    if ($user->rights->checks5->write) {
        print '<a class="butAction" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&action=edit">'.$langs->trans('Modify').'</a>'."\n";
    }

    // Clone
    if ($user->rights->checks5->write) {
        print '<a class="butAction" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&action=clone">'.$langs->trans('Clone').'</a>'."\n";
    }

    // Delete
    if ($user->rights->checks5->write) {
        print '<a class="butActionDelete" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&action=delete&token='.newToken().'">'.$langs->trans('Delete').'</a>'."\n";
    }

    print '</div>'."\n";
}

// End of page
llxFooter();
$db->close();
