
<?php
require __DIR__ . '/connect.php';

// ==========================================
// PART 2: SEARCH AND FILTER
// ==========================================

// Get search value
$search = trim($_GET['q'] ?? '');

// Get filter value
$filter = trim($_GET['filter'] ?? '');

// Validate filter
if (
    $filter !== '' &&
    (!ctype_digit($filter) || (int)$filter < 1)
) {
    $filter = '';
}

// Pagination settings
$perPage = 10;

$page = filter_var(
    $_GET['page'] ?? 1,
    FILTER_VALIDATE_INT
);

if ($page === false || $page < 1) {
    $page = 1;
}

// Build SQL conditions
$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'title LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = 'level_id = :filter';
    $params['filter'] = (int)$filter;
}

// Create WHERE clause
$whereSQL = '';

if (!empty($where)) {
    $whereSQL = ' WHERE ' . implode(' AND ', $where);
}

// ==========================================
// COUNT MATCHING COURSES
// ==========================================

$countSQL = 'SELECT COUNT(*) FROM courses' . $whereSQL;

$countStmt = $pdo->prepare($countSQL);
$countStmt->execute($params);

$totalCourses = (int)$countStmt->fetchColumn();

// Calculate total pages
$totalPages = max(
    1,
    (int)ceil($totalCourses / $perPage)
);

// Validate page number
if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// ==========================================
// GET COURSES FOR CURRENT PAGE
// ==========================================

$sql = 'SELECT * FROM courses'
     . $whereSQL
     . ' ORDER BY course_id ASC
         LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);

// Bind search and filter values
foreach ($params as $key => $value) {

    $stmt->bindValue(
        ':' . $key,
        $value,
        $key === 'filter'
            ? PDO::PARAM_INT
            : PDO::PARAM_STR
    );

}

// Bind pagination values
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// GET BEGINNER COURSES
// ==========================================

$beginnerStmt = $pdo->prepare(
    'SELECT * FROM courses
     WHERE level_id = 1
     ORDER BY course_id ASC'
);

$beginnerStmt->execute();

$beginnerCourses = $beginnerStmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// GET ALL COURSES
// ==========================================

$allStmt = $pdo->query(
    'SELECT * FROM courses ORDER BY course_id ASC'
);

$allCourses = $allStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total study weeks
$totalWeeks = 0;

foreach ($allCourses as $item) {
    $totalWeeks += (int)$item['duration_weeks'];
}

// ==========================================
// COURSE LEVEL NAMES
// ==========================================

$levels = [
    1 => 'Beginner',
    2 => 'Intermediate',
    3 => 'Advanced'
];

// ==========================================
// PAGINATION URL FUNCTION
// ==========================================

function pageUrl($pageNumber, $search, $filter) {

    $query = [
        'page' => $pageNumber
    ];

    if ($search !== '') {
        $query['q'] = $search;
    }

    if ($filter !== '') {
        $query['filter'] = $filter;
    }

    return 'index.php?' . http_build_query($query);
}

// ==========================================
// IMAGE DISPLAY FUNCTION
// ==========================================

