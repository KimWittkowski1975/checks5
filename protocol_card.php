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
require_once DOL_DOCUMENT_ROOT.'/projet/class/project.class.php';
require_once './class/protocol.class.php';
require_once './class/template.class.php';
require_once './class/checkpoint.class.php';
require_once './class/category.class.php';

// Load translation files required by the page
$langs->loadLangs(array("checks5@checks5"));

// Get parameters
$id = GETPOST('id', 'int');
$ref = GETPOST('ref', 'alpha');
$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$cancel = GETPOST('cancel', 'alpha');
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : 'protocolcard';
$backtopage = GETPOST('backtopage', 'alpha');

// Initialize technical objects
$object = new Checks5Protocol($db);
$template = new Checks5Template($db);
$category = new Checks5Category($db);
$checkpoint = new Checks5Checkpoint($db);
$project = new Project($db);
$extrafields = new ExtraFields($db);
$form = new Form($db);
$formfile = new FormFile($db);

$hookmanager->initHooks(array('checks5protocolcard', 'globalcard'));

// Fetch object
if ($id > 0 || !empty($ref)) {
    $result = $object->fetch($id, $ref);
    if ($result < 0) {
        dol_print_error($db, $object->error);
        exit;
    }
}

// Security check
if (!$user->rights->checks5->read) accessforbidden();

/*
 * Actions
 */

$parameters = array();
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');

