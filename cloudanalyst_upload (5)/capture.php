<?php
/**
 * capture.php
 * Whitepaper lead capture — saves to CSV, returns 200 on success.
 *
 * Place this file at: public_html/capture.php
 * Leads saved to:     public_html/data/leads.csv  (auto-created)
 *
 * To add a new paper: the 'paper' field in the POST data identifies
 * which landing page submitted the form. Already handled below.
 */

// ── Security headers ────────────────────────────────
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// ── Only accept POST ────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

// ── Sanitize inputs ─────────────────────────────────
function clean(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

$first_name = clean($_POST['first_name'] ?? '');
$last_name  = clean($_POST['last_name']  ?? '');
$email      = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$title      = clean($_POST['title']      ?? '');
$industry   = clean($_POST['industry']   ?? '');
$company    = clean($_POST['company']    ?? '');
$paper      = clean($_POST['paper']      ?? 'unknown');

// ── Validate required fields ─────────────────────────
if (empty($first_name) || empty($last_name) || empty($email) || empty($title) || empty($industry)) {
    http_response_code(400);
    exit('Missing required fields');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    exit('Invalid email');
}

// ── Build CSV row ────────────────────────────────────
$timestamp = date('Y-m-d H:i:s');
$ip        = $_SERVER['REMOTE_ADDR'] ?? '';
$row = [
    $timestamp,
    $first_name,
    $last_name,
    $email,
    $title,
    $industry,
    $company,
    $paper,
    $ip
];

// ── Write to CSV ─────────────────────────────────────
$data_dir = __DIR__ . '/data';
$csv_file  = $data_dir . '/leads.csv';

// Create /data directory if it doesn't exist
if (!is_dir($data_dir)) {
    mkdir($data_dir, 0755, true);

    // Block direct web access to /data
    file_put_contents($data_dir . '/.htaccess', "Deny from all\n");
}

// Write header row if file is new
$is_new = !file_exists($csv_file);
$fh = fopen($csv_file, 'a');

if (!$fh) {
    http_response_code(500);
    exit('Could not open data file');
}

if ($is_new) {
    fputcsv($fh, ['timestamp', 'first_name', 'last_name', 'email', 'title', 'industry', 'company', 'paper', 'ip']);
}

fputcsv($fh, $row);
fclose($fh);

// ── Respond 200 ──────────────────────────────────────
http_response_code(200);
echo 'ok';
