<?php
// Script to update protocol_answer table structure
require '../../main.inc.php';

echo "<h2>Updating Protocol Answer Table Structure</h2>";

// Check current table structure
$sql = "DESCRIBE ".MAIN_DB_PREFIX."checks5_protocol_answer";
$resql = $db->query($sql);

echo "<h3>Current Table Structure:</h3>";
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
} else {
    echo "<p>Error: ".$db->lasterror()."</p>";
}

echo "<h3>Adding Missing Columns:</h3>";

// Add answer column if not exists
$sql = "SHOW COLUMNS FROM ".MAIN_DB_PREFIX."checks5_protocol_answer LIKE 'answer'";
$resql = $db->query($sql);
if (!$resql || $db->num_rows($resql) == 0) {
    echo "<p>Adding 'answer' column...</p>";
    $sql = "ALTER TABLE ".MAIN_DB_PREFIX."checks5_protocol_answer ADD COLUMN answer text AFTER fk_checkpoint";
    $result = $db->query($sql);
    if ($result) {
        echo "<p>✓ 'answer' column added successfully</p>";
    } else {
        echo "<p>✗ Error adding 'answer' column: ".$db->lasterror()."</p>";
    }
} else {
    echo "<p>✓ 'answer' column already exists</p>";
}

// Add comments column if not exists
$sql = "SHOW COLUMNS FROM ".MAIN_DB_PREFIX."checks5_protocol_answer LIKE 'comments'";
$resql = $db->query($sql);
if (!$resql || $db->num_rows($resql) == 0) {
    echo "<p>Adding 'comments' column...</p>";
    $sql = "ALTER TABLE ".MAIN_DB_PREFIX."checks5_protocol_answer ADD COLUMN comments text AFTER answer_value";
    $result = $db->query($sql);
    if ($result) {
        echo "<p>✓ 'comments' column added successfully</p>";
    } else {
        echo "<p>✗ Error adding 'comments' column: ".$db->lasterror()."</p>";
    }
} else {
    echo "<p>✓ 'comments' column already exists</p>";
}

// Add date_modification column if not exists
$sql = "SHOW COLUMNS FROM ".MAIN_DB_PREFIX."checks5_protocol_answer LIKE 'date_modification'";
$resql = $db->query($sql);
if (!$resql || $db->num_rows($resql) == 0) {
    echo "<p>Adding 'date_modification' column...</p>";
    $sql = "ALTER TABLE ".MAIN_DB_PREFIX."checks5_protocol_answer ADD COLUMN date_modification datetime AFTER date_creation";
    $result = $db->query($sql);
    if ($result) {
        echo "<p>✓ 'date_modification' column added successfully</p>";
    } else {
        echo "<p>✗ Error adding 'date_modification' column: ".$db->lasterror()."</p>";
    }
} else {
    echo "<p>✓ 'date_modification' column already exists</p>";
}

echo "<h3>Updated Table Structure:</h3>";
// Show updated structure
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
} else {
    echo "<p>Error: ".$db->lasterror()."</p>";
}

echo "<p><strong>Table update complete!</strong></p>";
echo "<p><a href='protocol_card.php?action=create'>Test creating a new protocol</a></p>";
?>
