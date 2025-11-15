<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    project_protocols.php
 * \ingroup checks5
 * \brief   List protocols for a project
 */

// Load Dolibarr environment
require '../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/project.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
require_once DOL_DOCUMENT_ROOT.'/projet/class/project.class.php';
require_once './class/protocol.class.php';
require_once './class/template.class.php';

// Load translation files
$langs->loadLangs(array("checks5@checks5", "projects"));

// Get parameters
$id = GETPOST('id', 'int');
$action = GETPOST('action', 'aZ09');
$massaction = GETPOST('massaction', 'alpha');
$toselect = GETPOST('toselect', 'array');
$protocol_order = GETPOST('protocol_order', 'alpha');
$confirm = GETPOST('confirm', 'alpha');

// Security check
$socid = 0;
if ($user->socid > 0) $socid = $user->socid;
$result = restrictedArea($user, 'projet', $id);

// Initialize objects
$object = new Project($db);
$protocol = new Checks5Protocol($db);
$template = new Checks5Template($db);
$form = new Form($db);

// Load project
if ($id > 0) {
    $result = $object->fetch($id);
    if ($result < 0) {
        dol_print_error($db, $object->error);
        exit;
    }
}

/*
 * Actions
 */

// Generate combined report
if ($action == 'generate_report' && !empty($toselect)) {
    require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
    require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
    
    // Get order from hidden field
    $order_string = $protocol_order ? $protocol_order : implode(',', $toselect);
    
    // Build URL
    $url = dol_buildpath('/custom/checks5/protocol_combined_report.php', 1).'?project_id='.$id.'&protocol_ids='.$order_string;
    
    // Add selected files if any
    $selected_files = array();
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'files_') === 0 && is_array($value)) {
            $protocol_id = substr($key, 6); // Remove 'files_' prefix
            $selected_files[$protocol_id] = $value;
        }
    }
    
    if (!empty($selected_files)) {
        $url .= '&files='.urlencode(json_encode($selected_files));
    }
    
    // Redirect to combined report generation
    header("Location: ".$url);
    exit;
}

/*
 * View
 */

$title = $langs->trans("Project").' - '.$langs->trans("Protocols");
$help_url = '';

llxHeader('', $title, $help_url);

