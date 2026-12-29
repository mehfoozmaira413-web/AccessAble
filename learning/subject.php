<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

$platformName = accessable_setting('platform_name', 'AccessAble.');
$platformTagline = accessable_setting('tagline', 'Accessibility Without Limits');
$platformDescription = accessable_setting('description', 'An inclusive digital accessibility and learning platform for everyone.');

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
$subject = trim($_GET['subject'] ?? '');

$categoryStmt = $pdo->prepare(
    "SELECT * FROM learning_categories WHERE id = ?"
);
$categoryStmt->execute([$categoryId]);
$category = $categoryStmt->fetch(PDO::FETCH_ASSOC);

if (!$category || $subject === '') {
    header("Location: index.php");
    exit;
}

$validSubjects = [
    1 => ['HTML','CSS','JavaScript','Python','Networking','Database Systems'],
    2 => ['Anatomy','Physiology','Nursing','Public Health','Nutrition','First Aid'],
    3 => ['Constitution','Human Rights','Criminal Law','Civil Law','International Law'],
    4 => ['Teaching Methods','Educational Psychology','Lesson Planning','Classroom Management'],
    5 => ['Quran Studies','Hadith','Seerah','Islamic History','Fiqh','Arabic'],
    6 => ['Physics','Chemistry','Biology','Mathematics','Astronomy','Statistics'],
    7 => ['Marketing','Management','Entrepreneurship','Human Resources','Leadership'],
    8 => ['Accounting','Banking','Economics','Investment Basics','Financial Management'],
    9 => ['Graphic Design','Photography','UI/UX Design','Illustration','Creative Arts'],
    10 => ['Civil Engineering','Electrical Engineering','Mechanical Engineering','Robotics'],
    11 => ['English','Urdu','Arabic','Grammar','Literature','Creative Writing'],
    12 => ['Human Behaviour','Cognitive Psychology','Social Psychology','Developmental Psychology'],
    13 => ['Agriculture','Soil Science','Horticulture','Crop Production','Irrigation'],
    14 => ['Journalism','Digital Media','Communication Skills','Public Speaking','Content Writing'],
    15 => ['Cooking','Baking','Nutrition','Food Safety','Kitchen Management'],
    16 => ['CV Writing','Interview Skills','Freelancing','Communication','Career Planning']
];

if (!in_array($subject, $validSubjects[$categoryId] ?? [], true)) {
    header("Location: category.php?id=" . $categoryId);
    exit;
}

/* --------------------------------
   SUBJECT ICONS AND IMAGES
--------------------------------- */

$subjectIcons = [
    'HTML'=>'🌐','CSS'=>'🎨','JavaScript'=>'⚡','Python'=>'🐍',
    'Networking'=>'📡','Database Systems'=>'🗄️',
    'Anatomy'=>'🫀','Physiology'=>'🧬','Nursing'=>'🩺',
    'Public Health'=>'🏥','Nutrition'=>'🥗','First Aid'=>'🚑',
    'Constitution'=>'⚖️','Human Rights'=>'🤝','Criminal Law'=>'🏛️',
    'Civil Law'=>'📜','International Law'=>'🌍',
    'Teaching Methods'=>'👩‍🏫','Educational Psychology'=>'🧠',
    'Lesson Planning'=>'📝','Classroom Management'=>'🎓',
    'Quran Studies'=>'☪️','Hadith'=>'📖','Seerah'=>'🌙',
    'Islamic History'=>'🕌','Fiqh'=>'⚖️',
    'Physics'=>'⚛️','Chemistry'=>'🧪','Biology'=>'🧬',
    'Mathematics'=>'📐','Astronomy'=>'🪐','Statistics'=>'📊',
    'Marketing'=>'📈','Management'=>'💼','Entrepreneurship'=>'🚀',
    'Human Resources'=>'👥','Leadership'=>'🏆',
    'Accounting'=>'🧾','Banking'=>'🏦','Economics'=>'💹',
    'Investment Basics'=>'💰','Financial Management'=>'💳',
    'Graphic Design'=>'🖌️','Photography'=>'📷','UI/UX Design'=>'🖥️',
    'Illustration'=>'✏️','Creative Arts'=>'🎭',
    'Civil Engineering'=>'🏗️','Electrical Engineering'=>'🔌',
    'Mechanical Engineering'=>'⚙️','Robotics'=>'🤖',
    'English'=>'🔤','Urdu'=>'✍️','Arabic'=>'🌍',
    'Grammar'=>'📚','Literature'=>'📜','Creative Writing'=>'🪶',
    'Human Behaviour'=>'🧠','Cognitive Psychology'=>'💭',
    'Social Psychology'=>'👥','Developmental Psychology'=>'🌱',
    'Agriculture'=>'🌾','Soil Science'=>'🪴','Horticulture'=>'🌻',
    'Crop Production'=>'🚜','Irrigation'=>'💧',
    'Journalism'=>'🎙️','Digital Media'=>'📱','Communication Skills'=>'💬',
    'Public Speaking'=>'🎤','Content Writing'=>'📝',
    'Cooking'=>'🍳','Baking'=>'🧁','Food Safety'=>'🥘',
    'Kitchen Management'=>'👩‍🍳','CV Writing'=>'📄',
    'Interview Skills'=>'🤝','Freelancing'=>'💻',
    'Communication'=>'💬','Career Planning'=>'🎯'
];

