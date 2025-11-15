<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    protocol_combined_report.php
 * \ingroup checks5
 * \brief   Generate combined PDF report from multiple protocols
 */

// Load Dolibarr environment
require '../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/date.lib.php';
require_once DOL_DOCUMENT_ROOT.'/projet/class/project.class.php';
require_once './class/protocol.class.php';
require_once './class/template.class.php';
require_once './class/checkpoint.class.php';

// Load translation files
$langs->loadLangs(array("checks5@checks5", "projects"));

// Get parameters
$project_id = GETPOST('project_id', 'int');
$protocol_ids_string = GETPOST('protocol_ids', 'alpha');

// Parse selected files from URL parameters (format: pf_PROTOCOLID_FILEID=1)
$selected_files = array();
foreach ($_GET as $key => $value) {
    if (strpos($key, 'pf_') === 0 && $value == '1') {
        // Extract protocol_id and file_id from key (e.g., pf_9_123 -> protocol 9, file 123)
        $parts = explode('_', substr($key, 3)); // Remove 'pf_' prefix
        if (count($parts) == 2) {
            $protocol_id = (int)$parts[0];
            $file_id = (int)$parts[1];
            if (!isset($selected_files[$protocol_id])) {
                $selected_files[$protocol_id] = array();
            }
            $selected_files[$protocol_id][] = $file_id;
        }
    }
}

// Security check
$socid = 0;
if ($user->socid > 0) $socid = $user->socid;
$result = restrictedArea($user, 'projet', $project_id);

// Validate parameters
if (!$project_id || !$protocol_ids_string) {
    accessforbidden('Missing required parameters');
    exit;
}

// Parse protocol IDs
$protocol_ids = array_map('intval', explode(',', $protocol_ids_string));
if (empty($protocol_ids)) {
    accessforbidden('No protocols selected');
    exit;
}

// Load project
$project = new Project($db);
$result = $project->fetch($project_id);
if ($result <= 0) {
    dol_print_error($db, $project->error);
    exit;
}

// Load all protocols in the specified order
$protocols = array();
foreach ($protocol_ids as $protocol_id) {
    $protocol = new Checks5Protocol($db);
    $result = $protocol->fetch($protocol_id);
    if ($result > 0 && $protocol->fk_project == $project_id) {
        // Load template
        $template = new Checks5Template($db);
        $template->fetch($protocol->fk_template);
        $protocol->template = $template;
        
        // Load checkpoints with answers from template
        $sql = "SELECT tc.fk_checkpoint, tc.position, c.label, c.description, c.answer_type,";
        $sql .= " c.allow_multiple_selection, c.allow_file_upload, c.is_stopper, c.field_type,";
        $sql .= " pa.answer_value, pa.rowid as answer_id, cat.label as category_label";
        $sql .= " FROM ".MAIN_DB_PREFIX."checks5_template_checkpoint as tc";
        $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_checkpoint as c ON c.rowid = tc.fk_checkpoint";
        $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_category as cat ON cat.rowid = c.fk_category";
        $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."checks5_protocol_answer as pa ON pa.fk_checkpoint = tc.fk_checkpoint AND pa.fk_protocol = ".((int) $protocol_id);
        $sql .= " WHERE tc.fk_template = ".((int) $protocol->fk_template);
        $sql .= " ORDER BY tc.position, c.label";
        
        $resql = $db->query($sql);
        if ($resql) {
            $protocol->checkpoint_details = array();
            while ($obj = $db->fetch_object($resql)) {
                $protocol->checkpoint_details[] = $obj;
            }
        }
        
        $protocols[] = $protocol;
    }
}

if (empty($protocols)) {
    accessforbidden('No valid protocols found');
    exit;
}

// Generate PDF
// Load TCPDF first (TCPDI extends TCPDF)
require_once DOL_DOCUMENT_ROOT.'/includes/tecnickcom/tcpdf/tcpdf.php';
require_once DOL_DOCUMENT_ROOT.'/includes/tcpdi/tcpdi.php';

