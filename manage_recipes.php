<?php

declare(strict_types=1);

require 'admin_guard.php';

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

// AI: ChatGPT, 2026-11-11. Assisted with building the recipe management
// page, retrieving existing recipes, and displaying administrative controls.

$result = mysqli_query(
  $conn,
  'SELECT id, title, subtitle, description, category, servings, ingredients, steps, image FROM recipes'
);

$category_result = mysqli_query(
  $conn,
  "SELECT DISTINCT category
   FROM recipes
   WHERE category IS NOT NULL
     AND category <> ''
   ORDER BY category"
);

$categories = mysqli_fetch_all($category_result, MYSQLI_ASSOC);

$recipes = mysqli_fetch_all($result, MYSQLI_ASSOC);

$title = '';
$description = '';
$ingredients = '';
$steps = '';
$errors = [];
$subtitle = '';
$category = '';
$servings = '';

// AI: ChatGPT, 2026-11-11 and 2026-12-02. Assisted with processing
// recipe creation forms and implementing server-side field validation,
// including category, subtitle, and servings.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  if (
    empty($_POST) &&
    empty($_FILES) &&
    ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
  ) {
    $errors[] = 'The uploaded file is too large.';

  } else {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $ingredients = trim($_POST['ingredients'] ?? '');
    $steps = trim($_POST['steps'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $servings = trim($_POST['servings'] ?? '');
  }

  if ($title === '') {
    $errors[] = 'Title is required.';
  }

  if ($description === '') {
    $errors[] = 'Description is required.';
  }

  if ($ingredients === '') {
    $errors[] = 'Ingredients are required.';
  }

  if ($steps === '') {
    $errors[] = 'Steps are required.';
  }

  if (
    !isset($_FILES['image']) ||
    $_FILES['image']['error'] !== UPLOAD_ERR_OK
  ) {
    $errors[] = 'A valid recipe image is required.';
  }

// AI: ChatGPT, 2026-11-18. Assisted with image upload validation,
// MIME type checking, file-size restrictions, and randomized filenames.

  $tmp_name = '';
  $mime_type = '';

  $allowed_types = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
  ];

  if ($category === '') {
    $errors[] = 'Category is required.';
  }

  if (
    filter_var(
      $servings,
      FILTER_VALIDATE_INT,
      ['options' => ['min_range' => 1]]
    ) === false
  ) {
    $errors[] = 'Servings must be a positive whole number.';
  }

  if (mb_strlen($subtitle) > 255) {
    $errors[] = 'Subtitle must be 255 characters or fewer.';
  }

  if (
    isset($_FILES['image']) &&
    $_FILES['image']['error'] === UPLOAD_ERR_OK
  ) {
    $tmp_name = $_FILES['image']['tmp_name'];

    $max_file_size = 5 * 1024 * 1024;

    if ($_FILES['image']['size'] > $max_file_size) {
      $errors[] = 'Image must be 5 MB or smaller.';
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE); // this is the part that actually checks if it's the right file type!
    $mime_type = $finfo->file($tmp_name);

    if (!isset($allowed_types[$mime_type])) { // using the last thing, if this is false, this is where the image gets rejected.
      $errors[] = 'Image must be a JPEG or PNG file.';
    }

    if (getimagesize($tmp_name) === false) { // this is just a more general check less related to sanitizing malicious stuff and more to make sure the code can actually interpret it as an image.
      $errors[] = 'Uploaded file is not a valid image.';
    }
  }

// AI: ChatGPT, 2026-11-11 and 2026-11-18. Assisted with storing
// validated uploaded images and inserting new recipes into the database
// using a prepared INSERT statement.

  if (empty($errors)) {
    $extension = $allowed_types[$mime_type];
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;

    $upload_directory = __DIR__ . '/assets/uploads/';
    $destination = $upload_directory . $filename;

    if (move_uploaded_file($tmp_name, $destination)) {
      $image_path = 'assets/uploads/' . $filename;

      mysqli_execute_query(
        $conn,
        'INSERT INTO recipes
         (title, subtitle, description, category, servings, ingredients, steps, image)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$title,
        $subtitle,
        $description,
        $category,
        (int) $servings,
        $ingredients,
        $steps,
        $image_path
        ]
      );

      header('Location: manage_recipes.php');
      exit;
    }

    $errors[] = 'Image could not be saved.';
  }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Recipes | UXID 241 Cookbook</title>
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
        <a href="manage_recipes.php">Manage Recipes</a>
        <a href="logout.php">Logout</a>
      </nav>

    </div>
  </header>

  <p class="admin_label">ADMIN</p>
  <main>

    <h2>Create Recipe</h2>

    <?php foreach ($errors as $error): ?>
      <p><?= e($error); ?></p>
    <?php endforeach; ?>

  <form class="recipe_form" action="manage_recipes.php" method="POST" enctype="multipart/form-data">

      <div class="form_field">
        <label for="title">Title</label>
        <input
          type="text"
          id="title"
          name="title"
          required
          value="<?= e($title); ?>"
        >
      </div>

      <div class="form_field">
        <label for="subtitle">Subtitle (Optional)</label>
        <input
          type="text"
          id="subtitle"
          name="subtitle"
          maxlength="255"
          value="<?= e($subtitle); ?>"
        >
      </div>

      <div class="form_field">
        <label for="category">Category</label>
        <select id="category" name="category" required>
          <option value="">Select a category</option>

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

      <div class="form_field">
        <label for="servings">Servings</label>
        <input
          type="number"
          id="servings"
          name="servings"
          min="1"
          step="1"
          required
          value="<?= e($servings); ?>"
        >
      </div>

      <div class="form_field form_field_full">
        <label for="description">Description</label>
        <textarea
          id="description"
          name="description"
          required
        ><?= e($description); ?></textarea>
      </div>

      <div class="form_field form_field_full">
        <label for="ingredients">Ingredients</label>
        <textarea
          id="ingredients"
          name="ingredients"
          required
        ><?= e($ingredients); ?></textarea>
      </div>

      <div class="form_field form_field_full">
        <label for="steps">Steps</label>
        <p class="form_hint">Separate each step with an asterisk (*).</p>
        <textarea
          id="steps"
          name="steps"
          required
        ><?= e($steps); ?></textarea>
      </div>

      <div class="form_field form_field_full">
        <label for="image">Recipe Image</label>
        <input
          type="file"
          id="image"
          name="image"
          accept=".jpg,.jpeg,.png,image/jpeg,image/png"
          required
        >
      </div>

      <div class="form_actions">
        <button type="submit">Create Recipe</button>
      </div>

  </form>

    <h2>Manage Existing Recipes</h2>

    <div class="recipe_grid">

      <?php foreach ($recipes as $recipe): ?>

        <article class="recipe_card">

          <img
            class="recipe_image"
            src="<?= e($recipe['image']); ?>"
            alt="<?= e($recipe['title']); ?>"
          >

          <div class="recipe_content">

            <h3><?= e($recipe['title']); ?></h3>
            <p><?= e($recipe['description']); ?></p>

            <div class="recipe_actions">

              <a class="button" href="edit_recipe.php?id=<?= (int) $recipe['id']; ?>">
                Edit
              </a>

              <form
                action="delete_recipe.php"
                method="POST"
                onsubmit="return confirm('Are you sure you want to delete this recipe?');"
              >
                <input
                  type="hidden"
                  name="id"
                  value="<?= (int) $recipe['id']; ?>"
                >

                <button type="submit">Delete</button>
              </form>

            </div>

          </div>

        </article>

      <?php endforeach; ?>

    </div>

  </main>

</body>
</html>
