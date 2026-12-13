
<?php

// Include the functions file
require_once 'functions.php';

// Include it again to test require_once
require_once 'functions.php';


// Course information stored in one array
$featuredCourses = [

    [
        "title" => "Web Development Basics",
        "description" => "Learn HTML, CSS and the basics of building websites.",
        "image" => "https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=500",
        "alt" => "Laptop showing a web development workspace",
        "category" => [
            "Level" => "Beginner",
            "Length" => "6 weeks"
        ]
    ],

    [
        "title" => "Python Programming",
        "description" => "Understand programming concepts and write Python code.",
        "image" => "https://images.unsplash.com/photo-1515879218367-8466d910aaa4?w=500",
        "alt" => "Programming code displayed on a computer screen",
        "category" => [
            "Level" => "Beginner",
            "Length" => "5 weeks"
        ]
    ],

    [
        "title" => "Advanced CSS Design",
        "description" => "Explore modern layouts, animations and responsive designs.",
        "image" => "https://images.unsplash.com/photo-1507238691740-187a5b1d37b8?w=500",
        "alt" => "Website design displayed on a laptop",
        "category" => [
            "Level" => "Advanced",
            "Length" => "4 weeks"
        ]
    ],

    [
        "title" => "JavaScript Essentials",
        "description" => "Learn the fundamentals of JavaScript programming.",
        "image" => "https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=500",
        "alt" => "Computer screen showing programming code",
        "category" => [
            "Level" => "Beginner",
            "Length" => "4 weeks"
        ]
    ]

];


// Task 3: Use the reusable functions

$beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");

$courseSummaries = getCourseSummaries($featuredCourses);

$totalWeeks = getTotalWeeks($featuredCourses);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>LearnNest | Student Learning Platform</title>

    <link rel="stylesheet" href="styles.css">
</head>

