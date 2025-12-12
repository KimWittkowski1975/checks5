<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 *
 * PDF Template Management for Checks5 Protocols
 */

require '../../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
require_once '../lib/checks5.lib.php';

$langs->loadLangs(array("admin", "checks5@checks5"));

if (!$user->admin) accessforbidden();

$action = GETPOST('action', 'aZ09');
$id = GETPOST('id', 'int');
$confirm = GETPOST('confirm', 'alpha');

/*
 * Actions
 */

// Set default template
if ($action == 'set_default' && $id > 0) {
    // Remove default flag from all templates
    $sql = "UPDATE ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates";
    $sql .= " SET is_default = 0";
    $sql .= " WHERE entity = ".$conf->entity;
    $db->query($sql);
    
    // Set this template as default
    $sql = "UPDATE ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates";
    $sql .= " SET is_default = 1";
    $sql .= " WHERE rowid = ".(int)$id;
    $sql .= " AND entity = ".$conf->entity;
    
    if ($db->query($sql)) {
        setEventMessages($langs->trans("DefaultTemplateSet"), null, 'mesgs');
    } else {
        setEventMessages($db->lasterror(), null, 'errors');
    }
    header('Location: '.$_SERVER['PHP_SELF']);
    exit;
}

// Toggle active status
if ($action == 'toggle_active' && $id > 0) {
    $sql = "SELECT is_active FROM ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates WHERE rowid = ".(int)$id;
    $resql = $db->query($sql);
    if ($resql) {
        $obj = $db->fetch_object($resql);
        $new_status = $obj->is_active ? 0 : 1;
        
        $sql = "UPDATE ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates";
        $sql .= " SET is_active = ".$new_status;
        $sql .= " WHERE rowid = ".(int)$id;
        
        if ($db->query($sql)) {
            setEventMessages($langs->trans("StatusUpdated"), null, 'mesgs');
        } else {
            setEventMessages($db->lasterror(), null, 'errors');
        }
    }
    header('Location: '.$_SERVER['PHP_SELF']);
    exit;
}

// Delete template
if ($action == 'confirm_delete' && $confirm == 'yes' && $id > 0) {
    $sql = "DELETE FROM ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates";
    $sql .= " WHERE rowid = ".(int)$id;
    $sql .= " AND entity = ".$conf->entity;
    
    if ($db->query($sql)) {
        setEventMessages($langs->trans("TemplateDeleted"), null, 'mesgs');
    } else {
        setEventMessages($db->lasterror(), null, 'errors');
    }
    header('Location: '.$_SERVER['PHP_SELF']);
    exit;
}

/*
 * View
 */

$form = new Form($db);

llxHeader('', $langs->trans("PDFTemplates"));

$head = checks5AdminPrepareHead();
print dol_get_fiche_head($head, 'pdftemplates', $langs->trans("Checks5Setup"), -1, 'check');

print '<div class="fichecenter">';
print '<div class="underbanner clearboth"></div>';

// Get templates
$sql = "SELECT rowid, name, description, is_active, is_default, page_format, page_orientation";
$sql .= " FROM ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates";
$sql .= " WHERE entity = ".$conf->entity;
$sql .= " ORDER BY name ASC";

$resql = $db->query($sql);
if ($resql) {
    $num = $db->num_rows($resql);
    
    print '<table class="noborder centpercent">';
    print '<tr class="liste_titre">';
    print '<th>'.$langs->trans("Name").'</th>';
    print '<th>'.$langs->trans("Description").'</th>';
    print '<th class="center">'.$langs->trans("Format").'</th>';
    print '<th class="center">'.$langs->trans("Status").'</th>';
    print '<th class="center">'.$langs->trans("Default").'</th>';
    print '<th class="right">'.$langs->trans("Actions").'</th>';
    print '</tr>';
    
    if ($num > 0) {
        $i = 0;
        while ($i < $num) {
            $obj = $db->fetch_object($resql);
            
            print '<tr class="oddeven">';
            
            // Name
            print '<td>';
            print '<a href="pdf_template_edit.php?id='.$obj->rowid.'">';
            print '<strong>'.dol_escape_htmltag($obj->name).'</strong>';
            print '</a>';
            print '</td>';
            
            // Description
            print '<td>'.dol_escape_htmltag($obj->description).'</td>';
            
            // Format
            print '<td class="center">';
            print $obj->page_format.' '.$langs->trans(ucfirst($obj->page_orientation));
            print '</td>';
            
            // Status
            print '<td class="center">';
            if ($obj->is_active) {
                print '<a href="'.$_SERVER['PHP_SELF'].'?action=toggle_active&id='.$obj->rowid.'&token='.newToken().'">';
                print '<span class="badge badge-status4">'.$langs->trans("Active").'</span>';
                print '</a>';
            } else {
                print '<a href="'.$_SERVER['PHP_SELF'].'?action=toggle_active&id='.$obj->rowid.'&token='.newToken().'">';
                print '<span class="badge badge-status8">'.$langs->trans("Inactive").'</span>';
                print '</a>';
            }
            print '</td>';
            
            // Default
            print '<td class="center">';
            if ($obj->is_default) {
                print '<span class="badge badge-status4">✓ '.$langs->trans("Default").'</span>';
            } else {
                print '<a href="'.$_SERVER['PHP_SELF'].'?action=set_default&id='.$obj->rowid.'&token='.newToken().'" class="button buttongen button-save">';
                print $langs->trans("SetAsDefault");
                print '</a>';
            }
            print '</td>';
            
            // Actions
            print '<td class="right">';
            print '<a href="pdf_template_edit.php?id='.$obj->rowid.'" class="button buttongen">';
            print '<i class="fa fa-edit"></i> '.$langs->trans("Edit");
            print '</a> ';
            print '<a href="'.$_SERVER['PHP_SELF'].'?action=delete&id='.$obj->rowid.'&token='.newToken().'" class="button buttongen button-delete">';
            print '<i class="fa fa-trash"></i> '.$langs->trans("Delete");
            print '</a>';
            print '</td>';
            
            print '</tr>';
            $i++;
        }
    } else {
        print '<tr><td colspan="6" class="opacitymedium center">'.$langs->trans("NoTemplatesFound").'</td></tr>';
    }
    
    print '</table>';
    $db->free($resql);
} else {
    dol_print_error($db);
}

print '</div>';

print '<br>';

// Add new template button
print '<div class="center">';
print '<a href="pdf_template_edit.php?action=create" class="button buttongen">';
print '<i class="fa fa-plus"></i> '.$langs->trans("CreateNewTemplate");
print '</a>';
print '</div>';

print dol_get_fiche_end();

llxFooter();
$db->close();
