<?php
// Simple migration runner for the todo module.
// Usage: open in browser or run from CLI: php migrate.php

$path = __DIR__ . '/sql/todo_schema.sql';
if (!file_exists($path)) {
    echo "Migration file not found: $path\n";
    exit(1);
}

require_once __DIR__ . '/../database/db.php';

$sql = file_get_contents($path);
if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    echo "Migration applied successfully.";
} else {
    echo "Migration failed: " . $conn->error;
    exit(1);
}

return true;