function courseImage($image) {

    if (empty($image)) {
        return '';
    }

    // External image URL
    if (filter_var($image, FILTER_VALIDATE_URL)) {
        return $image;
    }

    // Uploaded image
    return 'uploads/' . basename($image);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>LearnNest | Student Learning Platform</title>

    <link rel="stylesheet" href="styles.css">

    <style>

        /* GENERAL LAYOUT */

        section {
            padding: 30px 5%;
            text-align: center;
        }

        section h2 {
            color: #173e60;
            margin-bottom: 10px;
        }

        section > p {
            margin-bottom: 20px;
        }

        /* NAVIGATION */

        header nav {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        header nav a {
            color: white;
            text-decoration: none;
        }

        header nav a:hover {
            color: #ffd166;
        }

        /* HERO SECTION */

        .hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 30px;
            padding: 40px 5%;
            text-align: left;
        }

        .hero-content {
            flex: 1;
        }

        .hero-image {
            flex: 1;
        }

        .hero-image img {
            width: 100%;
            max-height: 250px;
            object-fit: cover;
            border-radius: 8px;
        }

        /* COURSE GRID */

        .course-grid {
            display: grid;
            grid-template-columns: repeat(
                auto-fit,
                minmax(220px, 1fr)
            );
            gap: 18px;
            text-align: left;
        }

        .course-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 7px;
            padding: 12px;
            overflow: hidden;
        }

        .course-card img {
            width: 100%;
            height: 145px;
            object-fit: cover;
            border-radius: 5px;
        }

        .course-card h3 {
            margin: 10px 0;
            color: #173e60;
        }

        .course-card p {
            font-size: 13px;
            margin: 7px 0;
        }

        .course-actions {
            display: flex;
            gap: 12px;
            margin-top: 12px;
        }

        .course-actions a {
            color: #173e60;
            text-decoration: none;
            font-weight: bold;
        }

        .course-actions a:hover {
            color: #e58b35;
        }

        /* SEARCH AND FILTER */

        .search-form {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin: 25px auto;
        }

        .search-form input,
        .search-form select {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
        }

        .search-form button {
            padding: 10px 18px;
            background: #e99a43;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .search-form button:hover {
            background: #d5812c;
        }

        .search-form a {
            color: #173e60;
            text-decoration: none;
        }

        /* PAGINATION */

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin: 30px auto;
        }

        .pagination a,
        .pagination span {
            padding: 8px 13px;
            border: 1px solid #ccc;
            border-radius: 5px;
            text-decoration: none;
            color: #173e60;
        }

        .pagination a:hover {
            background: #e99a43;
            color: white;
        }

        .pagination .current {
            background: #173e60;
            color: white;
            border-color: #173e60;
        }

        /* COURSE AT A GLANCE */

        .glance-list {
            max-width: 600px;
            margin: auto;
            text-align: left;
        }

        .glance-list li {
            margin: 8px 0;
        }

        /* STUDY SMARTER */

        .study-box {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            text-align: left;
        }

        .study-tip {
            background: #f2f6fa;
            padding: 18px;
            border-radius: 8px;
        }

        /* LEARNING NEVER STOPS */

        .learning-banner img {
            width: 80%;
            max-height: 230px;
            object-fit: cover;
            border-radius: 8px;
        }

        /* MULTIMEDIA */

        .media-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            text-align: left;
        }

        .media-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #dce5ef;
        }

        .media-box h3 {
            margin-bottom: 15px;
        }

        .media-box video {
            width: 100%;
            height: auto;
            display: block;
            border-radius: 8px;
        }

        .media-box audio {
            width: 100%;
            margin: 15px 0;
        }

        /* FOOTER */

        footer {
            text-align: center;
            padding: 20px;
            background: #173e60;
            color: white;
        }

        /* RESPONSIVE DESIGN */

        @media (max-width: 650px) {

            .hero {
                flex-direction: column;
                text-align: center;
            }

            .hero-image img {
                max-height: 200px;
            }

            .study-box,
            .media-grid {
                grid-template-columns: 1fr;
            }

            .learning-banner img {
                width: 100%;
            }

        }

    </style>

</head>

<body>

<!-- ======================================
     HEADER AND NAVIGATION
====================================== -->

<header>

    <h1>LearnNest</h1>

    <p>Learn Today, Lead Tomorrow.</p>

    <nav>

        <a href="index.php">Home</a>

        <a href="#subjects">Subjects</a>

        <a href="#courses">Courses</a>

        <a href="#beginner">Beginner Courses</a>

        <a href="add.php">Add Course</a>

        <a href="#media">Media</a>

        <a href="#about">About</a>

    </nav>

</header>


