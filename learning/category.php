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

$categoryId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$categoryId || $categoryId < 1) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM learning_categories WHERE id = ?");
$stmt->execute([$categoryId]);
$category = $stmt->fetch();

if (!$category) {
    header("Location: index.php");
    exit;
}

$suggestions = [
    1 => ['HTML', 'CSS', 'JavaScript', 'Python', 'Networking', 'Database Systems'],
    2 => ['Anatomy', 'Physiology', 'Nursing', 'Public Health', 'Nutrition', 'First Aid'],
    3 => ['Constitution', 'Human Rights', 'Criminal Law', 'Civil Law', 'International Law'],
    4 => ['Teaching Methods', 'Educational Psychology', 'Lesson Planning', 'Classroom Management'],
    5 => ['Quran Studies', 'Hadith', 'Seerah', 'Islamic History', 'Fiqh', 'Arabic'],
    6 => ['Physics', 'Chemistry', 'Biology', 'Mathematics', 'Astronomy', 'Statistics'],
    7 => ['Marketing', 'Management', 'Entrepreneurship', 'Human Resources', 'Leadership'],
    8 => ['Accounting', 'Banking', 'Economics', 'Investment Basics', 'Financial Management'],
    9 => ['Graphic Design', 'Photography', 'UI/UX Design', 'Illustration', 'Creative Arts'],
    10 => ['Civil Engineering', 'Electrical Engineering', 'Mechanical Engineering', 'Robotics'],
    11 => ['English', 'Urdu', 'Arabic', 'Grammar', 'Literature', 'Creative Writing'],
    12 => ['Human Behaviour', 'Cognitive Psychology', 'Social Psychology', 'Developmental Psychology'],
    13 => ['Agriculture', 'Soil Science', 'Horticulture', 'Crop Production', 'Irrigation'],
    14 => ['Journalism', 'Digital Media', 'Communication Skills', 'Public Speaking', 'Content Writing'],
    15 => ['Cooking', 'Baking', 'Nutrition', 'Food Safety', 'Kitchen Management'],
    16 => ['CV Writing', 'Interview Skills', 'Freelancing', 'Communication', 'Career Planning']
];

$icons = [
    'HTML'=>'🌐', 'CSS'=>'🎨', 'JavaScript'=>'⚡', 'Python'=>'🐍',
    'Networking'=>'📡', 'Database Systems'=>'🗄️',
    'Anatomy'=>'🫀', 'Physiology'=>'🧬', 'Nursing'=>'🩺',
    'Public Health'=>'🏥', 'Nutrition'=>'🥗', 'First Aid'=>'🚑',
    'Constitution'=>'⚖️', 'Human Rights'=>'🤝', 'Criminal Law'=>'🏛️',
    'Civil Law'=>'📜', 'International Law'=>'🌍',
    'Teaching Methods'=>'👩‍🏫', 'Educational Psychology'=>'🧠',
    'Lesson Planning'=>'📝', 'Classroom Management'=>'🎓',
    'Quran Studies'=>'☪️', 'Hadith'=>'📖', 'Seerah'=>'🌙',
    'Islamic History'=>'🕌', 'Fiqh'=>'⚖️',
    'Physics'=>'⚛️', 'Chemistry'=>'🧪', 'Biology'=>'🧬',
    'Mathematics'=>'📐', 'Astronomy'=>'🪐', 'Statistics'=>'📊',
    'Marketing'=>'📈', 'Management'=>'💼', 'Entrepreneurship'=>'🚀',
    'Human Resources'=>'👥', 'Leadership'=>'🏆',
    'Accounting'=>'🧾', 'Banking'=>'🏦', 'Economics'=>'💹',
    'Investment Basics'=>'💰', 'Financial Management'=>'💳',
    'Graphic Design'=>'🖌️', 'Photography'=>'📷',
    'UI/UX Design'=>'🖥️', 'Illustration'=>'✏️', 'Creative Arts'=>'🎭',
    'Civil Engineering'=>'🏗️', 'Electrical Engineering'=>'🔌',
    'Mechanical Engineering'=>'⚙️', 'Robotics'=>'🤖',
    'English'=>'🔤', 'Urdu'=>'✍️', 'Arabic'=>'🌍',
    'Grammar'=>'📚', 'Literature'=>'📜', 'Creative Writing'=>'🪶',
    'Human Behaviour'=>'🧠', 'Cognitive Psychology'=>'💭',
    'Social Psychology'=>'👥', 'Developmental Psychology'=>'🌱',
    'Agriculture'=>'🌾', 'Soil Science'=>'🪴',
    'Horticulture'=>'🌻', 'Crop Production'=>'🚜', 'Irrigation'=>'💧',
    'Journalism'=>'🎙️', 'Digital Media'=>'📱',
    'Communication Skills'=>'💬', 'Public Speaking'=>'🎤',
    'Content Writing'=>'📝',
    'Cooking'=>'🍳', 'Baking'=>'🧁', 'Food Safety'=>'🥘',
    'Kitchen Management'=>'👩‍🍳',
    'CV Writing'=>'📄', 'Interview Skills'=>'🤝',
    'Freelancing'=>'💻', 'Communication'=>'💬', 'Career Planning'=>'🎯'
];

