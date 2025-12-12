<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 *
 * PDF generation for Checks5 protocols
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

/**
 * Generate PDF for protocol using template
 *
 * @param  object   $protocol    Protocol object
 * @param  array    $checkpoints Checkpoint data
 * @param  int      $template_id Template ID (0 = use default)
 * @param  DoliDB   $db         Database handler
 * @param  Translate $langs     Translation object
 * @param  User     $user       User object
 * @param  Conf     $conf       Config object
 * @param  Societe  $mysoc      Company object
 * @return string|false         Filepath on success, false on error
 */
function generateProtocolPDF($protocol, $checkpoints, $template_id, $db, $langs, $user, $conf, $mysoc)
{
    require_once __DIR__.'/../class/pdftableconfigurator.class.php';
    
    // If template_id is 0, load default template
    if (empty($template_id)) {
        $sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates";
        $sql .= " WHERE entity IN (0,".$conf->entity.")";
        $sql .= " AND is_default = 1";
        $sql .= " ORDER BY entity DESC LIMIT 1";
        
        $resql = $db->query($sql);
        if ($resql && $db->num_rows($resql)) {
            $obj = $db->fetch_object($resql);
            $template_id = $obj->rowid;
        }
        $db->free($resql);
    }
    
    // Load template
    $sql = "SELECT * FROM ".MAIN_DB_PREFIX."checks5_protocol_pdf_templates WHERE rowid = ".((int) $template_id);
    $resql = $db->query($sql);
    if (!$resql || !$db->num_rows($resql)) {
        setEventMessages($langs->trans("TemplateNotFound"), null, 'errors');
        return false;
    }
    $template = $db->fetch_object($resql);
    $db->free($resql);
    
    // Parse configuration
    $header_fields = $template->header_fields ? json_decode($template->header_fields, true) : array();
    $table_columns = $template->table_columns ? json_decode($template->table_columns, true) : array();
    
    if (empty($table_columns)) {
        setEventMessages("No columns configured for template", null, 'errors');
        return false;
    }
    
    // Calculate widths
    $pdfConfig = new PDFTableConfigurator($db);
    $pdfConfig->setColumns($table_columns);
    
    $pageWidth = ($template->page_format === 'A4' && $template->page_orientation === 'portrait') ? 210 : 297;
    if ($template->page_format === 'A3') {
        $pageWidth = ($template->page_orientation === 'portrait') ? 297 : 420;
    }
    if ($template->page_orientation === 'landscape') {
        $pageWidth = ($template->page_format === 'A4') ? 297 : 420;
    }
    $availableWidth = $pageWidth - $template->margin_left - $template->margin_right;
    $pdfConfig->setAvailableWidth($availableWidth);
    
    if (!$pdfConfig->validateColumns()) {
        setEventMessages(implode(', ', $pdfConfig->errors), null, 'errors');
        return false;
    }
    
    $calculatedWidths = $pdfConfig->calculateColumnWidths();
    $table_columns = $pdfConfig->columns;
    
    foreach ($table_columns as $i => $col) {
        $table_columns[$i]['calculated_width'] = $calculatedWidths[$i];
    }
    
    // Create PDF
    require_once DOL_DOCUMENT_ROOT.'/includes/tecnickcom/tcpdf/tcpdf.php';
    
    $pdf = new TCPDF($template->page_orientation, 'mm', $template->page_format, true, 'UTF-8', false);
    
    $pdf->SetCreator('Dolibarr Checks5');
    $pdf->SetAuthor($mysoc->name);
    $pdf->SetTitle('Protocol '.$protocol->ref);
    
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    $pdf->SetMargins($template->margin_left, $template->margin_top, $template->margin_right);
    $pdf->SetAutoPageBreak(true, $template->margin_bottom);
    
    $pdf->AddPage();
    
    $margins = array(
        'left' => $template->margin_left,
        'right' => $template->margin_right,
        'top' => $template->margin_top,
        'bottom' => $template->margin_bottom
    );
    
    $currentY = $template->margin_top;
    
    // Render header
    if ($template->header_enabled && !empty($header_fields)) {
        $currentY = renderProtocolHeader($pdf, $template, $header_fields, $mysoc, $conf, $currentY, $margins, $protocol, $langs);
        $currentY += 5;
    }
    
    // Render table header
    if ($template->show_table_header) {
        $pdf->SetFillColor(240, 240, 240);
        $pdf->SetFont('helvetica', 'B', 10);
        
        $x = $margins['left'];
        foreach ($table_columns as $col) {
            $pdf->SetXY($x, $currentY);
            $colWidth = isset($col['calculated_width']) ? $col['calculated_width'] : $col['width'];
            $pdf->MultiCell($colWidth, 8, $col['label'], 1, 'C', true, 0);
            $x += $colWidth;
        }
        $currentY += 8;
        $pdf->Ln();
    }
    
    // Render checkpoints
    $pdf->SetFont('helvetica', '', 9);
    $alternateRow = false;
    
    dol_syslog("Checks5 PDF: Rendering ".count($checkpoints)." checkpoints", LOG_DEBUG);
    
    foreach ($checkpoints as $checkpoint) {
        $pageHeight = ($template->page_orientation === 'portrait') ? 297 : 210;
        if ($currentY + $template->row_height > $pageHeight - $margins['bottom']) {
            $pdf->AddPage();
            $currentY = $margins['top'];
            
            if ($template->show_table_header) {
                $pdf->SetFillColor(240, 240, 240);
                $pdf->SetFont('helvetica', 'B', 10);
                $x = $margins['left'];
                foreach ($table_columns as $col) {
                    $pdf->SetXY($x, $currentY);
                    $colWidth = isset($col['calculated_width']) ? $col['calculated_width'] : $col['width'];
                    $pdf->MultiCell($colWidth, 8, $col['label'], 1, 'C', true, 0);
                    $x += $colWidth;
                }
                $currentY += 8;
                $pdf->Ln();
                $pdf->SetFont('helvetica', '', 9);
            }
        }
        
        if ($template->alternate_rows && $alternateRow) {
            $pdf->SetFillColor(250, 250, 250);
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }
        $alternateRow = !$alternateRow;
        
        $x = $margins['left'];
        foreach ($table_columns as $col) {
            $content = getCheckpointFieldContent($col['field'], $checkpoint, $conf, $langs);
            $colWidth = isset($col['calculated_width']) ? $col['calculated_width'] : $col['width'];
            
            dol_syslog("Checks5 PDF: Field ".$col['field']." = '".$content."'", LOG_DEBUG);
            
            $pdf->SetXY($x, $currentY);
            $pdf->MultiCell($colWidth, $template->row_height, $content, 1, 'L', true, 0);
            $x += $colWidth;
        }
        
        $currentY += $template->row_height;
        $pdf->Ln();
    }
    
    // Save PDF
    $dir = DOL_DATA_ROOT.'/checks5/protocols/'.$protocol->ref;
    if (!dol_is_dir($dir)) {
        dol_mkdir($dir);
    }
    
    $filename = 'protocol_'.$protocol->ref.'_'.dol_print_date(dol_now(), '%Y%m%d%H%M%S').'.pdf';
    $filepath = $dir.'/'.$filename;
    
    $pdf->Output($filepath, 'F');
    
    return $filepath;
}

