<?php

declare(strict_types=1);

require_once 'session.php';
require_once 'database.php';

// Fallback for servers running PHP older than 8.2 (such as the school's digm
// server), where mysqli_execute_query() doesn't exist yet. It does the same
// job with older mysqli functions: prepare the SQL, bind each value to its ?,
// then run it. On PHP 8.2 and newer the real function exists, so this block
// is skipped.
if (!function_exists('mysqli_execute_query')) {
function mysqli_execute_query(mysqli $mysql, string $query, ?array $params = null): mysqli_result|bool {
// Keep the latest statement alive until the next query, so
// mysqli_affected_rows() and mysqli_insert_id() still report its result
// (closing it would reset them).
static $last_statement = null;
 

$statement = mysqli_prepare($mysql, $query);
$last_statement = $statement;
 

if ($params !== null && $params !== []) {
$types = '';
foreach ($params as $value) {
$types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
}
$values = array_values($params);
mysqli_stmt_bind_param($statement, $types, ...$values);
}
 

mysqli_stmt_execute($statement);
 

// INSERT, UPDATE and DELETE return no rows: report success with true,
// like the real function, without asking for a result.
if (mysqli_stmt_result_metadata($statement) === false) {
return true;
}
 

return mysqli_stmt_get_result($statement);
}
}

// AI: ChatGPT, 2026-11-11. Assisted with implementing the admin guard,
// checking the session user ID and retrieving admin privileges through
// a prepared statement before allowing access to protected pages.

if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

$result = mysqli_execute_query(
  $conn,
  'SELECT is_admin
   FROM users
   WHERE id = ?',
  [$_SESSION['user_id']]
);

$user = mysqli_fetch_assoc($result);

if (!$user || !(bool) $user['is_admin']) {
  header('Location: login.php');
  exit;
}