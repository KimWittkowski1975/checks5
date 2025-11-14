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

require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/images.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';

/**
 * Class to generate PDF for check protocols
 */
class checks5_protocol_pdf
{
    /**
     * @var DoliDB Database handler
     */
    public $db;

    /**
     * @var string description
     */
    public $description;

    /**
     * @var string name
     */
    public $name;

    /**
     * @var string type
     */
    public $type = 'pdf';

    /**
     * @var array format
     */
    public $format;

    /**
     * @var int marge_gauche
     */
    public $marge_gauche;

    /**
     * @var int marge_droite
     */
    public $marge_droite;

    /**
     * @var int marge_haute
     */
    public $marge_haute;

    /**
     * @var int marge_basse
     */
    public $marge_basse;

    /**
     * @var array style
     */
    public $style;

    /**
     * Constructor
     *
     * @param   DoliDB      $db         Database handler
     */
    public function __construct($db)
    {
        global $conf, $langs;

        $this->db = $db;
        $this->name = "checks5";
        $this->description = $langs->trans("DocumentModelStandard");

        // Get format
        $this->format = array($conf->global->MAIN_PDF_FORMAT ? $conf->global->MAIN_PDF_FORMAT : 'A4');
        if (!empty($conf->global->MAIN_PDF_MARGIN_LEFT)) $this->marge_gauche = $conf->global->MAIN_PDF_MARGIN_LEFT;
        if (!empty($conf->global->MAIN_PDF_MARGIN_RIGHT)) $this->marge_droite = $conf->global->MAIN_PDF_MARGIN_RIGHT;
        if (!empty($conf->global->MAIN_PDF_MARGIN_TOP)) $this->marge_haute = $conf->global->MAIN_PDF_MARGIN_TOP;
        if (!empty($conf->global->MAIN_PDF_MARGIN_BOTTOM)) $this->marge_basse = $conf->global->MAIN_PDF_MARGIN_BOTTOM;

        $this->style = array(
            'width' => 0.2,
            'cap' => 'butt',
            'join' => 'miter',
            'dash' => 0,
            'color' => array(80, 80, 80)
        );
    }

