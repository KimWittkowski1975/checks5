<?php
// Check actual table structure
require '../../main.inc.php';

echo "<h2>Current Protocol Answer Table Structure</h2>";

$sql = "DESCRIBE ".MAIN_DB_PREFIX."checks5_protocol_answer";
$resql = $db->query($sql);

if ($resql) {
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    $has_answer = false;
    $has_comments = false;
    while ($obj = $db->fetch_object($resql)) {
        echo "<tr>";
        echo "<td>".$obj->Field."</td>";
        echo "<td>".$obj->Type."</td>";
        echo "<td>".$obj->Null."</td>";
        echo "<td>".$obj->Key."</td>";
        echo "<td>".$obj->Default."</td>";
        echo "<td>".$obj->Extra."</td>";
        echo "</tr>";
        
        if ($obj->Field == 'answer') $has_answer = true;
        if ($obj->Field == 'comments') $has_comments = true;
    }
    echo "</table>";
    
    echo "<p><strong>Has 'answer' column:</strong> " . ($has_answer ? "YES" : "NO") . "</p>";
    echo "<p><strong>Has 'comments' column:</strong> " . ($has_comments ? "YES" : "NO") . "</p>";
    
    if (!$has_answer || !$has_comments) {
        echo "<h3>Adding missing columns...</h3>";
        
        if (!$has_answer) {
            $sql_add = "ALTER TABLE ".MAIN_DB_PREFIX."checks5_protocol_answer ADD COLUMN answer TEXT";
            $result = $db->query($sql_add);
            echo "<p>Adding 'answer' column: " . ($result ? "SUCCESS" : "FAILED - ".$db->lasterror()) . "</p>";
        }
        
        if (!$has_comments) {
            $sql_add = "ALTER TABLE ".MAIN_DB_PREFIX."checks5_protocol_answer ADD COLUMN comments TEXT";
            $result = $db->query($sql_add);
            echo "<p>Adding 'comments' column: " . ($result ? "SUCCESS" : "FAILED - ".$db->lasterror()) . "</p>";
        }
        
        echo "<h3>Updated structure:</h3>";
        $sql = "DESCRIBE ".MAIN_DB_PREFIX."checks5_protocol_answer";
        $resql = $db->query($sql);
        if ($resql) {
            echo "<table border='1'>";
            echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
            while ($obj = $db->fetch_object($resql)) {
                echo "<tr>";
                echo "<td>".$obj->Field."</td>";
                echo "<td>".$obj->Type."</td>";
                echo "<td>".$obj->Null."</td>";
                echo "<td>".$obj->Key."</td>";
                echo "<td>".$obj->Default."</td>";
                echo "<td>".$obj->Extra."</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }
} else {
    echo "<p>Error: ".$db->lasterror()."</p>";
}
?>
