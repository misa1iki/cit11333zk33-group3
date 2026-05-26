<?php
// ============================================================
//  config.php  –  DB config + class loader
//
//  Include this ONE file at the top of any page that needs
//  database access. It loads all classes automatically.
// ============================================================

// ----------------------------------------------------------
// DATABASE CONFIGURATION
// Change host/dbname/username/password to match your setup
// ----------------------------------------------------------
$config = [
    'host'     => 'sql303.infinityfree.com',
    'dbname'   => 'if0_42023215_students_db',
    'username' => 'if0_42023215',
    'password' => 'advancewebK33',          // XAMPP default is empty
];

// ----------------------------------------------------------
// AUTOLOAD ALL CLASSES
// Loads every .php file inside the /classes folder
// ----------------------------------------------------------
foreach (glob(__DIR__ . '/classes/*.php') as $file) {
    require_once $file;
}

// ----------------------------------------------------------
// CREATE THE DATABASE CONNECTION (single shared instance)
// ----------------------------------------------------------
$database = new Database($config);
$conn     = $database->getConnection();