    /**
     * Function to generate a PDF file of the protocol
     *
     * @param   Checks5Protocol    $object         Protocol object
     * @param   Translate       $outputlangs    Lang output object
     * @param   string         $srctemplatepath Full path of source filename for generator using a template file
     * @param   int           $hidedetails     Do not show line details
     * @param   int           $hidedesc        Do not show desc
     * @param   int           $hideref         Do not show ref
     * @return  int                            1=OK, 0=KO
     */
    public function write_file($object, $outputlangs, $srctemplatepath = '', $hidedetails = 0, $hidedesc = 0, $hideref = 0)
    {
        global $user, $langs, $conf, $mysoc, $db;

        if (!is_object($outputlangs)) $outputlangs = $langs;
        $outputlangs->load("main");
        $outputlangs->load("checks5@checks5");

        // Get product
        $project = new Project($this->db);
        $project->fetch($object->fk_project);

        // Get template
        $template = new Checks5Template($this->db);
        $template->fetch($object->fk_template);

        $dir = $conf->checks5->dir_output;
        if (!file_exists($dir)) {
            if (dol_mkdir($dir) < 0) {
                $this->error = $langs->transnoentities("ErrorCanNotCreateDir", $dir);
                return 0;
            }
        }

        if (file_exists($dir)) {
            $filename = dol_sanitizeFileName($object->ref);
            $pdf = pdf_getInstance($this->format);

            if (class_exists('TCPDF')) {
                $pdf->setPrintHeader(false);
                $pdf->setPrintFooter(false);
            }
            $pdf->SetFont(pdf_getPDFFont($outputlangs));

            $pdf->Open();
            $pagenb = 0;
            $pdf->SetDrawColor(128, 128, 128);

            $pdf->SetTitle($outputlangs->convToOutputCharset($object->ref));
            $pdf->SetSubject($outputlangs->transnoentities("CheckProtocol"));
            $pdf->SetCreator("Dolibarr ".DOL_VERSION);
            $pdf->SetAuthor($outputlangs->convToOutputCharset($user->getFullName($outputlangs)));
            $pdf->SetKeyWords($outputlangs->convToOutputCharset($object->ref));

            $pdf->SetMargins($this->marge_gauche, $this->marge_haute, $this->marge_droite);
            $pdf->SetAutoPageBreak(1, 0);

            // New page
            $pdf->AddPage();
            $pagenb++;
            $this->_pagehead($pdf, $object, $outputlangs);
            $pdf->SetFont('', '', pdf_getPDFFontSize($outputlangs));
            $pdf->MultiCell(0, 3, '');

            $tab_top = 90;
            $tab_top_newpage = 50;
            $tab_height = 110;
            $tab_height_newpage = 150;

            // Table header
            $pdf->SetFont('', 'B', 10); // Überschriften fett, 10pt
            $pdf->SetXY($this->marge_gauche, $pdf->getY());
            
            // Header cells with borders
            $pdf->Cell(60, 8, $outputlangs->trans("Checkpoint"), 1, 0, 'C');
            $pdf->Cell(25, 8, $outputlangs->trans("Result"), 1, 0, 'C');
            $pdf->Cell(30, 8, $outputlangs->trans("Answer"), 1, 0, 'C');
            $pdf->Cell(60, 8, $outputlangs->trans("Comments"), 1, 1, 'C');

            // Show checkpoints
            foreach ($template->checkpoints as $checkpoint) {
                if ($pdf->getY() > ($pdf->page_hauteur - ($tab_height_newpage + 10))) {
                    $pdf->AddPage();
                    $pagenb++;
                    $this->_pagehead($pdf, $object, $outputlangs);
                    
                    // Repeat table header on new page
                    $pdf->SetFont('', 'B', 10); // Überschriften fett, 10pt
                    $pdf->SetXY($this->marge_gauche, $pdf->getY());
                    $pdf->Cell(60, 8, $outputlangs->trans("Checkpoint"), 1, 0, 'C');
                    $pdf->Cell(25, 8, $outputlangs->trans("Result"), 1, 0, 'C');
                    $pdf->Cell(30, 8, $outputlangs->trans("Answer"), 1, 0, 'C');
                    $pdf->Cell(60, 8, $outputlangs->trans("Comments"), 1, 1, 'C');
                    
                    $tab_top = $tab_top_newpage;
                    $tab_height = $tab_height_newpage;
                }

                // Set font for data cells - all 10pt, normal weight
                $pdf->SetFont('', '', 10);
                
                // Get checkpoint data
                $answer_data = isset($object->answers[$checkpoint['id']]) ? $object->answers[$checkpoint['id']] : '';
                $comments = isset($object->comments[$checkpoint['id']]) ? $object->comments[$checkpoint['id']] : '';
                
                // Determine result indicator
                $result_indicator = '';
                if (!empty($answer_data)) {
                    if (in_array(strtoupper($answer_data), array('PASS', 'OK', 'YES', 'JA'))) {
                        $result_indicator = '✓'; // Pass
                    } elseif (in_array(strtoupper($answer_data), array('FAIL', 'NOK', 'NO', 'NEIN'))) {
                        $result_indicator = '✗'; // Fail
                    } else {
                        $result_indicator = '○'; // Other/Unknown
                    }
                }
                
                // Calculate row height based on content
                $checkpoint_height = max(1, ceil(strlen($checkpoint['label']) / 45)) * 6;
                $answer_height = max(1, ceil(strlen($answer_data) / 20)) * 6;
                $comments_height = max(1, ceil(strlen($comments) / 45)) * 6;
                $row_height = max(8, max($checkpoint_height, $answer_height, $comments_height));
                
                // Draw table cells with data
                $y_start = $pdf->getY();
                $pdf->SetXY($this->marge_gauche, $y_start);
                
                // Checkpoint name
                $pdf->Cell(60, $row_height, '', 1, 0, 'L'); // Border only
                $pdf->SetXY($this->marge_gauche + 1, $y_start + 1);
                $pdf->MultiCell(58, 5, $checkpoint['label'], 0, 'L');
                
                // Result indicator
                $pdf->SetXY($this->marge_gauche + 60, $y_start);
                $pdf->Cell(25, $row_height, $result_indicator, 1, 0, 'C');
                
                // Answer
                $pdf->SetXY($this->marge_gauche + 85, $y_start);
                $pdf->Cell(30, $row_height, '', 1, 0, 'L'); // Border only
                $pdf->SetXY($this->marge_gauche + 86, $y_start + 1);
                $pdf->MultiCell(28, 5, $answer_data, 0, 'L');
                
                // Comments
                $pdf->SetXY($this->marge_gauche + 115, $y_start);
                $pdf->Cell(60, $row_height, '', 1, 0, 'L'); // Border only
                $pdf->SetXY($this->marge_gauche + 116, $y_start + 1);
                $pdf->MultiCell(58, 5, $comments, 0, 'L');
                
                // Move to next row
                $pdf->SetXY($this->marge_gauche, $y_start + $row_height);
            }

            // Final result
            $pdf->SetFont('', 'B', pdf_getPDFFontSize($outputlangs) + 2);
            $pdf->Ln(10);
            $pdf->MultiCell(0, 5, $outputlangs->trans("FinalResult") . ": " . 
                ($object->result ? $outputlangs->trans("Passed") : $outputlangs->trans("Failed")), 0, 'L');

            // Notes
            if (!empty($object->note_public)) {
                $pdf->SetFont('', '', pdf_getPDFFontSize($outputlangs));
                $pdf->Ln(5);
                $pdf->MultiCell(0, 5, $outputlangs->trans("Notes") . ":", 0, 'L');
                $pdf->MultiCell(0, 5, $object->note_public, 0, 'L');
            }

            // Signature section
            $pdf->Ln(10);
            $pdf->SetFont('', 'B', pdf_getPDFFontSize($outputlangs));
            $posy = $pdf->getY();
            
            // Check if protocol has a signature
            if (!empty($object->signature_data) && !empty($object->signature_name)) {
                // Title
                $pdf->SetXY($this->marge_gauche, $posy);
                $pdf->MultiCell(0, 5, $outputlangs->trans("Signature"), 0, 'L');
                $posy += 7;
                
                // Signature name
                $pdf->SetFont('', '', pdf_getPDFFontSize($outputlangs));
                $pdf->SetXY($this->marge_gauche, $posy);
                $pdf->MultiCell(0, 5, $outputlangs->trans("SignedBy") . ": " . $object->signature_name, 0, 'L');
                $posy += 5;
                
                // Signature date
                if (!empty($object->signature_date)) {
                    $pdf->SetXY($this->marge_gauche, $posy);
                    $pdf->MultiCell(0, 5, $outputlangs->trans("SignedOn") . ": " . dol_print_date($object->signature_date, 'dayhour'), 0, 'L');
                    $posy += 5;
                }
                
                // Decode and display signature image
                $posy += 2;
                $signature_img = base64_decode($object->signature_data);
                
                // Create temporary file for signature
                $tmpdir = $conf->checks5->dir_temp;
                if (!file_exists($tmpdir)) {
                    dol_mkdir($tmpdir);
                }
                $tmpfile = $tmpdir . '/signature_' . $object->id . '.png';
                file_put_contents($tmpfile, $signature_img);
                
                // Add signature image to PDF (max width 80mm, max height 30mm)
                if (file_exists($tmpfile)) {
                    $pdf->Image($tmpfile, $this->marge_gauche, $posy, 80, 0, 'PNG');
                    // Clean up temp file
                    @unlink($tmpfile);
                }
            } else {
                // No signature - show placeholder
                $pdf->SetXY($this->marge_gauche, $posy);
                $pdf->MultiCell(100, 5, $outputlangs->trans("Date") . ": " . dol_print_date($object->date_creation, 'dayhour'), 0, 'L');
                
                $pdf->SetXY($this->marge_gauche + 110, $posy);
                $pdf->MultiCell(80, 5, $outputlangs->trans("SignedBy") . ":", 0, 'L');
                $pdf->SetXY($this->marge_gauche + 110, $posy + 5);
                $pdf->MultiCell(80, 5, $user->getFullName($outputlangs), 0, 'L');
            }

            // Footer
            $this->_pagefoot($pdf, $object, $outputlangs);

            $pdf->Close();
            $pdf->Output($dir . '/' . $filename . '.pdf', 'F');

            return 1;
        }

        return 0;
    }

