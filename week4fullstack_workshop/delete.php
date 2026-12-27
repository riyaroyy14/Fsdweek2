
<?php
require __DIR__ . '/connect.php';

// Get course ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die('Invalid course ID.');
}

// Find course
$stmt = $pdo->prepare(
    'SELECT * FROM courses WHERE course_id = :id'
);
$stmt->execute(['id' => $id]);

$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    die('Course not found.');
}

// Delete course after confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stmt = $pdo->prepare(
        'DELETE FROM courses WHERE course_id = :id'
    );

    $stmt->execute(['id' => $id]);

    // Delete associated uploaded image
    $image = $course['image_url'] ?? '';

    if (
        $stmt->rowCount() > 0 &&
        $image !== '' &&
        !filter_var($image, FILTER_VALIDATE_URL) &&
        basename($image) === $image
    ) {
        $imagePath = __DIR__ . '/uploads/' . $image;

        if (is_file($imagePath)) {
            unlink($imagePath);
        }
    }

    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Course | LearnNest</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>

<header>
    <h1>LearnNest</h1>
    <p>Delete Course</p>
</header>

<main>

    <h2>Confirm Course Deletion</h2>

    <p>
        Are you sure you want to delete
        <strong><?= htmlspecialchars($course['title']) ?></strong>?
    </p>

    <form method="post">
        <button type="submit">Yes, Delete Course</button>
        <a href="index.php">Cancel</a>
    </form>

</main>

</body>
</html>
