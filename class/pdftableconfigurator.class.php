<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * REUSABLE COMPONENT - Can be used in other modules
 */

/**
 * \file    class/pdftableconfigurator.class.php
 * \ingroup productcatalogue
 * \brief   Reusable PDF Table Configuration and Rendering Class
 * 
 * This class provides generic PDF table generation with configurable columns,
 * dynamic width calculation, and responsive layout.
 * Can be easily integrated into other Dolibarr modules.
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/functions.lib.php';

/**
 * PDFTableConfigurator Class
 * 
 * Generic PDF table configuration and rendering for Dolibarr modules.
 * 
 * @example
 * ```php
 * $config = new PDFTableConfigurator($db);
 * $config->setColumns($columns);
 * $config->setAvailableWidth(180);
 * $widths = $config->calculateColumnWidths();
 * ```
 */
class PDFTableConfigurator
{
    /** @var DoliDB Database handler */
    public $db;
    
    /** @var array Column configuration */
    public $columns = array();
    
    /** @var float Available page width for table */
    public $availableWidth = 180;
    
    /** @var array Errors */
    public $errors = array();
    
    /** @var float Default minimum column width */
    public $defaultMinWidth = 15.0;
    
    /** @var float Default maximum column width */
    public $defaultMaxWidth = 100.0;
    
    /**
     * Constructor
     * 
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        $this->db = $db;
    }
    
    /**
     * Set table columns configuration
     * 
     * @param array $columns Array of column definitions
     *                       Each column: ['field', 'label', 'width', 'min_width', 'max_width', 'order']
     * @return void
     */
    public function setColumns($columns)
    {
        if (!is_array($columns)) {
            $this->errors[] = 'Columns must be an array';
            return;
        }
        
        // Sort by order field
        usort($columns, function($a, $b) {
            $orderA = isset($a['order']) ? (int)$a['order'] : 999;
            $orderB = isset($b['order']) ? (int)$b['order'] : 999;
            return $orderA - $orderB;
        });
        
        $this->columns = $columns;
    }
    
    /**
     * Set available width for table
     * 
     * @param float $width Available width in mm
     * @return void
     */
    public function setAvailableWidth($width)
    {
        $this->availableWidth = (float)$width;
    }
    
    /**
     * Calculate optimal column widths based on constraints
     * 
     * Algorithm:
     * 1. Ensure all min_width constraints are met
     * 2. Distribute remaining space proportionally
     * 3. Apply max_width constraints
     * 4. Redistribute overflow if needed
     * 
     * @return array Calculated widths indexed by column index
     */
    public function calculateColumnWidths()
    {
        if (empty($this->columns)) {
            return array();
        }
        
        $count = count($this->columns);
        $widths = array();
        
        // Step 1: Initialize with minimum widths
        $totalMinWidth = 0;
        foreach ($this->columns as $i => $col) {
            $minWidth = isset($col['min_width']) ? (float)$col['min_width'] : $this->defaultMinWidth;
            $widths[$i] = $minWidth;
            $totalMinWidth += $minWidth;
        }
        
        // Check if minimum widths exceed available space
        if ($totalMinWidth > $this->availableWidth) {
            // Scale down proportionally
            $scale = $this->availableWidth / $totalMinWidth;
            foreach ($widths as $i => $width) {
                $widths[$i] = $width * $scale;
            }
            return $widths;
        }
        
        // Step 2: Distribute remaining space
        $remainingWidth = $this->availableWidth - $totalMinWidth;
        
        // Get desired widths
        $desiredWidths = array();
        $totalDesired = 0;
        foreach ($this->columns as $i => $col) {
            $desired = isset($col['width']) ? (float)$col['width'] : 30.0;
            $desiredWidths[$i] = $desired;
            $totalDesired += $desired;
        }
        
        // Distribute proportionally to desired widths
        if ($totalDesired > 0) {
            foreach ($this->columns as $i => $col) {
                $proportion = $desiredWidths[$i] / $totalDesired;
                $additionalWidth = $remainingWidth * $proportion;
                $widths[$i] += $additionalWidth;
            }
        } else {
            // Equal distribution
            $additionalPerColumn = $remainingWidth / $count;
            foreach ($widths as $i => $width) {
                $widths[$i] += $additionalPerColumn;
            }
        }
        
        // Step 3: Apply maximum width constraints
        $overflow = 0;
        $flexibleColumns = array();
        
        foreach ($this->columns as $i => $col) {
            $maxWidth = isset($col['max_width']) ? (float)$col['max_width'] : $this->defaultMaxWidth;
            
            if ($widths[$i] > $maxWidth) {
                $overflow += ($widths[$i] - $maxWidth);
                $widths[$i] = $maxWidth;
            } else {
                $flexibleColumns[] = $i;
            }
        }
        
        // Step 4: Redistribute overflow to flexible columns
        if ($overflow > 0 && !empty($flexibleColumns)) {
            $additionalPerFlex = $overflow / count($flexibleColumns);
            foreach ($flexibleColumns as $i) {
                $maxWidth = isset($this->columns[$i]['max_width']) 
                    ? (float)$this->columns[$i]['max_width'] 
                    : $this->defaultMaxWidth;
                
                $newWidth = $widths[$i] + $additionalPerFlex;
                $widths[$i] = min($newWidth, $maxWidth);
            }
        }
        
        // Final normalization: ensure total equals available width
        $totalWidth = array_sum($widths);
        if ($totalWidth != $this->availableWidth && $totalWidth > 0) {
            $adjustmentFactor = $this->availableWidth / $totalWidth;
            foreach ($widths as $i => $width) {
                $widths[$i] = $width * $adjustmentFactor;
            }
        }
        
        return $widths;
    }
    
