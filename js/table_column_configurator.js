/**
 * Table Column Configurator with Drag & Drop
 * Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 * 
 * REUSABLE COMPONENT - Can be used in other modules
 */

(function($) {
    'use strict';
    
    /**
     * Initialize sortable columns
     */
    window.initColumnSortable = function(tableSelector) {
        if (typeof $.fn.sortable === 'undefined') {
            console.warn('jQuery UI Sortable not loaded');
            return;
        }
        
        $(tableSelector + ' tbody').sortable({
            handle: '.drag-handle',
            cursor: 'move',
            axis: 'y',
            opacity: 0.7,
            update: function(event, ui) {
                updateColumnOrder(tableSelector);
            }
        });
    };
    
    /**
     * Update column order after drag & drop
     */
    function updateColumnOrder(tableSelector) {
        $(tableSelector + ' tbody tr').each(function(index) {
            // Update the order value to reflect current position
            $(this).find('.column-order').val(index);
            
            // Also update all input names to use current index
            var $row = $(this);
            $row.find('input, select, textarea').each(function() {
                var $input = $(this);
                var name = $input.attr('name');
                if (name && name.indexOf('columns[') === 0) {
                    // Replace the index: columns[OLD][field] -> columns[NEW][field]
                    name = name.replace(/columns\[\d+\]/, 'columns[' + index + ']');
                    $input.attr('name', name);
                }
            });
        });
    }
    
    /**
     * Add new column to configuration
     */
    window.addColumn = function(field, label, width, minWidth, maxWidth) {
        var tbody = $('#column-config-table tbody');
        var order = tbody.find('tr').length;
        
        var row = $('<tr>').attr('data-field', field);
        
        // Drag handle
        row.append($('<td>').html('<span class="drag-handle" style="cursor:move;">☰</span>'));
        
        // Field name
        row.append($('<td>').text(label).append(
            $('<input>').attr({
                type: 'hidden',
                name: 'columns[' + order + '][field]',
                value: field
            })
        ));
        
        // Custom label
        row.append($('<td>').html(
            $('<input>').attr({
                type: 'text',
                name: 'columns[' + order + '][label]',
                class: 'flat minwidth200',
                value: label,
                placeholder: label
            })
        ));
        
        // Desired width
        row.append($('<td>').html(
            $('<input>').attr({
                type: 'number',
                name: 'columns[' + order + '][width]',
                class: 'flat width75',
                value: width || 30,
                min: 10,
                max: 200,
                step: 5
            })
        ));
        
        // Min width
        row.append($('<td>').html(
            $('<input>').attr({
                type: 'number',
                name: 'columns[' + order + '][min_width]',
                class: 'flat width75',
                value: minWidth || 15,
                min: 5,
                max: 100,
                step: 5
            })
        ));
        
        // Max width
        row.append($('<td>').html(
            $('<input>').attr({
                type: 'number',
                name: 'columns[' + order + '][max_width]',
                class: 'flat width75',
                value: maxWidth || 100,
                min: 10,
                max: 200,
                step: 5
            })
        ));
        
        // Order (hidden)
        row.append($('<td>').html(
            $('<input>').attr({
                type: 'hidden',
                name: 'columns[' + order + '][order]',
                class: 'column-order',
                value: order
            })
        ));
        
        // Remove button
        row.append($('<td>').html(
            $('<button>').attr({
                type: 'button',
                class: 'button button-delete'
            }).text('✕').click(function() {
                row.remove();
                updateColumnOrder('#column-config-table');
            })
        ));
        
        tbody.append(row);
        updateColumnOrder('#column-config-table');
    };
    
    /**
     * Remove column from configuration
     */
    window.removeColumn = function(button) {
        $(button).closest('tr').remove();
        updateColumnOrder('#column-config-table');
    };
    
    /**
     * Calculate and display width preview
     */
    window.calculateWidthPreview = function() {
        var availableWidth = parseFloat($('#available_width').val()) || 180;
        var columns = [];
        
        $('#column-config-table tbody tr').each(function() {
            var width = parseFloat($(this).find('[name*="[width]"]').val()) || 30;
            var minWidth = parseFloat($(this).find('[name*="[min_width]"]').val()) || 15;
            var maxWidth = parseFloat($(this).find('[name*="[max_width]"]').val()) || 100;
            
            columns.push({
                width: width,
                min_width: minWidth,
                max_width: maxWidth
            });
        });
        
        // Simple calculation (mirroring PHP logic)
        var totalMin = 0;
        columns.forEach(function(col) {
            totalMin += col.min_width;
        });
        
        if (totalMin > availableWidth) {
            $('#width-preview').html(
                '<div class="warning">⚠️ Warning: Minimum widths exceed available space!</div>'
            );
            return;
        }
        
        var remaining = availableWidth - totalMin;
        var totalDesired = 0;
        columns.forEach(function(col) {
            totalDesired += col.width;
        });
        
        var calculatedWidths = [];
        columns.forEach(function(col) {
            var proportion = totalDesired > 0 ? col.width / totalDesired : 1 / columns.length;
            var calculated = col.min_width + (remaining * proportion);
            calculated = Math.min(calculated, col.max_width);
            calculatedWidths.push(calculated.toFixed(1));
        });
        
        // Display preview
        var html = '<table class="noborder"><tr>';
        calculatedWidths.forEach(function(width, i) {
            var percentage = (width / availableWidth * 100).toFixed(1);
            html += '<td style="width:' + percentage + '%;background:#e0e0e0;padding:5px;text-align:center;">';
            html += width + 'mm<br>(' + percentage + '%)</td>';
        });
        html += '</tr></table>';
        
        $('#width-preview').html(html);
    };
    
    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        if ($('#column-config-table').length) {
            initColumnSortable('#column-config-table');
            
            // Auto-calculate preview on input change
            $('#column-config-table, #available_width').on('input change', 'input[type="number"]', function() {
                calculateWidthPreview();
            });
            
            // Initial preview
            calculateWidthPreview();
        }
    });
    
})(jQuery);