// Create new PDF document using TCPDI (supports PDF import)
$pdf = new TCPDI(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Dolibarr Checks5 Module');
$pdf->SetAuthor($user->getFullName($langs));
$pdf->SetTitle($langs->trans('CombinedProtocolReport').' - '.$project->ref);
$pdf->SetSubject($langs->trans('CombinedProtocolReport'));

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Set margins
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(TRUE, 15);

// Set font
$pdf->SetFont('helvetica', '', 10);

// Add first page
$pdf->AddPage();

// Title page
$pdf->SetFont('helvetica', 'B', 20);
$pdf->Cell(0, 10, $langs->trans('CombinedProtocolReport'), 0, 1, 'C');
$pdf->Ln(5);

$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(0, 8, $langs->trans('Project').': '.$project->ref.' - '.$project->title, 0, 1, 'C');
$pdf->Ln(3);

$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, $langs->trans('Date').': '.dol_print_date(dol_now(), 'daytext'), 0, 1, 'C');
$pdf->Cell(0, 6, $langs->trans('GeneratedBy').': '.$user->getFullName($langs), 0, 1, 'C');
$pdf->Cell(0, 6, $langs->trans('NumberOfProtocols').': '.count($protocols), 0, 1, 'C');

$pdf->Ln(10);

// Table of contents
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 8, $langs->trans('TableOfContents'), 0, 1);
$pdf->Ln(2);

$pdf->SetFont('helvetica', '', 10);
foreach ($protocols as $index => $protocol) {
    $pdf->Cell(10, 6, ($index + 1).'.', 0, 0);
    $pdf->Cell(0, 6, $protocol->ref.' - '.$protocol->template->label, 0, 1);
}