$categoryImages = [
    1 => 'photo-1498050108023-c5249f4df085',
    2 => 'photo-1530026405186-ed1f139313f8',
    3 => 'photo-1589829545856-d10d557cf95f',
    4 => 'photo-1509062522246-3755977927d7',
    5 => 'photo-1609599006353-e629aaabfeae',
    6 => 'photo-1635070041078-e363dbe005cb',
    7 => 'photo-1454165804606-c3d57bc86b40',
    8 => 'photo-1579621970563-ebec7560ff3e',
    9 => 'photo-1545235617-9465d2a55698',
    10 => 'photo-1503387762-592deb58ef4e',
    11 => 'photo-1455390582262-044cdead277a',
    12 => 'photo-1529156069898-49953e39b3ac',
    13 => 'photo-1500382017468-9049fed747ef',
    14 => 'photo-1504711434969-e33886168f5c',
    15 => 'photo-1556911220-e15b29be8c8f',
    16 => 'photo-1521737711867-e3b97375f902'
];

$icon = $subjectIcons[$subject] ?? '🌍';
$imageId = $categoryImages[$categoryId] ?? 'photo-1498050108023-c5249f4df085';

/* --------------------------------
   DATABASE STATISTICS
--------------------------------- */

$availableTopics = 0;
$savedTopics = 0;
$completedTopics = 0;

try {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM learning_topics WHERE category_id = ?"
    );
    $stmt->execute([$categoryId]);
    $availableTopics = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM saved_topics st
        INNER JOIN learning_topics lt ON st.topic_id = lt.id
        WHERE st.user_id = ? AND lt.category_id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $categoryId]);
    $savedTopics = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM learning_progress lp
        INNER JOIN learning_topics lt ON lp.topic_id = lt.id
        WHERE lp.user_id = ?
        AND lt.category_id = ?
        AND lp.status = 'Completed'
    ");
    $stmt->execute([$_SESSION['user_id'], $categoryId]);
    $completedTopics = (int)$stmt->fetchColumn();

} catch (PDOException $ex) {
    // Keep the page working if statistics are temporarily unavailable.
}

/* --------------------------------
   LEARNING EXPERIENCE CARDS
--------------------------------- */

