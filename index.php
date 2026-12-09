<?php

declare(strict_types=1);

require_once 'session.php';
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

$is_admin = false;

if (isset($_SESSION['user_id'])) {
  $user_result = mysqli_execute_query(
    $conn,
    'SELECT is_admin
     FROM users
     WHERE id = ?',
    [$_SESSION['user_id']]
  );

  $current_user = mysqli_fetch_assoc($user_result);

  if ($current_user) {
    $is_admin = (bool) $current_user['is_admin'];
  }
}

$search = trim($_GET['q'] ?? '');

// Get the selected category from the URL.
$category = trim($_GET['category'] ?? '');


// AI: ChatGPT, 2026-12-01 and 2026-12-02. Assisted with category
// filtering, combining prepared search conditions, counting matching
// recipes, and implementing nine-recipe pagination using LIMIT and OFFSET.

$recipes_per_page = 9;

$page = filter_var(
  $_GET['page'] ?? 1,
  FILTER_VALIDATE_INT,
  ['options' => ['min_range' => 1]]
);

if ($page === false) {
  $page = 1;
}

// Get all available categories from the database.
$category_result = mysqli_query(
  $conn,
  "SELECT DISTINCT category
   FROM recipes
   WHERE category IS NOT NULL
     AND category <> ''
   ORDER BY category"
);

$categories = mysqli_fetch_all($category_result, MYSQLI_ASSOC);

// Determine which recipes to display.

// Build the search and category conditions.

$where_conditions = [];
$params = [];

if ($search !== '') {
  $search_term = '%' . $search . '%';

  $where_conditions[] = '(
    title LIKE ?
    OR description LIKE ?
    OR ingredients LIKE ?
    OR steps LIKE ?
  )';

  $params[] = $search_term;
  $params[] = $search_term;
  $params[] = $search_term;
  $params[] = $search_term;
}

if ($category !== '') {
  $where_conditions[] = 'category = ?';
  $params[] = $category;
}

// Combine the conditions into one WHERE clause.

$where_sql = '';

if (!empty($where_conditions)) {
  $where_sql = ' WHERE ' . implode(' AND ', $where_conditions);
}

// Count the total number of matching recipes.

$count_result = mysqli_execute_query(
  $conn,
  'SELECT COUNT(*) AS total FROM recipes' . $where_sql,
  $params
);

$count_row = mysqli_fetch_assoc($count_result);
$total_recipes = (int) $count_row['total'];

// Calculate the total number of pages.

$total_pages = max(
  1,
  (int) ceil($total_recipes / $recipes_per_page)
);

// Prevent page numbers beyond the available pages.

$page = min($page, $total_pages);

// Calculate how many recipes to skip.

$offset = ($page - 1) * $recipes_per_page;

// Retrieve only the recipes for the current page.

$result = mysqli_execute_query(
  $conn,
  'SELECT id, title, description, ingredients, steps, image
   FROM recipes'
   . $where_sql .
   ' ORDER BY title ASC
     LIMIT ? OFFSET ?',
  [
    ...$params,
    $recipes_per_page,
    $offset
  ]
);

$recipes = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Build page URLs while preserving search and category.
// AI: ChatGPT, 2026-12-02. Assisted with constructing pagination URLs
// using http_build_query() to preserve search and category selections.

function page_url(
  int $page_number,
  string $search,
  string $category
): string {
  return 'index.php?' . http_build_query([
    'q' => $search,
    'category' => $category,
    'page' => $page_number
  ]);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UXID 241 Cookbook</title>
  <link rel="stylesheet" href="assets/styles/style.css?v=10">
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
          <a href="manage_recipes.php">Manage Recipes</a>
          <a href="logout.php">Logout</a>
        <?php else: ?>
          <a href="login.php">Login</a>
          <a href="register.php">Register</a>
          <a href="manage_recipes.php">Manage Recipes</a>
        <?php endif; ?>
      </nav>

    </div>
  </header>

  <?php if ($is_admin): ?>
    <p class="admin_label">ADMIN</p>
  <?php endif; ?>

  <!-- AI: ChatGPT, 2026-12-01 and 2026-12-02. Assisted with category
     dropdown generation, pagination controls, and adapting the search
     form markup to my existing visual design. -->

  <main>

    <form class="search_form" action="index.php" method="GET">

      <div class="form_field">
        <label for="q">Search:</label>
        <input
          type="search"
          id="q"
          name="q"
          value="<?= e($search); ?>"
          placeholder="Search recipes..."
        >
      </div>

      <div class="form_field">
        <label for="category">Category:</label>
        <select id="category" name="category">
          <option value="">All Categories</option>
          <?php foreach ($categories as $category_option): ?>
            <option
              value="<?= e($category_option['category']); ?>"
              <?= $category === $category_option['category'] ? 'selected' : ''; ?>
            >
              <?= e($category_option['category']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit">Search</button>

    </form>

    <h2 class="recipes_heading">Available Recipes:</h2>

    <nav class="pagination" aria-label="Recipe pages">

      <?php if ($page > 1): ?>
        <a href="<?= e(page_url($page - 1, $search, $category)); ?>" aria-label="Previous page">&larr;</a>
      <?php else: ?>
        <span class="pagination_disabled" aria-hidden="true">&larr;</span>
      <?php endif; ?>

      <span class="pagination_status">Page <?= $page; ?> of <?= $total_pages; ?></span>

      <?php if ($page < $total_pages): ?>
        <a href="<?= e(page_url($page + 1, $search, $category)); ?>" aria-label="Next page">&rarr;</a>
      <?php else: ?>
        <span class="pagination_disabled" aria-hidden="true">&rarr;</span>
      <?php endif; ?>

    </nav>

    <?php if (empty($recipes)): ?>

      <p class="no_results">
        No recipes found for "<?= e($search); ?>".
      </p>

    <?php else: ?>

      <div class="recipe_grid">

        <?php foreach ($recipes as $recipe): ?>

          <a
            class="recipe_card_link"
            href="recipe.php?id=<?= (int) $recipe['id']; ?>"
          >
            <article class="recipe_card">

              <img
                class="recipe_image"
                src="<?= e($recipe['image']); ?>"
                alt="<?= e($recipe['title']); ?>"
              >

              <div class="recipe_content">
                <h3><?= e($recipe['title']); ?></h3>
                <p><?= e($recipe['description']); ?></p>
              </div>

            </article>
          </a>

        <?php endforeach; ?>

      </div>

    <?php endif; ?>

    <nav class="pagination" aria-label="Recipe pages">

      <?php if ($page > 1): ?>
        <a href="<?= e(page_url($page - 1, $search, $category)); ?>" aria-label="Previous page">&larr;</a>
      <?php else: ?>
        <span class="pagination_disabled" aria-hidden="true">&larr;</span>
      <?php endif; ?>

      <span class="pagination_status">Page <?= $page; ?> of <?= $total_pages; ?></span>

      <?php if ($page < $total_pages): ?>
        <a href="<?= e(page_url($page + 1, $search, $category)); ?>" aria-label="Next page">&rarr;</a>
      <?php else: ?>
        <span class="pagination_disabled" aria-hidden="true">&rarr;</span>
      <?php endif; ?>

    </nav>

  </main>

</body>
</html>