// Process each protocol
foreach ($protocols as $index => $protocol) {
    // Add new page for each protocol
    $pdf->AddPage();
    
    // Protocol header
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, ($index + 1).'. '.$protocol->ref, 0, 1);
    $pdf->Ln(2);
    
    // Protocol info
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(50, 6, $langs->trans('Template').': ', 0, 0);
    $pdf->SetFont('helvetica', '', 11);
    $pdf->Cell(0, 6, $protocol->template->label, 0, 1);
    
    if ($protocol->serial_number) {
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(50, 6, $langs->trans('SerialNumber').': ', 0, 0);
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(0, 6, $protocol->serial_number, 0, 1);
    }
    
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(50, 6, $langs->trans('Date').': ', 0, 0);
    $pdf->SetFont('helvetica', '', 11);
    $pdf->Cell(0, 6, dol_print_date($protocol->date_creation, 'day'), 0, 1);
    
    // Status
    $status_labels = array(
        0 => $langs->trans('Draft'),
        1 => $langs->trans('Validated'),
        2 => $langs->trans('Locked')
    );
    $status_label = isset($status_labels[$protocol->status]) ? $status_labels[$protocol->status] : $protocol->status;
    
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(50, 6, $langs->trans('Status').': ', 0, 0);
    $pdf->SetFont('helvetica', '', 11);
    $pdf->Cell(0, 6, $status_label, 0, 1);
    
    $pdf->Ln(5);
    
    // Checkpoints table
    if (!empty($protocol->checkpoint_details)) {
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetFillColor(230, 230, 230);
        
        // Table header
        $pdf->Cell(10, 7, '#', 1, 0, 'C', true);
        $pdf->Cell(80, 7, $langs->trans('Checkpoint'), 1, 0, 'L', true);
        $pdf->Cell(50, 7, $langs->trans('Answer'), 1, 0, 'C', true);
        $pdf->Cell(40, 7, $langs->trans('Category'), 1, 1, 'C', true);
        
        $pdf->SetFont('helvetica', '', 9);
        $pdf->SetFillColor(255, 255, 255);
        
        foreach ($protocol->checkpoint_details as $checkpoint) {
            // Mark stoppers with special formatting
            if ($checkpoint->is_stopper) {
                $pdf->SetFillColor(255, 240, 240); // Light red background
            } else {
                $pdf->SetFillColor(255, 255, 255); // White background
            }
            
            $checkpoint_text = $checkpoint->label;
            if ($checkpoint->is_stopper) {
                $checkpoint_text = '⚠️ ' . $checkpoint_text;
            }
            if ($checkpoint->description) {
                $checkpoint_text .= "\n".substr($checkpoint->description, 0, 100);
            }
            
            // Format answer based on type and field_type
            $answer_text = '';
            if (!empty($checkpoint->answer_value)) {
                // Handle large textarea
                if ($checkpoint->field_type == 'textarea') {
                    $answer_text = substr($checkpoint->answer_value, 0, 200);
                    if (strlen($checkpoint->answer_value) > 200) {
                        $answer_text .= '...';
                    }
                }
                // Handle multi-select
                elseif ($checkpoint->allow_multiple_selection) {
                    $answer_text = str_replace(',', ', ', $checkpoint->answer_value);
                }
                // Standard answer types
                else {
                    switch ($checkpoint->answer_type) {
                        case 'boolean':
                            if ($checkpoint->answer_value == 'yes') {
                                $answer_text = $langs->trans('Yes');
                            } elseif ($checkpoint->answer_value == 'no') {
                                $answer_text = $langs->trans('No');
                            } else {
                                $answer_text = $checkpoint->answer_value;
                            }
                            break;
                        case 'text':
                        case 'select':
                        case 'number':
                            $answer_text = $checkpoint->answer_value;
                            break;
                        case 'date':
                            if ($checkpoint->answer_value) {
                                $timestamp = strtotime($checkpoint->answer_value);
                                if ($timestamp) {
                                    $answer_text = dol_print_date($timestamp, 'day');
                                } else {
                                    $answer_text = $checkpoint->answer_value;
                                }
                            }
                            break;
                        default:
                            $answer_text = $checkpoint->answer_value;
                    }
                }
            } else {
                $answer_text = $langs->trans('NA');
            }
            
            // Calculate row height based on content
            $checkpoint_height = max($pdf->getStringHeight(80, $checkpoint_text), 7);
            $answer_height = max($pdf->getStringHeight(50, $answer_text), 7);
            $category_height = max($pdf->getStringHeight(40, $checkpoint->category_label ?: ''), 7);
            $row_height = max($checkpoint_height, $answer_height, $category_height);
            
            // Draw cells
            $y = $pdf->GetY();
            $pdf->Cell(10, $row_height, $checkpoint->position, 1, 0, 'C', true);
            $pdf->MultiCell(80, $row_height, $checkpoint_text, 1, 'L', true, 0);
            $pdf->MultiCell(50, $row_height, $answer_text, 1, 'C', true, 0);
            $pdf->MultiCell(40, $row_height, $checkpoint->category_label ?: '', 1, 'L', true, 1);
        }
    } else {
        $pdf->SetFont('helvetica', 'I', 10);
        $pdf->Cell(0, 7, $langs->trans('NoCheckpointsInTemplate'), 0, 1, 'C');
    }
    
    $pdf->Ln(10);
    
    // Attached files section (if files were selected for this protocol)
    if (isset($selected_files[$protocol->rowid]) && !empty($selected_files[$protocol->rowid])) {
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 6, $langs->trans('AttachedFiles'), 0, 1);
        $pdf->Ln(3);
        
        foreach ($selected_files[$protocol->rowid] as $file_id) {
            // Get file info from database
            $sql_file = "SELECT filename, filesize, filepath FROM ".MAIN_DB_PREFIX."checks5_protocol_files";
            $sql_file .= " WHERE rowid = ".((int) $file_id);
            $resql_file = $db->query($sql_file);
            
            if ($resql_file && $db->num_rows($resql_file) > 0) {
                $file_obj = $db->fetch_object($resql_file);
                $file_path = DOL_DATA_ROOT.'/checks5/protocols/'.$protocol->ref.'/'.$file_obj->filepath;
                
                if (file_exists($file_path)) {
                    $file_ext = strtolower(pathinfo($file_obj->filename, PATHINFO_EXTENSION));
                    $is_image = in_array($file_ext, array('jpg', 'jpeg', 'png', 'gif', 'bmp'));
                    $is_pdf = ($file_ext == 'pdf');
                    
                    // Add filename
                    $pdf->SetFont('helvetica', 'B', 10);
                    $pdf->Cell(0, 6, '📎 '.$file_obj->filename, 0, 1);
                    $pdf->Ln(2);
                    
                    // Embed image files directly
                    if ($is_image) {
                        // Get image dimensions
                        list($orig_width, $orig_height) = getimagesize($file_path);
                        
                        // Calculate scaled dimensions (max width: 170mm, max height: 200mm)
                        $max_width = 170;
                        $max_height = 200;
                        $scale = min($max_width / $orig_width, $max_height / $orig_height, 1);
                        $width = $orig_width * $scale;
                        $height = $orig_height * $scale;
                        
                        // Check if we need a new page
                        if ($pdf->GetY() + $height > 270) {
                            $pdf->AddPage();
                        }
                        
                        // Add image
                        $pdf->Image($file_path, $pdf->GetX() + 10, $pdf->GetY(), $width, $height, '', '', '', false, 300, '', false, false, 0);
                        $pdf->Ln($height + 5);
                    }
                    // Embed PDF files as pages
                    elseif ($is_pdf) {
                        // Use TCPDI to import PDF pages
                        try {
                            $pageCount = $pdf->setSourceFile($file_path);
                            
                            $pdf->SetFont('helvetica', 'I', 9);
                            $pdf->Cell(0, 6, 'Importing '.$pageCount.' page(s) from PDF...', 0, 1);
                            $pdf->Ln(3);
                            
                            // Import each page
                            for ($page_no = 1; $page_no <= $pageCount; $page_no++) {
                                $pdf->AddPage();
                                
                                // Import page as template
                                $tplIdx = $pdf->importPage($page_no);
                                
                                // Use template (full page width, positioned at top)
                                $pdf->useTemplate($tplIdx, 10, 10, 190);
                                
                                // Add footer with file info
                                $pdf->SetY(-15);
                                $pdf->SetFont('helvetica', 'I', 8);
                                $pdf->Cell(0, 5, $file_obj->filename.' - Page '.$page_no.'/'.$pageCount, 0, 0, 'C');
                            }
                        } catch (Exception $e) {
                            // If PDF import fails, show error message
                            $pdf->SetFont('helvetica', 'I', 9);
                            $pdf->Cell(0, 6, 'Error importing PDF: '.$e->getMessage(), 0, 1);
                            dol_syslog("Checks5 - PDF import error: ".$e->getMessage(), LOG_WARNING);
                        }
                    } else {
                        // For other file types, just show info
                        $pdf->SetFont('helvetica', 'I', 9);
                        $pdf->Cell(0, 6, 'File type not supported for embedding: '.$file_ext, 0, 1);
                    }
                    
                    $pdf->Ln(5);
                }
            }
        }
    }
    
    $pdf->Ln(10);
    
    // Signature section
    if ($protocol->signature_name) {
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 6, $langs->trans('Signature'), 0, 1);
        $pdf->Ln(2);
        
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(50, 6, $langs->trans('SignedBy').': ', 0, 0);
        $pdf->Cell(0, 6, $protocol->signature_name, 0, 1);
        
        if ($protocol->signature_date) {
            $pdf->Cell(50, 6, $langs->trans('SignatureDate').': ', 0, 0);
            // Convert timestamp to readable date
            $signature_timestamp = is_numeric($protocol->signature_date) ? $protocol->signature_date : strtotime($protocol->signature_date);
            $pdf->Cell(0, 6, dol_print_date($signature_timestamp, 'dayhour'), 0, 1);
        }
        
        // Signature image if available
        if ($protocol->signature_data) {
            $pdf->Ln(3);
            // Decode base64 signature
            $signature_img = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $protocol->signature_data));
            $signature_file = tempnam(sys_get_temp_dir(), 'sig');
            file_put_contents($signature_file, $signature_img);
            
            $pdf->Image($signature_file, $pdf->GetX(), $pdf->GetY(), 60, 0, '', '', '', false, 300, '', false, false, 1);
            unlink($signature_file);
        }
    }
    
    $pdf->Ln(10);
    
    // Page footer with protocol number
    $pdf->SetY(-15);
    $pdf->SetFont('helvetica', 'I', 8);
    $pdf->Cell(0, 5, $langs->trans('Protocol').' '.($index + 1).' / '.count($protocols).' - '.$protocol->ref, 0, 0, 'C');
}