$experiences = [
    [
        'number' => '01',
        'icon' => '📖',
        'title' => 'Read & Learn',
        'description' => 'Explore structured explanations, concepts, definitions, notes and detailed lessons.',
        'label' => 'EXPLORE READING',
        'type' => 'reading',
        'image' => 'photo-1456513080510-7bf3a84b82f8',
        'class' => 'reading'
    ],
    [
        'number' => '02',
        'icon' => '🎬',
        'title' => 'Watch & Learn',
        'description' => 'Discover educational videos, lectures, demonstrations and visual learning resources.',
        'label' => 'WATCH LESSONS',
        'type' => 'videos',
        'image' => 'photo-1492619375914-88005aa9e8fb',
        'class' => 'watch'
    ],
    [
        'number' => '03',
        'icon' => '📑',
        'title' => 'Study Materials',
        'description' => 'Find reference material, reading resources, documents and useful study notes.',
        'label' => 'FIND MATERIALS',
        'type' => 'materials',
        'image' => 'photo-1434030216411-0b793f4b4173',
        'class' => 'materials'
    ],
    [
        'number' => '04',
        'icon' => '✏️',
        'title' => 'Practice & Activities',
        'description' => 'Strengthen your knowledge through practical exercises and engaging activities.',
        'label' => 'START PRACTICE',
        'type' => 'practice',
        'image' => 'photo-1516321318423-f06f85e504b3',
        'class' => 'practice'
    ],
    [
        'number' => '05',
        'icon' => '🧠',
        'title' => 'MCQs & Quizzes',
        'description' => 'Test your understanding with interactive questions and knowledge assessments.',
        'label' => 'TEST KNOWLEDGE',
        'type' => 'quizzes',
        'image' => 'photo-1513258496099-48168024aec0',
        'class' => 'quiz'
    ],
    [
        'number' => '06',
        'icon' => '🚀',
        'title' => 'Career Development',
        'description' => 'Prepare for interviews, improve professional skills and explore career opportunities.',
        'label' => 'BUILD YOUR FUTURE',
        'type' => 'career',
        'image' => 'photo-1521737711867-e3b97375f902',
        'class' => 'career'
    ]
];

