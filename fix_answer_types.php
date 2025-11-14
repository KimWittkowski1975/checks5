<?php
// Load Dolibarr environment
require '../../main.inc.php';

$action = GETPOST('action', 'alpha');

if ($action == 'fix') {
    echo "<h2>Fixing Answer Types...</h2>";
    
    // Set all existing checkpoints to dropdown type if they have no answer_type
    $sql_update = "UPDATE ".MAIN_DB_PREFIX."checks5_checkpoint SET answer_type = 'dropdown' WHERE answer_type IS NULL OR answer_type = ''";
    $result = $db->query($sql_update);
    
    if ($result) {
        $affected = $db->affected_rows($result);
        echo "<p style='color: green;'>Successfully updated $affected checkpoints to 'dropdown' type.</p>";
    } else {
        echo "<p style='color: red;'>Error updating: " . $db->lasterror() . "</p>";
    }
    
    echo "<p><a href='debug_all_checkpoints.php'>Check results</a></p>";
    echo "<p><a href='checkpoint_list.php'>Back to checkpoint list</a></p>";
} else {
    echo "<h2>Fix Answer Types</h2>";
    echo "<p>This will set all checkpoints with empty answer_type to 'dropdown'.</p>";
    echo "<p><strong>Current checkpoints with empty answer_type:</strong></p>";
    
    $sql_check = "SELECT rowid, label, answer_type FROM ".MAIN_DB_PREFIX."checks5_checkpoint WHERE answer_type IS NULL OR answer_type = ''";
    $resql = $db->query($sql_check);
    
    if ($resql && $db->num_rows($resql)) {
        echo "<ul>";
        while ($obj = $db->fetch_object($resql)) {
            echo "<li>ID " . $obj->rowid . ": " . $obj->label . " (current: '" . $obj->answer_type . "')</li>";
        }
        echo "</ul>";
        
        echo "<p><a href='?action=fix' style='background: #007cba; color: white; padding: 10px; text-decoration: none;'>Fix Answer Types</a></p>";
    } else {
        echo "<p style='color: green;'>All checkpoints already have answer_type set!</p>";
    }
}
?>