<main>

    <!-- ======================================
         WELCOME SECTION
    ====================================== -->

    <section class="hero">

        <div class="hero-content">

            <h2>Welcome to LearnNest!</h2>

            <p>
                Your learning journey starts here.
                Explore useful educational materials,
                improve your knowledge and develop new
                skills at your own pace.
            </p>

            <a href="#courses" class="btn">
                Explore Courses
            </a>

        </div>

        <div class="hero-image">

            <img
                src="https://images.unsplash.com/photo-1503676260728-1c00da094a0b"
                alt="Books and learning materials"
            >

        </div>

    </section>


    <!-- ======================================
         EXPLORE SUBJECTS
    ====================================== -->

    <section id="subjects">

        <h2>Explore Subjects</h2>

        <p>Choose a subject and start learning.</p>

        <div class="course-grid">

            <div class="course-card">

                <h3>Computer Science</h3>

                <p>
                    Learn programming, web development
                    and computer basics.
                </p>

                <a href="#courses">Start Learning</a>

            </div>


            <div class="course-card">

                <h3>Mathematics</h3>

                <p>
                    Improve your problem-solving skills
                    through numbers and equations.
                </p>

                <a href="#courses">Start Learning</a>

            </div>


            <div class="course-card">

                <h3>Science</h3>

                <p>
                    Discover the world through physics,
                    chemistry and biology.
                </p>

                <a href="#courses">Start Learning</a>

            </div>


            <div class="course-card">

                <h3>English</h3>

                <p>
                    Develop your reading, writing
                    and communication skills.
                </p>

                <a href="#courses">Start Learning</a>

            </div>

        </div>

    </section>


    <!-- ======================================
         FEATURED COURSES
         PART 2: SEARCH AND FILTER
    ====================================== -->

    <section id="courses">

        <h2>Featured Courses</h2>

        <p>
            Explore our selected courses and improve your skills.
        </p>


        <!-- SEARCH AND FILTER FORM -->

        <form method="get"
              action="index.php"
              class="search-form">

            <input
                type="text"
                name="q"
                placeholder="Search courses..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <select name="filter">

                <option value="">All Levels</option>

                <option value="1"
                    <?= $filter === '1' ? 'selected' : '' ?>>
                    Beginner
                </option>

                <option value="2"
                    <?= $filter === '2' ? 'selected' : '' ?>>
                    Intermediate
                </option>

                <option value="3"
                    <?= $filter === '3' ? 'selected' : '' ?>>
                    Advanced
                </option>

            </select>

            <button type="submit">Search</button>

            <a href="index.php">Reset</a>

        </form>


        <p>
            Showing <?= count($courses) ?>
            of <?= $totalCourses ?> courses.
        </p>


        <!-- ======================================
             DISPLAY COURSES FROM DATABASE
        ====================================== -->

        <?php if (!empty($courses)): ?>

            <div class="course-grid">

                <?php foreach ($courses as $course): ?>

                    <?php

                    // Get course image
                    $imageSrc = courseImage(
                        $course['image_url'] ?? ''
                    );

                    // Get course level name
                    $levelName = $levels[
                        (int)$course['level_id']
                    ] ?? 'Unknown';

                    ?>

                    <div class="course-card">

                        <!-- Course Image -->

                        <?php if ($imageSrc !== ''): ?>

                            <img
                                src="<?= htmlspecialchars($imageSrc) ?>"
                                alt="<?= htmlspecialchars(
                                    $course['alt_text'] ?? ''
                                ) ?>"
                            >

                        <?php endif; ?>


                        <!-- Course Title -->

                        <h3>
                            <?= htmlspecialchars($course['title']) ?>
                        </h3>


                        <!-- Description -->

                        <p>
                            <?= htmlspecialchars(
                                $course['description'] ?? ''
                            ) ?>
                        </p>


                        <!-- Course Level -->

                        <p>
                            Level:
                            <?= htmlspecialchars($levelName) ?>
                        </p>


                        <!-- Course Duration -->

                        <p>
                            Duration:
                            <?= (int)$course['duration_weeks'] ?>
                            weeks
                        </p>


                        <!-- Edit and Delete -->

                        <div class="course-actions">

                            <a href="edit.php?id=<?= (int)$course['course_id'] ?>">
                                Edit
                            </a>

                            <a href="delete.php?id=<?= (int)$course['course_id'] ?>">
                                Delete
                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p>
                No courses found.
                Try another search or filter.
            </p>

        <?php endif; ?>


        <!-- ======================================
             PART 2: PAGINATION
        ====================================== -->

        <?php if ($totalPages > 1): ?>

            <div class="pagination">

                <!-- Previous -->

                <?php if ($page > 1): ?>

                    <a href="<?= htmlspecialchars(
                        pageUrl($page - 1, $search, $filter)
                    ) ?>">
                        Previous
                    </a>

                <?php endif; ?>


                <!-- Page Numbers -->

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                    <?php if ($i === $page): ?>

                        <span class="current">
                            <?= $i ?>
                        </span>

                    <?php else: ?>

                        <a href="<?= htmlspecialchars(
                            pageUrl($i, $search, $filter)
                        ) ?>">
                            <?= $i ?>
                        </a>

                    <?php endif; ?>

                <?php endfor; ?>


                <!-- Next -->

                <?php if ($page < $totalPages): ?>

                    <a href="<?= htmlspecialchars(
                        pageUrl($page + 1, $search, $filter)
                    ) ?>">
                        Next
                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>


        <!-- ADD COURSE BUTTON -->

        <p>
            <a href="add.php" class="btn">
                Add a New Course
            </a>
        </p>

    </section>


    <!-- ======================================
         BEGINNER COURSES
    ====================================== -->

    <section id="beginner">

        <h2>Beginner Courses</h2>

        <p>
            These courses are suitable for students
            who are just starting.
        </p>


        <?php if (!empty($beginnerCourses)): ?>

            <div class="course-grid">

                <?php foreach ($beginnerCourses as $course): ?>

                    <?php

                    $imageSrc = courseImage(
                        $course['image_url'] ?? ''
                    );

                    ?>

                    <div class="course-card">

                        <!-- Course Image -->

                        <?php if ($imageSrc !== ''): ?>

                            <img
                                src="<?= htmlspecialchars($imageSrc) ?>"
                                alt="<?= htmlspecialchars(
                                    $course['alt_text'] ?? ''
                                ) ?>"
                            >

                        <?php endif; ?>


                        <!-- Course Title -->

                        <h3>
                            <?= htmlspecialchars($course['title']) ?>
                        </h3>


                        <!-- Description -->

                        <p>
                            <?= htmlspecialchars(
                                $course['description'] ?? ''
                            ) ?>
                        </p>


                        <p>Beginner</p>


                        <!-- Duration -->

                        <p>
                            Duration:
                            <?= (int)$course['duration_weeks'] ?>
                            weeks
                        </p>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p>No beginner courses available.</p>

        <?php endif; ?>

    </section>


    <!-- ======================================
         COURSE AT A GLANCE
    ====================================== -->

    <section id="glance">

        <h2>Course at a Glance</h2>

        <p>
            Explore our available courses and their duration.
        </p>

        <div class="glance-list">

            <ul>

                <?php foreach ($allCourses as $course): ?>

                    <li>

                        <?= htmlspecialchars($course['title']) ?>

                        (<?= (int)$course['duration_weeks'] ?> weeks)

                    </li>

                <?php endforeach; ?>

            </ul>


            <p>

                Total study time:

                <strong>
                    <?= $totalWeeks ?> weeks
                </strong>

            </p>

        </div>

    </section>


    <!-- ======================================
         STUDY SMARTER
    ====================================== -->

    <section id="study">

        <h2>Study Smarter</h2>

        <div class="study-box">

            <div>

                <p>
                    Good study habits help you learn better.
                    Make a daily timetable, take short breaks
                    and review your lessons regularly.
                </p>

            </div>


            <div class="study-tip">

                <h3>Today's Study Tip</h3>

                <p>
                    Study for 25 minutes, take a 5-minute
                    break and repeat. Stay focused and
                    consistent!
                </p>

            </div>

        </div>

    </section>


    <!-- ======================================
         LEARNING NEVER STOPS
    ====================================== -->

    <section id="learning">

        <h2>Learning Never Stops</h2>

        <div class="learning-banner">

            <img
                src="https://images.unsplash.com/photo-1507842217343-583bb7270b66"
                alt="Books in a library"
            >

        </div>

        <p>
            Reading and learning help us discover new ideas
            and build a better future.
        </p>

    </section>


    <!--MULTIMEDIA LEARNING -->

