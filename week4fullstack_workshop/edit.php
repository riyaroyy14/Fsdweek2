
<?php
require __DIR__ . '/connect.php';

$errors = [];

// Get course ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die('Invalid course ID.');
}

// Get existing course
$stmt = $pdo->prepare('SELECT * FROM courses WHERE course_id = :id');
$stmt->execute(['id' => $id]);

$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    die('Course not found.');
}

// Set existing values
$title = $course['title'];
$description = $course['description'];
$alt_text = $course['alt_text'];
$duration_weeks = $course['duration_weeks'];
$level_id = $course['level_id'];
$subject_id = $course['subject_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $alt_text = trim($_POST['alt_text'] ?? '');
    $duration_weeks = trim($_POST['duration_weeks'] ?? '');
    $level_id = trim($_POST['level_id'] ?? '');
    $subject_id = trim($_POST['subject_id'] ?? '');

    // Validate title
    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required and must not exceed 150 characters.';
    }

    // Validate duration
    $duration = filter_var($duration_weeks, FILTER_VALIDATE_INT);

    if ($duration === false || $duration < 1) {
        $errors[] = 'Enter a valid duration.';
    }

    // Validate level
    $level = filter_var($level_id, FILTER_VALIDATE_INT);

    if ($level === false || $level < 1) {
        $errors[] = 'Enter a valid level ID.';
    }

    // Validate subject
    $subject = filter_var($subject_id, FILTER_VALIDATE_INT);

    if ($subject === false || $subject < 1) {
        $errors[] = 'Enter a valid subject ID.';
    }

    // Keep existing image unless a new one is uploaded
    $image_url = $course['image_url'];
    $uploadedPath = null;

    if (isset($_FILES['file']) &&
        $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {

        $file = $_FILES['file'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed.';

        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image must not exceed 2 MB.';

        } else {

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file['tmp_name']);

            if (!isset($allowedTypes[$mimeType])) {
                $errors[] = 'Only JPG, PNG and WEBP images are allowed.';

            } else {

                $filename = bin2hex(random_bytes(16))
                    . '.' . $allowedTypes[$mimeType];

                $uploadDirectory = __DIR__ . '/uploads/';

                if (!is_dir($uploadDirectory) ||
                    !is_writable($uploadDirectory)) {

                    $errors[] = 'Uploads folder is missing or not writable.';

                } else {

                    $uploadedPath = $uploadDirectory . $filename;

                    if (move_uploaded_file($file['tmp_name'], $uploadedPath)) {
                        $image_url = $filename;
                    } else {
                        $errors[] = 'Could not save the new image.';
                    }
                }
            }
        }
    }

    // Update course
    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare(
                'UPDATE courses SET
                    title = :title,
                    description = :description,
                    image_url = :image_url,
                    alt_text = :alt_text,
                    duration_weeks = :duration,
                    level_id = :level,
                    subject_id = :subject
                 WHERE course_id = :id'
            );

            $stmt->execute([
                'title' => $title,
                'description' => $description,
                'image_url' => $image_url,
                'alt_text' => $alt_text,
                'duration' => $duration,
                'level' => $level,
                'subject' => $subject,
                'id' => $id
            ]);

            // Delete previous uploaded image after successful update
            $oldImage = $course['image_url'];

            if ($uploadedPath && $oldImage &&
                !filter_var($oldImage, FILTER_VALIDATE_URL) &&
                basename($oldImage) === $oldImage) {

                $oldPath = __DIR__ . '/uploads/' . $oldImage;

                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            // Remove new image if database update fails
            if ($uploadedPath && file_exists($uploadedPath)) {
                unlink($uploadedPath);
            }

            error_log($e->getMessage());
            $errors[] = 'Could not update course.';
        }
    }
}

// Prepare current image path for display
$currentImage = $course['image_url'] ?? '';

if ($currentImage !== '') {
    $currentImageSrc = filter_var($currentImage, FILTER_VALIDATE_URL)
        ? $currentImage
        : 'uploads/' . basename($currentImage);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course | LearnNest</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>

<header>
    <h1>LearnNest</h1>
    <p>Edit Course Details</p>
</header>

<main>

    <h2>Edit Course</h2>

    <?php if ($errors): ?>
        <ul class="errors">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">

        <label for="title">Course Title</label>
        <input
            type="text"
            id="title"
            name="title"
            value="<?= htmlspecialchars($title) ?>"
            required
        >

        <label for="description">Description</label>
        <textarea
            id="description"
            name="description"
        ><?= htmlspecialchars($description) ?></textarea>

        <label>Current Course Image</label>

        <?php if ($currentImage !== ''): ?>
            <img
                src="<?= htmlspecialchars($currentImageSrc) ?>"
                alt="<?= htmlspecialchars($alt_text) ?>"
                style="width:200px; height:auto;"
            >
        <?php else: ?>
            <p>No image uploaded.</p>
        <?php endif; ?>

        <label for="file">Upload New Image</label>
        <input
            type="file"
            id="file"
            name="file"
            accept=".jpg,.jpeg,.png,.webp"
        >

        <p>Leave empty to keep the current image.</p>

        <label for="alt_text">Image Alt Text</label>
        <input
            type="text"
            id="alt_text"
            name="alt_text"
            value="<?= htmlspecialchars($alt_text) ?>"
        >

        <label for="duration_weeks">Duration (Weeks)</label>
        <input
            type="number"
            id="duration_weeks"
            name="duration_weeks"
            min="1"
            value="<?= htmlspecialchars((string)$duration_weeks) ?>"
            required
        >

        <label for="level_id">Level ID</label>
        <input
            type="number"
            id="level_id"
            name="level_id"
            min="1"
            value="<?= htmlspecialchars((string)$level_id) ?>"
            required
        >

        <label for="subject_id">Subject ID</label>
        <input
            type="number"
            id="subject_id"
            name="subject_id"
            min="1"
            value="<?= htmlspecialchars((string)$subject_id) ?>"
            required
        >

        <button type="submit">Update Course</button>

    </form>

    <p><a href="index.php">Back to Courses</a></p>

</main>

</body>
</html>