    /**
     * Validate column configuration
     * 
     * @return bool True if valid
     */
    public function validateColumns()
    {
        $this->errors = array();
        
        if (empty($this->columns)) {
            $this->errors[] = 'No columns configured';
            return false;
        }
        
        foreach ($this->columns as $i => $col) {
            if (empty($col['field'])) {
                $this->errors[] = "Column $i: field is required";
            }
            
            if (empty($col['label'])) {
                $this->errors[] = "Column $i: label is required";
            }
            
            $minWidth = isset($col['min_width']) ? (float)$col['min_width'] : $this->defaultMinWidth;
            $maxWidth = isset($col['max_width']) ? (float)$col['max_width'] : $this->defaultMaxWidth;
            
            if ($minWidth > $maxWidth) {
                $this->errors[] = "Column $i: min_width ($minWidth) cannot exceed max_width ($maxWidth)";
            }
        }
        
        return empty($this->errors);
    }
    
    /**
     * Get column by field name
     * 
     * @param string $field Field name
     * @return array|null Column configuration or null
     */
    public function getColumnByField($field)
    {
        foreach ($this->columns as $col) {
            if ($col['field'] === $field) {
                return $col;
            }
        }
        return null;
    }
    
    /**
     * Export configuration as JSON
     * 
     * @return string JSON encoded configuration
     */
    public function toJSON()
    {
        return json_encode($this->columns, JSON_PRETTY_PRINT);
    }
    
    /**
     * Load configuration from JSON
     * 
     * @param string $json JSON encoded configuration
     * @return bool Success
     */
    public function fromJSON($json)
    {
        $columns = json_decode($json, true);
        if (!is_array($columns)) {
            $this->errors[] = 'Invalid JSON format';
            return false;
        }
        
        $this->setColumns($columns);
        return true;
    }
    
    /**
     * Get summary statistics
     * 
     * @return array Statistics
     */
    public function getStatistics()
    {
        $widths = $this->calculateColumnWidths();
        
        return array(
            'column_count' => count($this->columns),
            'total_width' => array_sum($widths),
            'available_width' => $this->availableWidth,
            'min_column_width' => !empty($widths) ? min($widths) : 0,
            'max_column_width' => !empty($widths) ? max($widths) : 0,
            'avg_column_width' => !empty($widths) ? array_sum($widths) / count($widths) : 0
        );
    }
}