if (empty($reshook)) {
    $error = 0;

    // Check edit protection for non-draft protocols
    if (in_array($action, array('edit', 'update', 'save_answers', 'delete')) && $object->id > 0) {
        if ($object->status != 0) {
            setEventMessages("Cannot modify a validated or locked protocol", null, 'errors');
            $action = '';
            $error++;
        }
    }

    // Generate PDF action
    if ($action == 'generate_pdf' && $object->id > 0) {
        require_once './lib/pdf_protocol_checks5.lib.php';
        
        // Get default template
        $sql_tpl = "SELECT rowid FROM ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates WHERE is_default = 1 AND is_active = 1 LIMIT 1";
        $resql_tpl = $db->query($sql_tpl);
        $template_id = 0;
        if ($resql_tpl && $db->num_rows($resql_tpl) > 0) {
            $obj_tpl = $db->fetch_object($resql_tpl);
            $template_id = $obj_tpl->rowid;
        }
        
        if ($template_id > 0) {
            // Get checkpoints with answers
            $sql_checkpoints = "SELECT c.rowid, c.label, c.description, c.is_mandatory, ";
            $sql_checkpoints .= " cat.label as category_name, tc.position, pa.answer_value";
            $sql_checkpoints .= " FROM ".MAIN_DB_PREFIX."checks5_template_checkpoint tc";
            $sql_checkpoints .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_checkpoint c ON c.rowid = tc.fk_checkpoint";
            $sql_checkpoints .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_category cat ON cat.rowid = c.fk_category";
            $sql_checkpoints .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_protocol_answer pa ON pa.fk_protocol = ".$object->id." AND pa.fk_checkpoint = c.rowid";
            $sql_checkpoints .= " WHERE tc.fk_template = ".$object->fk_template;
            $sql_checkpoints .= " ORDER BY tc.position";
            
            $resql_checkpoints = $db->query($sql_checkpoints);
            $checkpoints = array();
            if ($resql_checkpoints) {
                while ($obj_checkpoint = $db->fetch_object($resql_checkpoints)) {
                    // Convert object to array for PDF function
                    $checkpoints[] = array(
                        'rowid' => $obj_checkpoint->rowid,
                        'ref' => 'CHK-'.$obj_checkpoint->rowid,
                        'label' => $obj_checkpoint->label,
                        'question' => $obj_checkpoint->description,
                        'answer' => $obj_checkpoint->answer_value,
                        'comments' => '', // No comments field in database
                        'required' => $obj_checkpoint->is_mandatory,
                        'category_name' => $obj_checkpoint->category_name,
                        'position' => $obj_checkpoint->position
                    );
                }
            }
            
            // Debug: Log checkpoint count
            dol_syslog("Checks5 PDF: Found ".count($checkpoints)." checkpoints for protocol ".$object->ref, LOG_DEBUG);
            if (empty($checkpoints)) {
                setEventMessages("No checkpoints found for this protocol", null, 'warnings');
                $action = '';
                $error++;
            }
            
            if (!$error) {
            // Generate PDF
            require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
            $mysoc = new Societe($db);
            $mysoc->setMysoc($conf);
            
            $pdf_filepath = generateProtocolPDF($object, $checkpoints, $template_id, $db, $langs, $user, $conf, $mysoc);
            
                if ($pdf_filepath && file_exists($pdf_filepath)) {
                    // Redirect to PDF
                    header("Location: ".DOL_URL_ROOT.'/document.php?modulepart=checks5&file=protocols/'.$object->ref.'/'.basename($pdf_filepath));
                    exit;
                } else {
                    setEventMessages("Error generating PDF", null, 'errors');
                }
            }
        } else {
            setEventMessages("No default PDF template found. Please create one in Admin → Setup → PDF Templates.", null, 'errors');
        }
        $action = '';
    }
    
    // Cancel
    if ($cancel) {
        if ($action != 'addline' && $action != 'editline') {
            $action = '';
        }
        if ($id > 0 || !empty($ref)) $urltogo = $backtopage ? $backtopage : dol_buildpath('/custom/checks5/protocol_list.php', 1);
        else $urltogo = dol_buildpath('/custom/checks5/protocol_list.php', 1);
        header("Location: ".$urltogo);
        exit;
    }

    // Delete action
    if ($action == 'confirm_delete' && $confirm == 'yes' && !empty($user->rights->checks5->delete)) {
        // Check if protocol can be deleted (only draft status)
        if ($object->status != 0) {
            setEventMessages("Cannot delete a validated or locked protocol", null, 'errors');
            $error++;
        } else {
            $result = $object->delete($user);
            if ($result > 0) {
                setEventMessages($langs->trans("RecordDeleted"), null, 'mesgs');
                header("Location: ".dol_buildpath('/custom/checks5/protocol_list.php', 1));
                exit;
            } else {
                setEventMessages($object->error, $object->errors, 'errors');
                $error++;
            }
        }
    }

    // Actions when creating
    if ($action == 'add' && !empty($user->rights->checks5->write)) {
        if (!$error) {
            $object->ref = $object->getNextNumRef();
            $object->fk_project = GETPOST('fk_project', 'int');
            $object->fk_template = GETPOST('fk_template', 'int');
            $object->serial_number = GETPOST('serial_number', 'alpha');
            $object->status = 0; // Draft

            // Validation - check if we have a valid template
            if (empty($object->fk_template) || $object->fk_template <= 0) {
                setEventMessages("Please select a template", null, 'errors');
                $error++;
                $action = 'create';
            }
            
            // Validation - check if we have a valid project
            if (empty($object->fk_project) || $object->fk_project <= 0) {
                setEventMessages("Please select a project", null, 'errors');
                $error++;
                $action = 'create';
            }

            if (!$error) {
                // Get template version
                $template_obj = new Checks5Template($db);
                $template_obj->fetch($object->fk_template);
                $object->fk_template_version = $template_obj->version;

                $id = $object->create($user);
                if ($id > 0) {
                    $urltogo = $backtopage ? $backtopage : dol_buildpath('/custom/checks5/protocol_card.php', 1).'?id='.$id;
                    header("Location: ".$urltogo);
                    exit;
                } else {
                    $action = 'create';
                    setEventMessages($object->error, $object->errors, 'errors');
                }
            } else {
                $action = 'create';
            }
        }
    }

    // Action to delete an uploaded file
    if ($action == 'delete_file' && !empty($user->rights->checks5->write)) {
        $file_id = GETPOST('file_id', 'int');
        
        if ($object->status != 0) {
            setEventMessages("Cannot delete file from a validated or locked protocol", null, 'errors');
        } else {
            // Get file info
            $sql_file = "SELECT filepath FROM ".MAIN_DB_PREFIX."checks5_protocol_files WHERE rowid = ".$file_id;
            $resql_file = $db->query($sql_file);
            if ($resql_file && $db->num_rows($resql_file) > 0) {
                $obj_file = $db->fetch_object($resql_file);
                
                // Delete physical file
                $file_path = DOL_DATA_ROOT.'/checks5/protocols/'.$object->ref.'/'.$obj_file->filepath;
                if (file_exists($file_path)) {
                    @unlink($file_path);
                }
                
                // Delete database record
                $sql_delete = "DELETE FROM ".MAIN_DB_PREFIX."checks5_protocol_files WHERE rowid = ".$file_id;
                if ($db->query($sql_delete)) {
                    setEventMessages("File deleted successfully", null, 'mesgs');
                } else {
                    setEventMessages("Error deleting file: ".$db->lasterror(), null, 'errors');
                }
            }
        }
        
        // Redirect to same page
        header("Location: ".$_SERVER["PHP_SELF"]."?id=".$id);
        exit;
    }

    // Action to save checkpoint answers
    if ($action == 'save_answers' && !empty($user->rights->checks5->write)) {
        // Check if protocol can be edited (only draft status)
        if ($object->status != 0) {
            setEventMessages("Cannot modify a validated or locked protocol", null, 'errors');
            $error++;
        }
        
        if (!$error) {
            // Get all checkpoint answers from POST
            foreach ($_POST as $key => $value) {
                if (strpos($key, 'answer_') === 0) {
                    $checkpoint_id = substr($key, 7); // Remove 'answer_' prefix
                    
                    // Check if this is an array (multi-select)
                    $answer_raw = GETPOST('answer_'.$checkpoint_id, 'array');
                    if (is_array($answer_raw) && count($answer_raw) > 0) {
                        // Multi-select: join array values with comma
                        $answer = implode(',', $answer_raw);
                    } else {
                        // Single value
                        $answer = GETPOST('answer_'.$checkpoint_id, 'alpha');
                    }
                    
                    $comments = GETPOST('comments_'.$checkpoint_id, 'alpha');
                    
                    // Save answer even if empty (to allow clearing answers)
                    // Check if answer already exists
                    $sql_check = "SELECT rowid FROM ".MAIN_DB_PREFIX."checks5_protocol_answer";
                    $sql_check .= " WHERE fk_protocol = ".$object->rowid." AND fk_checkpoint = ".$checkpoint_id;
                    $resql_check = $db->query($sql_check);
                    
                    if ($resql_check && $db->num_rows($resql_check) > 0) {
                        // Update existing answer - use answer_value column
                        $sql_update = "UPDATE ".MAIN_DB_PREFIX."checks5_protocol_answer";
                        $sql_update .= " SET answer_value = '".$db->escape($answer)."'";
                        if (!empty($comments)) {
                            // Only add comments if column exists, otherwise skip
                            $sql_update .= ", comments = '".$db->escape($comments)."'";
                        }
                        $sql_update .= " WHERE fk_protocol = ".$object->rowid." AND fk_checkpoint = ".$checkpoint_id;
                        $result = $db->query($sql_update);
                        if (!$result) {
                            setEventMessages("Error updating answer: ".$db->lasterror(), null, 'errors');
                            $error++;
                        }
                    } else {
                        // Insert new answer (only if not empty) - use answer_value column
                        if ($answer !== '') {
                            $sql_insert = "INSERT INTO ".MAIN_DB_PREFIX."checks5_protocol_answer";
                            $sql_insert .= " (fk_protocol, fk_checkpoint, answer_value, date_creation, fk_user_creat)";
                            $sql_insert .= " VALUES (".$object->rowid.", ".$checkpoint_id.", '".$db->escape($answer)."', NOW(), ".$user->id.")";
                            $result = $db->query($sql_insert);
                            if (!$result) {
                                setEventMessages("Error inserting answer: ".$db->lasterror(), null, 'errors');
                                $error++;
                            }
                        }
                    }
                }
            }
            
            // Process file uploads
            if (!empty($_FILES)) {
                require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
                
                // Create upload directory for this protocol
                $upload_dir = DOL_DATA_ROOT.'/checks5/protocols/'.$object->ref;
                dol_syslog("Checks5 Protocol - Upload directory: ".$upload_dir, LOG_DEBUG);
                
                if (!dol_is_dir($upload_dir)) {
                    $result_mkdir = dol_mkdir($upload_dir);
                    dol_syslog("Checks5 Protocol - Created upload directory: ".$upload_dir." (result: ".$result_mkdir.")", LOG_DEBUG);
                }
                
                dol_syslog("Checks5 Protocol - Processing files: ".count($_FILES)." files in \$_FILES", LOG_DEBUG);
                
                foreach ($_FILES as $key => $file_info) {
                    dol_syslog("Checks5 Protocol - File key: ".$key.", error: ".$file_info['error'].", size: ".$file_info['size'], LOG_DEBUG);
                    
                    if (strpos($key, 'file_') === 0 && $file_info['error'] == UPLOAD_ERR_OK) {
                        $checkpoint_id = substr($key, 5); // Remove 'file_' prefix
                        
                        // Validate file size (max 2MB)
                        $max_size = 2 * 1024 * 1024; // 2MB in bytes
                        if ($file_info['size'] > $max_size) {
                            setEventMessages("File too large: ".$file_info['name']." (max 2MB)", null, 'warnings');
                            continue;
                        }
                        
                        // Sanitize filename
                        $original_filename = $file_info['name'];
                        $safe_filename = dol_sanitizeFileName($original_filename);
                        $unique_filename = dol_now().'_'.$safe_filename;
                        $filepath = $upload_dir.'/'.$unique_filename;
                        
                        dol_syslog("Checks5 Protocol - Attempting upload: ".$original_filename." -> ".$filepath, LOG_DEBUG);
                        
                        // Move uploaded file
                        if (dol_move_uploaded_file($file_info['tmp_name'], $filepath, 1, 0, 0)) {
                            dol_syslog("Checks5 Protocol - File uploaded successfully: ".$filepath, LOG_DEBUG);
                            
                            // Save file info to database
                            $sql_file = "INSERT INTO ".MAIN_DB_PREFIX."checks5_protocol_files";
                            $sql_file .= " (fk_protocol, fk_checkpoint, filename, filesize, filepath, date_creation, fk_user_creat, entity)";
                            $sql_file .= " VALUES (";
                            $sql_file .= $object->rowid.", ";
                            $sql_file .= ((int) $checkpoint_id).", ";
                            $sql_file .= "'".$db->escape($original_filename)."', ";
                            $sql_file .= $file_info['size'].", ";
                            $sql_file .= "'".$db->escape($unique_filename)."', ";
                            $sql_file .= "NOW(), ";
                            $sql_file .= $user->id.", ";
                            $sql_file .= $conf->entity;
                            $sql_file .= ")";
                            
                            $result_file = $db->query($sql_file);
                            if (!$result_file) {
                                setEventMessages("Error saving file info: ".$db->lasterror(), null, 'errors');
                                dol_syslog("Checks5 Protocol - DB error: ".$db->lasterror(), LOG_ERR);
                                // Delete the uploaded file if database insert failed
                                @unlink($filepath);
                            } else {
                                setEventMessages("File uploaded: ".$original_filename, null, 'mesgs');
                                dol_syslog("Checks5 Protocol - File saved to DB: ".$original_filename, LOG_DEBUG);
                            }
                        } else {
                            setEventMessages("Error uploading file: ".$original_filename, null, 'errors');
                            dol_syslog("Checks5 Protocol - Upload failed: ".$original_filename, LOG_ERR);
                            $error++;
                        }
                    } elseif (strpos($key, 'file_') === 0 && $file_info['error'] != UPLOAD_ERR_OK && $file_info['error'] != UPLOAD_ERR_NO_FILE) {
                        // Log upload errors (but ignore "no file" which is normal)
                        $error_msg = "Upload error for ".$key.": ";
                        switch($file_info['error']) {
                            case UPLOAD_ERR_INI_SIZE: $error_msg .= "File exceeds upload_max_filesize"; break;
                            case UPLOAD_ERR_FORM_SIZE: $error_msg .= "File exceeds MAX_FILE_SIZE"; break;
                            case UPLOAD_ERR_PARTIAL: $error_msg .= "File partially uploaded"; break;
                            case UPLOAD_ERR_NO_TMP_DIR: $error_msg .= "Missing temporary folder"; break;
                            case UPLOAD_ERR_CANT_WRITE: $error_msg .= "Failed to write to disk"; break;
                            case UPLOAD_ERR_EXTENSION: $error_msg .= "PHP extension stopped upload"; break;
                            default: $error_msg .= "Unknown error (".$file_info['error'].")"; break;
                        }
                        dol_syslog("Checks5 Protocol - ".$error_msg, LOG_WARNING);
                        setEventMessages($error_msg, null, 'warnings');
                    }
                }
            } else {
                dol_syslog("Checks5 Protocol - No files in \$_FILES array", LOG_DEBUG);
            }
            
            if (!$error) {
                // Process signature data if provided
                $signature_name = GETPOST('signature_name', 'aZ09');
                $signature_data_base64 = GETPOST('signature_data_base64', 'alphanohtml');
                
                // Debug logging
                dol_syslog("Checks5 Protocol - Signature data received: name=".$signature_name.", data_length=".strlen($signature_data_base64));
                
                // Mark protocol as completed and save signature
                $sql_complete = "UPDATE ".MAIN_DB_PREFIX."checks5_protocol SET status = 1";
                
                // Add signature data if provided
                if (!empty($signature_name) && !empty($signature_data_base64)) {
                    $sql_complete .= ", signature_name = '".$db->escape($signature_name)."'";
                    $sql_complete .= ", signature_data = '".$db->escape($signature_data_base64)."'";
                    $sql_complete .= ", signature_date = NOW()";
                    $sql_complete .= ", signature_ip = '".$db->escape(getUserRemoteIP())."'";
                }
                
                $sql_complete .= " WHERE rowid = ".$object->rowid;
                $result = $db->query($sql_complete);
                
                if ($result) {
                    setEventMessages("Protocol completed successfully", null, 'mesgs');
                    
                    // Redirect to protocol list
                    header("Location: " . dol_buildpath('/custom/checks5/protocol_list.php', 1));
                    exit;
                } else {
                    setEventMessages("Error updating protocol status: ".$db->lasterror(), null, 'errors');
                    $error++;
                }
            }
            
            if ($error) {
                // Stay on the same page to show errors
                $action = '';
            }
        }
    }
}

