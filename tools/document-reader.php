
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../config/site-settings.php';

$platformName = accessable_setting('platform_name', 'AccessAble');
$tagline = accessable_setting('tagline', 'Accessibility Without Limits');
$description = accessable_setting(
    'description',
    'An inclusive digital accessibility and learning platform for everyone.'
);

$safePlatformName = htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8');
$safeTagline = htmlspecialchars($tagline, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= $safePlatformName ?> | Document Reader</title>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.6.0/mammoth.browser.min.js"></script>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --rose: #a75f65;
    --rose-light: #d29388;
    --text: #493b39;
    --muted: #896f6c;
    --panel: rgba(255,255,255,.90);
    --border: rgba(190,140,140,.25);
    --soft: #ead5d1;
}

body {
    min-height: 100vh;
    font-family: 'Segoe UI', sans-serif;
    background: #f5e9e5;
    color: var(--text);
    transition: .4s;
    overflow-x: hidden;
}

.wallpaper {
    position: fixed;
    inset: 0;
    z-index: -2;
    background-image: url("https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1920&q=85");
    background-position: center;
    background-size: cover;
    animation: zoomBackground 18s infinite alternate;
    transition: opacity .8s ease;
}

.wallpaper.changing {
    opacity: .15;
}

@keyframes zoomBackground {
    from { transform: scale(1.02); }
    to { transform: scale(1.10); }
}

.overlay {
    position: fixed;
    inset: 0;
    z-index: -1;
    background: rgba(255,244,239,.85);
    transition: .4s;
}

body.dark-dashboard {
    background: #20191b;
    color: #f8e9e5;
}

.dark-dashboard .overlay {
    background: rgba(20,14,16,.90);
}

/* HEADER */

.header {
    min-height: 76px;
    padding: 14px 6%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    background: rgba(255,255,255,.82);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--border);
}

.dark-dashboard .header {
    background: rgba(35,27,29,.94);
}

.logo {
    font-size: 24px;
    font-weight: 850;
    color: var(--rose);
    letter-spacing: .5px;
}

.header-right {
    display: flex;
    align-items: center;
    gap: 12px;
}

.theme-btn,
.dashboard-btn {
    min-height: 45px;
    border-radius: 15px;
    cursor: pointer;
    transition: .3s;
}

