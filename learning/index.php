<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site-settings.php';

$platformName = trim(accessable_setting('platform_name', 'AccessAble.'));
$platformTagline = trim(accessable_setting('tagline', 'Accessibility Without Limits'));
$platformDescription = trim(accessable_setting(
    'description',
    'An inclusive digital accessibility and learning platform for everyone.'
));

if ($platformName === '') {
    $platformName = 'AccessAble.';
}

if ($platformTagline === '') {
    $platformTagline = 'Accessibility Without Limits';
}

if ($platformDescription === '') {
    $platformDescription = 'An inclusive digital accessibility and learning platform for everyone.';
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    "SELECT id, full_name, email FROM users WHERE id = ?"
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$userName = $user['full_name'];

/* LOAD CATEGORIES */

$stmt = $pdo->query("
    SELECT
        c.id,
        c.category_name,
        c.category_icon,
        c.description,
        COUNT(DISTINCT t.id) AS topic_count
    FROM learning_categories c
    LEFT JOIN learning_topics t ON c.id = t.category_id
    GROUP BY c.id, c.category_name, c.category_icon, c.description
    ORDER BY c.id ASC
");

$categories = $stmt->fetchAll();

/* STATISTICS */

$totalCategories = count($categories);

$totalTopics = (int)$pdo->query(
    "SELECT COUNT(*) FROM learning_topics"
)->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM saved_topics WHERE user_id = ?"
);
$stmt->execute([$userId]);
$totalSaved = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM learning_progress
    WHERE user_id = ? AND status = 'Completed'
");
$stmt->execute([$userId]);
$totalCompleted = (int)$stmt->fetchColumn();

/* SEARCH */

$search = trim($_GET['search'] ?? '');
$searchResults = [];

if ($search !== '') {

    $stmt = $pdo->prepare("
        SELECT
            t.id,
            t.topic_name,
            t.description,
            t.difficulty,
            c.category_name,
            c.category_icon
        FROM learning_topics t
        INNER JOIN learning_categories c
            ON c.id = t.category_id
        WHERE
            t.topic_name LIKE ?
            OR t.description LIKE ?
            OR c.category_name LIKE ?
        ORDER BY t.topic_name ASC
        LIMIT 30
    ");

    $keyword = '%' . $search . '%';

    $stmt->execute([$keyword, $keyword, $keyword]);
    $searchResults = $stmt->fetchAll();
}

/* POPULAR TOPICS */

$popularTopics = [
    ['name' => 'English Grammar', 'icon' => '✍️'],
    ['name' => 'Python Programming', 'icon' => '💻'],
    ['name' => 'Human Anatomy', 'icon' => '🩺'],
    ['name' => 'Islamic History', 'icon' => '☪️'],
    ['name' => 'Digital Marketing', 'icon' => '📈'],
    ['name' => 'Psychology', 'icon' => '🧠'],
    ['name' => 'Mathematics', 'icon' => '📐'],
    ['name' => 'Graphic Design', 'icon' => '🎨']
];

/* CATEGORY SUBJECT PREVIEWS */

$subjectPreviews = [
    1 => ['HTML', 'Python', 'Networking'],
    2 => ['Anatomy', 'Physiology', 'Nursing'],
    3 => ['Constitution', 'Human Rights', 'Criminal Law'],
    4 => ['Teaching', 'Psychology', 'Lesson Planning'],
    5 => ['Quran', 'Hadith', 'Seerah'],
    6 => ['Physics', 'Chemistry', 'Mathematics'],
    7 => ['Marketing', 'Management', 'HR'],
    8 => ['Banking', 'Accounting', 'Economics'],
    9 => ['Graphic Design', 'Photography', 'UI/UX'],
    10 => ['Civil', 'Electrical', 'Mechanical'],
    11 => ['English', 'Urdu', 'Arabic'],
    12 => ['Behaviour', 'Cognitive', 'Social'],
    13 => ['Farming', 'Soil Science', 'Horticulture'],
    14 => ['Journalism', 'Writing', 'Speaking'],
    15 => ['Cooking', 'Baking', 'Nutrition'],
    16 => ['CV Writing', 'Interviews', 'Freelancing']
];

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?> | Universal Learning Center</title>

<meta name="description" content="<?= htmlspecialchars($platformDescription, ENT_QUOTES, 'UTF-8') ?>">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --rose: #a75f65;
    --rose2: #d29388;
    --text: #493b39;
}

body {
    font-family: 'Segoe UI', sans-serif;
    min-height: 100vh;
    color: var(--text);
    background: #f7eeeb;
    overflow-x: hidden;
    transition: .4s;
}

/* BACKGROUND */

.wallpaper {
    position: fixed;
    inset: 0;
    z-index: -2;
    background-size: cover;
    background-position: center;
    transition: opacity .8s;
    animation: zoomBackground 20s infinite alternate;
}

@keyframes zoomBackground {
    from { transform: scale(1); }
    to { transform: scale(1.08); }
}

.wallpaper.changing {
    opacity: .1;
}

.overlay {
    position: fixed;
    inset: 0;
    z-index: -1;
    background: rgba(255,245,241,.87);
    transition: .4s;
}

/* DARK MODE */

body.dark-dashboard {
    background: #21191b;
    color: #f8eae6;
}

.dark-dashboard .overlay {
    background: rgba(23,17,19,.93);
}

.dark-dashboard .header {
    background: rgba(38,29,32,.95);
}

.dark-dashboard .hero,
.dark-dashboard .stat-card,
.dark-dashboard .topic-card,
.dark-dashboard .feature-card,
.dark-dashboard .search-panel,
.dark-dashboard .welcome-strip {
    background: rgba(49,37,40,.95);
    color: #fff0ec;
    border-color: rgba(255,210,200,.13);
}

.dark-dashboard .search-input {
    background: #382b2f;
    color: white;
}

.dark-dashboard footer {
    background: rgba(35,27,29,.95);
}

/* HEADER */

.header {
    min-height: 76px;
    padding: 13px 6%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    background: rgba(255,255,255,.83);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(167,95,101,.15);
    position: relative;
    z-index: 20;
}

.logo {
    font-size: 25px;
    font-weight: 900;
    color: var(--rose);
}

.logo span {
    color: #b87577;
    font-weight: 400;
}

.header-right {
    display: flex;
    align-items: center;
    gap: 12px;
}

.theme-btn {
    width: 44px;
    height: 44px;
    border: none;
    border-radius: 14px;
    background: linear-gradient(135deg,#a75f65,#d29388);
    color: white;
    font-size: 19px;
    cursor: pointer;
    transition: .3s;
}

.theme-btn:hover {
    transform: rotate(-10deg) translateY(-3px);
}

.dashboard-btn {
    min-height: 44px;
    padding: 0 18px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    background: #f1dcd6;
    color: #75484d;
    text-decoration: none;
    font-size: 12px;
    font-weight: 800;
    transition: .3s;
}

.dashboard-btn:hover {
    transform: translateY(-3px);
}

/* MAIN */

.container {
    width: min(1250px,92%);
    margin: 38px auto;
}

/* HERO */

.hero {
    position: relative;
    padding: 65px 55px;
    border-radius: 32px;
    background: linear-gradient(
        120deg,
        rgba(255,255,255,.95),
        rgba(246,220,212,.91)
    );
    border: 1px solid rgba(167,95,101,.19);
    box-shadow: 0 25px 65px rgba(80,40,40,.12);
    overflow: hidden;
    margin-bottom: 25px;
}

.hero::after {
    content: "✧";
    position: absolute;
    right: 8%;
    top: -85px;
    font-size: 330px;
    color: rgba(167,95,101,.10);
    pointer-events: none;
}

.hero-content {
    position: relative;
    z-index: 2;
    max-width: 760px;
}

.hero-label {
    display: inline-block;
    padding: 10px 16px;
    border-radius: 30px;
    background: rgba(167,95,101,.12);
    color: var(--rose);
    font-size: 10px;
    font-weight: 900;
    letter-spacing: 2.5px;
}

.hero h1 {
    margin: 22px 0 16px;
    font-size: clamp(36px,5vw,61px);
    line-height: 1.12;
}

.hero h1 span {
    color: #b87577;
}

.hero p {
    max-width: 690px;
    font-size: 15px;
    line-height: 1.9;
    opacity: .78;
}

.hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 13px;
    margin-top: 28px;
}

.primary-btn,
.secondary-btn {
    min-height: 48px;
    padding: 0 22px;
    border-radius: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    font-size: 12px;
    font-weight: 850;
    transition: .3s;
}

.primary-btn {
    background: linear-gradient(120deg,#a75f65,#d29388);
    color: white;
}

.secondary-btn {
    background: rgba(167,95,101,.10);
    color: #92565d;
    border: 1px solid rgba(167,95,101,.2);
}

.primary-btn:hover,
.secondary-btn:hover {
    transform: translateY(-4px);
}

/* WELCOME */

.welcome-strip {
    padding: 17px 22px;
    border-radius: 17px;
    background: rgba(255,255,255,.78);
    border: 1px solid rgba(167,95,101,.15);
    margin-bottom: 27px;
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    font-size: 13px;
}

.welcome-strip strong {
    color: var(--rose);
}

/* STATISTICS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4,1fr);
    gap: 16px;
    margin-bottom: 52px;
}

.stat-card {
    padding: 23px;
    border-radius: 21px;
    background: rgba(255,255,255,.89);
    border: 1px solid rgba(167,95,101,.14);
    box-shadow: 0 13px 32px rgba(80,40,40,.07);
    transition: .35s;
}

.stat-card:hover {
    transform: translateY(-7px);
}

.stat-icon {
    font-size: 25px;
    margin-bottom: 12px;
}

.stat-card h3 {
    font-size: 30px;
    color: var(--rose);
}

.stat-card p {
    font-size: 12px;
    opacity: .68;
    margin-top: 5px;
}

/* SECTION HEADINGS */

.section-heading {
    margin-bottom: 23px;
}

.section-heading small {
    color: #b87577;
    font-weight: 900;
    letter-spacing: 3px;
    font-size: 10px;
}

.section-heading h2 {
    font-size: 30px;
    margin-top: 8px;
}

.section-heading p {
    margin-top: 8px;
    font-size: 13px;
    line-height: 1.8;
    opacity: .7;
}

/* SEARCH */

.search-panel {
    padding: 30px;
    border-radius: 25px;
    background: rgba(255,255,255,.92);
    border: 1px solid rgba(167,95,101,.17);
    box-shadow: 0 15px 38px rgba(80,40,40,.07);
    margin-bottom: 55px;
}

.search-panel h3 {
    font-size: 20px;
    margin-bottom: 8px;
}

.search-panel > p {
    font-size: 13px;
    opacity: .7;
    margin-bottom: 20px;
    line-height: 1.7;
}

.search-form {
    display: flex;
    gap: 10px;
}

.search-input {
    flex: 1;
    min-width: 0;
    height: 54px;
    border: 1px solid rgba(167,95,101,.25);
    background: #fffaf8;
    color: #493b39;
    border-radius: 14px;
    outline: none;
    padding: 0 18px;
    font-size: 14px;
}

.search-input:focus {
    border-color: var(--rose);
    box-shadow: 0 0 0 4px rgba(167,95,101,.10);
}

.search-submit {
    padding: 0 24px;
    border: none;
    border-radius: 14px;
    background: linear-gradient(120deg,#a75f65,#d29388);
    color: white;
    font-size: 13px;
    font-weight: 850;
    cursor: pointer;
    transition: .3s;
}

.search-submit:hover {
    transform: translateY(-3px);
}

.popular-topics {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    margin-top: 20px;
}

.topic-chip {
    padding: 9px 13px;
    border: 1px solid rgba(167,95,101,.2);
    border-radius: 30px;
    color: #945a60;
    background: rgba(167,95,101,.07);
    font-size: 11px;
    font-weight: 750;
    text-decoration: none;
    transition: .3s;
}

.topic-chip:hover {
    background: #a75f65;
    color: white;
    transform: translateY(-3px);
}

/* SEARCH RESULTS */

.results-section {
    margin-top: -25px;
    margin-bottom: 55px;
}

.results-heading {
    margin-bottom: 18px;
}

.results-heading h2 {
    font-size: 24px;
}

.topic-results {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 17px;
}

.topic-card {
    padding: 22px;
    border-radius: 19px;
    background: rgba(255,255,255,.93);
    border: 1px solid rgba(167,95,101,.17);
    box-shadow: 0 10px 25px rgba(80,40,40,.06);
    transition: .3s;
}

.topic-card:hover {
    transform: translateY(-6px);
}

.topic-card h3 {
    font-size: 17px;
    margin: 10px 0;
}

.topic-card p {
    font-size: 12px;
    line-height: 1.7;
    opacity: .7;
}

.topic-category {
    font-size: 10px;
    font-weight: 900;
    color: var(--rose);
    letter-spacing: 1px;
}

.difficulty {
    display: inline-block;
    padding: 6px 10px;
    margin-top: 13px;
    border-radius: 20px;
    background: #f1dcd6;
    color: #75484d;
    font-size: 10px;
    font-weight: 800;
}

.no-results {
    padding: 27px;
    border-radius: 18px;
    background: rgba(255,255,255,.85);
    border: 1px dashed rgba(167,95,101,.4);
    line-height: 1.8;
    font-size: 13px;
}

.result-links {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
}

.result-links a {
    text-decoration: none;
    padding: 11px 14px;
    border-radius: 10px;
    background: #a75f65;
    color: white;
    font-size: 11px;
    font-weight: 800;
}

/* NOTEBOOK */

.category-section {
    margin-bottom: 60px;
}

.category-grid {
    display: grid;
    grid-template-columns: repeat(2,1fr);
    gap: 35px;
    margin-top: 30px;
    perspective: 1500px;
}

.category-card {
    position: relative;
    min-height: 310px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: transparent;
    border: none;
    box-shadow: none;
    overflow: visible;
    perspective: 1500px;
}

.notebook-page {
    position: relative;
    min-width: 0;
    padding: 25px 23px;
    background:
        repeating-linear-gradient(
            transparent,
            transparent 30px,
            rgba(167,95,101,.10) 31px
        ),
        #fffaf3;
    color: #493b39;
    box-shadow: 0 10px 25px rgba(70,40,30,.12);
    overflow: hidden;
}

.notebook-left {
    border-radius: 17px 0 0 17px;
    border-right: 1px solid #e6cfc3;
    padding-left: 38px;
}

.notebook-right {
    border-radius: 0 17px 17px 0;
    border-left: 1px solid #e6cfc3;
    display: flex;
    flex-direction: column;
    justify-content: center;
    transform-origin: left center;
    transition: transform .75s cubic-bezier(.2,.8,.2,1);
    z-index: 2;
    backface-visibility: hidden;
}

/* RINGS */

.notebook-rings {
    position: absolute;
    left: 50%;
    top: 0;
    bottom: 0;
    width: 22px;
    transform: translateX(-50%);
    z-index: 5;
    display: flex;
    flex-direction: column;
    justify-content: space-evenly;
    align-items: center;
    pointer-events: none;
}

.notebook-rings span {
    width: 17px;
    height: 28px;
    border: 4px solid #b58b79;
    border-radius: 50%;
    background: linear-gradient(90deg,#f4dfd2,#fff);
    box-shadow: 0 3px 6px rgba(0,0,0,.2);
}

/* LEFT PAGE */

.notebook-label {
    color: #b87577;
    font-size: 9px;
    font-weight: 900;
    letter-spacing: 2px;
    margin-bottom: 17px;
}

.notebook-left h4 {
    font-family: Georgia,serif;
    font-size: 17px;
    margin-bottom: 14px;
}

.notebook-left p {
    font-size: 12px;
    line-height: 2;
    color: #715e59;
}

.notebook-subjects {
    margin-top: 17px;
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}

.notebook-subjects span {
    padding: 6px 9px;
    border-radius: 7px;
    background: #f1e1d8;
    color: #85575a;
    font-size: 9px;
    font-weight: 800;
}

/* RIGHT PAGE */

.notebook-icon {
    width: 65px;
    height: 65px;
    display: grid;
    place-items: center;
    border-radius: 18px;
    background: #f3e2d8;
    font-size: 32px;
    margin-bottom: 18px;
    box-shadow: 0 7px 15px rgba(100,60,50,.1);
}

.notebook-right h3 {
    font-family: Georgia,serif;
    font-size: 21px;
    line-height: 1.4;
    color: #70484b;
    margin-bottom: 12px;
}

.notebook-right p {
    font-size: 11px;
    color: #856d65;
    line-height: 1.8;
}

.notebook-explore {
    display: inline-flex;
    width: fit-content;
    margin-top: 20px;
    padding: 11px 15px;
    border-radius: 9px;
    background: linear-gradient(120deg,#a75f65,#d29388);
    color: white;
    text-decoration: none;
    font-size: 11px;
    font-weight: 900;
    transition: .3s;
    cursor: pointer;
}

.notebook-explore:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 18px rgba(167,95,101,.3);
}

/* PAGE TURN */

.category-card.turning .notebook-right {
    transform: rotateY(-115deg);
}

.category-card.turning {
    z-index: 10;
}

.category-card.turning .notebook-left {
    box-shadow: 0 20px 50px rgba(50,25,20,.2);
}

.page-number {
    position: absolute;
    bottom: 13px;
    right: 17px;
    color: #bd9a8e;
    font-size: 10px;
    font-family: Georgia,serif;
}

/* DARK NOTEBOOK */

.dark-dashboard .notebook-page {
    background:
        repeating-linear-gradient(
            transparent,
            transparent 30px,
            rgba(255,220,200,.07) 31px
        ),
        #49373a;
    color: #fff0e9;
    border-color: rgba(255,255,255,.1);
}

.dark-dashboard .notebook-left p {
    color: #e0c9c0;
}

.dark-dashboard .notebook-right h3 {
    color: #f3c4b8;
}

.dark-dashboard .notebook-right p {
    color: #ddc6bd;
}

.dark-dashboard .notebook-subjects span {
    background: #674b4e;
    color: #ffe4d9;
}

.dark-dashboard .notebook-icon {
    background: #674b4e;
}

/* =========================================
   PREMIUM LEARNING EXPERIENCE CARDS
========================================= */

.paths-section{
    margin-bottom:65px;
}

.paths-grid{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:22px;
    perspective:1400px;
}

.feature-card{
    min-height:320px;
    position:relative;
    isolation:isolate;
    overflow:hidden;
    border-radius:25px;
    padding:27px;
    display:flex;
    flex-direction:column;
    justify-content:flex-end;

    background:#5b4148;
    color:white;
    border:1px solid rgba(255,255,255,.35);

    box-shadow:0 18px 45px rgba(65,35,42,.17);

    transform-style:preserve-3d;

    transition:
        transform .65s cubic-bezier(.2,.8,.2,1),
        box-shadow .6s,
        border-color .4s;
}

/* IMAGE LAYER */

.feature-card::before{
    content:"";
    position:absolute;
    inset:0;
    z-index:-2;

    background-image:var(--card-image);
    background-size:cover;
    background-position:center;

    transform:scale(1.02);
    transition:
        background-image 1s ease,
        transform 1s cubic-bezier(.2,.8,.2,1),
        filter .6s;
}

/* DARK IMAGE OVERLAY */

.feature-card::after{
    content:"";
    position:absolute;
    inset:0;
    z-index:-1;

    background:
        linear-gradient(
            180deg,
            rgba(25,15,20,.05) 0%,
            rgba(25,15,20,.24) 35%,
            rgba(25,15,20,.91) 100%
        );

    transition:background .5s;
}

/* HOVER */

.feature-card:hover{
    transform:
        translateY(-13px)
        rotateX(3deg)
        rotateY(-3deg)
        scale(1.025);

    box-shadow:0 30px 65px rgba(70,30,45,.3);
    border-color:rgba(255,255,255,.85);
}

.feature-card:hover::before{
    transform:scale(1.13);
    filter:saturate(1.2);
}

.feature-card:hover::after{
    background:
        linear-gradient(
            180deg,
            rgba(25,15,20,.10),
            rgba(25,15,20,.35) 30%,
            rgba(25,15,20,.96)
        );
}

/* TOP LABEL */

.feature-number{
    position:absolute;
    top:20px;
    right:22px;

    color:white;
    font-size:11px;
    font-weight:800;
    letter-spacing:2px;

    padding:9px 13px;
    border-radius:30px;

    background:rgba(255,255,255,.17);
    border:1px solid rgba(255,255,255,.3);
    backdrop-filter:blur(12px);
}

/* ICON */

.feature-icon{
    width:66px;
    height:66px;

    display:grid;
    place-items:center;

    font-size:31px;
    border-radius:20px;

    color:white;
    background:rgba(255,255,255,.19);
    border:1px solid rgba(255,255,255,.42);
    backdrop-filter:blur(15px);

    margin-bottom:18px;

    transition:
        transform .55s,
        border-radius .5s,
        background .5s;

    transform:translateZ(35px);
}

.feature-card:hover .feature-icon{
    transform:translateZ(55px) translateY(-7px) rotate(-9deg) scale(1.13);
    border-radius:50%;
    background:rgba(255,255,255,.3);
}

/* TEXT */

.feature-card h3{
    color:white;
    font-size:23px;
    line-height:1.3;
    margin-bottom:11px;

    transform:translateZ(25px);
    transition:transform .5s;
}

.feature-card p{
    color:rgba(255,255,255,.88);
    font-size:12px;
    line-height:1.9;

    max-width:330px;

    transform:translateZ(20px);
}

/* EXPLORE LABEL */

.feature-explore{
    display:flex;
    align-items:center;
    justify-content:space-between;

    margin-top:19px;
    padding-top:14px;

    border-top:1px solid rgba(255,255,255,.35);

    color:white;
    font-size:10px;
    font-weight:900;
    letter-spacing:1.8px;
}

.feature-explore span:last-child{
    width:35px;
    height:35px;

    display:grid;
    place-items:center;

    border-radius:50%;
    background:rgba(255,255,255,.2);

    font-size:17px;

    transition:.4s;
}

.feature-card:hover .feature-explore span:last-child{
    background:white;
    color:#a75f65;
    transform:translateX(7px) rotate(-35deg);
}

/* ANIMATED IMAGE TRANSITION */

.feature-card.image-changing::before{
    animation:featureImageFade .9s ease;
}

@keyframes featureImageFade{
    0%{
        opacity:.35;
        transform:scale(1.12);
    }
    100%{
        opacity:1;
        transform:scale(1);
    }
}

/* DARK MODE */

.dark-dashboard .feature-card{
    border-color:rgba(255,255,255,.22);
    box-shadow:0 20px 45px rgba(0,0,0,.32);
}

.dark-dashboard .feature-card::after{
    background:
        linear-gradient(
            180deg,
            rgba(15,10,15,.12),
            rgba(15,10,15,.42) 35%,
            rgba(12,8,12,.96)
        );
}

.dark-dashboard .feature-card:hover{
    border-color:rgba(231,170,180,.7);
}

/* RESPONSIVE */

@media(max-width:950px){
    .paths-grid{
        grid-template-columns:repeat(2,1fr);
    }
}

@media(max-width:600px){
    .paths-grid{
        grid-template-columns:1fr;
        gap:18px;
    }

    .feature-card{
        min-height:290px;
        padding:23px;
    }

    .feature-card h3{
        font-size:22px;
    }
}

@media(hover:none){
    .feature-card:hover{
        transform:none;
    }
}

/* NOTICE */

.notice {
    padding: 22px 25px;
    border-left: 4px solid #b87577;
    border-radius: 14px;
    background: rgba(167,95,101,.09);
    font-size: 12px;
    line-height: 1.9;
    margin-bottom: 45px;
}

/* FOOTER */

footer {
    padding: 30px 15px;
    text-align: center;
    background: rgba(255,255,255,.68);
    font-size: 12px;
    line-height: 1.9;
}

/* CUSTOM CURSOR */

.cursor-dot,
.cursor-ring {
    position: fixed;
    top: 0;
    left: 0;
    pointer-events: none;
    z-index: 999999;
    border-radius: 50%;
    transform: translate(-50%,-50%);
}

.cursor-dot {
    width: 7px;
    height: 7px;
    background: #a75f65;
}

.cursor-ring {
    width: 30px;
    height: 30px;
    border: 1.5px solid rgba(167,95,101,.8);
    transition: width .2s,height .2s;
}

.cursor-ring.active {
    width: 43px;
    height: 43px;
    border-color: #d29388;
}

body.custom-cursor,
body.custom-cursor * {
    cursor: none !important;
}

body.custom-cursor input {
    cursor: text !important;
}

/* RESPONSIVE */

@media(max-width:900px) {
    .category-grid {
        grid-template-columns: 1fr;
    }

    .stats-grid {
        grid-template-columns: repeat(2,1fr);
    }

    .topic-results {
        grid-template-columns: repeat(2,1fr);
    }
}

@media(max-width:700px) {
    .header {
        padding: 12px 4%;
    }

    .logo {
        font-size: 20px;
    }

    .container {
        width: 92%;
        margin: 24px auto;
    }

    .hero {
        padding: 39px 24px;
    }

    .hero h1 {
        font-size: 39px;
    }

    .paths-grid {
        grid-template-columns: repeat(2,1fr);
    }

    .search-panel {
        padding: 22px;
    }
}

@media(max-width:520px) {
    .category-card {
        min-height: 280px;
    }

    .notebook-page {
        padding: 18px 13px;
    }

    .notebook-left {
        padding-left: 22px;
    }

    .notebook-left h4 {
        font-size: 14px;
    }

    .notebook-left p {
        font-size: 10px;
    }

    .notebook-right h3 {
        font-size: 17px;
    }

    .notebook-icon {
        width: 48px;
        height: 48px;
        font-size: 24px;
    }

    .paths-grid,
    .topic-results {
        grid-template-columns: 1fr;
    }

    .search-form {
        flex-direction: column;
    }

    .search-submit {
        min-height: 47px;
    }

    .hero h1 {
        font-size: 34px;
    }

    .welcome-strip {
        flex-direction: column;
    }

    .header-right {
        gap: 6px;
    }

    .dashboard-btn {
        padding: 0 9px;
        font-size: 10px;
    }

    .theme-btn {
        width: 39px;
        height: 39px;
    }
}

@media(hover:none),(pointer:coarse) {
    .cursor-dot,
    .cursor-ring {
        display: none;
    }

    body.custom-cursor,
    body.custom-cursor * {
        cursor: auto !important;
    }
}
/* Premium transparent notebook hover */

.category-card {
    background: rgba(255, 255, 255, 0.48) !important;
    backdrop-filter: blur(22px) saturate(145%);
    -webkit-backdrop-filter: blur(22px) saturate(145%);

    border: 1px solid rgba(255,255,255,0.72);

    box-shadow:
        0 15px 40px rgba(105,45,67,0.12),
        inset 0 1px 0 rgba(255,255,255,0.65);

    transform-style: preserve-3d;

    transition:
        transform .55s cubic-bezier(.2,.8,.2,1),
        box-shadow .45s ease,
        border-color .4s ease,
        background .4s ease;
}

.category-card:hover {
    transform: translateY(-12px) rotateX(3deg) rotateY(-3deg) scale(1.02);

    border-color: rgba(208,105,140,.65);

    background: rgba(255,255,255,0.63) !important;

    box-shadow:
        0 28px 60px rgba(105,45,67,0.22),
        inset 0 1px 0 rgba(255,255,255,0.8);
}

.category-card .notebook-right {
    transition:
        transform .7s cubic-bezier(.2,.8,.2,1),
        box-shadow .5s ease;
}

.category-card:hover .notebook-right {
    box-shadow: 8px 8px 25px rgba(100,40,65,.13);
}

.category-card .notebook-icon {
    transition: transform .45s ease;
}

.category-card:hover .notebook-icon {
    transform: translateY(-5px) rotate(-8deg) scale(1.12);
}

/* Dark mode */

body.dark .category-card {
    background: rgba(40,27,37,.63) !important;
    border-color: rgba(255,255,255,.12);

    box-shadow:
        0 15px 40px rgba(0,0,0,.22),
        inset 0 1px 0 rgba(255,255,255,.06);
}

body.dark .category-card:hover {
    background: rgba(57,36,49,.78) !important;
    border-color: rgba(224,137,165,.45);
}
/* =====================================
   EXPANDING HORIZONTAL LEARNING CARDS
===================================== */

.paths-section {
    width: 100%;
    overflow: hidden;
}

.paths-grid {
    display: flex !important;
    flex-direction: row !important;
    align-items: stretch;
    gap: 12px;
    width: 100%;
    min-height: 410px;
    margin-top: 30px;
}

.paths-grid .feature-card {
    position: relative;
    flex: 1 1 0;
    min-width: 0;
    height: 410px;
    overflow: hidden;
    border-radius: 22px;
    cursor: pointer;

    display: flex;
    flex-direction: column;
    justify-content: flex-end;

    transition:
        flex 0.75s cubic-bezier(.2,.8,.2,1),
        transform 0.5s ease,
        border-radius 0.5s ease;
}

/* Selected card expands */

@media (hover: hover) and (pointer: fine) {

    .paths-grid:hover .feature-card {
        flex: 0.75 1 0;
    }

    .paths-grid .feature-card:hover {
        flex: 4.5 1 0;
        transform: translateY(-8px);
        border-radius: 25px;
    }

    .paths-grid .feature-card:hover .feature-number {
        opacity: 1;
    }

    .paths-grid .feature-card:hover .feature-icon {
        transform: scale(1.2) rotate(-5deg);
    }

    .paths-grid .feature-card:hover p {
        opacity: 1;
        max-height: 150px;
        transform: translateY(0);
    }

    .paths-grid .feature-card:hover .feature-explore {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Card content */

.paths-grid .feature-card h3 {
    position: relative;
    z-index: 3;
    font-size: clamp(17px, 1.5vw, 25px);
    line-height: 1.25;
    transition: 0.4s ease;
}

.paths-grid .feature-card p {
    position: relative;
    z-index: 3;
    opacity: 0;
    max-height: 0;
    overflow: hidden;
    transform: translateY(15px);
    transition: all 0.5s ease;
    line-height: 1.8;
    font-size: 15px;
}

.paths-grid .feature-card .feature-icon {
    position: relative;
    z-index: 3;
    transition: transform 0.5s ease;
}

.paths-grid .feature-card .feature-number,
.paths-grid .feature-card .feature-explore {
    position: relative;
    z-index: 3;
    transition: all 0.5s ease;
}

.paths-grid .feature-card .feature-explore {
    opacity: 0;
    transform: translateY(15px);
    margin-top: 15px;
}

/* Slim card title */

@media (hover: hover) and (pointer: fine) {
    .paths-grid .feature-card h3 {
        overflow-wrap: anywhere;
    }

    .paths-grid:not(:hover) .feature-card p,
    .paths-grid:not(:hover) .feature-card .feature-explore {
        opacity: 0;
    }
}

/* Keyboard accessibility */

.paths-grid .feature-card:focus-visible {
    outline: 3px solid #c47a72;
    outline-offset: 4px;
}

/* Tablet */

@media (max-width: 900px) {
    .paths-grid {
        flex-wrap: wrap;
        min-height: auto;
    }

    .paths-grid .feature-card {
        flex: 1 1 calc(50% - 12px);
        height: 300px;
    }

    .paths-grid .feature-card p,
    .paths-grid .feature-card .feature-explore {
        opacity: 1;
        max-height: 150px;
        transform: none;
    }
}

/* Mobile */

@media (max-width: 560px) {
    .paths-grid {
        flex-direction: column !important;
        gap: 15px;
    }

    .paths-grid .feature-card {
        flex: none !important;
        width: 100%;
        height: 260px;
    }

    .paths-grid .feature-card p,
    .paths-grid .feature-card .feature-explore {
        opacity: 1;
        max-height: 150px;
        transform: none;
    }
}

/* Reduced motion */

@media (prefers-reduced-motion: reduce) {
    .paths-grid .feature-card,
    .paths-grid .feature-card * {
        transition: none !important;
    }
}
/* FIX: FEATURE CARD ICON AND NUMBER ALIGNMENT */

.paths-grid .feature-card {
    position: relative;
    isolation: isolate;
    padding: 25px !important;
}

/* Number at top-left */
.paths-grid .feature-card .feature-number {
    position: absolute !important;
    top: 24px !important;
    left: 24px !important;
    right: auto !important;
    bottom: auto !important;

    z-index: 5;
    margin: 0 !important;
    font-size: 13px;
    letter-spacing: 2px;
}

/* Icon at top-right */
.paths-grid .feature-card .feature-icon {
    position: absolute !important;
    top: 20px !important;
    right: 22px !important;
    left: auto !important;
    bottom: auto !important;

    z-index: 5;
    margin: 0 !important;
    font-size: 32px;
    line-height: 1;
}

/* Content stays at bottom */
.paths-grid .feature-card h3 {
    position: relative;
    z-index: 5;
    margin-top: auto !important;
    margin-bottom: 12px;
}

.paths-grid .feature-card p {
    position: relative;
    z-index: 5;
}

.paths-grid .feature-card .feature-explore {
    position: relative;
    z-index: 5;
}

/* Mobile adjustment */
@media (max-width: 560px) {
    .paths-grid .feature-card .feature-number {
        top: 20px !important;
        left: 20px !important;
    }

    .paths-grid .feature-card .feature-icon {
        top: 18px !important;
        right: 20px !important;
    }
}
/* CLICKABLE LEARNING EXPERIENCE CARDS */

.paths-grid .feature-card {
    text-decoration: none !important;
    color: white !important;
    cursor: pointer;
}

.paths-grid .feature-card:focus-visible {
    outline: 3px solid #d29388;
    outline-offset: 5px;
}

.paths-grid .feature-card .feature-explore {
    pointer-events: none;
}

.paths-grid .feature-card .feature-number {
    white-space: nowrap;
}
</style>
</head>

<body>

<div class="wallpaper" id="wallpaper"></div>
<div class="overlay"></div>

<div class="cursor-dot" id="cursorDot"></div>
<div class="cursor-ring" id="cursorRing"></div>

<header class="header">

   <div class="logo">
    <?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?>
</div>

    <div class="header-right">

        <button
            type="button"
            class="theme-btn"
            id="themeToggle"
            title="Change Theme"
        >🌙</button>

        <a href="../user/dashboard.php" class="dashboard-btn">
            ⌂ Dashboard ↗
        </a>

    </div>

</header>

<main class="container">

    <!-- HERO -->

    <section class="hero">

        <div class="hero-content">

            <span class="hero-label">
                UNIVERSAL LEARNING • KNOWLEDGE WITHOUT BOUNDARIES
            </span>

            <h1>
                Learn Anything.<br>
                <span>Explore Everything.</span>
            </h1>

            <p>
                Welcome to a learning space for everyone.
                Explore knowledge across science, technology,
                medicine, law, education, Islamic studies, business,
                arts, languages and many more fields.
                Your learning journey starts here.
            </p>

            <div class="hero-actions">

                <a href="#categories" class="primary-btn">
                    Explore All Fields ↗
                </a>

                <a href="#universalSearch" class="secondary-btn">
                    Find a Topic ✦
                </a>

            </div>

        </div>

    </section>

    <!-- WELCOME -->

    <div class="welcome-strip">

        <span>
            Welcome back, <strong><?= e($userName) ?></strong>!
        </span>

       <span>
    <?= htmlspecialchars($platformTagline, ENT_QUOTES, 'UTF-8') ?> ✨
</span> 

    </div>

    <!-- STATISTICS -->

    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon">🌍</div>
            <h3><?= $totalCategories ?></h3>
            <p>Learning Fields</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">📚</div>
            <h3><?= $totalTopics ?></h3>
            <p>Available Topics</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">⭐</div>
            <h3><?= $totalSaved ?></h3>
            <p>Saved Topics</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">🏆</div>
            <h3><?= $totalCompleted ?></h3>
            <p>Completed Topics</p>
        </div>

    </section>

    <!-- UNIVERSAL SEARCH -->

    <section class="search-panel" id="universalSearch">

        <h3>What would you like to learn today?</h3>

        <p>
            Search any subject, profession, skill or topic.
            Explore available lessons or discover additional resources.
        </p>

        <form method="GET" class="search-form">

            <input
                type="search"
                name="search"
                class="search-input"
                placeholder="Try English Grammar, Anatomy, Python, Law, Quran..."
                value="<?= e($search) ?>"
                autocomplete="off"
                required
            >

            <button type="submit" class="search-submit">
                Search Topics ↗
            </button>

        </form>

        <div class="popular-topics">

            <?php foreach ($popularTopics as $topic): ?>

                <a
                    class="topic-chip"
                    href="?search=<?= urlencode($topic['name']) ?>#universalSearch"
                >
                    <?= e($topic['icon']) ?>
                    <?= e($topic['name']) ?>
                </a>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- SEARCH RESULTS -->

    <?php if ($search !== ''): ?>

    <section class="results-section">

        <div class="results-heading">

            <h2>
                Search Results for "<?= e($search) ?>"
            </h2>

            <p style="font-size:12px;opacity:.7;margin-top:8px;">
                <?= count($searchResults) ?> matching topics found in your learning library.
            </p>

        </div>

        <?php if (!empty($searchResults)): ?>

            <div class="topic-results">

                <?php foreach ($searchResults as $result): ?>

                    <article class="topic-card">

                        <span class="topic-category">
                            <?= e($result['category_icon']) ?>
                            <?= e($result['category_name']) ?>
                        </span>

                        <h3>
                            <?= e($result['topic_name']) ?>
                        </h3>

                        <p>
                            <?= e($result['description']) ?>
                        </p>

                        <span class="difficulty">
                            <?= e($result['difficulty']) ?>
                        </span>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="no-results">

                <h3>🔎 No local lesson found for this topic.</h3>

                <p>
                    This topic is not yet available in our learning library.
                    You can still explore external educational resources.
                </p>

                <div class="result-links">

                    <a
                        href="https://www.google.com/search?q=<?= urlencode($search . ' learning resources') ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Search Learning Resources ↗
                    </a>

                    <a
                        href="https://www.youtube.com/results?search_query=<?= urlencode($search . ' tutorial') ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Watch Video Lessons ↗
                    </a>

                    <a
                        href="https://scholar.google.com/scholar?q=<?= urlencode($search) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Find Academic Material ↗
                    </a>

                </div>

            </div>

        <?php endif; ?>

    </section>

    <?php endif; ?>

    <!-- ALL CATEGORIES -->

    <section class="category-section" id="categories">

        <div class="section-heading">

            <small>01 / DISCOVER YOUR INTEREST</small>

            <h2>Explore All Learning Fields</h2>

            <p>
                From classrooms to professional workplaces,
                discover knowledge across different disciplines.
            </p>

        </div>

        <div class="category-grid">

            <?php foreach ($categories as $index => $category): ?>

                <article class="category-card">

                    <!-- LEFT NOTEBOOK PAGE -->

                    <div class="notebook-page notebook-left">

                        <div class="notebook-label">
                            FIELD NOTES /
                            <?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?>
                        </div>

                        <h4>What you will explore</h4>

                        <p>
                            <?= e($category['description']) ?>
                        </p>

                        <div class="notebook-subjects">

                            <?php
                            $subjects = $subjectPreviews[(int)$category['id']] ?? [];
                            ?>

                            <?php foreach ($subjects as $subject): ?>

                                <span><?= e($subject) ?></span>

                            <?php endforeach; ?>

                        </div>

                        <span class="page-number">
                            <?= ($index * 2) + 1 ?>
                        </span>

                    </div>

                    <!-- NOTEBOOK RINGS -->

                    <div class="notebook-rings">
                        <span></span>
                        <span></span>
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>

                    <!-- RIGHT NOTEBOOK PAGE -->

                    <div class="notebook-page notebook-right">

                        <div class="notebook-icon">
                            <?= e($category['category_icon']) ?>
                        </div>

                        <div class="notebook-label">
                            LEARNING COLLECTION
                        </div>

                        <h3>
                            <?= e($category['category_name']) ?>
                        </h3>

                        <p>
                            Explore subjects, educational resources,
                            practical activities and professional knowledge.
                        </p>

                        <a
                            href="category.php?id=<?= (int)$category['id'] ?>"
                            class="notebook-explore"
                        >
                            Open Notebook ↗
                        </a>

                        <span class="page-number">
                            <?= ($index * 2) + 2 ?>
                        </span>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

   <!-- =========================================
     02 / PREMIUM LEARNING EXPERIENCE
========================================= -->

<section class="paths-section" id="learningExperience">

    <div class="section-heading">

        <small>02 / YOUR LEARNING EXPERIENCE</small>

        <h2>One Platform. Many Ways to Learn.</h2>

        <p>
            Explore different learning formats for your
            academic and professional development.
        </p>

    </div>

    <div class="paths-grid">

        <!-- 01 READ AND LEARN -->

        <a href="read.php"
           class="feature-card"
           aria-label="Explore Read and Learn"
           data-images="
           https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=1000&q=85|
           https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?auto=format&fit=crop&w=1000&q=85|
           https://images.unsplash.com/photo-1516979187457-637abb4f9353?auto=format&fit=crop&w=1000&q=85">

            <span class="feature-number">EXPERIENCE / 01</span>

            <div class="feature-icon">📖</div>

            <h3>Read & Learn</h3>

            <p>
                Explore structured explanations, concepts,
                definitions, notes and detailed lessons.
                Build knowledge through carefully organized reading.
            </p>

            <div class="feature-explore">
                <span>READING EXPERIENCE</span>
                <span>↗</span>
            </div>

        </a>


        <!-- 02 WATCH AND LEARN -->

        <a href="watch.php"
           class="feature-card"
           aria-label="Explore Watch and Learn"
           data-images="
           https://images.unsplash.com/photo-1492619375914-88005aa9e8fb?auto=format&fit=crop&w=1000&q=85|
           https://images.unsplash.com/photo-1536240478700-b869070f9279?auto=format&fit=crop&w=1000&q=85|
           https://images.unsplash.com/photo-1524178232363-1fb2b075b655?auto=format&fit=crop&w=1000&q=85">

            <span class="feature-number">EXPERIENCE / 02</span>

            <div class="feature-icon">🎬</div>

            <h3>Watch & Learn</h3>

            <p>
                Discover educational videos, lectures,
                demonstrations and visual learning resources
                to understand complex concepts.
            </p>

            <div class="feature-explore">
                <span>VISUAL EXPERIENCE</span>
                <span>↗</span>
            </div>

        </a>


        <!-- 03 STUDY MATERIALS -->

        <a href="materials.php"
           class="feature-card"
           aria-label="Explore Study Materials"
           data-images="
           https://images.unsplash.com/photo-1455390582262-044cdead277a?auto=format&fit=crop&w=1000&q=85|
           https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=1000&q=85|
           https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&w=1000&q=85">

            <span class="feature-number">EXPERIENCE / 03</span>

            <div class="feature-icon">📑</div>

            <h3>Study Materials</h3>

            <p>
                Find reference material, reading resources,
                downloadable documents, academic notes
                and useful study guides.
            </p>

            <div class="feature-explore">
                <span>RESOURCE COLLECTION</span>
                <span>↗</span>
            </div>

        </a>


        <!-- 04 PRACTICE AND ACTIVITIES -->

        <a href="practice.php"
           class="feature-card"
           aria-label="Explore Practice and Activities"
           data-images="
           https://images.unsplash.com/photo-1434030216411-0b793f4b4173?auto=format&fit=crop&w=1000&q=85|
           https://images.unsplash.com/photo-1513258496099-48168024aec0?auto=format&fit=crop&w=1000&q=85|
           https://images.unsplash.com/photo-1453738773917-9c3eff1db985?auto=format&fit=crop&w=1000&q=85">

            <span class="feature-number">EXPERIENCE / 04</span>

            <div class="feature-icon">✏️</div>

            <h3>Practice & Activities</h3>

            <p>
                Strengthen your knowledge through practical
                exercises, learning activities and
                skill-building tasks.
            </p>

            <div class="feature-explore">
                <span>ACTIVE LEARNING</span>
                <span>↗</span>
            </div>

        </a>


        <!-- 05 MCQS AND QUIZZES -->

        <a href="quizzes.php"
           class="feature-card"
           aria-label="Explore MCQs and Quizzes"
           data-images="
           https://images.unsplash.com/photo-1606326608606-aa0b62935f2b?auto=format&fit=crop&w=1000&q=85|
           https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1000&q=85|
           https://images.unsplash.com/photo-1434030216411-0b793f4b4173?auto=format&fit=crop&w=1000&q=85">

            <span class="feature-number">EXPERIENCE / 05</span>

            <div class="feature-icon">🧠</div>

            <h3>MCQs & Quizzes</h3>

            <p>
                Test your understanding with interactive
                questions, knowledge assessments
                and self-evaluation activities.
            </p>

            <div class="feature-explore">
                <span>TEST YOUR KNOWLEDGE</span>
                <span>↗</span>
            </div>

        </a>


        <!-- 06 CAREER DEVELOPMENT -->

        <a href="career.php"
           class="feature-card"
           aria-label="Explore Career Development"
           data-images="
           https://images.unsplash.com/photo-1521737711867-e3b97375f902?auto=format&fit=crop&w=1000&q=85|
           https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1000&q=85|
           https://images.unsplash.com/photo-1556761175-b413da4baf72?auto=format&fit=crop&w=1000&q=85">

            <span class="feature-number">EXPERIENCE / 06</span>

            <div class="feature-icon">🚀</div>

            <h3>Career Development</h3>

            <p>
                Prepare for interviews, improve professional
                skills, explore freelancing and discover
                opportunities for your future.
            </p>

            <div class="feature-explore">
                <span>BUILD YOUR FUTURE</span>
                <span>↗</span>
            </div>

        </a>

    </div>

</section>


    <!-- NOTICE -->

    <div class="notice">

        <strong>Learning responsibly:</strong>

        Learning resources are provided for educational purposes.
        Medical, legal and other professional topics should be
        studied alongside trusted authoritative sources and
        qualified professional guidance where appropriate.

        External resources may open on third-party websites.

    </div>

</main>

<footer>

    <strong>
    <?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?>
    — <?= htmlspecialchars($platformTagline, ENT_QUOTES, 'UTF-8') ?>
</strong>

    <br>

    Learning opportunities for every student and every profession.

    <br>

    © 2026 AccessAble Learning Center.

</footer>

<script>

/* BACKGROUND SLIDESHOW */

const wallpaper = document.getElementById("wallpaper");

const backgrounds = [

    "https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=1920&q=85",

    "https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?auto=format&fit=crop&w=1920&q=85",

    "https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=1920&q=85",

    "https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1920&q=85",

    "https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&w=1920&q=85",

    "https://images.unsplash.com/photo-1516979187457-637abb4f9353?auto=format&fit=crop&w=1920&q=85"

];

let backgroundIndex = 0;

backgrounds.forEach(src => {
    const image = new Image();
    image.src = src;
});

wallpaper.style.backgroundImage = `url("${backgrounds[0]}")`;

setInterval(() => {

    wallpaper.classList.add("changing");

    setTimeout(() => {

        backgroundIndex =
            (backgroundIndex + 1) % backgrounds.length;

        wallpaper.style.backgroundImage =
            `url("${backgrounds[backgroundIndex]}")`;

        wallpaper.classList.remove("changing");

    }, 500);

}, 5000);


/* DARK / LIGHT MODE */

const themeToggle = document.getElementById("themeToggle");

function setTheme(theme) {

    document.body.classList.toggle(
        "dark-dashboard",
        theme === "dark"
    );

    themeToggle.textContent =
        theme === "dark" ? "☀️" : "🌙";

}

const savedTheme =
    localStorage.getItem("accessable-dashboard-theme") || "light";

setTheme(savedTheme);

themeToggle.addEventListener("click", () => {

    const dark =
        document.body.classList.contains("dark-dashboard");

    const newTheme = dark ? "light" : "dark";

    localStorage.setItem(
        "accessable-dashboard-theme",
        newTheme
    );

    setTheme(newTheme);

});


/* CUSTOM POINTER */

const dot = document.getElementById("cursorDot");
const ring = document.getElementById("cursorRing");

if (window.matchMedia("(hover:hover) and (pointer:fine)").matches) {

    document.body.classList.add("custom-cursor");

    let mouseX = 0;
    let mouseY = 0;
    let ringX = 0;
    let ringY = 0;

    document.addEventListener("mousemove", event => {

        mouseX = event.clientX;
        mouseY = event.clientY;

        dot.style.left = mouseX + "px";
        dot.style.top = mouseY + "px";

    });

    function moveRing() {

        ringX += (mouseX - ringX) * .18;
        ringY += (mouseY - ringY) * .18;

        ring.style.left = ringX + "px";
        ring.style.top = ringY + "px";

        requestAnimationFrame(moveRing);

    }

    moveRing();

    document.addEventListener("mouseover", event => {

        if (event.target.closest("a, button")) {
            ring.classList.add("active");
        }

    });

    document.addEventListener("mouseout", event => {

        if (event.target.closest("a, button")) {
            ring.classList.remove("active");
        }

    });

}


/* NOTEBOOK PAGE TURN */

document.querySelectorAll(".notebook-explore").forEach(link => {

    link.addEventListener("click", function(event) {

        event.preventDefault();

        const card = this.closest(".category-card");
        const destination = this.href;

        card.classList.add("turning");

        setTimeout(() => {
            window.location.href = destination;
        }, 650);

    });

});
/* =========================================
   LEARNING CARDS IMAGE SLIDESHOW
========================================= */

document.querySelectorAll(".feature-card").forEach(card => {

    const imageList = (card.dataset.images || "")
        .split("|")
        .map(image => image.trim())
        .filter(Boolean);

    if (!imageList.length) return;

    let currentImage = 0;

    function changeCardImage() {

        card.classList.add("image-changing");

        currentImage = (currentImage + 1) % imageList.length;

        card.style.setProperty(
            "--card-image",
            `url("${imageList[currentImage]}")`
        );

        setTimeout(() => {
            card.classList.remove("image-changing");
        }, 900);

    }

    // First image
    card.style.setProperty(
        "--card-image",
        `url("${imageList[0]}")`
    );

    // Change image every 5 seconds
    setInterval(changeCardImage, 5000);

});
</script>

</body>
</html>