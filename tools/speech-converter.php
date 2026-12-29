<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../config/site-settings.php';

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

<title>Speech Converter | <?= $platformName ?></title>
<meta name="description" content="<?= $platformDescription ?>">

<link rel="stylesheet" href="../assets/css/dashboard.css">

<style>
* {
    box-sizing:border-box;
}

body {
    min-height:100vh;
    margin:0;
    font-family:'Poppins',sans-serif;
    transition:background .4s ease,color .4s ease;
}

.speech-container {
    width:min(1000px,92%);
    margin:65px auto;
}

.speech-heading {
    text-align:center;
    margin-bottom:35px;
}

.speech-heading small {
    color:#bd7776;
    font-weight:700;
    letter-spacing:3px;
}

.speech-heading h1 {
    font-size:clamp(30px,5vw,48px);
    margin:12px 0;
    color:var(--text,#493b3b);
}

.speech-heading p {
    color:var(--muted,#827575);
    line-height:1.8;
}

.speech-card {
    padding:35px;
    border-radius:25px;
    background:var(--surface,rgba(255,255,255,.85));
    border:1px solid rgba(190,130,130,.2);
    box-shadow:0 25px 65px rgba(80,45,45,.12);
}

.mic-area {
    text-align:center;
    padding:25px 10px;
}

.mic-button {
    width:105px;
    height:105px;
    border:none;
    border-radius:50%;
    background:linear-gradient(145deg,#bd7776,#e9a89d);
    color:white;
    font-size:38px;
    cursor:pointer;
    box-shadow:0 12px 30px rgba(189,119,118,.35);
    transition:.3s;
}

.mic-button:hover {
    transform:translateY(-5px) scale(1.04);
}

.mic-button.listening {
    animation:pulse 1.3s infinite;
}

@keyframes pulse {
    0% {box-shadow:0 0 0 0 rgba(189,119,118,.5);}
    70% {box-shadow:0 0 0 22px rgba(189,119,118,0);}
    100% {box-shadow:0 0 0 0 rgba(189,119,118,0);}
}

.status {
    margin-top:18px;
    font-weight:600;
    color:#bd7776;
}

.speech-controls {
    display:flex;
    flex-wrap:wrap;
    justify-content:center;
    gap:12px;
    margin:20px 0 30px;
}

.control-btn {
    border:none;
    padding:12px 22px;
    border-radius:12px;
    background:#bd7776;
    color:white;
    font-weight:600;
    cursor:pointer;
    transition:.25s;
}

.control-btn:hover {
    transform:translateY(-3px);
    background:#9f5d5d;
}

.control-btn.secondary {
    background:#776d65;
}

.language-row {
    margin-bottom:22px;
}

.language-row label {
    display:block;
    font-weight:700;
    margin-bottom:9px;
    color:var(--text,#493b3b);
}

.language-row select {
    width:100%;
    padding:13px;
    border-radius:11px;
    border:1px solid #d9bcbc;
    background:var(--surface,white);
    color:var(--text,#493b3b);
    font:inherit;
}

#speechOutput {
    width:100%;
    min-height:210px;
    resize:vertical;
    padding:18px;
    border-radius:15px;
    border:1px solid #d9bcbc;
    background:var(--surface,white);
    color:var(--text,#493b3b);
    font:inherit;
    line-height:1.8;
    outline:none;
}

#speechOutput:focus {
    border-color:#bd7776;
    box-shadow:0 0 0 3px rgba(189,119,118,.13);
}

.output-heading {
    display:flex;
    justify-content:space-between;
    gap:10px;
    margin:25px 0 12px;
    color:var(--text,#493b3b);
}

.output-heading h3 {
    margin:0;
}

.word-count {
    color:var(--muted,#827575);
    font-size:13px;
}

.bottom-actions {
    display:flex;
    flex-wrap:wrap;
    gap:12px;
    margin-top:18px;
}

.back-link {
    display:inline-block;
    margin-top:25px;
    color:#bd7776;
    text-decoration:none;
    font-weight:700;
}

/* DARK MODE */

body.dark-dashboard {
    background:#20191b !important;
    color:#f8e9e5 !important;
}

body.dark-dashboard .speech-heading h1,
body.dark-dashboard .output-heading,
body.dark-dashboard .language-row label {
    color:#f5e9e6 !important;
}

body.dark-dashboard .speech-heading p {
    color:#c5b5b3 !important;
}

body.dark-dashboard .speech-card {
    background:rgba(43,34,37,.92) !important;
    border:1px solid rgba(224,157,150,.3);
    box-shadow:0 25px 65px rgba(0,0,0,.3);
}

body.dark-dashboard #speechOutput,
body.dark-dashboard .language-row select {
    background:rgba(35,28,30,.95) !important;
    color:#fff0ed !important;
    border-color:#806064 !important;
}

body.dark-dashboard #speechOutput::placeholder {
    color:#aa9998;
}

body.dark-dashboard .word-count,
body.dark-dashboard .speech-heading p {
    color:#c5b5b3;
}

body.dark-dashboard .dashboard-header {
    background:rgba(38,32,34,.92) !important;
    border-bottom:1px solid rgba(255,255,255,.08);
}

body.dark-dashboard .dashboard-user,
body.dark-dashboard .dashboard-user a {
    color:#f5e9e6 !important;
}

body.dark-dashboard .speech-heading small,
body.dark-dashboard .back-link,
body.dark-dashboard .status {
    color:#e5a09a;
}

/* WALLPAPER */

html,body {
    min-height:100%;
}

body {
    position:relative;
    background:#f4e8e4;
}

.wallpaper-layer {
    position:fixed;
    inset:0;
    width:100%;
    height:100%;
    background-size:cover;
    background-position:center;
    background-repeat:no-repeat;
    z-index:-2;
    opacity:0;
    transition:opacity 1.5s ease;
}

.wallpaper-layer.active {
    opacity:1;
}

.wallpaper-overlay {
    position:fixed;
    inset:0;
    z-index:-1;
    background:rgba(255,244,239,.55);
    transition:background .5s ease;
    pointer-events:none;
}

body.dark-dashboard .wallpaper-overlay {
    background:rgba(20,14,16,.72);
}

/* CUSTOM POINTER */

body,button,a,select,textarea {
    cursor:none !important;
}

.cursor-dot,.cursor-ring {
    position:fixed;
    border-radius:50%;
    pointer-events:none;
    transform:translate(-50%,-50%);
    z-index:999999;
    opacity:0;
}

.cursor-dot {
    width:7px;
    height:7px;
    background:#bd7776;
}

.cursor-ring {
    width:34px;
    height:34px;
    border:1.5px solid #bd7776;
    transition:width .25s,height .25s,background .25s;
}

.cursor-ring.pointer-active {
    width:52px;
    height:52px;
    background:rgba(189,119,118,.10);
}

@media(pointer:coarse) {
    .cursor-dot,.cursor-ring {
        display:none;
    }

    body,button,a,select,textarea {
        cursor:auto !important;
    }
}

.speech-card,
#speechOutput,
.language-row select,
.dashboard-header {
    transition:background .4s ease,color .4s ease,border .4s ease;
}

@media(max-width:600px) {
    .speech-card {
        padding:20px;
    }

    .speech-controls button {
        flex:1 1 40%;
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

        <button id="themeToggle"
                class="dashboard-theme-toggle"
                type="button">🌙</button>

        <a href="../user/dashboard.php">Dashboard ↗</a>

    </div>

</header>

<main class="speech-container">

    <div class="speech-heading">

        <small>VOICE ACCESSIBILITY TOOL</small>

        <h1>Speech Converter</h1>

        <p>
            Speak naturally. Watch your words turn into editable text.
        </p>

    </div>

    <section class="speech-card">

        <div class="language-row">

            <label for="language">Choose Recognition Language</label>

            <select id="language">
                <option value="en-US">English (United States)</option>
                <option value="en-GB">English (United Kingdom)</option>
                <option value="ur-PK">Urdu (Pakistan)</option>
                <option value="ar-SA">Arabic</option>
            </select>

        </div>

        <div class="mic-area">

            <button id="micButton"
                    class="mic-button"
                    type="button"
                    aria-label="Start voice recognition">🎙️</button>

            <div class="status" id="status" aria-live="polite">
                Press the microphone to start speaking
            </div>

        </div>

        <div class="speech-controls">

            <button class="control-btn" id="startButton" type="button">
                ▶ Start
            </button>

            <button class="control-btn secondary" id="stopButton" type="button">
                ■ Stop
            </button>

            <button class="control-btn secondary" id="clearButton" type="button">
                Clear
            </button>

        </div>

        <div class="output-heading">

            <h3>Recognized Text</h3>

            <span class="word-count" id="wordCount">0 words</span>

        </div>

        <textarea id="speechOutput"
                  placeholder="Your recognized speech will appear here..."></textarea>

        <div class="bottom-actions">

            <button class="control-btn" id="copyButton" type="button">
                Copy Text
            </button>

            <button class="control-btn" id="downloadButton" type="button">
                Download TXT
            </button>

        </div>

    </section>

    <a href="../user/dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

</main>

<div class="cursor-dot"></div>
<div class="cursor-ring"></div>

<script>

/* THEME */

const themeToggle = document.getElementById("themeToggle");

function setTheme(theme) {
    document.body.classList.toggle("dark-dashboard",theme === "dark");
    themeToggle.textContent = theme === "dark" ? "☀️" : "🌙";
}

setTheme(localStorage.getItem("accessable-dashboard-theme") || "light");

themeToggle.addEventListener("click",() => {

    const dark = document.body.classList.contains("dark-dashboard");
    const theme = dark ? "light" : "dark";

    localStorage.setItem("accessable-dashboard-theme",theme);
    setTheme(theme);

});


/* BACKGROUND WALLPAPER SLIDESHOW */

const wallpaperOne = document.getElementById("wallpaperOne");
const wallpaperTwo = document.getElementById("wallpaperTwo");

const wallpapers = [
    "https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1920&q=85",
    "https://images.unsplash.com/photo-1497366811353-6870744d04b2?auto=format&fit=crop&w=1920&q=85",
    "https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1920&q=85"
];

let currentWallpaper = 0;
let firstWallpaperVisible = true;

wallpaperOne.style.backgroundImage = `url("${wallpapers[0]}")`;

wallpapers.forEach(url => {
    const img = new Image();
    img.src = url;
});

setInterval(() => {

    currentWallpaper = (currentWallpaper + 1) % wallpapers.length;

    const next = firstWallpaperVisible ? wallpaperTwo : wallpaperOne;
    const previous = firstWallpaperVisible ? wallpaperOne : wallpaperTwo;

    next.style.backgroundImage = `url("${wallpapers[currentWallpaper]}")`;

    next.classList.add("active");
    previous.classList.remove("active");

    firstWallpaperVisible = !firstWallpaperVisible;

},7000);


/* SPEECH RECOGNITION */

const SpeechRecognition =
    window.SpeechRecognition || window.webkitSpeechRecognition;

const micButton = document.getElementById("micButton");
const startButton = document.getElementById("startButton");
const stopButton = document.getElementById("stopButton");
const clearButton = document.getElementById("clearButton");

const output = document.getElementById("speechOutput");
const statusText = document.getElementById("status");
const language = document.getElementById("language");
const wordCount = document.getElementById("wordCount");

let recognition = null;
let listening = false;
let finalTranscript = "";


function updateCount() {

    const text = output.value.trim();
    const words = text ? text.split(/\s+/).length : 0;

    wordCount.textContent =
        words + (words === 1 ? " word" : " words");

}


if (!SpeechRecognition) {

    statusText.textContent =
        "Speech recognition is not supported. Please use Google Chrome or Microsoft Edge.";

    micButton.disabled = true;
    startButton.disabled = true;

} else {

    recognition = new SpeechRecognition();

    recognition.continuous = true;
    recognition.interimResults = true;
    recognition.lang = language.value;

    recognition.onstart = function() {

        listening = true;

        micButton.classList.add("listening");

        statusText.textContent = "Listening... Speak now";

    };


    recognition.onresult = function(event) {

        let interimTranscript = "";

        for (let i = event.resultIndex; i < event.results.length; i++) {

            const transcript = event.results[i][0].transcript;

            if (event.results[i].isFinal) {
                finalTranscript += transcript + " ";
            } else {
                interimTranscript += transcript;
            }

        }

        output.value = finalTranscript + interimTranscript;

        updateCount();

    };


    recognition.onerror = function(event) {

        statusText.textContent =
            "Recognition error: " + event.error;

    };


    recognition.onend = function() {

        listening = false;

        micButton.classList.remove("listening");

        if (statusText.textContent === "Listening... Speak now") {
            statusText.textContent = "Recognition stopped.";
        }

    };


    function startRecognition() {

        if (listening) return;

        recognition.lang = language.value;

        finalTranscript = output.value.trim();

        if (finalTranscript) {
            finalTranscript += " ";
        }

        try {
            recognition.start();
        } catch (error) {
            statusText.textContent = "Please wait and try again.";
        }

    }


    function stopRecognition() {

        if (recognition && listening) {
            recognition.stop();
            statusText.textContent = "Recording stopped.";
        }

    }


    startButton.addEventListener("click",startRecognition);

    micButton.addEventListener("click",startRecognition);

    stopButton.addEventListener("click",stopRecognition);


    language.addEventListener("change",() => {

        if (listening) {
            stopRecognition();

            statusText.textContent =
                "Language changed. Press Start to continue.";
        }

        recognition.lang = language.value;

    });

}


/* CLEAR TEXT */

clearButton.addEventListener("click",() => {

    if (recognition && listening) {
        recognition.stop();
    }

    output.value = "";
    finalTranscript = "";

    updateCount();

    statusText.textContent = "Text cleared.";

});


output.addEventListener("input",updateCount);


/* COPY TEXT */

document.getElementById("copyButton").addEventListener("click",async () => {

    if (!output.value.trim()) {
        statusText.textContent = "There is no text to copy.";
        return;
    }

    try {

        await navigator.clipboard.writeText(output.value);

        statusText.textContent = "Text copied successfully!";

    } catch {

        output.select();

        document.execCommand("copy");

        statusText.textContent = "Text copied.";

    }

});


/* DOWNLOAD TXT */

document.getElementById("downloadButton").addEventListener("click",() => {

    if (!output.value.trim()) {
        statusText.textContent = "There is no text to download.";
        return;
    }

    const blob = new Blob(
        [output.value],
        {type:"text/plain;charset=utf-8"}
    );

    const url = URL.createObjectURL(blob);

    const link = document.createElement("a");

    link.href = url;
    link.download = "Speech-Text.txt";

    document.body.appendChild(link);

    link.click();

    link.remove();

    URL.revokeObjectURL(url);

    statusText.textContent = "Text file downloaded successfully.";

});


/* CUSTOM POINTER */

const cursorDot = document.querySelector(".cursor-dot");
const cursorRing = document.querySelector(".cursor-ring");

let mouseX = 0;
let mouseY = 0;
let ringX = 0;
let ringY = 0;

document.addEventListener("mousemove",function(e) {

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


document.addEventListener("mouseleave",() => {

    cursorDot.style.opacity = "0";
    cursorRing.style.opacity = "0";

});


document.addEventListener("mouseenter",() => {

    cursorDot.style.opacity = "1";
    cursorRing.style.opacity = "1";

});


updateCount();

</script>

</body>
</html>