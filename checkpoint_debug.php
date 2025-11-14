<?php
// Load Dolibarr environment
require '../../main.inc.php';

echo "<h2>Checkpoint Answer Types Debug</h2>";
echo "<p>Checking which answer types are currently set...</p>";

$sql = "SELECT rowid, label, answer_type, active FROM ".MAIN_DB_PREFIX."checks5_checkpoint ORDER BY rowid";
$resql = $db->query($sql);

if ($resql) {
    echo "<table border='1' style='border-collapse: collapse;' cellpadding='8'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>ID</th><th>Label</th><th>Answer Type</th><th>Active</th><th>Action</th>";
    echo "</tr>";
    
    while ($obj = $db->fetch_object($resql)) {
        $bg_color = '';
        if (empty($obj->answer_type)) $bg_color = 'background: #ffeeee;';
        elseif ($obj->answer_type == 'dropdown') $bg_color = 'background: #eeffee;';
        elseif ($obj->answer_type == 'select') $bg_color = 'background: #eeeeff;';
        elseif ($obj->answer_type == 'text') $bg_color = 'background: #ffffee;';
        
        echo "<tr style='$bg_color'>";
        echo "<td>" . $obj->rowid . "</td>";
        echo "<td>" . $obj->label . "</td>";
        echo "<td><strong>" . ($obj->answer_type ? $obj->answer_type : 'EMPTY/NULL') . "</strong></td>";
        echo "<td>" . ($obj->active ? 'Yes' : 'No') . "</td>";
        echo "<td><a href='checkpoint_card.php?id=".$obj->rowid."' target='_blank'>View</a></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Legend:</h3>";
    echo "<ul>";
    echo "<li style='background: #ffeeee; padding: 5px;'>Red: Empty/NULL answer_type</li>";
    echo "<li style='background: #eeffee; padding: 5px;'>Green: dropdown type</li>";
    echo "<li style='background: #eeeeff; padding: 5px;'>Blue: select type</li>";
    echo "<li style='background: #ffffee; padding: 5px;'>Yellow: text type</li>";
    echo "</ul>";
    
    echo "<h3>Quick Fix Options:</h3>";
    echo "<p><a href='?action=fix_empty' style='background: #007cba; color: white; padding: 10px; text-decoration: none; margin: 5px;'>Set all EMPTY to 'select'</a></p>";
    echo "<p><a href='?action=fix_dropdown' style='background: #28a745; color: white; padding: 10px; text-decoration: none; margin: 5px;'>Set all to 'dropdown'</a></p>";
    
} else {
    echo "<p style='color: red;'>Error: " . $db->lasterror() . "</p>";
}

// Handle fix actions
$action = GETPOST('action', 'alpha');
if ($action == 'fix_empty') {
    $sql_fix = "UPDATE ".MAIN_DB_PREFIX."checks5_checkpoint SET answer_type = 'select' WHERE answer_type IS NULL OR answer_type = ''";
    $result = $db->query($sql_fix);
    if ($result) {
        echo "<p style='color: green; font-weight: bold;'>✓ Fixed empty answer_types to 'select'</p>";
        echo "<p><a href='checkpoint_debug.php'>Refresh to see results</a></p>";
    } else {
        echo "<p style='color: red;'>Error: " . $db->lasterror() . "</p>";
    }
}

if ($action == 'fix_dropdown') {
    $sql_fix = "UPDATE ".MAIN_DB_PREFIX."checks5_checkpoint SET answer_type = 'dropdown'";
    $result = $db->query($sql_fix);
    if ($result) {
        echo "<p style='color: green; font-weight: bold;'>✓ Set all answer_types to 'dropdown'</p>";
        echo "<p><a href='checkpoint_debug.php'>Refresh to see results</a></p>";
    } else {
        echo "<p style='color: red;'>Error: " . $db->lasterror() . "</p>";
    }
}
?>