/*
 * View
 */

llxHeader('', $langs->trans('ProtocolCard'));

if ($action == 'create') {
    print load_fiche_titre($langs->trans('NewProtocol'));

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="add">';
    print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';

    print '<table class="border centpercent tableforfieldcreate">'."\n";

    // Template (manual selection)
    print '<tr><td class="fieldrequired">'.$langs->trans("Template").'</td><td>';
    
    // Get all active templates
    $sql = "SELECT rowid, ref, label, version";
    $sql .= " FROM ".MAIN_DB_PREFIX."checks5_template";
    $sql .= " WHERE active = 1";
    $sql .= " ORDER BY ref";
    
    $resql = $db->query($sql);
    $template_options = array();
    
    if ($resql) {
        while ($obj = $db->fetch_object($resql)) {
            $template_options[$obj->rowid] = $obj->ref . ' - ' . $obj->label . ' (v' . $obj->version . ')';
        }
    }
    
    if (count($template_options) > 0) {
        print $form->selectarray('fk_template', $template_options, GETPOST('fk_template', 'int'), 1);
    } else {
        print '<em>No active templates found. Please create a template first.</em>';
    }
    print '</td></tr>';

    // Project (required)
    print '<tr><td class="fieldrequired">'.$langs->trans("Project").'</td><td>';
    
    // Get all projects
    $sql = "SELECT rowid, ref, title";
    $sql .= " FROM ".MAIN_DB_PREFIX."projet";
    $sql .= " WHERE entity IN (".getEntity('project').")";
    $sql .= " ORDER BY ref";
    
    $resql = $db->query($sql);
    $project_options = array();
    
    if ($resql) {
        while ($obj = $db->fetch_object($resql)) {
            $project_options[$obj->rowid] = $obj->ref . ' - ' . $obj->title;
        }
    }
    
    if (count($project_options) > 0) {
        print $form->selectarray('fk_project', $project_options, GETPOST('fk_project', 'int'), 1);
    } else {
        print '<em>No projects found.</em>';
    }
    print '</td></tr>';

    // Serial Number
    print '<tr><td class="fieldrequired">'.$langs->trans("SerialNumber").'</td><td>';
    print '<input class="flat" type="text" size="32" name="serial_number" value="'.dol_escape_htmltag(GETPOST('serial_number', 'alpha')).'">';
    print '</td></tr>';

    print '</table>';

    print $form->buttonsSaveCancel();

    print '</form>';
} else {
    // Show protocol details with checkpoints and answers
    if ($id > 0) {
        // Debug: Show what's in the object
        print '<!-- Debug Object: ID='.$object->rowid.', Template='.$object->fk_template.', Product='.$object->fk_project.', Status='.$object->status.' -->';
        
        $head = array();
        $head[0][0] = dol_buildpath('/custom/checks5/protocol_card.php', 1).'?id='.$id;
        $head[0][1] = $langs->trans('Protocol');
        $head[0][2] = 'protocol';
        
        print dol_get_fiche_head($head, 'protocol', $langs->trans('Protocol'), -1, 'checks5@checks5');

        // Confirmation dialogs
        $formconfirm = '';
        
        // Confirmation to delete
        if ($action == 'delete') {
            $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('Delete'), $langs->trans('ConfirmDeleteProtocol'), 'confirm_delete', '', 0, 1);
        }
        
        // Print form confirm
        print $formconfirm;
        
        // Protocol header info
        print '<table class="border centpercent tableforfield">';
        print '<tr><td class="fieldname">'.$langs->trans("Ref").'</td><td>'.$object->ref.'</td></tr>';
        print '<tr><td class="fieldname">'.$langs->trans("Project").'</td><td>';
        if ($object->fk_project > 0) {
            $proj = new Project($db);
            if ($proj->fetch($object->fk_project) > 0) {
                print $proj->getNomUrl(1);
            }
        }
        print '</td></tr>';
        print '<tr><td class="fieldname">'.$langs->trans("Template").'</td><td>';
        if ($object->fk_template > 0) {
            $tmpl = new Checks5Template($db);
            if ($tmpl->fetch($object->fk_template) > 0) {
                print $tmpl->ref . ' - ' . $tmpl->label . ' (v' . $tmpl->version . ')';
            }
        } else {
            print '<em>No template (fk_template = '.$object->fk_template.')</em>';
        }
        print '</td></tr>';
        print '<tr><td class="fieldname">'.$langs->trans("SerialNumber").'</td><td>'.$object->serial_number.'</td></tr>';
        print '<tr><td class="fieldname">'.$langs->trans("Status").'</td><td>';
        $status_labels = array(0 => 'Draft', 1 => 'Validated', 2 => 'Locked');
        $status_colors = array(0 => 'badge badge-status0', 1 => 'badge badge-status4', 2 => 'badge badge-status8');
        print '<span class="'.$status_colors[$object->status].'">'.$status_labels[$object->status].'</span>';
        
        if ($object->status > 0) {
            print '<br><span class="opacitymedium"><em>';
            print img_picto('', 'lock', 'class="paddingright"');
            print 'This protocol is locked and cannot be edited. ';
            print '<strong>Printing is still available.</strong>';
            print '</em></span>';
        } else {
            print '<br><span class="opacitymedium"><em>';
            print img_picto('', 'edit', 'class="paddingright"');
            print 'This protocol can be edited until it is saved/validated.';
            print '</em></span>';
        }
        
        print '</td></tr>';
        print '</table>';
        
        print dol_get_fiche_end();
        
        // Action buttons
        print '<div class="tabsAction">';
        
        // Print PDF button (available for validated protocols)
        if ($object->id > 0 && $object->status > 0) {
            // Check if default template exists
            $sql_tpl = "SELECT rowid FROM ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates WHERE is_default = 1 AND is_active = 1 LIMIT 1";
            $resql_tpl = $db->query($sql_tpl);
            if ($resql_tpl && $db->num_rows($resql_tpl) > 0) {
                print '<a class="butAction" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&action=generate_pdf&token='.newToken().'" target="_blank">';
                print img_picto('', 'pdf', 'class="paddingright"');
                print $langs->trans('PrintPDF').'</a>';
            } else {
                print '<a class="butActionRefused classfortooltip" href="#" title="Please create a PDF template first">';
                print img_picto('', 'pdf', 'class="paddingright opacitymedium"');
                print $langs->trans('PrintPDF').'</a>';
            }
        }
        
        // Delete button (only for draft protocols)
        if ($user->rights->checks5->delete && $object->status == 0) {
            print '<a class="butActionDelete" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&action=delete&token='.newToken().'">'.$langs->trans('Delete').'</a>';
        }
        
        print '</div>';
        
        // Checkpoints and answers section
        print '<div class="fichecenter">';
        print '<div class="underbanner clearboth"></div>';
        
        print load_fiche_titre($langs->trans('Checkpoints'), '', '');
        
        // Get checkpoints from template
        if (empty($object->fk_template)) {
            print '<div class="error">No template associated with this protocol</div>';
        } else {
            $sql = "SELECT tc.fk_checkpoint, tc.position, c.label, c.description, c.answer_type,";
            $sql .= " c.allow_multiple_selection, c.allow_file_upload, c.is_stopper, c.field_type,";
            $sql .= " cat.label as category_label";
            $sql .= " FROM ".MAIN_DB_PREFIX."checks5_template_checkpoint tc";
            $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_checkpoint c ON c.rowid = tc.fk_checkpoint";
            $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_category cat ON cat.rowid = c.fk_category";
            $sql .= " WHERE tc.fk_template = ".((int)$object->fk_template);
            $sql .= " ORDER BY tc.position, c.label";
            
            // Debug: Show the SQL query
            print '<!-- Debug SQL: '.$sql.' -->';
            
            $resql = $db->query($sql);
            if ($resql) {
                $num = $db->num_rows($resql);
                print '<!-- Debug: Found '.$num.' checkpoints -->';
                
                if ($num > 0) {
                
                // Show editing status message
                if ($object->status > 0) {
                    print '<div class="info">';
                    print img_picto('', 'lock', 'class="paddingright"');
                    print '<strong>This protocol is finalized and cannot be edited.</strong> ';
                    print 'You can still view the results below and print the protocol using the Print PDF button above.';
                    print '</div><br>';
                }
                
                print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'?id='.$id.'" enctype="multipart/form-data">';
                print '<input type="hidden" name="token" value="'.newToken().'">';
                print '<input type="hidden" name="action" value="save_answers">';
                
                print '<table class="noborder centpercent">';
                print '<tr class="liste_titre">';
                print '<th>'.$langs->trans("Position").'</th>';
                print '<th>'.$langs->trans("Category").'</th>';
                print '<th>'.$langs->trans("Checkpoint").'</th>';
                print '<th>'.$langs->trans("Description").'</th>';
                print '<th class="center">'.$langs->trans("Answer").'</th>';
                print '<th class="center">'.$langs->trans("Comments").'</th>';
                print '</tr>';
                
                $i = 0;
                while ($obj = $db->fetch_object($resql)) {
                    $i++;
                    
                    // Add warning class for stopper checkpoints
                    $row_class = 'oddeven';
                    if ($obj->is_stopper) {
                        $row_class .= ' warningbg';
                    }
                    
                    print '<tr class="'.$row_class.'">';
                    print '<td class="center">'.$obj->position.'</td>';
                    print '<td>'.$obj->category_label.'</td>';
                    print '<td>';
                    print $obj->label;
                    if ($obj->is_stopper) {
                        print ' <span class="badge badge-status8" title="'.$langs->trans("StopperWarning").'">⚠️ STOPPER</span>';
                    }
                    print '</td>';
                    print '<td>'.$obj->description.'</td>';
                    print '<td class="center">';
                    
                    // Get existing answer from the already loaded answers array
                    $existing_answer = '';
                    $existing_comments = '';
                    if (isset($object->answers[$obj->fk_checkpoint])) {
                        $existing_answer = $object->answers[$obj->fk_checkpoint]['answer'];
                        $existing_comments = $object->answers[$obj->fk_checkpoint]['comments'];
                    }
                    
                    // Display different input types based on answer_type and field_type
                    $readonly_attr = ($object->status > 0) ? ' readonly disabled' : '';
                    $disabled_attr = ($object->status > 0) ? ' disabled' : '';
                    
                    // Handle large textarea field type
                    if ($obj->field_type == 'textarea') {
                        if ($object->status > 0) {
                            print nl2br(dol_escape_htmltag($existing_answer));
                        } else {
                            print '<textarea name="answer_'.$obj->fk_checkpoint.'" rows="8" cols="60">'.$existing_answer.'</textarea>';
                        }
                    }
                    // Handle file upload field type
                    elseif ($obj->field_type == 'file_upload' || $obj->allow_file_upload) {
                        // Get uploaded files for this checkpoint
                        $sql_files = "SELECT rowid, filename, filesize, filepath, date_creation FROM ".MAIN_DB_PREFIX."checks5_protocol_files";
                        $sql_files .= " WHERE fk_protocol = ".$object->rowid." AND fk_checkpoint = ".$obj->fk_checkpoint;
                        $sql_files .= " ORDER BY date_creation DESC";
                        $resql_files = $db->query($sql_files);
                        
                        if ($resql_files && $db->num_rows($resql_files) > 0) {
                            // Show uploaded files
                            print '<div class="uploaded-files">';
                            while ($file_obj = $db->fetch_object($resql_files)) {
                                print '<div class="file-item">';
                                print img_picto('', 'pdf', 'class="paddingright"');
                                
                                // File download link
                                $file_path = DOL_DATA_ROOT.'/checks5/protocols/'.$object->ref.'/'.$file_obj->filepath;
                                if (file_exists($file_path)) {
                                    print '<a href="'.DOL_URL_ROOT.'/document.php?modulepart=checks5&file=protocols/'.$object->ref.'/'.$file_obj->filepath.'" target="_blank">';
                                    print $file_obj->filename;
                                    print '</a>';
                                } else {
                                    print '<span class="opacitymedium">'.$file_obj->filename.' (file missing)</span>';
                                }
                                
                                print ' <span class="opacitymedium">('.dol_print_size($file_obj->filesize).')</span>';
                                
                                // Delete button (only if not finalized)
                                if ($object->status == 0) {
                                    print ' <a href="'.$_SERVER["PHP_SELF"].'?id='.$id.'&action=delete_file&file_id='.$file_obj->rowid.'&token='.newToken().'" class="reposition">';
                                    print img_picto($langs->trans("Delete"), 'delete', 'class="paddingleft"');
                                    print '</a>';
                                }
                                
                                print '</div>';
                            }
                            print '</div>';
                        }
                        
                        // Upload new file (only if not finalized)
                        if ($object->status == 0) {
                            print '<input type="file" name="file_'.$obj->fk_checkpoint.'" accept="image/*,.pdf,.doc,.docx">';
                            print '<br><small class="opacitymedium">Max 2MB per file</small>';
                        }
                    }
                    // Standard text/number/boolean/select handling
                    elseif ($obj->answer_type == 'text') {
                        // Text input for text answer type
                        print '<input type="text" name="answer_'.$obj->fk_checkpoint.'" value="'.dol_escape_htmltag($existing_answer).'" size="30"'.$readonly_attr.'>';
                    } elseif ($obj->answer_type == 'number') {
                        // Number input for number answer type
                        print '<input type="number" name="answer_'.$obj->fk_checkpoint.'" value="'.dol_escape_htmltag($existing_answer).'" size="15" step="any"'.$readonly_attr.'>';
                    } elseif ($obj->answer_type == 'date') {
                        // Date input for date answer type
                        if ($object->status > 0) {
                            print dol_escape_htmltag($existing_answer);
                        } else {
                            print '<input type="date" name="answer_'.$obj->fk_checkpoint.'" value="'.dol_escape_htmltag($existing_answer).'"'.$readonly_attr.'>';
                        }
                    } elseif ($obj->answer_type == 'boolean') {
                        // Boolean dropdown (Yes/No)
                        $boolean_options = array(
                            '' => '',
                            'yes' => $langs->trans('Yes'),
                            'no' => $langs->trans('No')
                        );
                        if ($object->status > 0) {
                            $selected_label = isset($boolean_options[$existing_answer]) ? $boolean_options[$existing_answer] : $existing_answer;
                            print '<span class="badge badge-info">'.$selected_label.'</span>';
                        } else {
                            print $form->selectarray('answer_'.$obj->fk_checkpoint, $boolean_options, $existing_answer, 0);
                        }
                    } elseif ($obj->answer_type == 'select') {
                        // Dropdown for select answer type
                        // Check if there are predefined answers for this checkpoint
                        $sql_answers = "SELECT rowid, answer_value, answer_label, is_pass FROM ".MAIN_DB_PREFIX."checks5_checkpoint_answer";
                        $sql_answers .= " WHERE fk_checkpoint = ".$obj->fk_checkpoint." AND active = 1";
                        $sql_answers .= " ORDER BY position";
                        $resql_answers = $db->query($sql_answers);
                        
                        if ($resql_answers && $db->num_rows($resql_answers) > 0) {
                            $answer_options = array('' => '');
                            while ($obj_ans = $db->fetch_object($resql_answers)) {
                                $pass_indicator = $obj_ans->is_pass ? ' ✓' : ' ✗';
                                $answer_options[$obj_ans->answer_value] = $obj_ans->answer_label . $pass_indicator;
                            }
                            
                            // Handle multi-select
                            if ($obj->allow_multiple_selection) {
                                if ($object->status > 0) {
                                    // Show selected values as badges
                                    $selected_values = explode(',', $existing_answer);
                                    foreach ($selected_values as $sel_val) {
                                        $sel_val = trim($sel_val);
                                        if (!empty($sel_val) && isset($answer_options[$sel_val])) {
                                            print '<span class="badge badge-info" style="margin: 2px;">'.$answer_options[$sel_val].'</span> ';
                                        }
                                    }
                                } else {
                                    // Multiple select checkboxes
                                    $selected_values = explode(',', $existing_answer);
                                    print '<div style="max-height: 150px; overflow-y: auto; border: 1px solid #ddd; padding: 5px;">';
                                    foreach ($answer_options as $opt_value => $opt_label) {
                                        if (empty($opt_value)) continue;
                                        $checked = in_array($opt_value, $selected_values) ? ' checked' : '';
                                        print '<label style="display: block; margin: 2px 0;">';
                                        print '<input type="checkbox" name="answer_'.$obj->fk_checkpoint.'[]" value="'.$opt_value.'"'.$checked.'> ';
                                        print $opt_label;
                                        print '</label>';
                                    }
                                    print '</div>';
                                }
                            } else {
                                // Single select dropdown
                                if ($object->status > 0) {
                                    // Show as readonly text for locked protocols
                                    $selected_label = isset($answer_options[$existing_answer]) ? $answer_options[$existing_answer] : $existing_answer;
                                    print '<span class="badge badge-info">'.$selected_label.'</span>';
                                } else {
                                    print $form->selectarray('answer_'.$obj->fk_checkpoint, $answer_options, $existing_answer, 0);
                                }
                            }
                        } else {
                            // Fallback to generic answers if no specific answers defined
                            $answer_options = array(
                                '' => '',
                                'PASS' => $langs->trans('Pass'),
                                'FAIL' => $langs->trans('Fail'),
                                'NA' => $langs->trans('NotApplicable')
                            );
                            if ($object->status > 0) {
                                // Show as readonly text for locked protocols
                                $selected_label = isset($answer_options[$existing_answer]) ? $answer_options[$existing_answer] : $existing_answer;
                                print '<span class="badge badge-info">'.$selected_label.'</span>';
                            } else {
                                print $form->selectarray('answer_'.$obj->fk_checkpoint, $answer_options, $existing_answer, 0);
                            }
                        }
                    }
                    print '</td>';
                    print '<td class="center">';
                    if ($object->status > 0) {
                        // Show comments as readonly text for locked protocols
                        print nl2br(dol_escape_htmltag($existing_comments));
                    } else {
                        print '<textarea name="comments_'.$obj->fk_checkpoint.'" rows="2" cols="30">'.$existing_comments.'</textarea>';
                    }
                    print '</td>';
                    print '</tr>';
                }
                
                print '</table>';
                
                // Signature Section
                print '<br><br>';
                print load_fiche_titre($langs->trans('Signature'), '', '');
                
                print '<div class="tablepublicpayment" style="margin: 20px auto; max-width: 600px; padding: 20px; border: 1px solid #ccc;">';
                print '<div style="margin-bottom: 10px;">';
                print '<label for="signature_name" style="font-weight: bold;">'.$langs->trans("Name").':</label><br>';
                print '<input type="text" id="signature_name" name="signature_name" placeholder="'.$langs->trans("Lastname").'" class="flat minwidth300" autofocus';
                if ($object->status > 0) {
                    print ' readonly disabled value="'.$object->signature_name.'"';
                }
                print '>';
                print '<input type="hidden" id="signature_data_base64" name="signature_data_base64" value="" />';
                print '</div>';
                
                print '<div style="margin-bottom: 10px;">';
                print '<label style="font-weight: bold;">'.$langs->trans("Signature").':</label><br>';
                
                // If protocol is validated and has signature, show it
                if ($object->status > 0 && !empty($object->signature_data)) {
                    print '<img src="data:image/png;base64,'.$object->signature_data.'" style="border: 2px solid #000; max-width: 500px;" />';
                    if (!empty($object->signature_date)) {
                        print '<div style="font-style: italic; margin-top: 5px;">Signed on: '.dol_print_date($object->signature_date, 'dayhour').'</div>';
                    }
                } else {
                    print '<div id="signature" style="border: 2px solid #000; margin-top: 5px;"></div>';
                }
                
                print '</div>';
                
                if ($object->status == 0) {
                    print '<div style="text-align: center; margin-top: 10px;">';
                    print '<input type="button" class="button buttonreset" id="clearsignature" value="'.$langs->trans("ClearSignature").'" style="margin-right: 10px;">';
                    print '<input type="button" class="button button-save" id="signbutton" value="'.$langs->trans("Save").'" disabled>';
                    print '</div>';
                }
                print '</div>';
                
                // Add jSignature JavaScript only for draft protocols
                if ($object->status == 0) {
                    print '<script src="'.DOL_URL_ROOT.'/includes/jquery/plugins/jSignature/jSignature.js"></script>';
                    print '<script type="text/javascript">
                    $(document).ready(function() {
                        $("#signature").jSignature({ 
                            color:"#000", 
                            lineWidth:0, 
                            height: 180,
                            width: 500
                        });
                        
                        $("#signature").on("change",function(){
                            $("#clearsignature").show();
                            $("#signbutton").attr("disabled", false);
                        });
                        
                        $("#signbutton").on("click",function(){
                            var signature = $("#signature").jSignature("getData", "image");
                            var name = $("#signature_name").val();
                            
                            if (!name) {
                                alert("'.$langs->trans("PleaseEnterYourName").'");
                                return;
                            }
                            
                            // Check if signature was drawn
                            if (signature && signature[1]) {
                                // Store signature data (base64 PNG) in hidden field
                                $("#signature_data_base64").val(signature[1]);
                                
                                // Auto-submit form
                                $("form").submit();
                            } else {
                                alert("'.$langs->trans("PleaseDrawYourSignature").'");
                            }
                        });
                        
                        $("#clearsignature").on("click",function(){
                            $("#signature").jSignature("clear");
                            $("#signbutton").attr("disabled", true);
                        });
                        
                        $("#signbutton").attr("disabled", true);
                    });
                    </script>';
                }
                
                print '</form>';
                } else {
                    print '<div class="info">'.$langs->trans('NoCheckpointsFound').'</div>';
                }
            } else {
                print '<div class="error">Error loading checkpoints: '.$db->lasterror().'</div>';
            }
        }        print '</div>';
    } else {
        print "No protocol selected";
    }
}

llxFooter();
$db->close();
