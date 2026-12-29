<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../config/site-settings.php';

$name = htmlspecialchars($_SESSION['full_name'] ?? 'User', ENT_QUOTES, 'UTF-8');

$platformName = htmlspecialchars(
    accessable_setting('platform_name', 'AccessAble.'),
    ENT_QUOTES,
    'UTF-8'
);

$platformTagline = htmlspecialchars(
    accessable_setting('tagline', 'Accessibility Without Limits'),
    ENT_QUOTES,
    'UTF-8'
);

$platformDescription = htmlspecialchars(
    accessable_setting('description', 'An inclusive digital accessibility and learning platform for everyone.'),
    ENT_QUOTES,
    'UTF-8'
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Text Reader | <?= $platformName ?></title>
<meta name="description" content="<?= $platformDescription ?>">

<link rel="stylesheet" href="../assets/css/dashboard.css">

<style>
.reader-container {
    width: min(1100px,92%);
    margin: 45px auto 80px;
}

.reader-heading {
    margin-bottom: 30px;
}

.reader-heading small {
    color: var(--accent);
    font-weight: 800;
    letter-spacing: 3px;
    font-size: 10px;
}

.reader-heading h1 {
    font: 700 clamp(30px,4vw,43px) 'Playfair Display',serif;
    margin: 12px 0;
}

.reader-heading p {
    color: var(--muted);
    font-size: 14px;
    line-height: 1.8;
}

.reader-panel {
    padding: 35px;
    border: 1px solid var(--border);
    border-radius: 22px;
    background: var(--glass);
    backdrop-filter: blur(22px);
    box-shadow: 0 22px 55px var(--shadow);
}

.reader-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.reader-toolbar h2 {
    font: 700 22px 'Playfair Display',serif;
}

.reader-count {
    color: var(--muted);
    font-size: 12px;
}

#readerText {
    width: 100%;
    min-height: 250px;
    resize: vertical;
    padding: 23px;
    border: 1px solid var(--border);
    border-radius: 15px;
    outline: none;
    background: var(--glass-strong);
    color: var(--text);
    font: 15px/2 'DM Sans',sans-serif;
    transition: .3s;
}

#readerText:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 4px rgba(168,95,105,.10);
}

.reader-settings {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 18px;
    margin-top: 25px;
}

.reader-setting label {
    display: block;
    font-size: 12px;
    font-weight: 800;
    margin-bottom: 10px;
}

.reader-setting select {
    width: 100%;
    padding: 13px;
    border: 1px solid var(--border);
    border-radius: 10px;
    outline: none;
    background: var(--glass-strong);
    color: var(--text);
    font: inherit;
}

.reader-setting input[type="range"] {
    width: 100%;
    accent-color: var(--accent);
}

.range-value {
    color: var(--accent);
    font-size: 12px;
    font-weight: 800;
}

.reader-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 28px;
}

.reader-btn {
    padding: 13px 22px;
    border: 0;
    border-radius: 11px;
    background: linear-gradient(120deg,#a85f69,#d49b85);
    color: white;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
    transition: .3s;
}

.reader-btn:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 25px var(--shadow);
}

.reader-btn.secondary {
    background: var(--glass-strong);
    color: var(--text);
    border: 1px solid var(--border);
}

.reader-btn.danger {
    background: #82545a;
}

.reader-status {
    margin-top: 25px;
    padding: 17px 20px;
    border-radius: 12px;
    background: var(--glass-strong);
    border: 1px solid var(--border);
    color: var(--muted);
    font-size: 13px;
    line-height: 1.8;
}

.reader-status strong {
    color: var(--accent);
}

.reader-tip {
    margin-top: 22px;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.8;
}

.reader-progress {
    width: 100%;
    height: 6px;
    margin-top: 18px;
    border-radius: 10px;
    background: var(--border);
    overflow: hidden;
}