.theme-btn {
    width: 45px;
    border: none;
    background: linear-gradient(145deg,#a75f65,#d29388);
    color: white;
    font-size: 20px;
}

.dashboard-btn {
    padding: 0 19px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    border: 1px solid var(--border);
    background: linear-gradient(135deg,#fffaf7,#f1dcd6);
    color: #75484d;
    text-decoration: none;
    font-size: 13px;
    font-weight: 800;
}

.theme-btn:hover,
.dashboard-btn:hover {
    transform: translateY(-3px);
}

.dark-dashboard .dashboard-btn {
    background: #60464a;
    color: white;
}

/* MAIN */

.container {
    max-width: 1180px;
    margin: 48px auto;
    padding: 0 22px;
}

.heading {
    text-align: center;
    margin-bottom: 38px;
}

.heading small {
    color: #b87577;
    letter-spacing: 4px;
    font-weight: 800;
    font-size: 11px;
}

.heading h1 {
    font-size: clamp(32px,5vw,48px);
    margin: 12px 0;
    letter-spacing: -1px;
}

.heading p {
    opacity: .75;
    line-height: 1.7;
    font-size: 15px;
}

.reader-layout {
    display: grid;
    grid-template-columns: .95fr 1.05fr;
    gap: 25px;
}

.panel {
    padding: 28px;
    border-radius: 25px;
    background: var(--panel);
    border: 1px solid var(--border);
    box-shadow: 0 20px 50px rgba(80,40,40,.12);
    backdrop-filter: blur(17px);
    transition: .35s;
}

.panel:hover {
    transform: translateY(-4px);
    box-shadow: 0 28px 60px rgba(80,40,40,.18);
}

.dark-dashboard .panel {
    background: rgba(48,37,40,.96);
    border-color: rgba(220,150,150,.2);
}

.panel h2 {
    font-size: 20px;
    margin-bottom: 22px;
}

/* UPLOAD */

.upload-area {
    min-height: 235px;
    padding: 25px;
    border: 2px dashed #c58b8a;
    border-radius: 21px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    cursor: pointer;
    transition: .3s;
    background: rgba(190,120,120,.04);
}

.upload-area:hover,
.upload-area.dragging {
    background: rgba(190,120,120,.13);
    border-color: var(--rose);
    transform: translateY(-4px);
}

.upload-icon {
    width: 68px;
    height: 68px;
    display: grid;
    place-items: center;
    background: linear-gradient(145deg,#f0d7d1,#fff3ed);
    border-radius: 22px;
    font-size: 32px;
    margin-bottom: 17px;
}

.upload-area h3 {
    margin-bottom: 9px;
    font-size: 18px;
}

.upload-area p {
    font-size: 13px;
    opacity: .7;
    line-height: 1.7;
}

#documentInput {
    display: none;
}

/* FILE INFO */

.file-info {
    display: none;
    align-items: center;
    gap: 12px;
    margin-top: 17px;
    padding: 13px;
    background: rgba(190,120,120,.10);
    border: 1px solid var(--border);
    border-radius: 15px;
}

.file-icon {
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    border-radius: 12px;
    background: var(--rose);
    color: white;
    font-weight: 800;
}

.file-details {
    min-width: 0;
    flex: 1;
}

.file-details strong {
    display: block;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.file-details small {
    display: block;
    opacity: .7;
    margin-top: 5px;
}

.remove-btn {
    border: none;
    background: transparent;
    color: var(--rose);
    font-size: 23px;
    cursor: pointer;
}

/* BUTTONS */

.primary-btn,
.secondary-btn {
    padding: 13px 18px;
    border: none;
    border-radius: 13px;
    font-size: 13px;
    font-weight: 750;
    cursor: pointer;
    transition: .3s;
}

.primary-btn {
    width: 100%;
    margin-top: 20px;
    color: white;
    background: linear-gradient(120deg,#a75f65,#d29388);
    box-shadow: 0 9px 20px rgba(167,95,101,.23);
}

.primary-btn:hover:not(:disabled) {
    transform: translateY(-3px);
}

.primary-btn:disabled {
    opacity: .45;
    cursor: not-allowed;
}

.secondary-btn {
    flex: 1;
    background: #ead5d1;
    color: #604348;
}

.secondary-btn:hover {
    background: #d9b0aa;
    transform: translateY(-2px);
}

.dark-dashboard .secondary-btn {
    background: #554044;
    color: #fff0ed;
}

/* PROGRESS */

.progress-box {
    display: none;
    margin-top: 19px;
}

.progress-text {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    font-size: 12px;
    margin-bottom: 9px;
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

/* OUTPUT */

.output-area {
    width: 100%;
    min-height: 340px;
    padding: 18px;
    border-radius: 16px;
    border: 1px solid #d9b8b5;
    background: #fffaf8;
    color: #493b39;
    font-family: inherit;
    font-size: 14px;
    line-height: 1.8;
    resize: vertical;
    outline: none;
}

.output-area:focus {
    border-color: #b87577;
    box-shadow: 0 0 0 3px rgba(184,117,119,.10);
}

.dark-dashboard .output-area {
    background: #292124;
    color: #fff0ed;
    border-color: #74585a;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 15px;
}

.status {
    min-height: 20px;
    margin-top: 15px;
    font-size: 12px;
    line-height: 1.6;
    color: #a75f65;
}

.word-count {
    margin-top: 14px;
    font-size: 12px;
    color: #a75f65;
}

/* FOOTER */

footer {
    text-align: center;
    padding: 25px;
    font-size: 12px;
    opacity: .7;
}

/* RESPONSIVE */

@media(max-width:850px) {
    .reader-layout {
        grid-template-columns: 1fr;
    }

    .container {
        margin-top: 35px;
    }
}

@media(max-width:520px) {
    .header {
        padding: 12px 4%;
    }

    .logo {
        font-size: 19px;
    }

    .header-right {
        gap: 7px;
    }

    .theme-btn {
        width: 40px;
        min-height: 40px;
    }

    .dashboard-btn {
        min-height: 40px;
        padding: 0 10px;
        font-size: 11px;
    }

    .panel {
        padding: 20px;
    }

    .container {
        padding: 0 15px;
    }
}
</style>
</head>

<body>

<div class="wallpaper" id="wallpaper"></div>
<div class="overlay"></div>

<header class="header">

    <div class="logo">
        <?= $safePlatformName ?>.
    </div>

    <div class="header-right">

        <button class="theme-btn" id="themeToggle" type="button">
            🌙
        </button>

        <a href="../user/dashboard.php" class="dashboard-btn">
            ⌂ Back to Dashboard ↗
        </a>

    </div>

</header>

<main class="container">

    <section class="heading">

        <small>ACCESSIBILITY TOOL 04</small>

        <h1>Document Reader</h1>

        <p>
            Extract text from PDF and Word documents.
            Make your documents easier to read, understand and access.
        </p>

    </section>

    <section class="reader-layout">

        <div class="panel">

            <h2>01. Upload Your Document</h2>

            <label class="upload-area" id="uploadArea" for="documentInput">

                <div class="upload-icon">📄</div>

                <h3>Choose Your Document</h3>

                <p>Drag and drop your document here<br>or click to browse.</p>

                <p style="margin-top:12px;color:#a75f65;font-weight:700;">
                    PDF · DOCX
                </p>

            </label>

            <input
                type="file"
                id="documentInput"
                accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
            >

            <div class="file-info" id="fileInfo">

                <div class="file-icon" id="fileIcon">PDF</div>

                <div class="file-details">
                    <strong id="fileName"></strong>
                    <small id="fileSize"></small>
                </div>

                <button class="remove-btn" id="removeBtn" type="button">
                    ×
                </button>

            </div>

            <p style="font-size:12px;opacity:.7;margin-top:15px;line-height:1.7;">
                Supported formats: PDF and DOCX. Scanned PDFs containing
                images instead of selectable text may require OCR through
                the Image Reader tool.
            </p>

            <button class="primary-btn" id="extractBtn" disabled>
                Extract Document Text ↗
            </button>

            <div class="progress-box" id="progressBox">

                <div class="progress-text">
                    <span id="progressLabel">Preparing document...</span>
                    <strong id="progressPercent">0%</strong>
                </div>

                <div class="progress-track">
                    <div class="progress-fill" id="progressFill"></div>
                </div>

            </div>

            <div class="status" id="status" role="status" aria-live="polite"></div>

        </div>

        <div class="panel">

            <h2>02. Extracted Content</h2>

            <textarea
                class="output-area"
                id="outputText"
                placeholder="Your extracted document text will appear here..."
                aria-label="Extracted document text"
            ></textarea>

            <div class="actions">

                <button class="secondary-btn" id="copyBtn">
                    Copy Text
                </button>

                <button class="secondary-btn" id="downloadBtn">
                    Download TXT
                </button>

            </div>

            <div class="actions">

                <button class="secondary-btn" id="readBtn">
                    🔊 Read Text
                </button>

                <button class="secondary-btn" id="pauseBtn">
                    ⏸ Pause / Resume
                </button>

                <button class="secondary-btn" id="stopBtn">
                    ⏹ Stop
                </button>

            </div>

            <div class="word-count" id="wordCount">
                Words: 0 | Characters: 0
            </div>

            <div class="status" id="speechStatus" role="status" aria-live="polite"></div>

        </div>

    </section>

</main>

<footer>
    <?= $safePlatformName ?> — <?= $safeTagline ?>
</footer>

<script>

/* BACKGROUND SLIDESHOW */

const wallpaper = document.getElementById("wallpaper");

const wallpaperImages = [
    "https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1920&q=85",
    "https://images.unsplash.com/photo-1497366811353-6870744d04b2?auto=format&fit=crop&w=1920&q=85",
    "https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1920&q=85"
];

let wallpaperIndex = 0;

wallpaperImages.forEach(url => {
    const image = new Image();
    image.src = url;
});

setInterval(() => {

    wallpaper.classList.add("changing");

    setTimeout(() => {

        wallpaperIndex = (wallpaperIndex + 1) % wallpaperImages.length;

        wallpaper.style.backgroundImage =
            `url("${wallpaperImages[wallpaperIndex]}")`;

        wallpaper.classList.remove("changing");

    }, 450);

}, 5000);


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

themeToggle.addEventListener("click", () => {

    const isDark =
        document.body.classList.contains("dark-dashboard");

    const newTheme = isDark ? "light" : "dark";

    localStorage.setItem("accessable-dashboard-theme", newTheme);

    applyTheme(newTheme);

});


/* PDF WORKER */

if (window.pdfjsLib) {

    pdfjsLib.GlobalWorkerOptions.workerSrc =
        "https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js";

}


/* DOCUMENT UPLOAD */

const documentInput = document.getElementById("documentInput");
const uploadArea = document.getElementById("uploadArea");
const extractBtn = document.getElementById("extractBtn");
const outputText = document.getElementById("outputText");
const status = document.getElementById("status");

let selectedFile = null;
let extractionInProgress = false;

function showStatus(message) {
    status.textContent = message;
}

function formatSize(bytes) {

    if (bytes < 1024) return bytes + " B";

    if (bytes < 1024 * 1024) {
        return (bytes / 1024).toFixed(1) + " KB";
    }

    return (bytes / (1024 * 1024)).toFixed(2) + " MB";

}

function handleDocument(file) {

    if (!file) return;

    if (extractionInProgress) {
        showStatus("Please wait until the current extraction finishes.");
        return;
    }

    const extension = file.name.split(".").pop().toLowerCase();

    if (!["pdf", "docx"].includes(extension)) {
        showStatus("Please select a PDF or DOCX document.");
        return;
    }

    if (file.size > 20 * 1024 * 1024) {
        showStatus("File size must be less than 20 MB.");
        return;
    }

    if (file.size === 0) {
        showStatus("The selected file is empty.");
        return;
    }

    selectedFile = file;

    document.getElementById("fileIcon").textContent =
        extension.toUpperCase();

    document.getElementById("fileName").textContent =
        file.name;

    document.getElementById("fileSize").textContent =
        formatSize(file.size) + " · Ready to read";

    document.getElementById("fileInfo").style.display = "flex";

    extractBtn.disabled = false;

    outputText.value = "";

    updateCount();

    document.getElementById("progressBox").style.display = "none";

    showStatus("Document uploaded successfully!");

}

documentInput.addEventListener("change", function() {
    handleDocument(this.files[0]);
});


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

    handleDocument(e.dataTransfer.files[0]);

});


/* REMOVE DOCUMENT */

document.getElementById("removeBtn").addEventListener("click", function() {

    if (extractionInProgress) return;

    selectedFile = null;

    documentInput.value = "";

    document.getElementById("fileInfo").style.display = "none";

    extractBtn.disabled = true;

    outputText.value = "";

    updateCount();

    document.getElementById("progressBox").style.display = "none";

    showStatus("Document removed. Choose another file.");

});


/* PROGRESS */

function setProgress(percent, message) {

    document.getElementById("progressBox").style.display = "block";

    document.getElementById("progressFill").style.width =
        percent + "%";

    document.getElementById("progressPercent").textContent =
        percent + "%";

    document.getElementById("progressLabel").textContent =
        message;

}


/* PDF EXTRACTION */

async function extractPDF(file) {

    if (!window.pdfjsLib) {
        throw new Error("PDF library did not load. Check your internet connection.");
    }

    const data = await file.arrayBuffer();

    const pdf = await pdfjsLib.getDocument({
        data: data
    }).promise;

    const allPages = [];

    for (let pageNumber = 1; pageNumber <= pdf.numPages; pageNumber++) {

        const page = await pdf.getPage(pageNumber);

        const content = await page.getTextContent();

        const pageText = content.items
            .map(item => item.str)
            .join(" ");

        allPages.push(
            "----- PAGE " + pageNumber + " -----\n" + pageText
        );

        const percent = Math.round(
            (pageNumber / pdf.numPages) * 100
        );

        setProgress(
            percent,
            "Reading PDF page " + pageNumber + " of " + pdf.numPages
        );

    }

    return allPages.join("\n\n");

}


/* DOCX EXTRACTION */

async function extractDOCX(file) {

    if (!window.mammoth) {
        throw new Error("Word reader library did not load. Check your internet connection.");
    }

    setProgress(25, "Opening Word document...");

    const arrayBuffer = await file.arrayBuffer();

    setProgress(65, "Extracting Word document text...");

    const result = await mammoth.extractRawText({
        arrayBuffer: arrayBuffer
    });

    setProgress(100, "Extraction completed");

    return result.value || "";

}


/* EXTRACT BUTTON */

extractBtn.addEventListener("click", async function() {

    if (!selectedFile || extractionInProgress) return;

    extractionInProgress = true;

    extractBtn.disabled = true;

    outputText.value = "";

    showStatus("Document extraction started...");

    setProgress(2, "Preparing document...");

    try {

        const extension = selectedFile.name.split(".").pop().toLowerCase();

        let extractedText = "";

        if (extension === "pdf") {
            extractedText = await extractPDF(selectedFile);
        } else if (extension === "docx") {
            extractedText = await extractDOCX(selectedFile);
        }

        outputText.value = extractedText.trim();

        updateCount();

        setProgress(100, "Completed successfully!");

        if (extractedText.trim()) {

            showStatus(
                "Text extracted successfully! You can edit, copy, download or listen."
            );

        } else {

            showStatus(
                "No selectable text found. If this is a scanned PDF, use Image Reader OCR."
            );

        }

    } catch(error) {

        console.error(error);

        showStatus(error.message || "Document extraction failed.");

    } finally {

        extractionInProgress = false;

        extractBtn.disabled = !selectedFile;

    }

});


/* WORD AND CHARACTER COUNT */

function updateCount() {

    const text = outputText.value.trim();

    const words = text ? text.split(/\s+/).length : 0;

    document.getElementById("wordCount").textContent =
        "Words: " + words +
        " | Characters: " + outputText.value.length;

}

outputText.addEventListener("input", updateCount);


/* COPY TEXT */

document.getElementById("copyBtn").addEventListener("click", async function() {

    const text = outputText.value;

    if (!text.trim()) {
        showStatus("No text available to copy.");
        return;
    }

    try {

        await navigator.clipboard.writeText(text);

        showStatus("Text copied successfully!");

    } catch(error) {

        outputText.select();

        const copied = document.execCommand("copy");

        showStatus(copied ? "Text copied!" : "Unable to copy text.");

    }

});


/* DOWNLOAD TEXT */

document.getElementById("downloadBtn").addEventListener("click", function() {

    const text = outputText.value;

    if (!text.trim()) {
        showStatus("No text available to download.");
        return;
    }

    const blob = new Blob(
        [text],
        { type: "text/plain;charset=utf-8" }
    );

    const url = URL.createObjectURL(blob);

    const link = document.createElement("a");

    link.href = url;
    link.download = "AccessAble-Document-Text.txt";

    document.body.appendChild(link);

    link.click();

    link.remove();

    setTimeout(() => URL.revokeObjectURL(url), 1000);

    showStatus("Text downloaded successfully!");

});


/* TEXT TO SPEECH */

const speechStatus = document.getElementById("speechStatus");

document.getElementById("readBtn").addEventListener("click", function() {

    const text = outputText.value.trim();

    if (!text) {
        speechStatus.textContent = "Please extract or enter text first.";
        return;
    }

    if (!("speechSynthesis" in window)) {
        speechStatus.textContent = "Speech is not supported in this browser.";
        return;
    }

    speechSynthesis.cancel();

    const speech = new SpeechSynthesisUtterance(text);

    speech.lang = "en-US";
    speech.rate = 1;

    speech.onstart = () => {
        speechStatus.textContent = "Reading document text aloud...";
    };

    speech.onend = () => {
        speechStatus.textContent = "Reading completed.";
    };

    speech.onerror = () => {
        speechStatus.textContent = "Speech could not be completed.";
    };

    speechSynthesis.speak(speech);

});


/* PAUSE AND RESUME */

document.getElementById("pauseBtn").addEventListener("click", function() {

    if (speechSynthesis.speaking && !speechSynthesis.paused) {

        speechSynthesis.pause();

        speechStatus.textContent = "Speech paused.";

    } else if (speechSynthesis.paused) {

        speechSynthesis.resume();

        speechStatus.textContent = "Speech resumed.";

    } else {

        speechStatus.textContent = "No speech is currently playing.";

    }

});


/* STOP SPEECH */

document.getElementById("stopBtn").addEventListener("click", function() {

    speechSynthesis.cancel();

    speechStatus.textContent = "Speech stopped.";

});


window.addEventListener("beforeunload", function() {

    if ("speechSynthesis" in window) {
        speechSynthesis.cancel();
    }

});

</script>

</body>
</html>