// Summary page
$pdf->AddPage();
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, $langs->trans('Summary'), 0, 1);
$pdf->Ln(5);

$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, $langs->trans('TotalProtocols').': '.count($protocols), 0, 1);
$pdf->Ln(3);

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, $langs->trans('ProtocolList').':', 0, 1);
$pdf->SetFont('helvetica', '', 10);

foreach ($protocols as $index => $protocol) {
    $pdf->Cell(10, 6, ($index + 1).'.', 0, 0);
    $pdf->Cell(40, 6, $protocol->ref, 0, 0);
    $pdf->Cell(80, 6, $protocol->template->label, 0, 0);
    $status_labels = array(0 => 'Draft', 1 => 'Validated', 2 => 'Locked');
    $pdf->Cell(0, 6, $status_labels[$protocol->status], 0, 1);
}

// Annex Section - Collect all PDF files
$pdf_files_for_annex = array();
foreach ($protocols as $protocol) {
    if (isset($selected_files[$protocol->rowid]) && !empty($selected_files[$protocol->rowid])) {
        foreach ($selected_files[$protocol->rowid] as $file_id) {
            // Get file info
            $sql_file = "SELECT filename, filesize, filepath FROM ".MAIN_DB_PREFIX."checks5_protocol_files";
            $sql_file .= " WHERE rowid = ".((int) $file_id);
            $resql_file = $db->query($sql_file);
            
            if ($resql_file && $db->num_rows($resql_file) > 0) {
                $file_obj = $db->fetch_object($resql_file);
                $file_path = DOL_DATA_ROOT.'/checks5/protocols/'.$protocol->ref.'/'.$file_obj->filepath;
                
                if (file_exists($file_path)) {
                    $file_ext = strtolower(pathinfo($file_obj->filename, PATHINFO_EXTENSION));
                    
                    // Collect only PDFs for annex
                    if ($file_ext == 'pdf') {
                        $pdf_files_for_annex[] = array(
                            'protocol_ref' => $protocol->ref,
                            'filename' => $file_obj->filename,
                            'filepath' => $file_path,
                            'filesize' => $file_obj->filesize
                        );
                    }
                }
            }
        }
    }
}

