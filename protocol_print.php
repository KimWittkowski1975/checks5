<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    htdocs/custom/checks5/protocol_print.php
 * \ingroup checks5
 * \brief   Print handler for protocol PDFs
 */

// Load Dolibarr environment
require '../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT.'/projet/class/project.class.php';

// Load custom classes
dol_include_once('/checks5/class/protocol.class.php');
dol_include_once('/checks5/class/template.class.php');
dol_include_once('/checks5/class/checkpoint.class.php');
dol_include_once('/checks5/class/category.class.php');

// Load translation files
$langs->loadLangs(array("checks5@checks5"));

// Get parameters
$id = GETPOST('id', 'int');
$action = GETPOST('action', 'aZ09');

// Security check
if (!$user->rights->checks5->read) {
    accessforbidden();
}

// Initialize objects
$object = new Checks5Protocol($db);
$template = new Checks5Template($db);
$product = new Product($db);

// Load Protocol
if ($id > 0) {
    $result = $object->fetch($id);
    if ($result < 0) {
        setEventMessages($object->error, $object->errors, 'errors');
        header("Location: protocol_card.php?id=".$id);
        exit;
    }
    
    // Load template
    if ($object->fk_template > 0) {
        $template->fetch($object->fk_template);
        
        // Load product from template
        if ($template->fk_project > 0) {
            $product->fetch($template->fk_project);
        }
    }
} else {
    setEventMessages($langs->trans("ErrorNoProtocolSelected"), null, 'errors');
    header("Location: protocol_list.php");
    exit;
}

// Always generate PDF
generateProtocolPDF($object, $template, $product);

/**
 * Generate Protocol PDF
 */
function generateProtocolPDF($protocol, $template, $product) {
    global $conf, $langs, $db, $user;
    
    // Load TCPDF
    require_once DOL_DOCUMENT_ROOT.'/includes/tecnickcom/tcpdf/tcpdf.php';
    
    // Create PDF
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator('Dolibarr Checks5 Module');
    $pdf->SetAuthor($user->getFullName($langs));
    $pdf->SetTitle('Protocol '.$protocol->ref);
    $pdf->SetSubject('Quality Control Protocol');
    
    // Set default header data
    $pdf->SetHeaderData('', 0, $langs->trans('QualityControlProtocol'), 
        $protocol->ref.' - '.dol_print_date($protocol->date_creation, 'day'));
    
    // Set header and footer fonts
    $pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
    $pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));
    
    // Set default monospaced font
    $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
    
    // Set margins
    $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
    $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
    $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
    
    // Set auto page breaks
    $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
    
    // Set image scale factor
    $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
    
    // Set font
    $pdf->SetFont('helvetica', '', 10);
    
    // Add a page
    $pdf->AddPage();
    
    // Draw protocol content
    drawProtocolContent($pdf, $protocol, $template, $product);
    
    // Create temp directory if not exists
    $upload_dir = $conf->checks5->dir_temp;
    if (!is_dir($upload_dir)) {
        dol_mkdir($upload_dir);
    }
    
    // Generate filename
    $filename = 'protocol_'.$protocol->ref.'_'.dol_print_date(dol_now(), 'dayhourlog').'.pdf';
    $filepath = $upload_dir.'/'.$filename;
    
    // Output PDF
    $pdf->Output($filepath, 'F');
    
    // Send to browser
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="'.$filename.'"');
    header('Content-Length: ' . filesize($filepath));
    readfile($filepath);
    
    // Clean up temp file
    @unlink($filepath);
    exit;
}

/**
 * Draw protocol content on PDF
 */
