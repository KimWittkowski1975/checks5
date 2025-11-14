#!/usr/bin/env php
<?php
/**
 * Import Template "Löschanlagen" from JSON into checks5 module
 * 
 * Usage: php import_loeschanlagen_template.php
 * 
 * @author AI Development Assistant
 * @date 2025-11-14
 */

// Dolibarr environment
$res = 0;
if (!$res && file_exists("../../main.inc.php")) {
    $res = include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
    $res = include "../../../main.inc.php";
}
if (!$res) {
    die("ERROR: Could not load main.inc.php. Run this script from checks5 directory.\n");
}

require_once DOL_DOCUMENT_ROOT . '/custom/checks5/class/checks5template.class.php';
require_once DOL_DOCUMENT_ROOT . '/custom/checks5/class/checks5category.class.php';
require_once DOL_DOCUMENT_ROOT . '/custom/checks5/class/checks5checkpoint.class.php';

/**
 * Main import function
 */
function importLoeschanlagenTemplate($jsonFile)
{
    global $db, $user, $conf;
    
    echo "\n" . str_repeat("=", 80) . "\n";
    echo "📥 IMPORT: Löschanlagen Template\n";
    echo str_repeat("=", 80) . "\n\n";
    
    // Load JSON
    if (!file_exists($jsonFile)) {
        die("❌ ERROR: JSON file not found: $jsonFile\n");
    }
    
    $jsonContent = file_get_contents($jsonFile);
    $data = json_decode($jsonContent, true);
    
    if (!$data) {
        die("❌ ERROR: Could not parse JSON file\n");
    }
    
    $templateInfo = $data['template_info'];
    $categories = $data['categories'];
    
    echo "📋 Template: {$templateInfo['label']}\n";
    echo "📊 Version: {$templateInfo['version']}\n";
    echo "📚 Quelle: {$templateInfo['source']}\n";
    echo "📁 Kategorien: " . count($categories) . "\n";
    echo "✓ Checkpoints: {$data['statistics']['total_checkpoints']}\n\n";
    
    // Start transaction
    $db->begin();
    
    try {
        // 1. Create Template
        echo "🔨 Erstelle Template...\n";
        $template = new Checks5Template($db);
        
        $template->ref = $templateInfo['ref'];
        $template->label = $templateInfo['label'];
        $template->version = $templateInfo['version'];
        $template->description = $templateInfo['description'];
        $template->note_public = $templateInfo['source'];
        $template->note_private = "Importiert am " . $templateInfo['created'];
        $template->status = 1; // Active
        $template->entity = $conf->entity;
        
        $template_id = $template->create($user);
        
        if ($template_id <= 0) {
            throw new Exception("Fehler beim Erstellen des Templates: " . $template->error);
        }
        
        echo "✅ Template erstellt (ID: $template_id)\n\n";
        
        // 2. Create Categories and Checkpoints
        $categoryCount = 0;
        $checkpointCount = 0;
        
        foreach ($categories as $catData) {
            // Skip empty categories (like info text categories)
            if (empty($catData['checkpoints'])) {
                echo "⏭️  Überspringe Kategorie: {$catData['category_label']} (keine Checkpoints)\n";
                continue;
            }
            
            echo "📁 Kategorie: {$catData['category_label']}\n";
            
            $category = new Checks5Category($db);
            $category->fk_template = $template_id;
            $category->ref = $catData['category_ref'];
            $category->label = $catData['category_label'];
            $category->description = $catData['category_description'];
            $category->position = $catData['position'];
            
            $category_id = $category->create($user);
            
            if ($category_id <= 0) {
                throw new Exception("Fehler beim Erstellen der Kategorie: " . $category->error);
            }
            
            $categoryCount++;
            
            // Create Checkpoints for this category
            foreach ($catData['checkpoints'] as $cpData) {
                $checkpoint = new Checks5Checkpoint($db);
                $checkpoint->fk_category = $category_id;
                $checkpoint->ref = $cpData['checkpoint_ref'];
                $checkpoint->label = $cpData['label'];
                $checkpoint->description = $cpData['description'];
                $checkpoint->answer_type = $cpData['answer_type'];
                
                // Add answer options if multiple_choice
                if ($cpData['answer_type'] === 'multiple_choice' && !empty($cpData['answer_options'])) {
                    $checkpoint->answer_options = $cpData['answer_options'];
                }
                
                // Additional fields from Excel
                $checkpoint->note_public = "Intervall: {$cpData['interval']}\nPrüfart: {$cpData['pruefart']}\nQuelle: {$cpData['quelle']}";
                $checkpoint->is_mandatory = $cpData['is_mandatory'] ? 1 : 0;
                $checkpoint->position = $cpData['position'];
                
                $checkpoint_id = $checkpoint->create($user);
                
                if ($checkpoint_id <= 0) {
                    throw new Exception("Fehler beim Erstellen des Checkpoints: " . $checkpoint->error);
                }
                
                $checkpointCount++;
                echo "  ✓ {$cpData['label']}\n";
            }
            
            echo "\n";
        }
        
        // Commit transaction
        $db->commit();
        
        echo str_repeat("=", 80) . "\n";
        echo "✅ IMPORT ERFOLGREICH\n";
        echo str_repeat("=", 80) . "\n";
        echo "Template-ID: $template_id\n";
        echo "Kategorien: $categoryCount\n";
        echo "Checkpoints: $checkpointCount\n";
        echo "\n";
        echo "🌐 Öffne in Dolibarr:\n";
        echo "http://192.168.0.115/dolibarr/custom/checks5/template_card.php?id=$template_id\n";
        echo "\n";
        
        return $template_id;
        
    } catch (Exception $e) {
        $db->rollback();
        echo "\n❌ FEHLER: " . $e->getMessage() . "\n";
        return false;
    }
}

// Execute import
$jsonFile = __DIR__ . '/205-040_Loeschanlagen_template_structure.json';
$result = importLoeschanlagenTemplate($jsonFile);

exit($result ? 0 : 1);