<body>

    <!-- Header -->
    <header>
        <h1>LearnNest</h1>
        <p>Learn Today, Lead Tomorrow.</p>
    </header>


    <!-- Navigation -->
    <nav>
        <a href="#home">Home</a>
        <a href="#subjects">Subjects</a>
        <a href="#resources">Courses</a>
        <a href="#beginner">Beginner Courses</a>
        <a href="#media">Media</a>
        <a href="#about">About</a>
    </nav>


    <!-- Main Content -->
    <main>

        <!-- Home Section -->
        <section id="home" class="welcome">

            <div>
                <h2>Welcome to LearnNest!</h2>

                <p>
                    Your learning journey starts here. Explore useful
                    educational materials, improve your knowledge and
                    develop new skills at your own pace.
                </p>

                <a href="#resources" class="btn">Explore Courses</a>
            </div>

            <img
                src="https://images.unsplash.com/photo-1503676260728-1c00da094a0b?w=700"
                alt="Students studying together in a classroom">

        </section>


        <!-- Subjects Section -->
        <section id="subjects">

            <h2>Explore Subjects</h2>

            <p class="intro">
                Choose a subject and start learning.
            </p>

            <div class="subject-grid">

                <article class="subject-card">
                    <h3>Computer Science</h3>
                    <p>
                        Learn programming, web development,
                        computer basics and technology.
                    </p>
                    <a href="https://www.w3schools.com/" target="_blank">
                        Start Learning
                    </a>
                </article>


                <article class="subject-card">
                    <h3>Mathematics</h3>
                    <p>
                        Improve your problem-solving skills
                        through numbers, formulas and equations.
                    </p>
                    <a href="https://www.khanacademy.org/math" target="_blank">
                        Start Learning
                    </a>
                </article>


                <article class="subject-card">
                    <h3>Science</h3>
                    <p>
                        Discover the world through physics,
                        chemistry, biology and experiments.
                    </p>
                    <a href="https://www.khanacademy.org/science" target="_blank">
                        Start Learning
                    </a>
                </article>


                <article class="subject-card">
                    <h3>English</h3>
                    <p>
                        Develop your reading, writing,
                        grammar and communication skills.
                    </p>
                    <a href="https://learnenglish.britishcouncil.org/" target="_blank">
                        Start Learning
                    </a>
                </article>

            </div>

        </section>


        <!-- Featured Courses Section -->
        <section id="resources">

            <h2>Featured Courses</h2>

            <p class="intro">
                Explore our selected courses and improve your skills.
            </p>

            <div class="resource-container">

                <?php foreach ($featuredCourses as $course): ?>

                    <article class="resource-card">

                        <img
                            src="<?= htmlspecialchars($course["image"]) ?>"
                            alt="<?= htmlspecialchars($course["alt"]) ?>">

                        <h3>
                            <?= htmlspecialchars($course["title"]) ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($course["description"]) ?>
                        </p>

                        <span class="course-category">
                            <?= htmlspecialchars($course["category"]["Level"]) ?>
                        </span>

                        <p>
                            Duration:
                            <?= formatDuration((int) $course["category"]["Length"]) ?>
                        </p>

                    </article>

                <?php endforeach; ?>

            </div>

        </section>


        <!-- Beginner Courses Section -->
        <section id="beginner">

            <h2>Beginner Courses</h2>

            <p class="intro">
                These courses are suitable for students who are just starting.
            </p>

            <div class="resource-container">

                <?php foreach ($beginnerCourses as $course): ?>

                    <article class="resource-card">

                        <img
                            src="<?= htmlspecialchars($course["image"]) ?>"
                            alt="<?= htmlspecialchars($course["alt"]) ?>">

                        <h3>
                            <?= htmlspecialchars($course["title"]) ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($course["description"]) ?>
                        </p>

                        <span class="course-category">
                            <?= htmlspecialchars($course["category"]["Level"]) ?>
                        </span>

                        <p>
                            Duration:
                            <?= htmlspecialchars($course["category"]["Length"]) ?>
                        </p>

                    </article>

                <?php endforeach; ?>

            </div>

        </section>


        <!-- Course Summary Section -->
        <section id="course-summary">

            <h2>Course at a Glance</h2>

            <ul class="summary-list">

                <?php foreach ($courseSummaries as $summary): ?>

                    <li>
                        <?= htmlspecialchars($summary) ?>
                    </li>

                <?php endforeach; ?>

            </ul>

            <p class="total-weeks">
                Total study time:
                <?= $totalWeeks ?> weeks
            </p>

        </section>


        <!-- Study Tip Section -->
        <section class="study-section">

            <div>
                <h2>Study Smarter</h2>

                <p>
                    Good study habits help you learn better.
                    Make a daily timetable, take short breaks
                    and revise your lessons regularly.
                </p>
            </div>

            <aside>
                <h3>Today's Study Tip</h3>

                <p>
                    Study for 25 minutes, take a 5-minute break
                    and repeat. Stay focused and consistent!
                </p>
            </aside>

        </section>


        <!-- Figure and Figcaption -->
        <section class="inspiration">

            <h2>Learning Never Stops</h2>

            <figure>

                <img
                    src="https://images.unsplash.com/photo-1497633762265-9d179a990aa6?w=900"
                    alt="Open books and notebooks on a study table">

                <figcaption>
                    Reading and learning help us discover new ideas
                    and build a better future.
                </figcaption>

            </figure>

        </section>


        <!-- Multimedia Section -->
        <section id="media">

            <h2>Multimedia Learning</h2>

            <p class="intro">
                Learn through educational videos and audio.
            </p>

            <div class="media-container">

                <article>

                    <h3>Educational Video</h3>

                    <video controls width="100%">

                        <source
                            src="https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4"
                            type="video/mp4">

                        Your browser does not support video.

                    </video>

                    <p>Watch videos to support visual learning.</p>

                </article>


                <article>

                    <h3>Audio Learning</h3>

                    <audio controls>

                        <source
                            src="https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3"
                            type="audio/mpeg">

                        Your browser does not support audio.

                    </audio>

                    <p>Listen to audio while learning or revising.</p>

                </article>

            </div>

        </section>


        <!-- About Section -->
        <section id="about">

            <h2>About LearnNest</h2>

            <p>
                LearnNest is a student learning resource platform
                created to make educational information easier
                to explore and access. It brings together subjects,
                useful learning links, courses, images and multimedia
                resources in one place.
            </p>

        </section>

    </main>


    <!-- Footer -->
    <footer>

        <p>&copy; 2026 LearnNest. All Rights Reserved.</p>

        <p>Keep Learning. Keep Growing.</p>

    </footer>

</body>
</html>