function drawProtocolContent(&$pdf, $protocol, $template, $product) {
    global $langs, $db;
    
    // Protocol Information
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, $langs->trans('ProtocolInformation'), 0, 1, 'L');
    $pdf->Ln(2);
    
    $pdf->SetFont('helvetica', '', 10);
    
    // Protocol details table
    $html = '<table border="1" cellpadding="4" cellspacing="0" style="width: 100%;">';
    $html .= '<tr>';
    $html .= '<td style="background-color: #f0f0f0; font-weight: bold; width: 30%;">'.$langs->trans('Reference').'</td>';
    $html .= '<td>'.$protocol->ref.'</td>';
    $html .= '</tr>';
    $html .= '<tr>';
    $html .= '<td style="background-color: #f0f0f0; font-weight: bold;">'.$langs->trans('Date').'</td>';
    $html .= '<td>'.dol_print_date($protocol->date_creation, 'day').'</td>';
    $html .= '</tr>';
    $html .= '<tr>';
    $html .= '<td style="background-color: #f0f0f0; font-weight: bold;">'.$langs->trans('SerialNumber').'</td>';
    $html .= '<td>'.$protocol->serial_number.'</td>';
    $html .= '</tr>';
    $html .= '<tr>';
    $html .= '<td style="background-color: #f0f0f0; font-weight: bold;">'.$langs->trans('Status').'</td>';
    $html .= '<td>';
    $status_labels = array(0 => 'Draft', 1 => 'Validated', 2 => 'Locked');
    $html .= $status_labels[$protocol->status];
    $html .= '</td>';
    $html .= '</tr>';
    
    // Template information
    if ($template->id > 0) {
        $html .= '<tr>';
        $html .= '<td style="background-color: #f0f0f0; font-weight: bold;">'.$langs->trans('Template').'</td>';
        $html .= '<td>'.$template->ref.' - '.$template->label.' (v'.$template->version.')</td>';
        $html .= '</tr>';
    }
    
    // Product information
    if ($product->id > 0) {
        $html .= '<tr>';
        $html .= '<td style="background-color: #f0f0f0; font-weight: bold;">'.$langs->trans('Product').'</td>';
        $html .= '<td>'.$product->ref.' - '.$product->label.'</td>';
        $html .= '</tr>';
    }
    
    $html .= '</table>';
    
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Ln(10);
    
    // Checkpoints and Results
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, $langs->trans('CheckpointResults'), 0, 1, 'L');
    $pdf->Ln(2);
    
    // Load checkpoints and answers
    $sql = "SELECT tc.fk_checkpoint, tc.position, c.label, c.description, c.answer_type, cat.label as category_label";
    $sql .= " FROM ".MAIN_DB_PREFIX."checks5_template_checkpoint tc";
    $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_checkpoint c ON c.rowid = tc.fk_checkpoint";
    $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_category cat ON cat.rowid = c.fk_category";
    $sql .= " WHERE tc.fk_template = ".$template->id;
    $sql .= " ORDER BY tc.position, c.label";
    
    $resql = $db->query($sql);
    
    if ($resql) {
        $html = '<table border="1" cellpadding="4" cellspacing="0" style="width: 100%; font-size: 10pt;">';
        $html .= '<thead>';
        $html .= '<tr style="background-color: #e0e0e0;">';
        $html .= '<th style="width: 8%; font-weight: bold; font-size: 10pt;">'.$langs->trans('Pos').'</th>';
        $html .= '<th style="width: 15%; font-weight: bold; font-size: 10pt;">'.$langs->trans('Category').'</th>';
        $html .= '<th style="width: 25%; font-weight: bold; font-size: 10pt;">'.$langs->trans('Checkpoint').'</th>';
        $html .= '<th style="width: 30%; font-weight: bold; font-size: 10pt;">'.$langs->trans('Description').'</th>';
        $html .= '<th style="width: 12%; font-weight: bold; font-size: 10pt;">'.$langs->trans('Answer').'</th>';
        $html .= '<th style="width: 10%; font-weight: bold; font-size: 10pt;">'.$langs->trans('Result').'</th>';
        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody style="font-size: 10pt;">';
        
        $current_category = '';
        while ($obj = $db->fetch_object($resql)) {
            // Get answer for this checkpoint from protocol object answers array
            $answer = '';
            $comments = '';
            $result_indicator = '';
            
            // Use the answers already loaded by protocol->fetch()
            if (isset($protocol->answers[$obj->fk_checkpoint])) {
                $answer = $protocol->answers[$obj->fk_checkpoint]['answer'];
                $comments = $protocol->answers[$obj->fk_checkpoint]['comments'];
            }
            
            // Determine result indicator
            if ($obj->answer_type == 'text') {
                $result_indicator = !empty($answer) ? '✓' : '—';
            } else {
                // Check if this answer is marked as pass in predefined answers
                if (!empty($answer)) {
                    $sql_check = "SELECT is_pass FROM ".MAIN_DB_PREFIX."checks5_checkpoint_answer";
                    $sql_check .= " WHERE fk_checkpoint = ".(int)$obj->fk_checkpoint." AND answer_value = '".$db->escape($answer)."'";
                    $resql_check = $db->query($sql_check);
                    
                    if ($resql_check && $db->num_rows($resql_check) > 0) {
                        $obj_check = $db->fetch_object($resql_check);
                        $result_indicator = $obj_check->is_pass ? '✓' : '✗';
                    } else {
                        // Fallback for generic answers
                        if (in_array(strtoupper($answer), array('PASS', 'OK', 'YES', 'JA', 'GOOD'))) {
                            $result_indicator = '✓';
                        } elseif (in_array(strtoupper($answer), array('FAIL', 'NOK', 'NO', 'NEIN', 'BAD'))) {
                            $result_indicator = '✗';
                        } else {
                            $result_indicator = '○';
                        }
                    }
                } else {
                    $result_indicator = '—';
                }
            }
            
            $html .= '<tr>';
            $html .= '<td style="width: 8%; text-align: center; font-size: 10pt;">'.$obj->position.'</td>';
            $html .= '<td style="width: 15%; font-size: 10pt;">'.$obj->category_label.'</td>';
            $html .= '<td style="width: 25%; font-size: 10pt;">'.$obj->label.'</td>';
            $html .= '<td style="width: 30%; font-size: 10pt;">'.nl2br($obj->description).'</td>';
            $html .= '<td style="width: 12%; font-size: 10pt;">'.$answer;
            if (!empty($comments)) {
                $html .= '<br><small style="font-size: 8pt;"><i>'.$comments.'</i></small>';
            }
            $html .= '</td>';
            $html .= '<td style="width: 10%; text-align: center; font-size: 12pt;">'.$result_indicator.'</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody>';
        $html .= '</table>';
        
        $pdf->writeHTML($html, true, false, true, false, '');
    } else {
        $pdf->Cell(0, 10, 'Error loading checkpoints: '.$db->lasterror(), 0, 1, 'L');
    }
    
    // Signature Section
    $pdf->Ln(10);
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 10, $GLOBALS['langs']->trans('Signature'), 0, 1, 'L');
    $pdf->Ln(2);
    
    if (!empty($protocol->signature_name) && !empty($protocol->signature_date)) {
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 5, $GLOBALS['langs']->trans('SignedBy').': '.$protocol->signature_name, 0, 1, 'L');
        $pdf->Cell(0, 5, $GLOBALS['langs']->trans('SignedOn').': '.dol_print_date($protocol->signature_date, 'dayhour'), 0, 1, 'L');
        
        // Display signature image if available
        if (!empty($protocol->signature_data)) {
            $pdf->Ln(5);
            $signature_img = base64_decode($protocol->signature_data);
            
            // Create temporary file for signature
            $tmpdir = $GLOBALS['conf']->checks5->dir_temp;
            if (!is_dir($tmpdir)) {
                dol_mkdir($tmpdir);
            }
            $tmpfile = $tmpdir . '/signature_' . $protocol->id . '.png';
            file_put_contents($tmpfile, $signature_img);
            
            // Add signature image to PDF (max width 80mm, max height 30mm)
            if (file_exists($tmpfile)) {
                $pdf->Image($tmpfile, 10, $pdf->getY(), 80, 0, 'PNG');
                // Clean up temp file
                @unlink($tmpfile);
            }
        }
    } else {
        $pdf->SetFont('helvetica', '', 10);
        $pdf->MultiCell(0, 5, $GLOBALS['langs']->trans('NoSignatureProvided'), 0, 'L');
    }
    
    // Footer information
    $pdf->Ln(10);
    $pdf->SetFont('helvetica', '', 8);
    $pdf->Cell(0, 5, 'Generated by Dolibarr Checks5 Module on '.dol_print_date(dol_now(), 'dayhour'), 0, 1, 'L');
    $pdf->Cell(0, 5, 'User: '.$GLOBALS['user']->getFullName($GLOBALS['langs']), 0, 1, 'L');
}
?>