<section id="media">

    <h2>Multimedia Learning</h2>

    <p>
        Learn through educational videos and audio.
    </p>

    <div class="media-container">

        <!-- Educational Video -->

        <article>

            <h3>Educational Video</h3>

            <video
                controls
                width="100%"
                preload="metadata"
                playsinline
            >

                <source
                    src="media/learning-video.mp4"
                    type="video/mp4"
                >

                Your browser does not support HTML5 video.

            </video>

            <p>
                Watch videos to support visual learning.
            </p>

        </article>


        <!-- Audio Learning -->

        <article>

            <h3>Audio Learning</h3>

            <audio
                controls
                preload="metadata"
            >

                <source
                    src="media/learning-audio.mp3"
                    type="audio/mpeg"
                >

                Your browser does not support HTML5 audio.

            </audio>

            <p>
                Listen to audio while learning or revising.
            </p>

        </article>

    </div>

</section>

    <!-- ======================================
         ABOUT LEARNNEST
    ====================================== -->

    <section id="about">

        <h2>About LearnNest</h2>

        <p>
            LearnNest is a student learning resource platform
            created to make educational information easier
            to explore and access. It brings together useful
            learning materials and courses to support students
            in one place.
        </p>

    </section>

</main>


<!-- ======================================
     FOOTER
====================================== -->

<footer>

    <p>
        &copy; <?= date('Y') ?> LearnNest. All Rights Reserved.
    </p>

    <p>
        Keep Learning, Keep Growing.
    </p>

</footer>

</body>

</html>