    /**
     * Show the header of the page
     *
     * @param   TCPDF       $pdf            Object PDF
     * @param   Object      $object         Object to show
     * @param   Translate   $outputlangs    Object lang for output
     * @return  void
     */
    protected function _pagehead(&$pdf, $object, $outputlangs)
    {
        global $conf, $langs;

        // Logo
        $logo = $conf->mycompany->dir_output.'/logos/'.$conf->global->MAIN_INFO_SOCIETE_LOGO;
        if ($conf->global->MAIN_INFO_SOCIETE_LOGO && is_readable($logo)) {
            $height = pdf_getHeightForLogo($logo);
            $pdf->Image($logo, $this->marge_gauche, $this->marge_haute, 0, $height);
        }

        $pdf->SetFont('', 'B', pdf_getPDFFontSize($outputlangs) + 3);
        $pdf->SetXY($this->marge_gauche + 100, $this->marge_haute);
        $pdf->MultiCell(100, 4, $outputlangs->trans("CheckProtocol"), 0, 'R');

        $pdf->SetFont('', 'B', pdf_getPDFFontSize($outputlangs));
        $pdf->SetXY($this->marge_gauche + 100, $this->marge_haute + 8);
        $pdf->MultiCell(100, 4, $outputlangs->trans("Ref").": ".$object->ref, 0, 'R');

        // Project information
        $pdf->SetFont('', '', pdf_getPDFFontSize($outputlangs));
        $posy = $this->marge_haute + 25;

        $pdf->SetXY($this->marge_gauche, $posy);
        $pdf->MultiCell(90, 4, $outputlangs->trans("Project").": ".$project->ref, 0, 'L');
        
        $posy += 5;
        $pdf->SetXY($this->marge_gauche, $posy);
        $pdf->MultiCell(90, 4, $outputlangs->trans("SerialNumber").": ".$object->serial_number, 0, 'L');

        // Template information
        $posy += 10;
        $pdf->SetXY($this->marge_gauche, $posy);
        $pdf->MultiCell(180, 4, $outputlangs->trans("Template").": ".$template->label." (v".$object->fk_template_version.")", 0, 'L');

        $pdf->line($this->marge_gauche, $posy + 8, $this->page_largeur - $this->marge_droite, $posy + 8);
    }

    /**
     * Show footer of page
     *
     * @param   TCPDF       $pdf            Object PDF
     * @param   Object      $object         Object to show
     * @param   Translate   $outputlangs    Object lang for output
     * @return void
     */
    protected function _pagefoot(&$pdf, $object, $outputlangs)
    {
        $pdf->SetY(-25);
        $pdf->SetFont('', '', 8);
        $pdf->MultiCell(0, 3, $outputlangs->trans("DocumentGeneratedBy").' '.getDolGlobalString('MAIN_INFO_SOCIETE_NOM'), 0, 'C');
    }
}