.reader-progress-bar {
    width: 0%;
    height: 100%;
    background: linear-gradient(90deg,#a85f69,#d49b85);
    transition: width .2s;
}

.cursor-dot,.cursor-ring {
    position: fixed;
    pointer-events: none;
    border-radius: 50%;
    transform: translate(-50%,-50%);
    z-index: 999999;
}

.cursor-dot {
    width: 8px;
    height: 8px;
    background: #bd7776;
    opacity: 0;
}

.cursor-ring {
    width: 35px;
    height: 35px;
    border: 2px solid #bd7776;
    opacity: 0;
    transition: width .25s,height .25s,background .25s;
}

.cursor-ring.pointer-active {
    width: 52px;
    height: 52px;
    background: rgba(189,119,118,.13);
}

body,button,a,select {
    cursor: none !important;
}

textarea,textarea:focus {
    cursor: text !important;
}

@media(pointer:coarse) {
    .cursor-dot,.cursor-ring {
        display:none;
    }

    body,button,a,select,textarea {
        cursor:auto !important;
    }
}

@media(max-width:700px) {
    .reader-settings {
        grid-template-columns:1fr;
    }

    .reader-panel {
        padding:22px;
    }
}
</style>
</head>

<body>

<div class="wallpaper-layer active" id="wallpaperOne"></div>
<div class="wallpaper-layer" id="wallpaperTwo"></div>
<div class="wallpaper-overlay"></div>

<header class="dashboard-header">

    <div class="dashboard-logo">
        <?= $platformName ?>
    </div>

    <div class="dashboard-user">

        <button id="dashboardThemeToggle"
                class="dashboard-theme-toggle"
                type="button">🌙</button>

        <a href="../user/dashboard.php">Dashboard ↗</a>

    </div>

</header>

<main class="reader-container">

    <div class="reader-heading">

        <small>ASSISTIVE TECHNOLOGY · TOOL 01</small>

        <h1>Text Reader</h1>

        <p>
            Give your words a voice. Enter your text, choose a voice
            and listen to your content with adjustable reading controls.
        </p>

    </div>

    <section class="reader-panel">

        <div class="reader-toolbar">

            <h2>Your Reading Space</h2>

            <span class="reader-count" id="textCount">
                0 words · 0 characters
            </span>

        </div>

        <textarea
            id="readerText"
            placeholder="Type or paste your text here. Your words will be read aloud..."
            aria-label="Text to read aloud"
        ></textarea>

        <div class="reader-settings">

            <div class="reader-setting">

                <label for="voiceSelect">Choose Voice</label>

                <select id="voiceSelect">
                    <option value="">Loading voices...</option>
                </select>

            </div>

            <div class="reader-setting">

                <label for="speedRange">
                    Reading Speed:
                    <span class="range-value" id="speedValue">1.0x</span>
                </label>

                <input type="range" id="speedRange"
                       min="0.5" max="2" step="0.1" value="1">

            </div>

            <div class="reader-setting">

                <label for="pitchRange">
                    Voice Pitch:
                    <span class="range-value" id="pitchValue">1.0x</span>
                </label>

                <input type="range" id="pitchRange"
                       min="0.5" max="2" step="0.1" value="1">

            </div>

        </div>

        <div class="reader-buttons">

            <button class="reader-btn" id="readButton">▶ Read Aloud</button>
            <button class="reader-btn secondary" id="pauseButton">⏸ Pause</button>
            <button class="reader-btn secondary" id="resumeButton">▶ Resume</button>
            <button class="reader-btn danger" id="stopButton">■ Stop</button>
            <button class="reader-btn secondary" id="clearButton">✕ Clear Text</button>

        </div>

        <div class="reader-progress">
            <div class="reader-progress-bar" id="progressBar"></div>
        </div>

        <div class="reader-status" id="readerStatus" aria-live="polite">
            <strong>Status:</strong> Ready to read. Enter your text above.
        </div>

        <p class="reader-tip">
            ✦ Tip: Adjust reading speed and pitch before starting.
            Available voices depend on your browser and device.
        </p>

    </section>

</main>

<div class="cursor-dot"></div>
<div class="cursor-ring"></div>

<script>
/* THEME */

const themeButton = document.getElementById("dashboardThemeToggle");

function applyTheme(theme) {
    document.body.classList.toggle("dark-dashboard",theme === "dark");
    themeButton.textContent = theme === "dark" ? "☀️" : "🌙";
}

applyTheme(localStorage.getItem("accessable-dashboard-theme") || "light");

themeButton.addEventListener("click",() => {
    const dark = document.body.classList.contains("dark-dashboard");
    const theme = dark ? "light" : "dark";

    localStorage.setItem("accessable-dashboard-theme",theme);
    applyTheme(theme);
});


/* BACKGROUND SLIDESHOW */

const photos = [
    "https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=1920",
    "https://images.unsplash.com/photo-1497366811353-6870744d04b2?w=1920",
    "https://images.unsplash.com/photo-1497366216548-37526070297c?w=1920"
];

let photoIndex = 0;
let showingFirst = true;

const wallOne = document.getElementById("wallpaperOne");
const wallTwo = document.getElementById("wallpaperTwo");

wallOne.style.backgroundImage = `url("${photos[0]}")`;

setInterval(() => {
    photoIndex = (photoIndex + 1) % photos.length;

    const next = showingFirst ? wallTwo : wallOne;
    const previous = showingFirst ? wallOne : wallTwo;

    const img = new Image();

    img.onload = () => {
        next.style.backgroundImage = `url("${photos[photoIndex]}")`;
        next.classList.add("active");
        previous.classList.remove("active");
        showingFirst = !showingFirst;
    };

    img.src = photos[photoIndex];

},7000);


/* TEXT READER */

const textArea = document.getElementById("readerText");
const voiceSelect = document.getElementById("voiceSelect");

const speedRange = document.getElementById("speedRange");
const pitchRange = document.getElementById("pitchRange");

const statusBox = document.getElementById("readerStatus");
const progressBar = document.getElementById("progressBar");
const textCount = document.getElementById("textCount");

let voices = [];
let utterance = null;

function updateCount() {
    const text = textArea.value.trim();
    const words = text ? text.split(/\s+/).length : 0;

    textCount.textContent =
        words + " words · " + textArea.value.length + " characters";
}

textArea.addEventListener("input",updateCount);


function loadVoices() {

    voices = window.speechSynthesis.getVoices();

    voiceSelect.innerHTML = "";

    if (!voices.length) {
        const option = document.createElement("option");
        option.textContent = "No voices available";
        voiceSelect.appendChild(option);
        return;
    }

    voices.forEach((voice,index) => {
        const option = document.createElement("option");

        option.value = index;
        option.textContent = voice.name + " (" + voice.lang + ")";

        voiceSelect.appendChild(option);
    });
}

loadVoices();

window.speechSynthesis.onvoiceschanged = loadVoices;


function setStatus(message) {
    statusBox.textContent = "Status: " + message;
}


document.getElementById("readButton").addEventListener("click",() => {

    const text = textArea.value.trim();

    if (!text) {
        setStatus("Please enter some text before reading.");
        textArea.focus();
        return;
    }

    if (!("speechSynthesis" in window)) {
        setStatus("Your browser does not support text-to-speech.");
        return;
    }

    window.speechSynthesis.cancel();

    utterance = new SpeechSynthesisUtterance(text);

    const selectedVoice = voices[voiceSelect.value];

    if (selectedVoice) {
        utterance.voice = selectedVoice;
    }

    utterance.rate = Number(speedRange.value);
    utterance.pitch = Number(pitchRange.value);

    progressBar.style.width = "0%";

    utterance.onstart = () => {
        setStatus("Reading your text...");
    };

    utterance.onboundary = event => {
        if (event.charIndex !== undefined && text.length) {
            const progress = (event.charIndex / text.length) * 100;
            progressBar.style.width = progress + "%";
        }
    };

    utterance.onend = () => {
        progressBar.style.width = "100%";
        setStatus("Reading completed successfully!");
    };

    utterance.onerror = event => {
        setStatus("Reading error: " + event.error);
    };

    window.speechSynthesis.speak(utterance);
});


document.getElementById("pauseButton").addEventListener("click",() => {
    if (window.speechSynthesis.speaking) {
        window.speechSynthesis.pause();
        setStatus("Reading paused.");
    }
});


document.getElementById("resumeButton").addEventListener("click",() => {
    if (window.speechSynthesis.paused) {
        window.speechSynthesis.resume();
        setStatus("Reading resumed.");
    }
});


document.getElementById("stopButton").addEventListener("click",() => {
    window.speechSynthesis.cancel();
    progressBar.style.width = "0%";
    setStatus("Reading stopped.");
});


document.getElementById("clearButton").addEventListener("click",() => {
    window.speechSynthesis.cancel();
    textArea.value = "";
    updateCount();
    progressBar.style.width = "0%";
    setStatus("Text cleared. Ready for new content.");
});


speedRange.addEventListener("input",() => {
    document.getElementById("speedValue").textContent =
        Number(speedRange.value).toFixed(1) + "x";
});


pitchRange.addEventListener("input",() => {
    document.getElementById("pitchValue").textContent =
        Number(pitchRange.value).toFixed(1) + "x";
});


/* CUSTOM CURSOR */

const cursorDot = document.querySelector(".cursor-dot");
const cursorRing = document.querySelector(".cursor-ring");

let mouseX = 0,mouseY = 0,ringX = 0,ringY = 0;

document.addEventListener("mousemove",e => {
    mouseX = e.clientX;
    mouseY = e.clientY;

    cursorDot.style.left = mouseX + "px";
    cursorDot.style.top = mouseY + "px";

    cursorDot.style.opacity = "1";
    cursorRing.style.opacity = "1";
});

function animateCursor() {
    ringX += (mouseX-ringX)*0.16;
    ringY += (mouseY-ringY)*0.16;

    cursorRing.style.left = ringX + "px";
    cursorRing.style.top = ringY + "px";

    requestAnimationFrame(animateCursor);
}

animateCursor();

document.querySelectorAll("button,a,select").forEach(element => {
    element.addEventListener("mouseenter",() => {
        cursorRing.classList.add("pointer-active");
    });

    element.addEventListener("mouseleave",() => {
        cursorRing.classList.remove("pointer-active");
    });
});

textArea.addEventListener("mouseenter",() => {
    cursorDot.style.opacity = "0";
    cursorRing.style.opacity = "0";
});

textArea.addEventListener("mouseleave",() => {
    cursorDot.style.opacity = "1";
    cursorRing.style.opacity = "1";
});

document.addEventListener("mouseleave",() => {
    cursorDot.style.opacity = "0";
    cursorRing.style.opacity = "0";
});

updateCount();
</script>

</body>
</html>