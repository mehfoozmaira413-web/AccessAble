<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../config/site-settings.php';

$platformName = accessable_setting('platform_name', 'AccessAble.');
$tagline = accessable_setting('tagline', 'Accessibility Without Limits');
$description = accessable_setting(
    'description',
    'An inclusive digital accessibility and learning platform for everyone.'
);

$platformName = htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8');
$tagline = htmlspecialchars($tagline, ENT_QUOTES, 'UTF-8');
$description = htmlspecialchars($description, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= $platformName ?> | Image Reader</title>

<meta name="description" content="<?= $description ?>">

<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', sans-serif;
    background: #f5e9e5;
    color: #493b39;
    min-height: 100vh;
    transition: .4s;
}

.wallpaper {
    position: fixed;
    inset: 0;
    z-index: -2;
    background-image: url("https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1920&q=85");
    background-position: center;
    background-size: cover;
    background-repeat: no-repeat;
    animation: wallpaperZoom 18s ease-in-out infinite alternate;
    transition: opacity .8s ease;
}

.wallpaper.is-changing {
    opacity: .15;
}

@keyframes wallpaperZoom {
    from { transform: scale(1.02); }
    to { transform: scale(1.10); }
}

.overlay {
    position: fixed;
    inset: 0;
    z-index: -1;
    background: rgba(255,244,239,.78);
    transition: .4s;
}

body.dark-dashboard {
    background: #20191b;
    color: #f8e9e5;
}

.dark-dashboard .overlay {
    background: rgba(20,14,16,.86);
}

.header {
    min-height: 75px;
    padding: 15px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: rgba(255,255,255,.72);
    backdrop-filter: blur(18px);
    border-bottom: 1px solid rgba(150,100,100,.15);
}

.dark-dashboard .header {
    background: rgba(35,27,29,.88);
}

.logo {
    font-size: 23px;
    font-weight: 800;
    color: #a75f65;
    letter-spacing: 1px;
}

.header-right {
    display: flex;
    align-items: center;
    gap: 12px;
}