/**
 * Render protocol header
 */
function renderProtocolHeader($pdf, $template, $header_fields, $mysoc, $conf, $currentY, $margins, $protocol, $langs)
{
    $pdf->SetFont('helvetica', 'B', 14);
    
    foreach ($header_fields as $field) {
        $content = '';
        switch ($field) {
            case 'company.logo':
                if (!empty($mysoc->logo)) {
                    $logofile = $conf->mycompany->dir_output.'/logos/'.$mysoc->logo;
                    if (file_exists($logofile)) {
                        $pdf->Image($logofile, $margins['left'], $currentY, 40);
                        $currentY += 25;
                    }
                }
                break;
            case 'company.name':
                $content = $mysoc->name;
                break;
            case 'company.address':
                $content = $mysoc->address;
                break;
            case 'company.zip':
                $content = $mysoc->zip;
                break;
            case 'company.town':
                $content = $mysoc->town;
                break;
            case 'company.phone':
                $content = $mysoc->phone;
                break;
            case 'company.email':
                $content = $mysoc->email;
                break;
        }
        
        if ($content) {
            $pdf->SetXY($margins['left'], $currentY);
            $pdf->Cell(0, 6, $content, 0, 1, 'L');
            $currentY += 6;
        }
    }
    
    // Protocol info
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetXY($margins['left'], $currentY);
    $pdf->Cell(0, 8, $langs->trans("Protocol").': '.$protocol->ref, 0, 1, 'L');
    $currentY += 10;
    
    return $currentY;
}

/**
 * Get field content for checkpoint
 */
function getCheckpointFieldContent($field, $checkpoint, $conf, $langs)
{
    switch ($field) {
        case 'checkpoint.category':
            return $checkpoint['category_name'] ?? '';
        case 'checkpoint.ref':
            return $checkpoint['ref'] ?? '';
        case 'checkpoint.label':
            return $checkpoint['label'] ?? '';
        case 'checkpoint.question':
            return $checkpoint['question'] ?? '';
        case 'checkpoint.answer':
            return $checkpoint['answer'] ?? '';
        case 'checkpoint.status':
            $answer = $checkpoint['answer'] ?? '';
            if ($answer === 'OK' || $answer === 'Yes') return $langs->trans("OK");
            if ($answer === 'NOK' || $answer === 'No') return $langs->trans("NOK");
            return $answer;
        case 'checkpoint.comments':
            return $checkpoint['comments'] ?? '';
        case 'checkpoint.required':
            return $checkpoint['required'] ? $langs->trans("Yes") : $langs->trans("No");
        default:
            return '';
    }
}
