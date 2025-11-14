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
dol_include_once('/checks5/class/template.class.php');
dol_include_once('/checks5/class/checkpoint.class.php');
dol_include_once('/checks5/class/category.class.php');
dol_include_once('/checks5/lib/checks5.lib.php');

// Load translation files required by the page
$langs->loadLangs(array("checks5@checks5"));

// Get parameters
$id = GETPOST('id', 'int');
$ref = GETPOST('ref', 'alpha');
$action = GETPOST('action', 'aZ09');
$cancel = GETPOST('cancel', 'alpha');
$backtopage = GETPOST('backtopage', 'alpha');
$version = GETPOST('version', 'int');

// Debug: Log received parameters
dol_syslog("Template card parameters - ID: " . $id . ", Ref: " . $ref . ", Action: " . $action);

// Special debug for delete action
if ($action == 'delete') {
    error_log("DEBUG: Delete action detected for template ID: " . $id);
}

// Initialize technical objects
$object = new Checks5Template($db);
$checkpoint = new Checks5Checkpoint($db);
$extrafields = new ExtraFields($db);
$form = new Form($db);
$formfile = new FormFile($db);

// Initialize hooks
$hookmanager->initHooks(array('checks5templatecard', 'globalcard'));

// Fetch object
if ($id > 0 || !empty($ref)) {
    $result = $object->fetch($id, $ref);
    if ($result < 0) {
        dol_print_error($db, $object->error);
        exit;
    } elseif ($result == 0) {
        // Template not found
        setEventMessages($langs->trans("ErrorRecordNotFound"), null, 'errors');
        header("Location: " . dol_buildpath('/custom/checks5/template_list.php', 1));
        exit;
    }
    
    // Debug: Log successful fetch
    dol_syslog("Template fetched successfully - ID: " . $object->id . ", Ref: " . $object->ref);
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

    if ($cancel) {
        if ($action != 'addline' && $action != 'editline') {
            $action = '';
        }
        if ($id > 0 || !empty($ref)) $urltogo = $backtopage ? $backtopage : dol_buildpath('/custom/checks5/template_list.php', 1);
        else $urltogo = dol_buildpath('/custom/checks5/template_list.php', 1);
        header("Location: ".$urltogo);
        exit;
    }

    // Actions when editing
    if ($action == 'update' && !empty($user->rights->checks5->write)) {
        if (!$error) {
            // Debug: Check if object is properly loaded
            dol_syslog("Template update - ID: " . $object->id . ", Ref: " . $object->ref);
            
            if (empty($object->id)) {
                setEventMessages("Error: Template not properly loaded (ID is empty)", null, 'errors');
                $error++;
            } else {
                $object->label = GETPOST('label', 'alpha');
                $object->description = GETPOST('description', 'alpha');
                $object->fk_project = GETPOST('fk_project', 'int');
                $object->active = GETPOST('active', 'int');
                $object->checkpoints = GETPOST('checkpoints', 'array');

                $result = $object->update($user);
                if ($result > 0) {
                    $action = 'view';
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
            $object->ref = $object->getNextNumRef();
            $object->label = GETPOST('label', 'alpha');
            $object->description = GETPOST('description', 'alpha');
            $object->fk_project = GETPOST('fk_project', 'int');
            $object->active = 1;
            $object->version = 1;
            $object->checkpoints = GETPOST('checkpoints', 'array');

            $id = $object->create($user);
            if ($id > 0) {
                $urltogo = $backtopage ? $backtopage : dol_buildpath('/custom/checks5/template_card.php', 1).'?id='.$id;
                header("Location: ".$urltogo);
                exit;
            } else {
                $action = 'create';
                setEventMessages($object->error, $object->errors, 'errors');
            }
        }
    }

    // Action to create new version
    if ($action == 'confirm_newversion' && !empty($user->rights->checks5->write)) {
        $result = $object->createNewVersion($user);
        if ($result > 0) {
            $id = $result;
            $version = $object->version;
            $action = 'view';
        } else {
            setEventMessages($object->error, $object->errors, 'errors');
        }
    }

    // Action to delete template
    if ($action == 'confirm_delete' && !empty($user->rights->checks5->write)) {
        $result = $object->delete($user);
        if ($result > 0) {
            setEventMessages($langs->trans("RecordDeleted"), null, 'mesgs');
            header("Location: ".dol_buildpath('/custom/checks5/template_list.php', 1));
            exit;
        } else {
            setEventMessages($object->error, $object->errors, 'errors');
            $action = 'view';
        }
    }

    // Action to clone template
    if ($action == 'confirm_clone' && !empty($user->rights->checks5->write)) {
        $fk_project = GETPOST('fk_project', 'int');
        $label = GETPOST('label', 'alpha');
        
        if (empty($fk_project)) {
            setEventMessages($langs->trans("ErrorFieldRequired", $langs->trans("Product")), null, 'errors');
            $action = 'clone';
        } else {
            // Create new template object for cloning
            $newTemplate = new Checks5Template($db);
            $newTemplate->ref = $newTemplate->getNextNumRef();
            $newTemplate->version = '1';
            $newTemplate->label = !empty($label) ? $label : $object->label;
            $newTemplate->description = $object->description;
            $newTemplate->fk_project = $fk_project;
            $newTemplate->active = 1;
            
            // Load checkpoints from original template
            $object->fetchCheckpoints();
            $newTemplate->checkpoints = array();
            if (!empty($object->checkpoints)) {
                foreach ($object->checkpoints as $checkpoint_id => $position) {
                    $newTemplate->checkpoints[$checkpoint_id] = $position;
                }
            }
            
            $result = $newTemplate->create($user);
            if ($result > 0) {
                setEventMessages($langs->trans("TemplateCloned"), null, 'mesgs');
                header("Location: ".dol_buildpath('/custom/checks5/template_card.php', 1).'?id='.$result);
                exit;
            } else {
                setEventMessages($newTemplate->error, $newTemplate->errors, 'errors');
                $action = 'clone';
            }
        }
    }
}

/*
 * View
 */

$title = $langs->trans("Template");
$help_url = '';
llxHeader('', $title, $help_url);

// Part to create
if ($action == 'create' && $user->rights->checks5->write) {
    print load_fiche_titre($langs->trans("NewTemplate"), '', 'checks5@checks5');

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="add">';
    if ($backtopage) print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';

    print dol_get_fiche_head();

    print '<table class="border centpercent tableforfieldcreate">'."\n";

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

    // Product (Single selection)
    print '<tr><td class="fieldrequired">'.$langs->trans("Product").'</td><td>';
    $form->select_produits(GETPOST('fk_project', 'int'), 'fk_project', '', 0, 0, 1, 2, '', 1, array(), 0, '1', 0, 'maxwidth500 widthcentpercentminusx');
    print '</td></tr>';

    // Checkpoints - New dynamic interface
    print '<tr><td class="tdtop fieldrequired">'.$langs->trans("Checkpoints").'</td><td>';
    
    // Fetch all checkpoints grouped by category
    $result = $checkpoint->fetchAll('ASC', 'c.label');
    
    if ($result < 0) {
        print '<div class="error">'.$langs->trans("ErrorFetchingCheckpoints").': '.$checkpoint->error.'</div>';
    } elseif (is_array($result) && !empty($result)) {
        
        // Group checkpoints by category
        $checkpointsByCategory = array();
        $categoriesData = array();
        foreach($result as $chk) {
            if ($chk->active) {
                if (!isset($checkpointsByCategory[$chk->fk_category])) {
                    $checkpointsByCategory[$chk->fk_category] = array();
                    // Load category info
                    $cat = new Checks5Category($db);
                    if ($cat->fetch($chk->fk_category) > 0) {
                        $categoriesData[$chk->fk_category] = $cat->label;
                    }
                }
                $checkpointsByCategory[$chk->fk_category][] = $chk;
            }
        }
        
        // Hidden input container for form submission
        print '<div id="hidden-checkpoints-container"></div>';
        
        // Add checkpoints by category
        ksort($checkpointsByCategory);
        foreach($checkpointsByCategory as $categoryId => $checkpoints) {
            print '<div style="margin-bottom: 20px; padding: 15px; background: #f9f9f9; border: 1px solid #ddd;">';
            print '<div style="font-weight: bold; font-size: 14px; margin-bottom: 10px;">'.$categoriesData[$categoryId].'</div>';
            
            // Dropdown and Add button
            print '<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">';
            print '<select id="checkpoint-select-'.$categoryId.'" style="flex: 1; max-width: 400px;">';
            print '<option value="">-- '.$langs->trans("SelectCheckpoint").' --</option>';
            foreach($checkpoints as $chk) {
                print '<option value="'.$chk->id.'" data-label="'.dol_escape_htmltag($chk->label).'" data-type="'.$chk->answer_type.'" data-category="'.$categoryId.'">';
                print dol_escape_htmltag($chk->label);
                print '</option>';
            }
            print '</select>';
            print '<button type="button" class="button" onclick="addCheckpoint('.$categoryId.')" style="white-space: nowrap;">';
            print '<span class="fa fa-plus"></span> '.$langs->trans("Add");
            print '</button>';
            print '</div>';
            
            // Container for added checkpoints in this category
            print '<div id="category-checkpoints-'.$categoryId.'" style="display: none; margin-top: 10px;">';
            print '<table class="noborder" style="width: 100%; background: white;">';
            print '<tr class="liste_titre">';
            print '<th style="width: 60%;">'.$langs->trans("Checkpoint").'</th>';
            print '<th style="width: 30%;">'.$langs->trans("Type").'</th>';
            print '<th class="center" style="width: 10%;">'.$langs->trans("Action").'</th>';
            print '</tr>';
            print '</table>';
            print '</div>';
            
            print '</div>';
        }
        
        // JavaScript for dynamic checkpoint management
        print '<script type="text/javascript">';
        print 'var selectedCheckpoints = {};';
        print '
        function addCheckpoint(categoryId) {
            var select = document.getElementById("checkpoint-select-" + categoryId);
            var checkpointId = select.value;
            
            if (!checkpointId) return;
            if (selectedCheckpoints[checkpointId]) {
                alert("'.$langs->trans("CheckpointAlreadyAdded").'");
                return;
            }
            
            var option = select.options[select.selectedIndex];
            var label = option.getAttribute("data-label");
            var type = option.getAttribute("data-type");
            
            selectedCheckpoints[checkpointId] = {
                label: label,
                type: type,
                category: categoryId
            };
            
            updateCategoryDisplay(categoryId);
            select.value = "";
            updateHiddenInputs();
        }
        
        function removeCheckpoint(checkpointId, categoryId) {
            delete selectedCheckpoints[checkpointId];
            updateCategoryDisplay(categoryId);
            updateHiddenInputs();
        }
        
        function updateCategoryDisplay(categoryId) {
            var container = document.getElementById("category-checkpoints-" + categoryId);
            var table = container.querySelector("table");
            
            // Clear existing rows (keep header)
            while (table.rows.length > 1) {
                table.deleteRow(1);
            }
            
            var hasCheckpoints = false;
            for (var id in selectedCheckpoints) {
                if (selectedCheckpoints[id].category == categoryId) {
                    hasCheckpoints = true;
                    var cp = selectedCheckpoints[id];
                    
                    var row = table.insertRow(-1);
                    row.className = "oddeven";
                    
                    var cell1 = row.insertCell(0);
                    cell1.innerHTML = cp.label;
                    
                    var cell2 = row.insertCell(1);
                    cell2.innerHTML = cp.type.charAt(0).toUpperCase() + cp.type.slice(1);
                    
                    var cell3 = row.insertCell(2);
                    cell3.className = "center";
                    cell3.innerHTML = \'<button type="button" class="button smallpaddingimp" onclick="removeCheckpoint(\' + id + \', \' + categoryId + \')" title="'.$langs->trans("Remove").'"><span class="fa fa-trash"></span></button>\';
                }
            }
            
            container.style.display = hasCheckpoints ? "block" : "none";
        }
        
        function updateHiddenInputs() {
            var container = document.getElementById("hidden-checkpoints-container");
            container.innerHTML = "";
            
            for (var id in selectedCheckpoints) {
                var input = document.createElement("input");
                input.type = "hidden";
                input.name = "checkpoints[]";
                input.value = id;
                container.appendChild(input);
            }
        }
        ';
        print '</script>';
        
    } else {
        print '<span class="opacitymedium">'.$langs->trans("NoCheckpointsFound").'</span>';
    }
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

// Part to clone record
if ($action == 'clone' && $user->rights->checks5->write) {
    print load_fiche_titre($langs->trans("CloneTemplate"), '', 'checks5@checks5');

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="confirm_clone">';
    print '<input type="hidden" name="id" value="'.$object->id.'">';

    print dol_get_fiche_head();

    print '<table class="border centpercent tableforfieldcreate">'."\n";

    // Original template info
    print '<tr><td class="titlefield">'.$langs->trans("OriginalTemplate").'</td><td>';
    print $object->ref.' v'.$object->version.' - '.$object->label;
    print '</td></tr>';

    // New product
    print '<tr><td class="fieldrequired">'.$langs->trans("NewProduct").'</td><td>';
    print $form->select_produits('', 'fk_project', '', 0, 0, 1, 2, '', 1, array(), 0, '1', 0, 'maxwidth500 widthcentpercentminusx');
    print '</td></tr>';

    // New label (optional)
    print '<tr><td>'.$langs->trans("NewLabel").' ('.$langs->trans("Optional").')</td><td>';
    print '<input class="flat" type="text" size="36" name="label" value="'.dol_escape_htmltag($object->label).'">';
    print '</td></tr>';

    print '</table>';

    print dol_get_fiche_end();

    print '<div class="center">';
    print '<input type="submit" class="button" value="'.$langs->trans("Clone").'">';
    print ' &nbsp; ';
    print '<input type="button" class="button button-cancel" value="'.$langs->trans("Cancel").'" onclick="history.back()">';
    print '</div>';

    print '</form>';

    llxFooter();
    $db->close();
    exit;
}

// Part to edit record
if ($action == 'edit' && $user->rights->checks5->write) {
    // Ensure template data is fully loaded for edit mode
    if ($object->id > 0) {
        $result = $object->fetch($object->id);
        if ($result <= 0) {
            setEventMessages($langs->trans("ErrorRecordNotFound"), null, 'errors');
            header("Location: ".dol_buildpath('/custom/checks5/template_list.php', 1));
            exit;
        }
        
        // Load checkpoints for this template
        $object->fetchCheckpoints();
        
        dol_syslog("Edit mode - Template loaded: ID=" . $object->id . ", Product=" . $object->fk_project . ", Checkpoints=" . count($object->checkpoints));
    }
    
    print load_fiche_titre($langs->trans("Template"), '', 'checks5@checks5');

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="update">';
    print '<input type="hidden" name="id" value="'.$object->id.'">';
    if ($backtopage) print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';

    print dol_get_fiche_head();

    print '<table class="border centpercent tableforfieldedit">'."\n";

    // Ref
    print '<tr><td class="titlefield">'.$langs->trans("Ref").'</td><td>';
    print $object->ref;
    print '</td></tr>';

    // Version
    print '<tr><td>'.$langs->trans("Version").'</td><td>';
    print $object->version;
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

    // Product (Single selection)
    print '<tr><td class="fieldrequired">'.$langs->trans("Product").'</td><td>';
    $form->select_produits($object->fk_project, 'fk_project', '', 0, 0, 1, 2, '', 1, array(), 0, '1', 0, 'maxwidth500 widthcentpercentminusx');
    print '</td></tr>';

    // Checkpoints - Dynamic interface for edit mode
    print '<tr><td class="tdtop fieldrequired">'.$langs->trans("Checkpoints").'</td><td>';
    $checkpoints = $checkpoint->fetchAll();
    
    // Get selected checkpoint IDs
    $selectedIds = array();
    $selectedByCategory = array();
    if (is_array($object->checkpoints)) {
        foreach($object->checkpoints as $chk) {
            if (is_object($chk)) {
                $selectedIds[] = $chk->id;
                $selectedByCategory[$chk->fk_category][] = $chk->id;
            } else {
                $selectedIds[] = $chk;
            }
        }
    }
    
    if (is_array($checkpoints)) {
        
        // Group checkpoints by category
        $checkpointsByCategory = array();
        $categoriesData = array();
        $checkpointsData = array();
        
        foreach($checkpoints as $chk) {
            if ($chk->active) {
                if (!isset($checkpointsByCategory[$chk->fk_category])) {
                    $checkpointsByCategory[$chk->fk_category] = array();
                    // Load category info
                    $cat = new Checks5Category($db);
                    if ($cat->fetch($chk->fk_category) > 0) {
                        $categoriesData[$chk->fk_category] = $cat->label;
                    }
                }
                $checkpointsByCategory[$chk->fk_category][] = $chk;
                $checkpointsData[$chk->id] = array('label' => $chk->label, 'type' => $chk->answer_type, 'category' => $chk->fk_category);
            }
        }
        
        // Hidden input container for form submission
        print '<div id="hidden-checkpoints-container-edit">';
        foreach($selectedIds as $cpId) {
            print '<input type="hidden" name="checkpoints[]" value="'.$cpId.'" class="checkpoint-input-edit">';
        }
        print '</div>';
        
        // Add checkpoints by category
        ksort($checkpointsByCategory);
        foreach($checkpointsByCategory as $categoryId => $categoryCheckpoints) {
            print '<div style="margin-bottom: 20px; padding: 15px; background: #f9f9f9; border: 1px solid #ddd;">';
            print '<div style="font-weight: bold; font-size: 14px; margin-bottom: 10px;">'.$categoriesData[$categoryId].'</div>';
            
            // Dropdown and Add button
            print '<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">';
            print '<select id="checkpoint-select-edit-'.$categoryId.'" style="flex: 1; max-width: 400px;">';
            print '<option value="">-- '.$langs->trans("SelectCheckpoint").' --</option>';
            foreach($categoryCheckpoints as $chk) {
                print '<option value="'.$chk->id.'" data-label="'.dol_escape_htmltag($chk->label).'" data-type="'.$chk->answer_type.'" data-category="'.$categoryId.'">';
                print dol_escape_htmltag($chk->label);
                print '</option>';
            }
            print '</select>';
            print '<button type="button" class="button" onclick="addCheckpointEdit('.$categoryId.')" style="white-space: nowrap;">';
            print '<span class="fa fa-plus"></span> '.$langs->trans("Add");
            print '</button>';
            print '</div>';
            
            // Container for added checkpoints in this category
            $hasSelected = isset($selectedByCategory[$categoryId]) && !empty($selectedByCategory[$categoryId]);
            print '<div id="category-checkpoints-edit-'.$categoryId.'" style="'.($hasSelected ? '' : 'display: none;').' margin-top: 10px;">';
            print '<table class="noborder" style="width: 100%; background: white;">';
            print '<tr class="liste_titre">';
            print '<th style="width: 60%;">'.$langs->trans("Checkpoint").'</th>';
            print '<th style="width: 30%;">'.$langs->trans("Type").'</th>';
            print '<th class="center" style="width: 10%;">'.$langs->trans("Action").'</th>';
            print '</tr>';
            
            // Display already selected checkpoints for this category
            if ($hasSelected) {
                foreach($selectedByCategory[$categoryId] as $cpId) {
                    if (isset($checkpointsData[$cpId])) {
                        $cpData = $checkpointsData[$cpId];
                        print '<tr class="oddeven" id="checkpoint-row-edit-'.$cpId.'">';
                        print '<td>'.$cpData['label'].'</td>';
                        print '<td>'.ucfirst($cpData['type']).'</td>';
                        print '<td class="center">';
                        print '<button type="button" class="button smallpaddingimp" onclick="removeCheckpointEdit('.$cpId.', '.$categoryId.')" title="'.$langs->trans("Remove").'">';
                        print '<span class="fa fa-trash"></span>';
                        print '</button>';
                        print '</td>';
                        print '</tr>';
                    }
                }
            }
            
            print '</table>';
            print '</div>';
            
            print '</div>';
        }
        
        // JavaScript for edit mode
        print '<script type="text/javascript">';
        print '
        function addCheckpointEdit(categoryId) {
            var select = document.getElementById("checkpoint-select-edit-" + categoryId);
            var checkpointId = select.value;
            
            if (!checkpointId) return;
            
            // Check if already exists
            if (document.getElementById("checkpoint-row-edit-" + checkpointId)) {
                alert("'.$langs->trans("CheckpointAlreadyAdded").'");
                return;
            }
            
            var option = select.options[select.selectedIndex];
            var label = option.getAttribute("data-label");
            var type = option.getAttribute("data-type");
            
            // Show container if hidden
            var container = document.getElementById("category-checkpoints-edit-" + categoryId);
            container.style.display = "block";
            
            // Add to table
            var table = container.querySelector("table");
            var row = table.insertRow(-1);
            row.id = "checkpoint-row-edit-" + checkpointId;
            row.className = "oddeven";
            
            var cell1 = row.insertCell(0);
            cell1.innerHTML = label;
            
            var cell2 = row.insertCell(1);
            cell2.innerHTML = type.charAt(0).toUpperCase() + type.slice(1);
            
            var cell3 = row.insertCell(2);
            cell3.className = "center";
            cell3.innerHTML = \'<button type="button" class="button smallpaddingimp" onclick="removeCheckpointEdit(\' + checkpointId + \', \' + categoryId + \')" title="'.$langs->trans("Remove").'"><span class="fa fa-trash"></span></button>\';
            
            // Add hidden input
            var hiddenContainer = document.getElementById("hidden-checkpoints-container-edit");
            var input = document.createElement("input");
            input.type = "hidden";
            input.name = "checkpoints[]";
            input.value = checkpointId;
            input.className = "checkpoint-input-edit";
            input.id = "hidden-checkpoint-edit-" + checkpointId;
            hiddenContainer.appendChild(input);
            
            select.value = "";
        }
        
        function removeCheckpointEdit(checkpointId, categoryId) {
            var row = document.getElementById("checkpoint-row-edit-" + checkpointId);
            if (row) row.remove();
            
            var input = document.getElementById("hidden-checkpoint-edit-" + checkpointId);
            if (input) input.remove();
            
            // Hide container if no more checkpoints
            var container = document.getElementById("category-checkpoints-edit-" + categoryId);
            var table = container.querySelector("table");
            if (table.rows.length <= 1) {
                container.style.display = "none";
            }
        }
        ';
        print '</script>';
    }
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
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create' && $action != 'clone'))) {
    // Debug for view section
    if ($action == 'delete') {
        error_log("DEBUG: Entering view section for delete action");
    }
    
    $res = $object->fetch_optionals();

    $head = templatePrepareHead($object);
    print dol_get_fiche_head($head, 'card', $langs->trans("Template"), -1, 'checks5@checks5');

    $formconfirm = '';

    // Confirmation to delete
    if ($action == 'delete') {
        error_log("DEBUG: Creating delete confirmation dialog");
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('DeleteTemplate'), $langs->trans('ConfirmDeleteTemplate'), 'confirm_delete', '', 0, 1);
    }

    // Confirmation to create new version
    if ($action == 'newversion') {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('NewVersion'), $langs->trans('ConfirmNewVersion'), 'confirm_newversion', '', 0, 1);
    }

    // Print form confirm
    print $formconfirm;

    print '<table class="border centpercent tableforfield">'."\n";

    // Ref
    print '<tr><td class="titlefield">'.$langs->trans("Ref").'</td><td>';
    print $object->ref;
    print '</td></tr>';

    // Version
    print '<tr><td>'.$langs->trans("Version").'</td><td>';
    print $object->version;
    print '</td></tr>';

    // Label
    print '<tr><td>'.$langs->trans("Label").'</td><td>'.$object->label.'</td></tr>';

    // Description
    print '<tr><td class="tdtop">'.$langs->trans("Description").'</td><td>';
    print nl2br($object->description);
    print '</td></tr>';

    // Product (Single product display)
    if ($object->fk_project > 0) {
        print '<tr><td>'.$langs->trans("Product").'</td><td>';
        $product = new Product($db);
        $result = $product->fetch($object->fk_project);
        if ($result > 0) {
            print $product->getNomUrl(1);
        }
        print '</td></tr>';
    }

    // Checkpoints
    print '<tr><td class="tdtop">'.$langs->trans("Checkpoints").'</td><td>';
    
    // Get selected checkpoint IDs for view mode
    $selectedIds = array();
    if (is_array($object->checkpoints)) {
        foreach($object->checkpoints as $chk) {
            if (is_object($chk)) {
                $selectedIds[] = $chk->id;
            } else {
                $selectedIds[] = $chk; // Falls es nur IDs sind
            }
        }
    }
    
    if (!empty($selectedIds)) {
        // Load only selected checkpoints with full details
        $checkpoints = $checkpoint->fetchAll();
        
        // Filter nur die ausgewählten Checkpoints
        $selectedCheckpoints = array();
        foreach($checkpoints as $chk) {
            if (in_array($chk->id, $selectedIds)) {
                $selectedCheckpoints[] = $chk;
            }
        }
        
        if (!empty($selectedCheckpoints)) {
            // Gruppiere nach Kategorien
            $checkpointsByCategory = array();
            foreach($selectedCheckpoints as $chk) {
                if (!isset($checkpointsByCategory[$chk->fk_category])) {
                    $checkpointsByCategory[$chk->fk_category] = array();
                }
                $checkpointsByCategory[$chk->fk_category][] = $chk;
            }
            
            print '<div class="div-table-responsive-no-min">';
            print '<table class="noborder centpercent">';
            print '<tr class="liste_titre">';
            print '<td>'.$langs->trans("Category").'</td>';
            print '<td>'.$langs->trans("Checkpoint").'</td>';
            print '<td>'.$langs->trans("Type").'</td>';
            print '<td class="center">'.$langs->trans("Mandatory").'</td>';
            print '</tr>';

            // Durchlaufe die Kategorien sortiert
            ksort($checkpointsByCategory);
            foreach($checkpointsByCategory as $categoryId => $categoryCheckpoints) {
                $category = new Checks5Category($db);
                $catresult = $category->fetch($categoryId);
                
                if ($catresult > 0) {
                    // Kategorie-Header nur einmal
                    print '<tr class="liste_titre">';
                    print '<td colspan="4"><strong>'.$category->label.'</strong></td>';
                    print '</tr>';
                    
                    // Alle ausgewählten Checkpoints dieser Kategorie
                    foreach($categoryCheckpoints as $chk) {
                        print '<tr class="oddeven">';
                        print '<td></td>'; // Leere erste Spalte für Einrückung unter Kategorie
                        print '<td>'.$chk->label.'</td>';
                        print '<td>'.$langs->trans(ucfirst($chk->answer_type)).'</td>';
                        print '<td class="center">'.yn($chk->is_mandatory).'</td>';
                        print '</tr>';
                    }
                }
            }
            print '</table>';
            print '</div>';
        } else {
            print '<span class="opacitymedium">'.$langs->trans("NoCheckpointsSelected").'</span>';
        }
    } else {
        print '<span class="opacitymedium">'.$langs->trans("NoCheckpointsLinked").'</span>';
    }
    print '</td></tr>';

    // Status
    print '<tr><td>'.$langs->trans("Status").'</td><td>';
    print $object->active ? $langs->trans("Enabled") : $langs->trans("Disabled");
    print '</td></tr>';

    print '</table>';

    print dol_get_fiche_end();

    /*
     * Buttons
     */

    print '<div class="tabsAction">'."\n";

    // Edit
    if ($user->rights->checks5->write) {
        print '<a class="butAction" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&action=edit">'.$langs->trans('Modify').'</a>'."\n";
    }

    // Clone/Duplicate
    if ($user->rights->checks5->write) {
        print '<a class="butAction" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&action=clone">'.$langs->trans('Clone').'</a>'."\n";
    }

    // New Version
    if ($user->rights->checks5->write && $object->active) {
        print '<a class="butAction" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&action=newversion">'.$langs->trans('NewVersion').'</a>'."\n";
    }

    // Delete
    if ($user->rights->checks5->write) {
        print '<a class="butActionDelete" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&action=delete&token='.newToken().'">'.$langs->trans('Delete').'</a>'."\n";
    }

    // Add button to open multi-product assignment page
    if (!empty($id)) {
        print '<a href="template_product_selection.php?templateId=' . $id . '" class="button">Produkte auswählen</a>';
    }

    print '</div>'."\n";
}

// Load checkpoints linked to the template
$checkpoints = $checkpoint->fetchAllByTemplate($id);

// Display checkpoints (shown for both view and edit modes)
if (is_array($checkpoints) && !empty($checkpoints)) {
    print '<div class="div-table-responsive-no-min">';
    print '<table class="noborder centpercent">';
    print '<tr class="liste_titre">';
    print '<th>'.$langs->trans("Position").'</th>';
    print '<th>'.$langs->trans("Label").'</th>';
    print '<th>'.$langs->trans("Description").'</th>';
    print '<th>'.$langs->trans("AnswerType").'</th>';
    print '<th>'.$langs->trans("Mandatory").'</th>';
    print '</tr>';
    
    foreach ($checkpoints as $cp) {
        print '<tr class="oddeven">';
        print '<td>'.dol_escape_htmltag($cp->position).'</td>';
        print '<td>'.dol_escape_htmltag($cp->label).'</td>';
        print '<td>'.dol_trunc(dol_escape_htmltag($cp->description), 100).'</td>';
        print '<td>'.dol_escape_htmltag($cp->answer_type).'</td>';
        print '<td>'.($cp->is_mandatory ? $langs->trans("Yes") : $langs->trans("No")).'</td>';
        print '</tr>';
    }
    print '</table>';
    print '</div>';
} else {
    print '<div class="info">'.$langs->trans("NoCheckpointsLinked").'</div>';
}

// End of page
llxFooter();
$db->close();
