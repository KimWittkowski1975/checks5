<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    admin/pdf_template_edit.php
 * \ingroup checks5
 * \brief   Create/Edit PDF template for protocols
 */

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../../main.inc.php")) {
    $res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
    $res = @include "../../../main.inc.php";
}
if (!$res) {
    die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once '../lib/checks5.lib.php';

global $langs, $user, $db;

$langs->loadLangs(array("admin", "checks5@checks5"));

if (!$user->admin) {
    accessforbidden();
}

$action = GETPOST('action', 'aZ09');
$id = GETPOST('id', 'int');

// Available fields
$available_header_fields = array(
    'company.logo' => 'Company Logo',
    'company.name' => 'Company Name',
    'company.address' => 'Address',
    'company.zip' => 'ZIP Code',
    'company.town' => 'City',
    'company.phone' => 'Phone',
    'company.email' => 'Email'
);

$available_table_fields = array(
    'checkpoint.category' => 'Category',
    'checkpoint.ref' => 'Checkpoint Reference',
    'checkpoint.label' => 'Checkpoint Label',
    'checkpoint.question' => 'Question',
    'checkpoint.answer' => 'Answer',
    'checkpoint.status' => 'Status',
    'checkpoint.comments' => 'Comments',
    'checkpoint.required' => 'Required'
);

// Load template if editing
$template = null;
if ($id > 0) {
    $sql = "SELECT * FROM ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates WHERE rowid = ".((int) $id);
    $resql = $db->query($sql);
    if ($resql && $db->num_rows($resql)) {
        $template = $db->fetch_object($resql);
    }
    $db->free($resql);
}

/*
 * Actions
 */

if ($action == 'save') {
    $name = GETPOST('name', 'alpha');
    $description = GETPOST('description', 'restricthtml');
    $page_format = GETPOST('page_format', 'alpha');
    $page_orientation = GETPOST('page_orientation', 'alpha');
    
    // Header configuration
    $header_enabled = GETPOST('header_enabled', 'int') ? 1 : 0;
    $header_position = GETPOST('header_position', 'alpha');
    $header_fields = GETPOST('header_fields', 'array');
    $header_height = GETPOST('header_height', 'int');
    
    // Table configuration - NEW FORMAT with order, min/max widths
    $columns_data = GETPOST('columns', 'array');
    
    // Table configuration - NEW FORMAT with order, min/max widths
    $columns_data = GETPOST('columns', 'array');
    $row_height = GETPOST('row_height', 'int');
    if (empty($row_height) || $row_height < 10) $row_height = 15;
    
    // Build columns JSON with full configuration
    $columns = array();
    if (is_array($columns_data)) {
        foreach ($columns_data as $col_data) {
            if (empty($col_data['field'])) continue;
            
            $columns[] = array(
                'field' => $col_data['field'],
                'label' => !empty($col_data['label']) ? $col_data['label'] : $available_table_fields[$col_data['field']],
                'width' => !empty($col_data['width']) ? floatval($col_data['width']) : 30,
                'min_width' => !empty($col_data['min_width']) ? floatval($col_data['min_width']) : 15,
                'max_width' => !empty($col_data['max_width']) ? floatval($col_data['max_width']) : 100,
                'order' => !empty($col_data['order']) ? intval($col_data['order']) : 999
            );
        }
    }
    
    if ($id > 0) {
        // Update
        $sql = "UPDATE ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates SET";
        $sql .= " name = '".$db->escape($name)."',";
        $sql .= " description = '".$db->escape($description)."',";
        $sql .= " page_format = '".$db->escape($page_format)."',";
        $sql .= " page_orientation = '".$db->escape($page_orientation)."',";
        $sql .= " header_enabled = ".$header_enabled.",";
        $sql .= " header_position = '".$db->escape($header_position)."',";
        $sql .= " header_fields = '".$db->escape(json_encode($header_fields))."',";
        $sql .= " header_height = ".$header_height.",";
        $sql .= " table_columns = '".$db->escape(json_encode($columns))."',";
        $sql .= " row_height = ".$row_height.",";
        $sql .= " fk_user_modif = ".$user->id;
        $sql .= " WHERE rowid = ".$id;
    } else {
        // Insert
        $sql = "INSERT INTO ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates (";
        $sql .= " entity, name, description, page_format, page_orientation,";
        $sql .= " header_enabled, header_position, header_fields, header_height,";
        $sql .= " table_columns, row_height, date_creation, fk_user_creat";
        $sql .= ") VALUES (";
        $sql .= " ".$conf->entity.",";
        $sql .= " '".$db->escape($name)."',";
        $sql .= " '".$db->escape($description)."',";
        $sql .= " '".$db->escape($page_format)."',";
        $sql .= " '".$db->escape($page_orientation)."',";
        $sql .= " ".$header_enabled.",";
        $sql .= " '".$db->escape($header_position)."',";
        $sql .= " '".$db->escape(json_encode($header_fields))."',";
        $sql .= " ".$header_height.",";
        $sql .= " '".$db->escape(json_encode($columns))."',";
        $sql .= " ".$row_height.",";
        $sql .= " NOW(),";
        $sql .= " ".$user->id;
        $sql .= ")";
    }
    
    if ($db->query($sql)) {
        setEventMessages($langs->trans("RecordSaved"), null, 'mesgs');
        header("Location: pdf_templates.php");
        exit;
    } else {
        setEventMessages($db->lasterror(), null, 'errors');
    }
}

/*
 * View
 */

$page_name = $id > 0 ? "EditTemplate" : "NewTemplate";

// Include jQuery UI for sortable
$morejs = array();
$morejs[] = '/includes/jquery/js/jquery-ui.min.js';
$morejs[] = '/custom/checks5/js/table_column_configurator.js';
$morecss = array();
$morecss[] = '/includes/jquery/css/base/jquery-ui.min.css';

llxHeader('', $langs->trans($page_name), '', '', 0, 0, $morejs, $morecss);

$head = checks5AdminPrepareHead();
print dol_get_fiche_head($head, 'pdftemplates', $langs->trans("Checks5Setup"), -1, 'check');

print '<form method="POST" action="'.$_SERVER['PHP_SELF'].($id > 0 ? '?id='.$id : '').'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="save">';
if ($id > 0) print '<input type="hidden" name="id" value="'.$id.'">';

print '<table class="border centpercent">';

// Template name
print '<tr><td class="titlefieldcreate fieldrequired">'.$langs->trans("Name").'</td>';
print '<td><input type="text" name="name" class="flat minwidth300" value="'.($template ? $template->name : '').'" required></td></tr>';

// Description
print '<tr><td>'.$langs->trans("Description").'</td>';
print '<td><textarea name="description" class="flat minwidth300" rows="3">'.($template ? $template->description : '').'</textarea></td></tr>';

// Page format
print '<tr><td>'.$langs->trans("PageFormat").'</td>';
print '<td><select name="page_format" class="flat">';
$formats = array('A4', 'A3', 'Letter');
foreach ($formats as $format) {
    $selected = ($template && $template->page_format == $format) ? ' selected' : '';
    print '<option value="'.$format.'"'.$selected.'>'.$format.'</option>';
}
print '</select></td></tr>';

// Page orientation
print '<tr><td>'.$langs->trans("Orientation").'</td>';
print '<td><select name="page_orientation" class="flat">';
$orientations = array('portrait' => 'Portrait', 'landscape' => 'Landscape');
foreach ($orientations as $key => $label) {
    $selected = ($template && $template->page_orientation == $key) ? ' selected' : '';
    print '<option value="'.$key.'"'.$selected.'>'.$label.'</option>';
}
print '</select></td></tr>';

print '</table>';

// === HEADER CONFIGURATION ===
print '<br><h3>'.$langs->trans("CompanyHeader").'</h3>';
print '<table class="border centpercent">';

// Enable header
$header_enabled = $template ? $template->header_enabled : 0;
print '<tr><td class="titlefieldcreate">'.$langs->trans("EnableHeader").'</td>';
print '<td><input type="checkbox" name="header_enabled" value="1"'.($header_enabled ? ' checked' : '').'></td></tr>';

// Header position
print '<tr><td>'.$langs->trans("HeaderPosition").'</td>';
print '<td><select name="header_position" class="flat">';
$positions = array('top' => 'Top', 'bottom' => 'Bottom');
$current_position = $template ? $template->header_position : 'top';
foreach ($positions as $key => $label) {
    print '<option value="'.$key.'"'.($current_position == $key ? ' selected' : '').'>'.$label.'</option>';
}
print '</select></td></tr>';

// Header height
$header_height = $template ? $template->header_height : 30;
print '<tr><td>'.$langs->trans("HeaderHeight").' (mm)</td>';
print '<td><input type="number" name="header_height" class="flat" value="'.$header_height.'" min="10" max="100" step="5"></td></tr>';

// Header fields
print '<tr><td class="tdtop">'.$langs->trans("HeaderFields").'</td>';
print '<td>';
$current_fields = $template && $template->header_fields ? json_decode($template->header_fields, true) : array();
foreach ($available_header_fields as $field => $label) {
    $checked = in_array($field, $current_fields) ? ' checked' : '';
    print '<div><label><input type="checkbox" name="header_fields[]" value="'.$field.'"'.$checked.'> '.$label.'</label></div>';
}
print '</td></tr>';

print '</table>';

// === TABLE CONFIGURATION ===
print '<br><h3>'.$langs->trans("ProductTable").'</h3>';

// Load current columns
$current_columns = $template && $template->table_columns ? json_decode($template->table_columns, true) : array();

print '<div class="info">';
print 'Drag ☰ to reorder columns. Configure min/max widths for responsive layout.';
print '</div>';

print '<table class="border centpercent">';

// Row Height
$row_height = $template ? $template->row_height : 15;
print '<tr><td class="titlefieldcreate">'.$langs->trans("RowHeight").' (mm)</td>';
print '<td><input type="number" name="row_height" class="flat" value="'.$row_height.'" min="10" max="50" step="1"> ';
print '<span class="opacitymedium">Height of each product row (affects image size)</span>';
print '</td></tr>';

// Available Width for Preview
print '<tr><td class="titlefieldcreate">'.$langs->trans("AvailableWidth").' (mm)</td>';
print '<td><input type="number" id="available_width" class="flat" value="180" min="50" max="250" step="5"> ';
print '<button type="button" class="button button-sm" onclick="calculateWidthPreview()">Calculate Preview</button>';
print '</td></tr>';
print '</table>';

print '<br>';

// Column configuration table
print '<table id="column-config-table" class="noborder centpercent">';
print '<thead><tr class="liste_titre">';
print '<th width="30">☰</th>';
print '<th>Field</th>';
print '<th>Label</th>';
print '<th width="80">Desired<br>Width (mm)</th>';
print '<th width="80">Min<br>Width (mm)</th>';
print '<th width="80">Max<br>Width (mm)</th>';
print '<th width="30" style="display:none;">Order</th>';
print '<th width="50">Action</th>';
print '</tr></thead>';
print '<tbody>';

// Render existing columns
if (is_array($current_columns) && !empty($current_columns)) {
    $order = 0;
    foreach ($current_columns as $col) {
        $field = $col['field'];
        $label = isset($col['label']) ? $col['label'] : (isset($available_table_fields[$field]) ? $available_table_fields[$field] : $field);
        $width = isset($col['width']) ? $col['width'] : 30;
        $min_width = isset($col['min_width']) ? $col['min_width'] : 15;
        $max_width = isset($col['max_width']) ? $col['max_width'] : 100;
        
        print '<tr data-field="'.$field.'">';
        print '<td><span class="drag-handle" style="cursor:move;">☰</span></td>';
        print '<td>'.(isset($available_table_fields[$field]) ? $available_table_fields[$field] : $field);
        print '<input type="hidden" name="columns['.$order.'][field]" value="'.$field.'"></td>';
        print '<td><input type="text" name="columns['.$order.'][label]" class="flat minwidth200" value="'.$label.'" placeholder="'.$label.'"></td>';
        print '<td><input type="number" name="columns['.$order.'][width]" class="flat width75" value="'.$width.'" min="10" max="200" step="5"></td>';
        print '<td><input type="number" name="columns['.$order.'][min_width]" class="flat width75" value="'.$min_width.'" min="5" max="100" step="5"></td>';
        print '<td><input type="number" name="columns['.$order.'][max_width]" class="flat width75" value="'.$max_width.'" min="10" max="200" step="5"></td>';
        print '<td><input type="hidden" name="columns['.$order.'][order]" class="column-order" value="'.$order.'"></td>';
        print '<td><button type="button" class="button button-delete" onclick="removeColumn(this)">✕</button></td>';
        print '</tr>';
        $order++;
    }
}

print '</tbody>';
print '</table>';

// Add column selector
print '<br>';
print '<div class="center">';
print '<select id="field-selector" class="flat">';
print '<option value="">-- Add Column --</option>';
foreach ($available_table_fields as $field => $label) {
    print '<option value="'.$field.'">'.$label.'</option>';
}
print '</select> ';
print '<button type="button" class="button" onclick="addColumnFromSelector()">Add Column</button>';
print '</div>';

// Width preview
print '<br><div id="width-preview" class="info"></div>';

// JavaScript for adding columns
print '<script type="text/javascript">';
print '$(document).ready(function() {';
print '  console.log("Table configurator loaded");';
print '  console.log("jQuery version:", $.fn.jquery);';
print '  console.log("jQuery UI:", typeof $.ui);';
print '  console.log("addColumn function:", typeof window.addColumn);';
print '});';
print '';
print 'function addColumnFromSelector() {';
print '  console.log("addColumnFromSelector called");';
print '  var select = document.getElementById("field-selector");';
print '  if (!select) {';
print '    console.error("field-selector not found");';
print '    return;';
print '  }';
print '  var field = select.value;';
print '  if (!field) {';
print '    console.warn("No field selected");';
print '    return;';
print '  }';
print '  var label = select.options[select.selectedIndex].text;';
print '  console.log("Adding column:", field, label);';
print '  if (typeof window.addColumn === "function") {';
print '    window.addColumn(field, label, 30, 15, 100);';
print '    select.selectedIndex = 0;';
print '  } else {';
print '    console.error("addColumn function not available");';
print '    alert("Error: addColumn function not loaded. Please refresh the page.");';
print '  }';
print '}';
print '</script>';

print '<br>';

// Action buttons
print '<div class="center">';
print '<input type="submit" class="button button-save" value="'.$langs->trans("Save").'">';
print ' &nbsp; ';
print '<a class="button button-cancel" href="table_templates.php">'.$langs->trans("Cancel").'</a>';
print '</div>';

print '</form>';

print dol_get_fiche_end();

llxFooter();
$db->close();