// Add jQuery UI for sortable
print '<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>';
print '<link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">';
print '<style>
.sortable-row { cursor: move; }
.sortable-row.ui-sortable-helper { background-color: #f0f0f0; opacity: 0.8; }
.sortable-row:hover { background-color: #f5f5f5; }
.drag-handle { cursor: move; color: #888; font-size: 18px; padding: 0 5px; }
#selected-protocols-area { 
    border: 2px dashed #ccc; 
    padding: 15px; 
    margin: 20px 0; 
    background-color: #fafafa;
    min-height: 100px;
}
#selected-protocols-area h3 {
    margin-top: 0;
    color: #333;
}
.selected-protocol-item {
    background: white;
    border: 1px solid #ddd;
    padding: 10px;
    margin: 5px 0;
    cursor: move;
    border-radius: 3px;
}
.selected-protocol-item:hover {
    background-color: #f0f0f0;
}
.protocol-order-number {
    display: inline-block;
    background: #0066cc;
    color: white;
    width: 25px;
    height: 25px;
    line-height: 25px;
    text-align: center;
    border-radius: 50%;
    margin-right: 10px;
    font-weight: bold;
}
</style>';

$head = project_prepare_head($object);

print dol_get_fiche_head($head, 'checks5protocols', $langs->trans("Project"), -1, 'project');

// Project card
$linkback = '<a href="'.DOL_URL_ROOT.'/projet/list.php?restore_lastsearch_values=1">'.$langs->trans("BackToList").'</a>';

dol_banner_tab($object, 'id', $linkback, 1, 'rowid', 'ref', '');

print '<div class="fichecenter">';
print '<div class="underbanner clearboth"></div>';

print dol_get_fiche_end();

// Actions
print '<div class="tabsAction">';

if ($user->rights->checks5->write) {
    print '<a class="butAction" href="'.DOL_URL_ROOT.'/custom/checks5/protocol_card.php?action=create&fk_project='.$object->id.'">';
    print $langs->trans('NewProtocol');
    print '</a>';
}

print '</div>';

// List protocols
print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'?id='.$id.'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="list">';
print '<input type="hidden" name="id" value="'.$id.'">';

print load_fiche_titre($langs->trans('Protocols'), '', '');

// Build SQL
$sql = "SELECT p.rowid, p.ref, p.fk_template, p.serial_number, p.date_creation, p.status,";
$sql .= " t.label as template_label";
$sql .= " FROM ".MAIN_DB_PREFIX."checks5_protocol as p";
$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_template as t ON p.fk_template = t.rowid";
$sql .= " WHERE p.fk_project = ".((int) $object->id);
$sql .= " ORDER BY p.date_creation DESC";

$resql = $db->query($sql);
if (!$resql) {
    dol_print_error($db);
    exit;
}

$num = $db->num_rows($resql);

print '<div class="div-table-responsive">';
print '<table class="tagtable liste">'."\n";

print '<tr class="liste_titre">';
print '<th class="center"></th>';
print '<th>'.$langs->trans("Ref").'</th>';
print '<th>'.$langs->trans("Template").'</th>';
print '<th>'.$langs->trans("SerialNumber").'</th>';
print '<th class="center">'.$langs->trans("Date").'</th>';
print '<th class="center">'.$langs->trans("Status").'</th>';
print '<th>'.$langs->trans("AttachedFiles").'</th>';
print '<th class="center">'.$langs->trans("Actions").'</th>';
print "</tr>\n";

if ($num > 0) {
    $i = 0;
    while ($i < $num) {
        $obj = $db->fetch_object($resql);
        if (!$obj) {
            break;
        }

        print '<tr class="oddeven">';
        
        // Checkbox for mass action
        print '<td class="center">';
        if ($obj->status > 0) {  // Only validated/locked protocols can be in report
            print '<input type="checkbox" class="checkformerge" name="toselect[]" value="'.$obj->rowid.'">';
        }
        print '</td>';

        // Ref
        print '<td>';
        print '<a href="'.DOL_URL_ROOT.'/custom/checks5/protocol_card.php?id='.$obj->rowid.'">'.$obj->ref.'</a>';
        print '</td>';

        // Template
        print '<td>';
        print $obj->template_label;
        print '</td>';

        // Serial Number
        print '<td>';
        print $obj->serial_number;
        print '</td>';

        // Date Creation
        print '<td class="center">';
        print dol_print_date($db->jdate($obj->date_creation), 'day');
        print '</td>';

        // Status
        print '<td class="center">';
        $status_labels = array(
            0 => $langs->trans('Draft'),
            1 => $langs->trans('Validated'), 
            2 => $langs->trans('Locked')
        );
        $status_label = isset($status_labels[$obj->status]) ? $status_labels[$obj->status] : $obj->status;
        $status_class = '';
        if ($obj->status == 0) $status_class = 'badge badge-status0';
        elseif ($obj->status == 1) $status_class = 'badge badge-status4';
        elseif ($obj->status == 2) $status_class = 'badge badge-status8';
        print '<span class="'.$status_class.'">'.$status_label.'</span>';
        print '</td>';

        // Attached Files
        print '<td>';
        // Get files for this protocol
        $sql_files = "SELECT rowid, filename, filesize, filepath, fk_checkpoint FROM ".MAIN_DB_PREFIX."checks5_protocol_files";
        $sql_files .= " WHERE fk_protocol = ".$obj->rowid;
        $sql_files .= " ORDER BY date_creation";
        $resql_files = $db->query($sql_files);
        
        if ($resql_files && $db->num_rows($resql_files) > 0) {
            $file_count = $db->num_rows($resql_files);
            print '<span class="badge badge-info" title="'.$file_count.' file(s) attached">';
            print '<span class="fa fa-paperclip"></span> '.$file_count;
            print '</span>';
            
            // Show file list with checkboxes
            print '<div style="margin-top: 5px; font-size: 0.9em;">';
            while ($file_obj = $db->fetch_object($resql_files)) {
                $file_ext = strtolower(pathinfo($file_obj->filename, PATHINFO_EXTENSION));
                $is_image = in_array($file_ext, array('jpg', 'jpeg', 'png', 'gif', 'bmp'));
                $is_pdf = ($file_ext == 'pdf');
                
                // Only show checkbox for images and PDFs (can be included in report)
                if ($is_image || $is_pdf) {
                    print '<div style="margin: 2px 0;">';
                    print '<input type="checkbox" class="file-checkbox" name="files_'.$obj->rowid.'[]" value="'.$file_obj->rowid.'" data-protocol="'.$obj->rowid.'">';
                    print ' ';
                    print '<span class="fa fa-'.($is_image ? 'image' : 'file-pdf-o').'"></span> ';
                    print '<a href="'.DOL_URL_ROOT.'/document.php?modulepart=checks5&file=protocols/'.$obj->ref.'/'.$file_obj->filepath.'" target="_blank" title="'.dol_escape_htmltag($file_obj->filename).'">';
                    $display_name = strlen($file_obj->filename) > 25 ? substr($file_obj->filename, 0, 22).'...' : $file_obj->filename;
                    print dol_escape_htmltag($display_name);
                    print '</a>';
                    print ' <span class="opacitymedium">('.dol_print_size($file_obj->filesize).')</span>';
                    print '</div>';
                } else {
                    // Non-includable files (just show as info)
                    print '<div style="margin: 2px 0; opacity: 0.5;">';
                    print '<span class="fa fa-file-o"></span> ';
                    print dol_escape_htmltag($file_obj->filename);
                    print ' <span class="opacitymedium">('.dol_print_size($file_obj->filesize).')</span>';
                    print '</div>';
                }
            }
            print '</div>';
        } else {
            print '<span class="opacitymedium">-</span>';
        }
        print '</td>';

        // Actions
        print '<td class="center">';
        print '<a href="'.DOL_URL_ROOT.'/custom/checks5/protocol_card.php?id='.$obj->rowid.'">';
        print img_picto('', 'eye');
        print '</a>';
        print ' ';
        print '<a href="'.DOL_URL_ROOT.'/custom/checks5/protocol_print.php?id='.$obj->rowid.'" target="_blank">';
        print img_picto($langs->trans('PrintPDF'), 'pdf', 'class="paddingleft"');
        print '</a>';
        print '</td>';

        print "</tr>\n";
        $i++;
    }
    
    // Mass action buttons
    if ($num > 1) {
        print '<tr><td colspan="8" class="center" style="padding: 15px;">';
        print '<button type="submit" name="massaction" value="generate_report" class="button">';
        print '<span class="fa fa-file-pdf-o"></span> '.$langs->trans("GenerateCombinedReport");
        print '</button>';
        print '</td></tr>';
    }
} else {
    print '<tr><td colspan="8"><span class="opacitymedium">'.$langs->trans("NoProtocolsForThisProject").'</span></td></tr>';
}

print '</table>';
print '</div>';
print '</form>';

// Selected protocols area for sorting
print '<div id="selected-protocols-area" style="display:none;">';
print '<h3><span class="fa fa-sort"></span> '.$langs->trans("SelectedProtocolsOrder").'</h3>';
print '<p class="opacitymedium">'.$langs->trans("DragToReorder").'</p>';
print '<div id="sortable-protocols"></div>';
print '<input type="hidden" id="protocol-order-field" name="protocol_order" value="">';
print '<div style="margin-top: 15px;">';
print '<button type="button" id="generate-report-btn" class="button">';
print '<span class="fa fa-file-pdf-o"></span> '.$langs->trans("GenerateCombinedReport");
print '</button>';
print '</div>';
print '</div>';

print '<script>
$(document).ready(function() {
    // Update selected protocols area when checkboxes change
    function updateSelectedProtocols() {
        var selected = [];
        $(".checkformerge:checked").each(function() {
            var row = $(this).closest("tr");
            var id = $(this).val();
            var ref = row.find("td:eq(1)").text().trim();
            var template = row.find("td:eq(2)").text().trim();
            var serial = row.find("td:eq(3)").text().trim();
            
            selected.push({
                id: id,
                ref: ref,
                template: template,
                serial: serial
            });
        });
        
        if (selected.length > 0) {
            $("#selected-protocols-area").show();
            $("#sortable-protocols").empty();
            
            selected.forEach(function(protocol, index) {
                var item = $("<div>")
                    .addClass("selected-protocol-item")
                    .attr("data-id", protocol.id)
                    .html(
                        \'<span class="protocol-order-number">\' + (index + 1) + \'</span>\' +
                        \'<span class="drag-handle">☰</span> \' +
                        \'<strong>\' + protocol.ref + \'</strong> - \' + 
                        protocol.template + 
                        (protocol.serial ? \' (SN: \' + protocol.serial + \')\' : \'\')
                    );
                $("#sortable-protocols").append(item);
            });
            
            // Make sortable
            $("#sortable-protocols").sortable({
                update: function(event, ui) {
                    updateOrderNumbers();
                    updateOrderField();
                }
            });
            
            updateOrderField();
        } else {
            $("#selected-protocols-area").hide();
        }
    }
    
    // Update order numbers after sorting
    function updateOrderNumbers() {
        $("#sortable-protocols .selected-protocol-item").each(function(index) {
            $(this).find(".protocol-order-number").text(index + 1);
        });
    }
    
    // Update hidden field with current order
    function updateOrderField() {
        var order = [];
        $("#sortable-protocols .selected-protocol-item").each(function() {
            order.push($(this).data("id"));
        });
        $("#protocol-order-field").val(order.join(","));
    }
    
    // Listen to checkbox changes
    $(".checkformerge").on("change", updateSelectedProtocols);
    
    // Generate report button
    $("#generate-report-btn").on("click", function() {
        var order = $("#protocol-order-field").val();
        if (order) {
            // Collect selected files
            var selectedFiles = {};
            $(".file-checkbox:checked").each(function() {
                var protocolId = $(this).data("protocol");
                var fileId = $(this).val();
                if (!selectedFiles[protocolId]) {
                    selectedFiles[protocolId] = [];
                }
                selectedFiles[protocolId].push(fileId);
            });
            
            // Build URL with files parameter
            var url = "'.DOL_URL_ROOT.'/custom/checks5/protocol_combined_report.php?project_id='.$id.'&protocol_ids=" + order;
            
            // Add file IDs to URL
            if (Object.keys(selectedFiles).length > 0) {
                url += "&files=" + encodeURIComponent(JSON.stringify(selectedFiles));
            }
            
            window.location.href = url;
        }
    });
    
    // Initial update
    updateSelectedProtocols();
});
</script>';

// End of page
llxFooter();
$db->close();