$images = [
    'HTML'=>'photo-1498050108023-c5249f4df085',
    'CSS'=>'photo-1507238691740-187a5b1d37b8',
    'JavaScript'=>'photo-1516321318423-f06f85e504b3',
    'Python'=>'photo-1526379095098-d400fd0bf935',
    'Networking'=>'photo-1558494949-ef010cbdcc31',
    'Database Systems'=>'photo-1544383835-bda2bc66a55d',

    'Anatomy'=>'photo-1530026405186-ed1f139313f8',
    'Physiology'=>'photo-1576091160399-112ba8d25d1d',
    'Nursing'=>'photo-1559757175-0eb30cd8c063',
    'Public Health'=>'photo-1505751172876-fa1923c5c528',
    'Nutrition'=>'photo-1490645935967-10de6ba17061',
    'First Aid'=>'photo-1584515933487-779824d29309',

    'Constitution'=>'photo-1589829545856-d10d557cf95f',
    'Human Rights'=>'photo-1529107386315-e1a2ed48a620',
    'Criminal Law'=>'photo-1589391886645-d51941baf7fb',
    'Civil Law'=>'photo-1505664194779-8beaceb93744',
    'International Law'=>'photo-1521587760476-6c12a4b040da',

    'Teaching Methods'=>'photo-1509062522246-3755977927d7',
    'Educational Psychology'=>'photo-1454165804606-c3d57bc86b40',
    'Lesson Planning'=>'photo-1434030216411-0b793f4b4173',
    'Classroom Management'=>'photo-1503676260728-1c00da094a0b',

    'Quran Studies'=>'photo-1609599006353-e629aaabfeae',
    'Hadith'=>'photo-1609599006353-e629aaabfeae',
    'Seerah'=>'photo-1564769625905-50e93615e769',
    'Islamic History'=>'photo-1542816417-0983c9c9ad53',
    'Fiqh'=>'photo-1585036156171-384164a8c675',

    'Physics'=>'photo-1635070041078-e363dbe005cb',
    'Chemistry'=>'photo-1532094349884-543bc11b234d',
    'Biology'=>'photo-1530026405186-ed1f139313f8',
    'Mathematics'=>'photo-1509228468518-180dd4864904',
    'Astronomy'=>'photo-1446776811953-b23d57bd21aa',
    'Statistics'=>'photo-1551288049-bebda4e38f71',

    'Marketing'=>'photo-1460925895917-afdab827c52f',
    'Management'=>'photo-1454165804606-c3d57bc86b40',
    'Entrepreneurship'=>'photo-1556761175-b413da4baf72',
    'Human Resources'=>'photo-1521737711867-e3b97375f902',
    'Leadership'=>'photo-1521737711867-e3b97375f902',

    'Accounting'=>'photo-1554224155-6726b3ff858f',
    'Banking'=>'photo-1444653614773-995cb1ef9efa',
    'Economics'=>'photo-1460925895917-afdab827c52f',
    'Investment Basics'=>'photo-1611974789855-9c2a0a7236a3',
    'Financial Management'=>'photo-1579621970563-ebec7560ff3e',

    'Graphic Design'=>'photo-1545235617-9465d2a55698',
    'Photography'=>'photo-1452587925148-ce544e77e70d',
    'UI/UX Design'=>'photo-1558655146-d09347e92766',
    'Illustration'=>'photo-1513364776144-60967b0f800f',
    'Creative Arts'=>'photo-1460661419201-fd4cecdf8a8b',

    'Civil Engineering'=>'photo-1503387762-592deb58ef4e',
    'Electrical Engineering'=>'photo-1518770660439-4636190af475',
    'Mechanical Engineering'=>'photo-1581092921461-eab62e97a780',
    'Robotics'=>'photo-1485827404703-89b55fcc595e',

    'English'=>'photo-1455390582262-044cdead277a',
    'Urdu'=>'photo-1455390582262-044cdead277a',
    'Arabic'=>'photo-1455390582262-044cdead277a',
    'Grammar'=>'photo-1456513080510-7bf3a84b82f8',
    'Literature'=>'photo-1519682337058-a94d519337bc',
    'Creative Writing'=>'photo-1455390582262-044cdead277a',

    'Human Behaviour'=>'photo-1529156069898-49953e39b3ac',
    'Cognitive Psychology'=>'photo-1559757175-0eb30cd8c063',
    'Social Psychology'=>'photo-1529156069898-49953e39b3ac',
    'Developmental Psychology'=>'photo-1476231682828-37e571bc172f',

    'Agriculture'=>'photo-1500382017468-9049fed747ef',
    'Soil Science'=>'photo-1416879595882-3373a0480b5b',
    'Horticulture'=>'photo-1497250681960-ef046c08a56e',
    'Crop Production'=>'photo-1500382017468-9049fed747ef',
    'Irrigation'=>'photo-1466692476868-aef1dfb1e735',

    'Journalism'=>'photo-1504711434969-e33886168f5c',
    'Digital Media'=>'photo-1492619375914-88005aa9e8fb',
    'Communication Skills'=>'photo-1521737711867-e3b97375f902',
    'Public Speaking'=>'photo-1475721027785-f74eccf877e2',
    'Content Writing'=>'photo-1455390582262-044cdead277a',

    'Cooking'=>'photo-1556911220-e15b29be8c8f',
    'Baking'=>'photo-1486427944299-d1955d23e34d',
    'Food Safety'=>'photo-1547592180-85f173990554',
    'Kitchen Management'=>'photo-1556911220-e15b29be8c8f',

    'CV Writing'=>'photo-1586281380349-632531db7ed4',
    'Interview Skills'=>'photo-1521737711867-e3b97375f902',
    'Freelancing'=>'photo-1522071820081-009f0129c71c',
    'Communication'=>'photo-1521737711867-e3b97375f902',
    'Career Planning'=>'photo-1497366754035-f200968a6e72'
];

