<?php

declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

session_start();

require 'database.php';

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
function e(string $value): string {
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Get the selected recipe from the database.

$id = (int) ($_GET['id'] ?? 0);

$result = mysqli_execute_query(
  $conn,
  'SELECT *
   FROM recipes
   WHERE id = ?',
  [$id]
);

$recipe = mysqli_fetch_assoc($result);

if (!$recipe) {
  http_response_code(404);
  exit('Recipe not found.');
}

// Separate steps, titles, and images into matching arrays.

$steps = explode('*', $recipe['steps']);
$step_titles = explode('*', $recipe['step_titles'] ?? '');
$step_images = explode('*', $recipe['step_images'] ?? '');
$step_images_retina = explode('*', $recipe['step_images_retina'] ?? '');

// Match cooking tool names to their image filename prefixes.

$tool_image_names = [
  '11" PFOA-Free CTX Nonstick Pan' => '11-pfoa-free-ctx-nonstick-pan',
  '12.5" PFOA-Free CTX Nonstick Pan' => '12-5-pfoa-free-ctx-nonstick-pan',
  'Box Grater' => 'box-grater',
  'Garlic Press' => 'garlic-press',
  'Large Maple Cutting Board' => 'large-maple-cutting-board',
  'Olive Wood Spoon' => 'olive-wood-spoon',
  'Quarter Sheet Pan' => 'quarter-sheet-pan',
  'Salad Spinner Family Plan' => 'salad-spinner-family-plan',
  'Slotted Spatula' => 'slotted-spatula',
  'Stainless Steel Strainer' => 'stainless-steel-strainer',
];

// Check whether an optional image exists

function image_exists(string $path): bool {
  $path = trim($path);
  if ($path === '' || !str_starts_with($path, 'assets/')) {
    return false;
  }

  $assets_directory = realpath(__DIR__ . '/assets');
  $image_file = realpath(__DIR__ . '/' . $path);

  return $assets_directory !== false
    && $image_file !== false
    && str_starts_with(
      $image_file,
      $assets_directory . DIRECTORY_SEPARATOR
    )
    && is_file($image_file);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($recipe['title']); ?> | UXID 241 Cookbook</title>
  <link rel="stylesheet" href="assets/styles/style.css">
</head>

<body>
  <header class="site_header">
    <div class="header_content">

      <div>
        <h1 class="site_title">UXID 241 COOKBOOK</h1>
        <p class="project_by">Project by: Nick Murray</p>
      </div>

      <nav class="site_nav">
        <a href="index.php">Home</a>
        <?php if (isset($_SESSION['user_id'])): ?>
          <a href="logout.php">Logout</a>
        <?php else: ?>
          <a href="login.php">Login</a>
          <a href="register.php">Register</a>
        <?php endif; ?>
      </nav>

    </div>
  </header>

  <main class="recipe_page">

    <a href="index.php">← Back to recipes</a>

    <!-- Recipe Header -->

    <!-- Clarifiying here, since this is where it really starts,
     there are PHP if statements for basically everything being
     called from a column in the recipes table in the database.
     While yes, all of these things should be there, the conditionals
     are there just as a precaution. Not because I'm expecting anything
     to not be there from my table. Especially considering the fact
     users can submit recipes, if they forget something, I want these
     if statements so that there aren't crappy looking errors or
     things breaking because they didn't include an image.-->

    <div class="recipe_overview">

      <section class="recipe_header">
        <h2><?= e($recipe['title']); ?></h2>

        <?php if (!empty($recipe['subtitle'])): ?>
          <h3 class="recipe_subtitle">
            <?= e($recipe['subtitle']); ?>
          </h3>
        <?php endif; ?>
        <div class="recipe_metadata">

          <?php if (!empty($recipe['category'])): ?>
            <p>Category: <?= e($recipe['category']); ?></p>
          <?php endif; ?>

          <?php if (!empty($recipe['servings'])): ?>
            <p>Servings: <?= (int) $recipe['servings']; ?></p>
          <?php endif; ?>

        </div>

        <?php if (image_exists($recipe['image'] ?? '')): ?>
          <img
            class="recipe_page_image"
            src="<?= e($recipe['image']); ?>"
            alt="<?= e($recipe['title']); ?>"
          >
        <?php endif; ?>

        <p class="recipe_description">
          <?= e($recipe['description']); ?>
        </p>

      </section>

      <!-- Ingredients -->

      <section class="recipe_ingredients">

        <h3>Ingredients</h3>

        <!-- This next line is just a trim for one big block of text, unlike the ingredients that have already been separated. -->

        <p><?= nl2br(e($recipe['ingredients'])); ?></p>

        <?php if (image_exists($recipe['ingredients_image'] ?? '')): ?>
          <img
            class="ingredients_image"
            src="<?= e($recipe['ingredients_image']); ?>"
            alt="Ingredients for <?= e($recipe['title']); ?>"
          >
        <?php endif; ?>

      </section>

    </div>

    <!-- Instructions -->

    <section class="recipe_instructions">

      <h3>Instructions</h3>

      <ol class="recipe_steps">

        <?php foreach ($steps as $index => $step): ?>

          <?php
            $step_title = trim($step_titles[$index] ?? '');
            $step_image = trim($step_images[$index] ?? '');
            $retina_image = trim($step_images_retina[$index] ?? '');
          ?>

          <li class="recipe_step">

            <div class="step_content">

              <?php if ($step_title !== ''): ?>
                <h4><?= e($step_title); ?></h4>
              <?php endif; ?>

            </div>

            <?php if (image_exists($step_image)): ?>

              <img
                class="step_image"
                src="<?= e($step_image); ?>"
                <?php if (image_exists($retina_image)): ?>
                  srcset="<?= e($retina_image); ?> 2x"
                <?php endif; ?>
                alt="Step <?= $index + 1; ?> of <?= e($recipe['title']); ?>"
                loading="lazy"
              >

            <?php endif; ?>

            <div class="step_content">
              <p><?= e(trim($step)); ?></p>
            </div>

          </li>

        <?php endforeach; ?>

      </ol>

    </section>

    <!-- Additional Tips -->

    <?php if (!empty($recipe['tip_text'])): ?>

      <section class="recipe_tips">

        <h3>Additional Tips</h3>

        <?php if (!empty($recipe['tip_title'])): ?>
          <h4><?= e($recipe['tip_title']); ?></h4>
        <?php endif; ?>

        <p><?= nl2br(e($recipe['tip_text'])); ?></p>

        <?php if (image_exists($recipe['tip_image'] ?? '')): ?>
          <img
            class="tip_image"
            src="<?= e($recipe['tip_image']); ?>"
            alt="Additional recipe tip"
          >
        <?php endif; ?>

      </section>

    <?php endif; ?>

  </main>

</body>
</html>