function externalSearch($subject, $type) {

    $query = $subject . ' educational';

    switch ($type) {

        case 'videos':
            return 'https://www.youtube.com/results?search_query=' .
                urlencode($query . ' video lessons');

        case 'materials':
            return 'https://scholar.google.com/scholar?q=' .
                urlencode($query . ' study materials');

        case 'practice':
            return 'https://www.google.com/search?q=' .
                urlencode($query . ' exercises practical activities');

        case 'quizzes':
            return 'https://www.google.com/search?q=' .
                urlencode($query . ' MCQs quizzes questions');

        case 'career':
            return 'https://www.google.com/search?q=' .
                urlencode($subject . ' career opportunities professional skills');

        default:
            return 'https://www.google.com/search?q=' .
                urlencode($query . ' lessons notes concepts');
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= e($subject) ?> | <?= e($platformName) ?></title>
<meta name="description" content="<?= e($platformDescription) ?>">

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700;800&display=swap" rel="stylesheet">

<style>

/* =========================
   GLOBAL THEME
========================= */

:root {
    --rose: #a94d68;
    --rose-light: #d9829d;
    --ink: #49333b;
    --muted: #806c74;
    --surface: rgba(255,250,249,.76);
    --surface-strong: rgba(255,255,255,.91);
    --border: rgba(255,255,255,.75);
    --shadow: 0 18px 50px rgba(76,35,49,.10);
    --page: #f7e9e8;
}

body.dark {
    --ink: #f8eaf0;
    --muted: #cbb5c0;
    --surface: rgba(35,24,34,.82);
    --surface-strong: rgba(43,29,42,.96);
    --border: rgba(255,255,255,.10);
    --shadow: 0 18px 55px rgba(0,0,0,.30);
    --page: #1b151d;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    font-family: 'DM Sans', sans-serif;
    color: var(--ink);
    background: var(--page);
    min-height: 100vh;
    overflow-x: hidden;
    transition: background .5s, color .5s;
}

/* =========================
   BACKGROUND
========================= */

.background {
    position: fixed;
    inset: 0;
    z-index: -3;
    background-size: cover;
    background-position: center;
    transition: opacity 1s, background-image 1s;
    transform: scale(1.04);
}

.background-overlay {
    position: fixed;
    inset: 0;
    z-index: -2;
    background: linear-gradient(
        120deg,
        rgba(255,246,243,.90),
        rgba(255,235,235,.84),
        rgba(247,221,224,.89)
    );
    backdrop-filter: blur(4px);
    transition: background .5s;
}

body.dark .background-overlay {
    background: rgba(20,13,21,.91);
}

/* =========================
   CUSTOM CURSOR
========================= */

.cursor-dot,
.cursor-ring {
    position: fixed;
    pointer-events: none;
    z-index: 99999;
    border-radius: 50%;
    transform: translate(-50%,-50%);
}

.cursor-dot {
    width: 7px;
    height: 7px;
    background: #dc6489;
}

.cursor-ring {
    width: 34px;
    height: 34px;
    border: 1px solid #dc6489;
    transition: width .25s, height .25s, background .25s;
}

.cursor-ring.active {
    width: 58px;
    height: 58px;
    background: rgba(220,100,137,.12);
}

@media(pointer:coarse) {
    .cursor-dot,
    .cursor-ring {
        display: none;
    }
}

/* =========================
   HEADER
========================= */

.header {
    position: sticky;
    top: 0;
    z-index: 100;
    padding: 15px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    background: var(--surface);
    backdrop-filter: blur(22px);
    border-bottom: 1px solid var(--border);
    transition: background .4s;
}

.logo {
    font: 800 28px 'Playfair Display';
    color: var(--rose);
    text-decoration: none;
}

.actions {
    display: flex;
    gap: 10px;
    align-items: center;
}

.btn {
    padding: 11px 17px;
    border: 1px solid rgba(169,77,104,.3);
    border-radius: 30px;
    background: var(--surface-strong);
    color: var(--ink);
    font-size: 11px;
    font-weight: 800;
    text-decoration: none;
    cursor: pointer;
    transition: .3s;
}

.btn:hover {
    background: var(--rose);
    color: white;
    transform: translateY(-3px);
}

/* =========================
   MAIN CONTAINER
========================= */

.container {
    width: min(1250px,90%);
    margin: auto;
}

/* =========================
   HERO
========================= */

.hero {
    position: relative;
    min-height: 410px;
    margin: 50px 0 40px;
    padding: 55px;
    border-radius: 32px;
    background-size: cover;
    background-position: center;
    display: flex;
    align-items: center;
    overflow: hidden;
    box-shadow: 0 25px 70px rgba(54,25,40,.22);
}

.hero::before {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(
        90deg,
        rgba(25,13,23,.91),
        rgba(25,13,23,.62),
        rgba(25,13,23,.12)
    );
}

.hero-content {
    position: relative;
    z-index: 2;
    max-width: 680px;
    color: white;
}

.hero-icon {
    display: inline-grid;
    place-items: center;
    width: 75px;
    height: 75px;
    font-size: 39px;
    border: 1px solid #ffffff70;
    border-radius: 24px;
    background: #ffffff24;
    backdrop-filter: blur(15px);
    animation: floating 4s infinite ease-in-out;
}

@keyframes floating {
    50% {
        transform: translateY(-10px) rotate(4deg);
    }
}

.hero small {
    display: block;
    margin-top: 24px;
    color: #ffd3df;
    font-size: 10px;
    letter-spacing: 3px;
    font-weight: 800;
}

.hero h1 {
    font: 700 clamp(40px,6vw,68px) 'Playfair Display';
    margin: 12px 0;
}

.hero p {
    max-width: 600px;
    font-size: 13px;
    line-height: 2;
    color: #f8e8ed;
}

.hero-link {
    display: inline-block;
    margin-top: 24px;
    padding: 14px 23px;
    border-radius: 30px;
    background: white;
    color: #8d3e59;
    text-decoration: none;
    font-weight: 800;
    font-size: 11px;
    transition: .35s;
}

.hero-link:hover {
    transform: translateY(-5px);
    background: #f7dbe4;
    box-shadow: 0 10px 25px #0003;
}

/* =========================
   SECTION HEADINGS
========================= */

.section-heading {
    margin: 65px 0 27px;
}

.section-heading small {
    color: var(--rose);
    font-size: 10px;
    letter-spacing: 3px;
    font-weight: 800;
}

.section-heading h2 {
    font: 700 clamp(29px,4vw,43px) 'Playfair Display';
    margin: 10px 0;
}

.section-heading p {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.9;
}

/* =========================
   STATISTICS BAR
========================= */

.stats-bar {
    display: flex;
    gap: 12px;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 27px;
    background: var(--surface);
    backdrop-filter: blur(22px);
    box-shadow: var(--shadow);
    overflow: hidden;
}

.stat-card {
    position: relative;
    flex: 1;
    min-width: 0;
    min-height: 155px;
    padding: 23px 19px;
    border-radius: 19px;
    background: var(--surface-strong);
    border: 1px solid var(--border);
    overflow: hidden;
    transition:
        flex .55s cubic-bezier(.16,1,.3,1),
        transform .45s,
        background .4s,
        box-shadow .4s;
}

.stat-card::before {
    content: "";
    position: absolute;
    width: 150px;
    height: 150px;
    right: -65px;
    top: -70px;
    border-radius: 50%;
    background: rgba(217,130,157,.14);
    transition: transform .6s;
}

.stat-card:hover {
    flex: 1.55;
    transform: translateY(-7px);
    box-shadow: 0 20px 40px rgba(169,77,104,.16);
    background: var(--surface);
}

.stat-card:hover::before {
    transform: scale(2.1);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
}

.stat-icon {
    width: 45px;
    height: 45px;
    border-radius: 15px;
    display: grid;
    place-items: center;
    background: rgba(217,130,157,.17);
    font-size: 22px;
    transition: .5s;
}

.stat-card:hover .stat-icon {
    transform: rotate(-12deg) scale(1.15);
    border-radius: 50%;
}

.stat-number {
    display: block;
    margin-top: 19px;
    font: 800 33px 'Playfair Display';
    color: var(--rose);
    position: relative;
    transition: .4s;
}

.stat-card:hover .stat-number {
    transform: translateX(5px);
}

.stat-label {
    display: block;
    margin-top: 5px;
    font-size: 11px;
    font-weight: 800;
    color: var(--muted);
    position: relative;
    white-space: nowrap;
}

.stat-caption {
    font-size: 10px;
    margin-top: 9px;
    color: var(--muted);
    opacity: 0;
    transform: translateY(8px);
    transition: .4s;
    position: relative;
}

.stat-card:hover .stat-caption {
    opacity: 1;
    transform: translateY(0);
}

/* =========================
   LEARNING EXPERIENCE
========================= */

.experience-grid {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 19px;
    perspective: 1500px;
    margin-bottom: 70px;
}

.experience-card {
    position: relative;
    min-height: 340px;
    padding: 26px;
    border-radius: 23px;
    overflow: hidden;
    isolation: isolate;
    color: white;
    text-decoration: none;
    background-size: cover;
    background-position: center;
    box-shadow: 0 15px 35px rgba(48,24,37,.17);
    transform-style: preserve-3d;
    transition:
        transform .65s cubic-bezier(.16,1,.3,1),
        box-shadow .5s;
}

.experience-card::before {
    content: "";
    position: absolute;
    inset: 0;
    z-index: -1;
    background: linear-gradient(
        180deg,
        rgba(25,14,24,.10),
        rgba(25,14,24,.48) 35%,
        rgba(25,14,24,.94)
    );
    transition: .5s;
}

.experience-card::after {
    content: "";
    position: absolute;
    z-index: -1;
    inset: 0;
    background: linear-gradient(
        115deg,
        transparent 25%,
        rgba(255,255,255,.24),
        transparent 65%
    );
    transform: translateX(-130%);
    transition: transform .8s;
}

.experience-card:hover {
    transform: translateY(-12px) rotateX(4deg) rotateY(-3deg) scale(1.035);
    box-shadow: 0 30px 60px rgba(48,24,37,.32);
}

.experience-card:hover::after {
    transform: translateX(130%);
}

.experience-card:hover::before {
    background: linear-gradient(
        180deg,
        rgba(25,14,24,.12),
        rgba(25,14,24,.58) 30%,
        rgba(25,14,24,.97)
    );
}

.experience-content {
    position: absolute;
    left: 25px;
    right: 25px;
    bottom: 25px;
    transform: translateZ(35px);
    transition: .55s;
}

.experience-card:hover .experience-content {
    transform: translateZ(55px) translateY(-5px);
}

.experience-number {
    position: absolute;
    top: 22px;
    right: 23px;
    font-size: 12px;
    letter-spacing: 2px;
    color: #ffffffb8;
    font-weight: 800;
}

.experience-icon {
    width: 62px;
    height: 62px;
    border-radius: 19px;
    display: grid;
    place-items: center;
    font-size: 29px;
    background: rgba(255,255,255,.19);
    border: 1px solid rgba(255,255,255,.55);
    backdrop-filter: blur(15px);
    margin-bottom: 19px;
    transition: .5s;
}

.experience-card:hover .experience-icon {
    transform: rotate(-9deg) scale(1.13);
    border-radius: 50%;
    background: rgba(255,255,255,.34);
}

.experience-card h3 {
    font: 700 25px 'Playfair Display';
    margin-bottom: 11px;
}

.experience-card p {
    font-size: 11px;
    line-height: 1.9;
    color: #ffffffdd;
    max-width: 340px;
}

.experience-action {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 19px;
    padding-top: 14px;
    border-top: 1px solid #ffffff65;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
}

.experience-arrow {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: #ffffff30;
    font-size: 18px;
    transition: .4s;
}

.experience-card:hover .experience-arrow {
    transform: translateX(7px) rotate(-35deg);
    background: white;
    color: var(--rose);
}

/* =========================
   NOTE
========================= */

.note {
    margin: 35px 0 60px;
    padding: 21px 24px;
    border-left: 4px solid var(--rose);
    border-radius: 15px;
    background: var(--surface);
    backdrop-filter: blur(15px);
    color: var(--muted);
    font-size: 12px;
    line-height: 1.9;
    box-shadow: var(--shadow);
}

.note strong {
    color: var(--rose);
}

/* =========================
   FOOTER
========================= */

.footer {
    text-align: center;
    padding: 32px 15px;
    background: var(--surface);
    border-top: 1px solid var(--border);
    color: var(--muted);
    font-size: 12px;
}

.footer strong {
    color: var(--rose);
}

/* =========================
   ANIMATION
========================= */

.reveal {
    opacity: 0;
    transform: translateY(35px);
    transition: opacity .8s, transform .8s;
}

.reveal.show {
    opacity: 1;
    transform: translateY(0);
}

/* =========================
   RESPONSIVE
========================= */

@media(max-width:950px) {

    .experience-grid {
        grid-template-columns: repeat(2,1fr);
    }

    .stats-bar {
        display: grid;
        grid-template-columns: repeat(2,1fr);
    }

    .stat-card:hover {
        transform: translateY(-5px);
    }
}

@media(max-width:600px) {

    .header {
        padding: 12px 4%;
        flex-wrap: wrap;
    }

    .logo {
        font-size: 22px;
    }

    .actions {
        flex-wrap: wrap;
    }

    .btn {
        padding: 9px 11px;
        font-size: 10px;
    }

    .hero {
        min-height: 360px;
        padding: 28px;
        margin-top: 30px;
    }

    .experience-grid {
        grid-template-columns: 1fr;
    }

    .experience-card {
        min-height: 300px;
    }

    .stats-bar {
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        padding: 8px;
    }

    .stat-card {
        min-height: 145px;
        padding: 16px 12px;
    }

    .stat-number {
        font-size: 27px;
    }

    .stat-caption {
        display: none;
    }

    .container {
        width: 92%;
    }
}

</style>
</head>

<body>

<div class="background" id="background"></div>
<div class="background-overlay"></div>

<div class="cursor-dot" id="cursorDot"></div>
<div class="cursor-ring" id="cursorRing"></div>

<!-- HEADER -->

<header class="header">

    <a href="index.php" class="logo"><?= e($platformName) ?></a>

    <div class="actions">

        <a href="category.php?id=<?= (int)$categoryId ?>" class="btn">
            ← Subjects
        </a>

        <a href="../user/dashboard.php" class="btn">
            Dashboard ↗
        </a>

        <button class="btn" id="themeToggle">
            ☀️ Light
        </button>

    </div>

</header>


<main class="container">

    <!-- HERO -->

    <section class="hero"
        style="background-image:url('https://images.unsplash.com/<?= e($imageId) ?>?auto=format&fit=crop&w=1800&q=85')">

        <div class="hero-content">

            <span class="hero-icon">
                <?= e($icon) ?>
            </span>

            <small>
                <?= e($category['category_name']) ?> • YOUR LEARNING SPACE
            </small>

            <h1><?= e($subject) ?></h1>

            <p>
                Welcome to your <?= e($subject) ?> learning space.
                Discover different learning experiences, explore useful
                resources and develop your knowledge step by step.
            </p>

            <a href="#learningExperience" class="hero-link">
                Explore Learning Experiences ↓
            </a>

        </div>

    </section>


    <!-- STATISTICS -->

    <section>

        <div class="section-heading">

            <small>YOUR LEARNING OVERVIEW</small>

            <h2>Your Progress at a Glance.</h2>

            <p>
                Explore your learning activity and track your educational journey.
                Move your cursor over a statistic to reveal its details.
            </p>

        </div>


        <div class="stats-bar">

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon">🌍</div>

                </div>

                <span class="stat-number">16</span>

                <span class="stat-label">Learning Fields</span>

                <div class="stat-caption">
                    Explore knowledge across different fields.
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon">📚</div>

                </div>

                <span class="stat-number">
                    <?= $availableTopics ?>
                </span>

                <span class="stat-label">Available Topics</span>

                <div class="stat-caption">
                    Topics currently available in this category.
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon">⭐</div>

                </div>

                <span class="stat-number">
                    <?= $savedTopics ?>
                </span>

                <span class="stat-label">Saved Topics</span>

                <div class="stat-caption">
                    Topics you have saved for later.
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon">🏆</div>

                </div>

                <span class="stat-number">
                    <?= $completedTopics ?>
                </span>

                <span class="stat-label">Completed Topics</span>

                <div class="stat-caption">
                    Topics you have marked as completed.
                </div>

            </div>

        </div>

    </section>


    <!-- LEARNING EXPERIENCE -->

    <section id="learningExperience">

        <div class="section-heading">

            <small>02 / YOUR LEARNING EXPERIENCE</small>

            <h2>One Platform. Many Ways to Learn.</h2>

            <p>
                Explore different learning formats for your academic
                and professional development.
            </p>

        </div>


        <div class="experience-grid">

            <?php foreach ($experiences as $experience):

                $url = externalSearch($subject, $experience['type']);

            ?>

            <a
                href="<?= e($url) ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="experience-card reveal <?= e($experience['class']) ?>"
                style="background-image:url('https://images.unsplash.com/<?= e($experience['image']) ?>?auto=format&fit=crop&w=1000&q=85')"
            >

                <span class="experience-number">
                    <?= e($experience['number']) ?>
                </span>


                <div class="experience-content">

                    <div class="experience-icon">
                        <?= e($experience['icon']) ?>
                    </div>

                    <h3>
                        <?= e($experience['title']) ?>
                    </h3>

                    <p>
                        <?= e($experience['description']) ?>
                    </p>

                    <div class="experience-action">

                        <span>
                            <?= e($experience['label']) ?>
                        </span>

                        <span class="experience-arrow">
                            ↗
                        </span>

                    </div>

                </div>

            </a>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- INFORMATION -->

    <div class="note">

        <strong>Learning note:</strong>

        These learning experience cards open relevant third-party
        educational searches. Videos, articles, images and other
        learning resources are provided by their respective websites.

        They are not stored as lessons in the AccessAble database.

    </div>

</main>


<footer class="footer">

    <strong><?= e($platformName) ?></strong>

<?= e($platformTagline) ?>

</footer>


<script>

/* =========================
   DARK / LIGHT THEME
========================= */

const themeToggle = document.getElementById('themeToggle');

const savedTheme = localStorage.getItem('accessable-dashboard-theme');

if (savedTheme === 'dark') {
    document.body.classList.add('dark');
}

function updateThemeButton() {

    if (document.body.classList.contains('dark')) {
        themeToggle.textContent = '🌙 Dark';
    } else {
        themeToggle.textContent = '☀️ Light';
    }

}

updateThemeButton();

themeToggle.addEventListener('click', function() {

    document.body.classList.toggle('dark');

    const isDark = document.body.classList.contains('dark');

    localStorage.setItem(
        'accessable-dashboard-theme',
        isDark ? 'dark' : 'light'
    );

    updateThemeButton();

});


/* =========================
   BACKGROUND SLIDESHOW
========================= */

const background = document.getElementById('background');

const backgroundImages = [

    'https://images.unsplash.com/<?= e($imageId) ?>?auto=format&fit=crop&w=2000&q=85',

    'https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?auto=format&fit=crop&w=2000&q=85',

    'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=2000&q=85',

    'https://images.unsplash.com/photo-1492619375914-88005aa9e8fb?auto=format&fit=crop&w=2000&q=85'

];

let backgroundIndex = 0;

function changeBackground() {

    background.style.backgroundImage =
        `url("${backgroundImages[backgroundIndex]}")`;

    backgroundIndex =
        (backgroundIndex + 1) % backgroundImages.length;

}

changeBackground();

setInterval(changeBackground, 6500);


/* =========================
   CUSTOM CURSOR
========================= */

const cursorDot = document.getElementById('cursorDot');
const cursorRing = document.getElementById('cursorRing');

let mouseX = 0;
let mouseY = 0;

let ringX = 0;
let ringY = 0;

document.addEventListener('mousemove', function(event) {

    mouseX = event.clientX;
    mouseY = event.clientY;

    cursorDot.style.left = mouseX + 'px';
    cursorDot.style.top = mouseY + 'px';

});

function animateCursor() {

    ringX += (mouseX - ringX) * 0.17;
    ringY += (mouseY - ringY) * 0.17;

    cursorRing.style.left = ringX + 'px';
    cursorRing.style.top = ringY + 'px';

    requestAnimationFrame(animateCursor);

}

animateCursor();


document.querySelectorAll('a, button, .stat-card').forEach(element => {

    element.addEventListener('mouseenter', function() {
        cursorRing.classList.add('active');
    });

    element.addEventListener('mouseleave', function() {
        cursorRing.classList.remove('active');
    });

});


/* =========================
   SCROLL REVEAL
========================= */

const observer = new IntersectionObserver(function(entries) {

    entries.forEach(entry => {

        if (entry.isIntersecting) {

            entry.target.classList.add('show');

            observer.unobserve(entry.target);

        }

    });

}, {
    threshold: 0.12
});


document.querySelectorAll('.reveal').forEach(element => {
    observer.observe(element);
});


/* =========================
   CARD 3D MOVEMENT
========================= */

document.querySelectorAll('.experience-card').forEach(card => {

    card.addEventListener('mousemove', function(event) {

        if (window.innerWidth < 800) return;

        const rect = card.getBoundingClientRect();

        const x = event.clientX - rect.left;
        const y = event.clientY - rect.top;

        const centerX = rect.width / 2;
        const centerY = rect.height / 2;

        const rotateY = (x - centerX) / 30;
        const rotateX = (centerY - y) / 35;

        card.style.transform =
            `translateY(-12px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale(1.025)`;

    });

    card.addEventListener('mouseleave', function() {

        card.style.transform = '';

    });

});

</script>

</body>
</html>