$descriptions = [
    'HTML'=>'Learn the structure behind modern websites.',
    'CSS'=>'Explore styling, layouts and visual design.',
    'JavaScript'=>'Discover interactive programming and web development.',
    'Python'=>'Build programming skills and logical thinking.',
    'Anatomy'=>'Explore the structure of the human body.',
    'Physiology'=>'Understand how the human body functions.',
    'Quran Studies'=>'Explore Quranic knowledge and understanding.',
    'Physics'=>'Discover the laws and principles of nature.',
    'Chemistry'=>'Explore elements, matter and chemical reactions.',
    'Graphic Design'=>'Discover visual creativity and design.',
    'Photography'=>'Learn visual storytelling and photography.',
    'Cooking'=>'Explore cooking techniques and culinary skills.',
    'Freelancing'=>'Discover independent work and online careers.'
];

$subjects = $suggestions[$categoryId] ?? [];
$categoryName = $category['category_name'];
$categoryIcon = $category['category_icon'] ?? '🌍';

$backgroundImages = [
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

$backgroundId = $backgroundImages[$categoryId] ?? 'photo-1497633762265-9d179a990aa6';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($categoryName) ?> | <?= e($platformName) ?></title>
<meta name="description" content="<?= e($platformDescription) ?>">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700;800&display=swap" rel="stylesheet">

<style>
:root{
    --rose:#a94d68;
    --rose2:#d9829d;
    --ink:#49333b;
    --muted:#806c74;
    --glass:rgba(255,250,249,.64);
    --line:rgba(255,255,255,.72);
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth}
body{
    font-family:'DM Sans',sans-serif;
    color:var(--ink);
    min-height:100vh;
    background:#f7e9e8;
    overflow-x:hidden;
}
.bg{
    position:fixed;inset:0;z-index:-3;
    background-size:cover;background-position:center;
    transition:background-image 1s ease;
}
.overlay{
    position:fixed;inset:0;z-index:-2;
    background:linear-gradient(120deg,rgba(255,246,243,.91),rgba(255,235,235,.82),rgba(247,221,224,.88));
    backdrop-filter:blur(3px);
}
body.dark{--ink:#f8e9ed;--muted:#d2b9c2;--glass:rgba(35,24,33,.72);--line:rgba(255,255,255,.12);background:#211820}
body.dark .overlay{background:rgba(23,15,23,.87)}
body.dark .header{background:rgba(30,20,29,.8)}
.cursor-dot,.cursor-ring{position:fixed;pointer-events:none;z-index:9999;border-radius:50%;transform:translate(-50%,-50%)}
.cursor-dot{width:7px;height:7px;background:#d95e85}
.cursor-ring{width:34px;height:34px;border:1px solid #d95e85;transition:width .25s,height .25s,background .25s}
.cursor-ring.active{width:55px;height:55px;background:rgba(217,94,133,.13)}
@media(pointer:coarse){.cursor-dot,.cursor-ring{display:none}}
.header{
    position:sticky;top:0;z-index:50;
    padding:17px 6%;display:flex;align-items:center;justify-content:space-between;
    background:rgba(255,255,255,.48);backdrop-filter:blur(22px);
    border-bottom:1px solid var(--line)
}
.logo{font:800 27px 'Playfair Display';color:var(--rose);text-decoration:none}
.actions{display:flex;gap:10px;align-items:center}
.btn{
    border:1px solid rgba(169,77,104,.3);background:var(--glass);color:var(--ink);
    border-radius:30px;padding:10px 17px;text-decoration:none;font-weight:700;
    font-size:12px;cursor:pointer;transition:.3s
}
.btn:hover{background:var(--rose);color:white;transform:translateY(-3px)}
.container{width:min(1250px,90%);margin:auto}
.hero{text-align:center;padding:85px 0 45px}
.eyebrow{display:inline-block;padding:10px 20px;border-radius:30px;background:var(--glass);color:var(--rose);font-size:10px;font-weight:800;letter-spacing:3px}
.hero-icon{display:block;font-size:56px;margin:22px 0 12px;animation:float 3s ease-in-out infinite}
@keyframes float{50%{transform:translateY(-10px)}}
h1,h2,h3{font-family:'Playfair Display',serif}
.hero h1{font-size:clamp(38px,6vw,67px);line-height:1.15}
.hero h1 span{color:var(--rose)}
.hero p{max-width:720px;margin:18px auto;color:var(--muted);line-height:1.9;font-size:15px}
.hero-link{display:inline-block;margin-top:16px;padding:14px 24px;background:linear-gradient(120deg,var(--rose),var(--rose2));color:white;border-radius:30px;text-decoration:none;font-weight:800;box-shadow:0 12px 28px #a94d6833;transition:.35s}
.hero-link:hover{transform:translateY(-5px) scale(1.04)}
.heading{margin:25px 0 27px}
.heading small{color:var(--rose);letter-spacing:3px;font-weight:800;font-size:10px}
.heading h2{font-size:clamp(29px,4vw,42px);margin-top:8px}
.heading p{color:var(--muted);margin-top:8px;line-height:1.7}
.subject-library{display:grid;grid-template-columns:repeat(3,1fr);gap:25px;margin-bottom:75px;perspective:1400px}
.subject-card{
    min-height:340px;position:relative;overflow:hidden;isolation:isolate;
    border-radius:24px;text-decoration:none;color:white;display:flex;align-items:flex-end;
    padding:27px;background-size:cover;background-position:center;
    border:1px solid rgba(255,255,255,.4);
    box-shadow:0 20px 50px rgba(60,25,40,.2);
    transform-style:preserve-3d;
    transition:transform .75s cubic-bezier(.16,1,.3,1),box-shadow .65s,border-color .5s;
}
.subject-card:before{
    content:"";position:absolute;inset:0;z-index:-1;
    background:linear-gradient(180deg,rgba(20,10,20,.02),rgba(20,10,20,.25) 35%,rgba(20,10,20,.92));
    transition:.6s
}
.subject-card:after{
    content:"";position:absolute;top:-100%;left:-110%;width:65%;height:300%;
    background:linear-gradient(90deg,transparent,rgba(255,255,255,.28),transparent);
    transform:rotate(25deg);transition:left .9s cubic-bezier(.2,.8,.2,1)
}
.subject-card:hover:after{left:150%}
.subject-card:hover{
    transform:perspective(1000px) translateY(-15px) rotateX(4deg) rotateY(-4deg) scale(1.035);
    box-shadow:0 35px 80px rgba(80,30,50,.34);
    border-color:white
}
.subject-card:hover:before{background:linear-gradient(180deg,rgba(20,10,20,.12),rgba(20,10,20,.38),rgba(20,10,20,.96))}
.card-content{position:relative;z-index:2;width:100%;transform:translateZ(35px);transition:.6s}
.subject-card:hover .card-content{transform:translateZ(60px) translateY(-8px)}
.subject-icon{
    width:65px;height:65px;border-radius:20px;display:grid;place-items:center;
    font-size:30px;background:rgba(255,255,255,.2);border:1px solid rgba(255,255,255,.4);
    backdrop-filter:blur(15px);margin-bottom:19px;transition:.55s
}
.subject-card:hover .subject-icon{transform:rotate(-12deg) scale(1.16);border-radius:50%;background:rgba(255,255,255,.32)}
.subject-card h3{font-size:25px;margin-bottom:9px}
.subject-card p{font-size:12px;line-height:1.8;color:rgba(255,255,255,.86)}
.enter{display:flex;justify-content:space-between;align-items:center;margin-top:19px;padding-top:14px;border-top:1px solid #ffffff66;font-size:10px;font-weight:800;letter-spacing:1.5px}
.enter span:last-child{width:37px;height:37px;border-radius:50%;display:grid;place-items:center;background:#ffffff30;font-size:18px;transition:.4s}
.subject-card:hover .enter span:last-child{transform:translateX(8px) rotate(-35deg);background:white;color:var(--rose)}
.footer{text-align:center;padding:30px;color:var(--muted);border-top:1px solid var(--line);background:var(--glass);font-size:12px}
.footer strong{color:var(--rose)}
.reveal{opacity:0;transform:translateY(25px);transition:.7s}
.reveal.show{opacity:1;transform:translateY(0)}
@media(max-width:900px){.subject-library{grid-template-columns:repeat(2,1fr)}}
@media(max-width:600px){
 .header{padding:13px 5%}.logo{font-size:22px}.btn{padding:9px 10px;font-size:10px}
 .subject-library{grid-template-columns:1fr}.subject-card{min-height:290px}
 .hero{padding-top:60px}
}
</style>
</head>

<body>
<div class="bg" id="bg"></div>
<div class="overlay"></div>
<div class="cursor-dot" id="dot"></div>
<div class="cursor-ring" id="ring"></div>

<header class="header">
    <a href="index.php" class="logo"><?= e($platformName) ?></a>
    <div class="actions">
        <a href="index.php" class="btn">← Learning Centre</a>
        <a href="../user/dashboard.php" class="btn">Dashboard ↗</a>
        <button class="btn" id="themeToggle">☀️ Light</button>
    </div>
</header>

<main class="container">
    <section class="hero reveal">
        <span class="eyebrow">UNIVERSAL LEARNING • SUBJECT EXPLORATION</span>
        <span class="hero-icon"><?= e($categoryIcon) ?></span>
        <h1>Explore <span><?= e($categoryName) ?></span></h1>
        <p><?= e($category['description'] ?? 'Explore subjects, discover new knowledge and develop useful skills.') ?></p>
        <a href="#subjects" class="hero-link">Enter Your Learning World ↗</a>
    </section>

    <section id="subjects">
        <div class="heading reveal">
            <small>YOUR SUBJECT COLLECTION</small>
            <h2>Choose Your Subject</h2>
            <p>Each subject opens its own learning dashboard with separate spaces for videos, audio, images, reading and practice.</p>
        </div>

        <div class="subject-library">
            <?php foreach ($subjects as $index => $subject):
                $imageId = $images[$subject] ?? $backgroundId;
                $icon = $icons[$subject] ?? '🌍';
                $description = $descriptions[$subject] ?? 'Explore this subject through different learning experiences.';
                $url = 'subject.php?category_id=' . $categoryId . '&subject=' . urlencode($subject);
            ?>
                <a href="<?= e($url) ?>" class="subject-card reveal"
                   style="background-image:url('https://images.unsplash.com/<?= e($imageId) ?>?auto=format&fit=crop&w=1000&q=85')">
                    <div class="card-content">
                        <div class="subject-icon"><?= e($icon) ?></div>
                        <h3><?= e($subject) ?></h3>
                        <p><?= e($description) ?></p>
                        <div class="enter">
                            <span>ENTER SUBJECT</span>
                            <span>↗</span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<footer class="footer">
    <strong><?= e($platformName) ?></strong>
<?= e($platformTagline) ?>
</footer>

<script>
const themeToggle=document.getElementById('themeToggle');
if(localStorage.getItem('accessable-dashboard-theme')==='dark'){
    document.body.classList.add('dark');
}
function updateTheme(){
    themeToggle.textContent=document.body.classList.contains('dark')?'🌙 Dark':'☀️ Light';
}
updateTheme();
themeToggle.addEventListener('click',()=>{
    document.body.classList.toggle('dark');
    localStorage.setItem('accessable-dashboard-theme',document.body.classList.contains('dark')?'dark':'light');
    updateTheme();
});

const bg=document.getElementById('bg');
const categoryBackground='https://images.unsplash.com/<?= e($backgroundId) ?>?auto=format&fit=crop&w=2000&q=85';
const backgrounds=[
    categoryBackground,
    'https://images.unsplash.com/<?= e($backgroundId) ?>?auto=format&fit=crop&w=1800&q=75',
    'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=2000&q=85'
];
let bgIndex=0;
function changeBg(){
    bg.style.backgroundImage=`url("${backgrounds[bgIndex]}")`;
    bgIndex=(bgIndex+1)%backgrounds.length;
}
changeBg();
setInterval(changeBg,7000);

const dot=document.getElementById('dot');
const ring=document.getElementById('ring');
let mx=0,my=0,rx=0,ry=0;
document.addEventListener('mousemove',e=>{
    mx=e.clientX;my=e.clientY;
    dot.style.left=mx+'px';dot.style.top=my+'px';
});
function animateCursor(){
    rx+=(mx-rx)*.16;ry+=(my-ry)*.16;
    ring.style.left=rx+'px';ring.style.top=ry+'px';
    requestAnimationFrame(animateCursor);
}
animateCursor();
document.querySelectorAll('a,button,.subject-card').forEach(el=>{
    el.addEventListener('mouseenter',()=>ring.classList.add('active'));
    el.addEventListener('mouseleave',()=>ring.classList.remove('active'));
});

const observer=new IntersectionObserver(entries=>{
    entries.forEach(entry=>{
        if(entry.isIntersecting){
            entry.target.classList.add('show');
            observer.unobserve(entry.target);
        }
    });
},{threshold:.1});
document.querySelectorAll('.reveal').forEach(el=>observer.observe(el));
</script>
</body>
</html>