// Add Annex section if there are PDFs
if (!empty($pdf_files_for_annex)) {
    $pdf->AddPage();
    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->Cell(0, 15, 'ANNEX', 0, 1, 'C');
    $pdf->Ln(5);
    
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 6, 'Attached PDF Documents', 0, 1, 'C');
    $pdf->Ln(10);
    
    // List of annexed PDFs
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(0, 6, 'List of Annexed Documents:', 0, 1);
    $pdf->Ln(3);
    
    $pdf->SetFont('helvetica', '', 10);
    foreach ($pdf_files_for_annex as $idx => $pdf_file) {
        $pdf->Cell(10, 6, ($idx + 1).'.', 0, 0);
        $pdf->Cell(0, 6, $pdf_file['filename'].' ('.$pdf_file['protocol_ref'].') - '.dol_print_size($pdf_file['filesize']), 0, 1);
    }
    
    $pdf->Ln(10);
    
    // Import each PDF
    foreach ($pdf_files_for_annex as $idx => $pdf_file) {
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'Annex '.($idx + 1).': '.$pdf_file['filename'], 0, 1);
        $pdf->SetFont('helvetica', 'I', 9);
        $pdf->Cell(0, 5, 'From Protocol: '.$pdf_file['protocol_ref'], 0, 1);
        $pdf->Ln(3);
        
        try {
            $pageCount = $pdf->setSourceFile($pdf_file['filepath']);
            
            // Import each page of the PDF
            for ($page_no = 1; $page_no <= $pageCount; $page_no++) {
                $pdf->AddPage();
                
                // Import page as template
                $tplIdx = $pdf->importPage($page_no);
                
                // Use template (full page)
                $pdf->useTemplate($tplIdx, 10, 10, 190);
                
                // Add footer with annex info
                $pdf->SetY(-15);
                $pdf->SetFont('helvetica', 'I', 8);
                $pdf->Cell(0, 5, 'Annex '.($idx + 1).': '.$pdf_file['filename'].' - Page '.$page_no.'/'.$pageCount, 0, 0, 'C');
            }
            
            dol_syslog("Checks5 - Imported PDF annex: ".$pdf_file['filename']." (".$pageCount." pages)", LOG_DEBUG);
            
        } catch (Exception $e) {
            // If import fails, add error page
            $pdf->AddPage();
            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->Cell(0, 8, 'Error importing PDF', 0, 1);
            $pdf->SetFont('helvetica', '', 10);
            $pdf->Cell(0, 6, 'File: '.$pdf_file['filename'], 0, 1);
            $pdf->Cell(0, 6, 'Error: '.$e->getMessage(), 0, 1);
            
            dol_syslog("Checks5 - PDF import error: ".$pdf_file['filename']." - ".$e->getMessage(), LOG_ERR);
        }
    }
}

// Output PDF
$filename = 'Combined_Report_'.$project->ref.'_'.dol_print_date(dol_now(), '%Y%m%d').'.pdf';
$pdf->Output($filename, 'I'); // I = inline display

exit;