.theme-btn {
    width: 45px;
    height: 45px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    border-radius: 15px;
    background: linear-gradient(145deg, #a75f65, #d29388);
    color: white;
    cursor: pointer;
    font-size: 20px;
    box-shadow: 0 8px 18px rgba(130,70,75,.22);
    transition: .25s;
}

.theme-btn:hover {
    transform: translateY(-3px) rotate(-5deg);
}

.dashboard-btn {
    min-height: 45px;
    padding: 0 19px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    border: 1px solid rgba(167,95,101,.22);
    border-radius: 15px;
    background: linear-gradient(135deg, #fffaf7, #f1dcd6);
    color: #75484d !important;
    font-size: 14px;
    font-weight: 800;
    text-decoration: none;
    box-shadow: 0 8px 20px rgba(92,48,50,.12);
    transition: .25s;
}

.dashboard-btn:hover {
    transform: translateY(-3px);
    background: linear-gradient(135deg, #fff, #e9c6bf);
}

.dark-dashboard .dashboard-btn {
    background: linear-gradient(135deg, #60464a, #3d3033);
    color: #fff0ed !important;
    border-color: rgba(255,220,215,.22);
}

.container {
    max-width: 1150px;
    margin: 55px auto;
    padding: 0 22px;
}

.heading {
    text-align: center;
    margin-bottom: 35px;
}

.heading small {
    color: #b87577;
    letter-spacing: 4px;
    font-weight: 700;
}

.heading h1 {
    font-size: clamp(30px, 5vw, 48px);
    margin: 12px 0;
}

.heading p {
    opacity: .75;
    font-size: 15px;
    line-height: 1.7;
}

.reader-layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
}

.panel {
    background: rgba(255,255,255,.87);
    border: 1px solid rgba(190,140,140,.2);
    border-radius: 25px;
    padding: 28px;
    box-shadow: 0 20px 50px rgba(80,40,40,.10);
    backdrop-filter: blur(15px);
    transition: .35s;
}

.dark-dashboard .panel {
    background: rgba(48,37,40,.94);
    border-color: rgba(220,150,150,.2);
    box-shadow: 0 20px 50px rgba(0,0,0,.25);
}

.panel h2 {
    font-size: 21px;
    margin-bottom: 20px;
}

.upload-area {
    border: 2px dashed #c58b8a;
    border-radius: 20px;
    min-height: 220px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 25px;
    cursor: pointer;
    transition: .3s;
}

.upload-area:hover,
.upload-area.dragging {
    background: rgba(190,120,120,.12);
    border-color: #a75f65;
    transform: translateY(-4px);
}

.upload-icon {
    font-size: 48px;
    margin-bottom: 15px;
}

.upload-area h3 {
    margin-bottom: 8px;
}

.upload-area p {
    font-size: 13px;
    opacity: .7;
    margin-top: 5px;
}

#imageInput {
    display: none;
}

.preview-box {
    margin-top: 20px;
    display: none;
    text-align: center;
}

.preview-box img {
    max-width: 100%;
    max-height: 280px;
    border-radius: 15px;
    object-fit: contain;
    box-shadow: 0 10px 25px rgba(0,0,0,.12);
}

.file-name {
    font-size: 13px;
    margin-top: 10px;
    word-break: break-all;
}

.language-box {
    margin-top: 23px;
}

.language-box label {
    display: block;
    font-weight: 600;
    margin-bottom: 9px;
}

select {
    width: 100%;
    padding: 13px;
    border: 1px solid #d5b3b0;
    border-radius: 12px;
    background: #fffaf8;
    color: #493b39;
    font-size: 14px;
    outline: none;
}

.dark-dashboard select {
    background: #292124;
    color: white;
    border-color: #74585a;
}

.primary-btn,
.secondary-btn {
    padding: 13px 20px;
    border: none;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: .3s;
}

.primary-btn {
    width: 100%;
    margin-top: 20px;
    background: linear-gradient(120deg,#a75f65,#d29388);
    color: white;
    box-shadow: 0 9px 20px rgba(167,95,101,.2);
}

.primary-btn:hover {
    transform: translateY(-3px);
}

.primary-btn:disabled {
    opacity: .5;
    cursor: not-allowed;
    transform: none;
}

.output-area {
    width: 100%;
    min-height: 290px;
    padding: 18px;
    border-radius: 15px;
    border: 1px solid #d9b8b5;
    background: #fffaf8;
    color: #493b39;
    font-family: inherit;
    font-size: 15px;
    line-height: 1.8;
    resize: vertical;
    outline: none;
}

.dark-dashboard .output-area {
    background: #292124;
    color: #fff0ed;
    border-color: #74585a;
}

.output-area:focus {
    border-color: #b87577;
}

.progress-box {
    margin-top: 18px;
    display: none;
}

.progress-text {
    font-size: 13px;
    margin-bottom: 8px;
}

.progress-track {
    height: 8px;
    background: #ead5d1;
    border-radius: 20px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    width: 0%;
    background: linear-gradient(90deg,#a75f65,#e2a18e);
    transition: width .3s;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 18px;
}

.secondary-btn {
    background: #ead5d1;
    color: #604348;
    flex: 1;
}

.secondary-btn:hover {
    background: #d9b0aa;
    transform: translateY(-2px);
}

.dark-dashboard .secondary-btn {
    background: #554044;
    color: #fff0ed;
}

.status {
    margin-top: 15px;
    font-size: 13px;
    color: #a75f65;
    min-height: 20px;
    line-height: 1.6;
}

footer {
    text-align: center;
    padding: 25px;
    font-size: 13px;
    opacity: .7;
}

@media(max-width:800px) {
    .reader-layout {
        grid-template-columns: 1fr;
    }

    .header {
        padding: 13px 4%;
        gap: 12px;
    }

    .logo {
        font-size: 20px;
    }

    .header-right {
        gap: 8px;
    }

    .dashboard-btn {
        padding: 0 12px;
        font-size: 12px;
    }
}

@media(max-width:480px) {
    .logo {
        font-size: 16px;
    }

    .theme-btn {
        width: 40px;
        height: 40px;
    }

    .dashboard-btn {
        min-height: 40px;
        padding: 0 9px;
        gap: 5px;
        font-size: 11px;
        border-radius: 12px;
    }

    .panel {
        padding: 20px;
    }
}
</style>
</head>

<body>

<div class="wallpaper"></div>
<div class="overlay"></div>

<header class="header">

    <div class="logo"><?= $platformName ?></div>

    <div class="header-right">

        <button
            class="theme-btn"
            id="themeToggle"
            type="button"
            aria-label="Toggle theme"
        >🌙</button>

        <a href="../user/dashboard.php" class="dashboard-btn">
            <span>⌂</span>
            <span>Back to Dashboard</span>
            <span>↗</span>
        </a>

    </div>

</header>

<main class="container">

    <section class="heading">

        <small>ACCESSIBILITY TOOL 03</small>

        <h1>Image Reader</h1>

        <p>
            Extract written content from images and make information accessible.
        </p>

    </section>

    <section class="reader-layout">

        <div class="panel">

            <h2>01. Upload Your Image</h2>

            <label class="upload-area" id="uploadArea" for="imageInput">

                <div class="upload-icon">🖼️</div>

                <h3>Choose an Image</h3>

                <p>Drag and drop your image here or click to browse.</p>

                <p>JPG, JPEG, PNG supported</p>

            </label>

            <input
                type="file"
                id="imageInput"
                accept="image/png,image/jpeg"
            >

            <div class="preview-box" id="previewBox">

                <img id="previewImage" alt="Uploaded image preview">

                <p class="file-name" id="fileName"></p>

            </div>

            <div class="language-box">

                <label for="language">Select Image Language</label>

                <select id="language">

                    <option value="eng">English</option>
                    <option value="urd">Urdu</option>
                    <option value="ara">Arabic</option>
                    <option value="eng+urd">English + Urdu</option>

                </select>

            </div>

            <button class="primary-btn" id="extractBtn" disabled>
                Extract Text ↗
            </button>

            <div class="progress-box" id="progressBox">

                <div class="progress-text" id="progressText">
                    Preparing OCR...
                </div>

                <div class="progress-track">
                    <div class="progress-fill" id="progressFill"></div>
                </div>

            </div>

            <div class="status" id="status" role="status" aria-live="polite"></div>

        </div>

        <div class="panel">

            <h2>02. Extracted Text</h2>

            <textarea
                class="output-area"
                id="outputText"
                placeholder="Your extracted text will appear here..."
                aria-label="Extracted editable text"
            ></textarea>

            <div class="actions">

                <button class="secondary-btn" id="copyBtn" type="button">
                    Copy Text
                </button>

                <button class="secondary-btn" id="downloadBtn" type="button">
                    Download TXT
                </button>

            </div>

            <div class="actions">

                <button class="secondary-btn" id="readBtn" type="button">
                    🔊 Read Text
                </button>

                <button class="secondary-btn" id="stopBtn" type="button">
                    ⏹ Stop
                </button>

            </div>

            <div class="status" id="wordCount">
                Words: 0 | Characters: 0
            </div>

        </div>

    </section>

</main>

<footer>
    <?= $platformName ?> — <?= $tagline ?>
</footer>

<script>

/* BACKGROUND SLIDESHOW */

const wallpaper = document.querySelector(".wallpaper");

const wallpaperImages = [
    "https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1920&q=85",
    "https://images.unsplash.com/photo-1497366811353-6870744d04b2?auto=format&fit=crop&w=1920&q=85",
    "https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1920&q=85"
];

let wallpaperIndex = 0;

wallpaperImages.forEach(function(url) {
    const image = new Image();
    image.src = url;
});

function changeWallpaper() {

    wallpaper.classList.add("is-changing");

    setTimeout(function() {

        wallpaperIndex =
            (wallpaperIndex + 1) % wallpaperImages.length;

        wallpaper.style.backgroundImage =
            'url("' + wallpaperImages[wallpaperIndex] + '")';

        wallpaper.classList.remove("is-changing");

    }, 450);
}

setInterval(changeWallpaper, 5000);


/* THEME */

const themeToggle = document.getElementById("themeToggle");

function applyTheme(theme) {

    document.body.classList.toggle(
        "dark-dashboard",
        theme === "dark"
    );

    themeToggle.textContent =
        theme === "dark" ? "☀️" : "🌙";
}

applyTheme(
    localStorage.getItem("accessable-dashboard-theme") || "light"
);

themeToggle.addEventListener("click", function() {

    const isDark =
        document.body.classList.contains("dark-dashboard");

    const newTheme = isDark ? "light" : "dark";

    localStorage.setItem(
        "accessable-dashboard-theme",
        newTheme
    );

    applyTheme(newTheme);

});


/* ELEMENTS */

const imageInput = document.getElementById("imageInput");
const uploadArea = document.getElementById("uploadArea");
const previewBox = document.getElementById("previewBox");
const previewImage = document.getElementById("previewImage");
const fileName = document.getElementById("fileName");
const extractBtn = document.getElementById("extractBtn");
const outputText = document.getElementById("outputText");
const statusBox = document.getElementById("status");

let selectedImage = null;
let previewURL = null;
let isProcessing = false;


/* IMAGE UPLOAD */

imageInput.addEventListener("change", function() {

    handleImage(this.files[0]);

});

function handleImage(file) {

    if (!file) return;

    if (!["image/jpeg", "image/png"].includes(file.type)) {

        alert("Please select a JPG or PNG image.");

        imageInput.value = "";
        return;
    }

    if (file.size > 10 * 1024 * 1024) {

        alert("Image size must be less than 10 MB.");

        imageInput.value = "";
        return;
    }

    selectedImage = file;

    if (previewURL) {
        URL.revokeObjectURL(previewURL);
    }

    previewURL = URL.createObjectURL(file);

    previewImage.src = previewURL;

    previewBox.style.display = "block";

    fileName.textContent = file.name;

    extractBtn.disabled = false;

    outputText.value = "";

    updateCount();

    document.getElementById("progressBox").style.display = "none";

    statusBox.textContent = "Image uploaded successfully.";

}


/* DRAG AND DROP */

uploadArea.addEventListener("dragover", function(e) {

    e.preventDefault();

    uploadArea.classList.add("dragging");

});

uploadArea.addEventListener("dragleave", function() {

    uploadArea.classList.remove("dragging");

});

uploadArea.addEventListener("drop", function(e) {

    e.preventDefault();

    uploadArea.classList.remove("dragging");

    const file = e.dataTransfer.files[0];

    handleImage(file);

});


/* OCR TEXT EXTRACTION */

extractBtn.addEventListener("click", async function() {

    if (!selectedImage || isProcessing) return;

    if (typeof Tesseract === "undefined") {

        statusBox.textContent =
            "OCR library could not load. Check your internet connection.";

        return;
    }

    const language = document.getElementById("language").value;

    const progressBox = document.getElementById("progressBox");
    const progressFill = document.getElementById("progressFill");
    const progressText = document.getElementById("progressText");

    isProcessing = true;

    extractBtn.disabled = true;

    progressBox.style.display = "block";

    progressFill.style.width = "0%";

    progressText.textContent = "Preparing OCR...";

    statusBox.textContent = "Text extraction started...";

    outputText.value = "";

    updateCount();

    try {

        const result = await Tesseract.recognize(
            selectedImage,
            language,
            {
                logger: function(message) {

                    if (message.status) {

                        progressText.textContent =
                            message.status.replace(/_/g, " ");

                    }

                    if (message.progress !== undefined) {

                        const percentage =
                            Math.round(message.progress * 100);

                        progressFill.style.width =
                            percentage + "%";

                        progressText.textContent =
                            (message.status || "Processing")
                            .replace(/_/g, " ") +
                            " - " + percentage + "%";

                    }

                }
            }
        );

        const extractedText = result.data.text.trim();

        outputText.value = extractedText;

        updateCount();

        progressFill.style.width = "100%";

        progressText.textContent = "Completed 100%";

        statusBox.textContent = extractedText
            ? "Text extracted successfully! You can edit the text."
            : "No readable text found. Try a clearer image.";

    }

    catch(error) {

        console.error("OCR Error:", error);

        statusBox.textContent =
            "OCR failed. Check your internet connection and try again.";

    }

    finally {

        isProcessing = false;

        extractBtn.disabled = !selectedImage;

    }

});


/* WORD AND CHARACTER COUNT */

function updateCount() {

    const text = outputText.value.trim();

    const words = text
        ? text.split(/\s+/).length
        : 0;

    document.getElementById("wordCount").textContent =
        "Words: " + words +
        " | Characters: " + outputText.value.length;

}

outputText.addEventListener("input", updateCount);


/* COPY TEXT */

document.getElementById("copyBtn").addEventListener("click", async function() {

    const text = outputText.value;

    if (!text.trim()) {

        alert("No text available to copy.");

        return;
    }

    try {

        await navigator.clipboard.writeText(text);

        alert("Text copied successfully!");

    }

    catch(error) {

        outputText.select();

        const copied = document.execCommand("copy");

        alert(copied ? "Text copied successfully!" : "Unable to copy text.");

    }

});


/* DOWNLOAD TEXT */

document.getElementById("downloadBtn").addEventListener("click", function() {

    const text = outputText.value;

    if (!text.trim()) {

        alert("No text available to download.");

        return;
    }

    const blob = new Blob(
        ["\uFEFF" + text],
        { type: "text/plain;charset=utf-8" }
    );

    const url = URL.createObjectURL(blob);

    const link = document.createElement("a");

    link.href = url;

    link.download = "AccessAble-Extracted-Text.txt";

    document.body.appendChild(link);

    link.click();

    link.remove();

    URL.revokeObjectURL(url);

});


/* TEXT TO SPEECH */

document.getElementById("readBtn").addEventListener("click", function() {

    const text = outputText.value.trim();

    if (!text) {

        alert("Please extract or enter some text first.");

        return;
    }

    if (!("speechSynthesis" in window)) {

        alert("Text-to-speech is not supported by this browser.");

        return;
    }

    window.speechSynthesis.cancel();

    const speech = new SpeechSynthesisUtterance(text);

    const language = document.getElementById("language").value;

    if (language === "urd") {

        speech.lang = "ur-PK";

    } else if (language === "ara") {

        speech.lang = "ar-SA";

    } else {

        speech.lang = "en-US";

    }

    speech.rate = 0.9;

    window.speechSynthesis.speak(speech);

});


/* STOP SPEECH */

document.getElementById("stopBtn").addEventListener("click", function() {

    if ("speechSynthesis" in window) {
        window.speechSynthesis.cancel();
    }

});

</script>

</body>
</html>