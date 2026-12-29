<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../config/site-settings.php';

$platformName = accessable_setting('platform_name', 'AccessAble Hub');
$tagline = accessable_setting('tagline', 'Accessibility Without Limits');
$platformDescription = accessable_setting('description', 'An inclusive digital accessibility and learning platform for everyone.');

$safePlatformName = htmlspecialchars((string) $platformName, ENT_QUOTES, 'UTF-8');
$safeTagline = htmlspecialchars((string) $tagline, ENT_QUOTES, 'UTF-8');
$safePlatformDescription = htmlspecialchars((string) $platformDescription, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $safePlatformName; ?> | Accessibility Lab</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--bg:#f8f1e9;--surface:rgba(255,255,255,.94);--text:#33252a;--muted:#806d72;--primary:#8f3d50;--border:rgba(143,61,80,.16);--shadow:0 18px 50px rgba(78,36,47,.10)}
body.dark{--bg:#211d20;--surface:rgba(48,39,44,.97);--text:#f8e9eb;--muted:#c1aeb4;--primary:#e5a0ae;--border:rgba(255,255,255,.12);--shadow:0 18px 50px rgba(0,0,0,.25)}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;transition:.3s}
button,textarea,input{font:inherit}button{cursor:pointer}
.wallpaper{position:fixed;inset:0;z-index:-2;background-size:cover;background-position:center;opacity:.13;transition:background-image 1s}
.wallpaper:after{content:"";position:absolute;inset:0;background:var(--bg);opacity:.68}
.container{width:min(1250px,93%);margin:auto}
header{padding:20px 0;display:flex;justify-content:space-between;align-items:center;gap:15px;border-bottom:1px solid var(--border)}
.logo{font-family:'Outfit',sans-serif;font-size:26px;font-weight:800;color:var(--primary)}
.logo span{color:var(--text)}
.header-actions{display:flex;gap:10px;flex-wrap:wrap}
.header-btn{padding:11px 17px;border:1px solid var(--border);border-radius:12px;background:var(--surface);color:var(--text);text-decoration:none;font-weight:700}
.header-btn:hover{background:var(--primary);color:white}
.hero{padding:52px 0 28px;text-align:center}
.eyebrow{display:inline-block;background:rgba(143,61,80,.10);color:var(--primary);padding:8px 16px;border-radius:30px;font-size:12px;font-weight:800;letter-spacing:2px}
.hero h1{font-family:'Outfit',sans-serif;font-size:clamp(35px,5vw,58px);margin:18px 0 12px}
.hero h1 span{color:var(--primary)}
.hero p{max-width:760px;margin:auto;color:var(--muted);line-height:1.8}
.panel{background:var(--surface);border:1px solid var(--border);border-radius:23px;padding:26px;box-shadow:var(--shadow);margin:22px 0;backdrop-filter:blur(15px)}
.section-title{font-family:'Outfit',sans-serif;font-size:23px;margin-bottom:8px}
.description{color:var(--muted);font-size:14px;line-height:1.7;margin-bottom:20px}
.languages{display:grid;grid-template-columns:repeat(5,1fr);gap:12px}
.language{padding:18px 8px;border:1px solid var(--border);border-radius:16px;background:var(--bg);color:var(--text);transition:.25s}
.language:hover{transform:translateY(-4px)}
.language.active{background:var(--primary);color:white;border-color:var(--primary)}
.language .icon{display:block;font-size:27px;margin-bottom:8px}
.language small{display:block;margin-top:5px}
.editor-heading{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:15px}
.upload-label{padding:10px 15px;border-radius:10px;background:rgba(143,61,80,.12);color:var(--primary);font-weight:700;cursor:pointer}
input[type=file]{display:none}
.editor{background:#241f23;border:1px solid #51434a;border-radius:15px;overflow:hidden;margin-bottom:17px}
.editor-bar{padding:12px 17px;background:#332a30;color:#f6dce2;display:flex;justify-content:space-between;gap:10px;font-size:12px}
.editor textarea{display:block;width:100%;min-height:230px;padding:20px;resize:vertical;border:0;outline:0;background:#241f23;color:#f5e9ed;font-family:Consolas,monospace;font-size:14px;line-height:1.8;tab-size:4}
.editor textarea::placeholder{color:#9b8991}
.editor-footer{background:#332a30;color:#d6c1c9;padding:10px 16px;display:flex;justify-content:space-between;font-size:12px}
.actions{display:flex;gap:11px;flex-wrap:wrap;margin-top:18px}
.btn{padding:13px 21px;border:0;border-radius:12px;font-weight:800;transition:.25s}
.btn:hover{transform:translateY(-3px)}
.primary{background:var(--primary);color:white}
.secondary{background:rgba(143,61,80,.12);color:var(--primary)}
.notice{padding:15px;border-left:4px solid #d99a45;border-radius:10px;background:rgba(217,154,69,.12);color:var(--muted);font-size:13px;line-height:1.7;margin-top:20px}
#results{display:none}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:13px;margin:22px 0}
.stat{background:var(--bg);border:1px solid var(--border);border-radius:16px;padding:20px}
.stat strong{display:block;font-family:'Outfit',sans-serif;font-size:30px;margin-bottom:5px}
.stat span{color:var(--muted);font-size:12px;font-weight:700}
.green{color:#4e9474}.red{color:#c65353}.orange{color:#d99a45}.score{color:var(--primary)}
.progress{height:12px;border-radius:20px;background:var(--bg);overflow:hidden;margin:20px 0}
.progress div{height:100%;width:0;background:var(--primary);transition:width .5s}
.result-item{background:var(--bg);border:1px solid var(--border);padding:18px;border-radius:15px;margin-top:13px}
.result-head{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px}
.badge{padding:6px 11px;border-radius:20px;font-size:10px;font-weight:800}
.badge.pass{background:rgba(78,148,116,.15);color:#4e9474}.badge.issue{background:rgba(198,83,83,.15);color:#c65353}.badge.manual{background:rgba(217,154,69,.16);color:#c58b32}
.result-item p{color:var(--muted);font-size:13px;line-height:1.7;margin-top:7px}
.view-fix-btn{background:var(--primary);color:white;border:0;border-radius:9px;padding:9px 15px;font-size:12px;font-weight:800;margin-top:13px}
.fix-panel{display:none;margin-top:25px;scroll-margin-top:25px}
.fix-panel textarea{width:100%;min-height:125px;padding:15px;border:1px solid #51434a;border-radius:12px;background:#241f23;color:#f5e9ed;font-family:Consolas,monospace;line-height:1.7;resize:vertical}
.fix-panel h3{margin:18px 0 9px;font-size:15px}
footer{padding:35px 0;text-align:center;color:var(--muted);font-size:13px}
@media(max-width:800px){.languages{grid-template-columns:repeat(3,1fr)}.stats{grid-template-columns:repeat(2,1fr)}}
@media(max-width:500px){.languages{grid-template-columns:repeat(2,1fr)}.panel{padding:17px}header{align-items:flex-start}.header-btn{padding:9px;font-size:12px}}
@media(hover:hover) and (pointer:fine){body.custom-cursor,body.custom-cursor *{cursor:none!important}body.custom-cursor textarea,body.custom-cursor input{cursor:text!important}.cursor-dot,.cursor-ring{position:fixed;top:0;left:0;pointer-events:none;border-radius:50%;transform:translate(-50%,-50%);z-index:999999}.cursor-dot{width:7px;height:7px;background:#a75f65}.cursor-ring{width:30px;height:30px;border:1.5px solid rgba(167,95,101,.8);transition:width .2s,height .2s}.cursor-ring.active{width:43px;height:43px;border-color:#d29388}}
</style>
</head>
<body>
<div class="cursor-dot" id="cursorDot"></div><div class="cursor-ring" id="cursorRing"></div>
<div class="wallpaper" id="wallpaper"></div>
<div class="container">
<header>
    <div class="logo"><?php echo $safePlatformName; ?></div>
    <div class="header-actions">
        <button class="header-btn" id="themeToggle" type="button">🌙 Theme</button>
        <a class="header-btn" href="../user/dashboard.php">← Dashboard</a>
    </div>
</header>

<section class="hero">
    <span class="eyebrow">ADVANCED CODE TESTING</span>
    <h1>Accessibility <span>Lab</span></h1>
    <p><?php echo $safePlatformDescription; ?> Analyze HTML and CSS source code, identify common accessibility barriers, review color contrast and explore suggested corrections. All checks run locally in your browser.</p>
</section>

<section class="panel">
    <h2 class="section-title">01. Choose Programming Language</h2>
    <p class="description">Select the source code language you want to analyze.</p>
    <div class="languages">
        <button class="language active" data-lang="html" type="button"><span class="icon">🌐</span><strong>HTML</strong><small>Accessibility checks</small></button>
        <button class="language" data-lang="css" type="button"><span class="icon">🎨</span><strong>CSS</strong><small>Style checks</small></button>
        <button class="language" data-lang="javascript" type="button"><span class="icon">⚡</span><strong>JavaScript</strong><small>Basic patterns</small></button>
        <button class="language" data-lang="php" type="button"><span class="icon">🐘</span><strong>PHP</strong><small>Basic patterns</small></button>
        <button class="language" data-lang="python" type="button"><span class="icon">🐍</span><strong>Python</strong><small>Basic patterns</small></button>
    </div>
</section>

<section class="panel">
    <h2 class="section-title">02. Source Code Editor</h2>
    <p class="description">Paste your source code or upload a file. For HTML analysis, you can also provide its CSS.</p>

    <div class="editor-heading">
        <strong id="editorTitle">HTML Source Code</strong>
        <label class="upload-label" for="fileInput">📁 Upload File</label>
        <input type="file" id="fileInput" accept=".html,.htm,.css,.js,.php,.py">
    </div>

    <div class="editor">
        <div class="editor-bar"><span>● ● ●</span><span id="fileName">index.html</span><span>Source Editor</span></div>
        <textarea id="htmlCode" spellcheck="false" placeholder="Paste your HTML code here..."></textarea>
        <div class="editor-footer"><span id="htmlLines">Lines: 0</span><span id="htmlChars">Characters: 0</span></div>
    </div>

    <div id="cssEditorSection">
        <div class="editor-heading">
            <strong>CSS Source Code (Optional)</strong>
            <label class="upload-label" for="cssFile">📁 Upload CSS</label>
            <input type="file" id="cssFile" accept=".css">
        </div>
        <div class="editor">
            <div class="editor-bar"><span>● ● ●</span><span>style.css</span><span>CSS Editor</span></div>
            <textarea id="cssCode" spellcheck="false" placeholder="Paste CSS code here to enable additional CSS analysis..."></textarea>
            <div class="editor-footer"><span id="cssLines">Lines: 0</span><span id="cssChars">Characters: 0</span></div>
        </div>
    </div>

    <div class="actions">
        <button class="btn primary" id="analyzeBtn" type="button">✦ Analyze Accessibility</button>
        <button class="btn secondary" id="clearBtn" type="button">Clear Code</button>
    </div>
    <div class="notice"><strong>Important:</strong> This tool performs basic static source-code checks in your browser. It does not execute uploaded code or send it to an AI service. Automated checks cannot guarantee complete WCAG compliance; manual testing is still required.</div>
</section>

<section class="panel" id="results">
    <h2 class="section-title">03. Accessibility Analysis Report</h2>
    <p class="description" id="reportInfo"></p>
    <div class="stats">
        <div class="stat"><strong class="score" id="score">0%</strong><span>Accessibility Score</span></div>
        <div class="stat"><strong class="green" id="passed">0</strong><span>Passed Checks</span></div>
        <div class="stat"><strong class="red" id="issues">0</strong><span>Issues Found</span></div>
        <div class="stat"><strong class="orange" id="manual">0</strong><span>Manual Review</span></div>
    </div>
    <div class="progress"><div id="progressBar"></div></div>
    <h3 class="section-title">Detailed Findings</h3>
    <div id="resultList"></div>

    <div id="fixPanel" class="panel fix-panel">
        <h2 class="section-title">🛠 Accessibility Code Fixer</h2>
        <p class="description">Review the original code and suggested correction. The tool does not automatically overwrite your source code.</p>
        <div class="result-item">
            <h3 id="fixTitle">Selected Accessibility Issue</h3>
            <p id="fixDescription"></p>
            <p id="fixReference"></p>
        </div>
        <h3>Original Code / Pattern</h3>
        <textarea id="originalFixCode" readonly></textarea>
        <h3>Suggested Corrected Code</h3>
        <textarea id="correctedFixCode" readonly></textarea>
        <div class="actions">
            <button class="btn primary" id="copyFix" type="button">📋 Copy Corrected Code</button>
            <button class="btn secondary" id="closeFix" type="button">Close Fix Panel</button>
        </div>
        <div class="notice">Review every suggestion before using it. Image descriptions, link purpose and other context-dependent information must be supplied by the developer.</div>
    </div>

    <div class="actions">
        <button class="btn primary" id="downloadBtn" type="button">↓ Download TXT Report</button>
        <button class="btn secondary" id="newBtn" type="button">New Analysis</button>
    </div>
</section>

<footer><?php echo $safePlatformName; ?> — <?php echo $safeTagline; ?><br><br><?php echo $safePlatformDescription; ?></footer>
</div>

<script>
"use strict";

const htmlInput = document.getElementById("htmlCode");
const cssInput = document.getElementById("cssCode");
let currentLanguage = "html";
let report = [];

const fileNames = {
    html: "index.html",
    css: "style.css",
    javascript: "script.js",
    php: "index.php",
    python: "main.py"
};

function updateCounts() {
    const h = htmlInput.value;
    const c = cssInput.value;
    document.getElementById("htmlLines").textContent = "Lines: " + (h ? h.split("\n").length : 0);
    document.getElementById("htmlChars").textContent = "Characters: " + h.length;
    document.getElementById("cssLines").textContent = "Lines: " + (c ? c.split("\n").length : 0);
    document.getElementById("cssChars").textContent = "Characters: " + c.length;
}
htmlInput.addEventListener("input", updateCounts);
cssInput.addEventListener("input", updateCounts);

document.querySelectorAll(".language").forEach(button => {
    button.addEventListener("click", () => {
        document.querySelectorAll(".language").forEach(b => b.classList.remove("active"));
        button.classList.add("active");
        currentLanguage = button.dataset.lang;
        document.getElementById("fileName").textContent = fileNames[currentLanguage];
        document.getElementById("editorTitle").textContent = currentLanguage.toUpperCase() + " Source Code";
        document.getElementById("results").style.display = "none";
        document.getElementById("fixPanel").style.display = "none";
        document.getElementById("fileInput").value = "";
        document.getElementById("cssEditorSection").style.display =
            currentLanguage === "html" ? "block" : "none";
        htmlInput.placeholder = "Paste your " + currentLanguage.toUpperCase() + " code here...";
    });
});

function uploadText(input, callback) {
    input.addEventListener("change", function() {
        const file = this.files[0];
        if (!file) return;
        if (file.size > 1024 * 1024) {
            alert("File must be smaller than 1 MB.");
            this.value = "";
            return;
        }
        const reader = new FileReader();
        reader.onload = e => callback(String(e.target.result), file.name);
        reader.onerror = () => alert("Could not read this file.");
        reader.readAsText(file);
    });
}

uploadText(document.getElementById("fileInput"), (content, name) => {
    htmlInput.value = content;
    document.getElementById("fileName").textContent = name;
    updateCounts();
});
uploadText(document.getElementById("cssFile"), content => {
    cssInput.value = content;
    updateCounts();
});

function add(title, status, description, fix, line, reference, source = "html") {
    report.push({title, status, description, fix, line, reference, source});
}

function findLine(code, pattern) {
    const lines = code.split("\n");
    for (let i = 0; i < lines.length; i++) {
        pattern.lastIndex = 0;
        if (pattern.test(lines[i])) return i + 1;
    }
    return "Not identified";
}

function analyzeHTML(code) {
    const doc = new DOMParser().parseFromString(code, "text/html");
    const images = [...doc.querySelectorAll("img")];
    const missingAlt = images.filter(img => !img.hasAttribute("alt"));

    add("Image alternative text", missingAlt.length ? "issue" : "pass",
        missingAlt.length ? `${missingAlt.length} image(s) are missing alt attributes.` : "All detected images have an alt attribute.",
        'Add descriptive alt text. Use alt="" for decorative images.',
        findLine(code, /<img\b/i), "WCAG 1.1.1 - Non-text Content");

    const title = doc.querySelector("title");
    add("Page title", title && title.textContent.trim() ? "pass" : "issue",
        title && title.textContent.trim() ? "A page title is available." : "A meaningful page title was not detected.",
        "Add <title>My Accessible Website</title> inside the head element.",
        findLine(code, /<head\b/i), "WCAG 2.4.2 - Page Titled");

    const lang = doc.documentElement.getAttribute("lang");
    add("Document language", lang ? "pass" : "issue",
        lang ? "HTML language is specified: " + lang : "HTML language attribute is missing.",
        '<html lang="en"> (use the correct language code for your page).',
        findLine(code, /<html\b/i), "WCAG 3.1.1 - Language of Page");

    const headings = [...doc.querySelectorAll("h1,h2,h3,h4,h5,h6")];
    const h1 = headings.filter(h => h.tagName.toLowerCase() === "h1");
    add("Primary heading", h1.length === 1 ? "pass" : "manual",
        h1.length === 1 ? "One H1 heading was detected." : `${h1.length} H1 headings detected. Review the page heading hierarchy.`,
        "Use a clear page-level heading and maintain a logical heading structure.",
        findLine(code, /<h1\b/i), "WCAG 1.3.1 - Info and Relationships");

    const emptyHeadings = headings.filter(h => !h.textContent.trim());
    add("Empty headings", emptyHeadings.length ? "issue" : "pass",
        emptyHeadings.length ? `${emptyHeadings.length} empty heading(s) found.` : "No empty headings detected.",
        "Give each heading meaningful text or remove the empty heading.",
        findLine(code, /<h[1-6]\b/i), "WCAG 1.3.1 - Info and Relationships");

    const fields = [...doc.querySelectorAll("input,select,textarea")];
    const unlabeled = fields.filter(el => {
        if (["hidden", "submit", "button", "reset", "image"].includes((el.type || "").toLowerCase())) return false;
        return !el.labels?.length && !el.hasAttribute("aria-label") && !el.hasAttribute("aria-labelledby");
    });
    add("Form field labels", unlabeled.length ? "issue" : "pass",
        unlabeled.length ? `${unlabeled.length} form control(s) have no detected accessible label.` : "All detected form controls have accessible labels.",
        'Use <label for="username">Username</label> with a matching input id.',
        findLine(code, /<(input|textarea|select)\b/i), "WCAG 3.3.2 - Labels or Instructions");

    const badButtons = [...doc.querySelectorAll("button")].filter(b =>
        !b.textContent.trim() && !b.getAttribute("aria-label") && !b.getAttribute("title")
    );
    add("Button accessible names", badButtons.length ? "issue" : "pass",
        badButtons.length ? `${badButtons.length} unnamed button(s) found.` : "Detected buttons have accessible names.",
        'Add meaningful visible text or an aria-label describing the button action.',
        findLine(code, /<button\b/i), "WCAG 4.1.2 - Name, Role, Value");

    const badLinks = [...doc.querySelectorAll("a")].filter(a =>
        !a.textContent.trim() && !a.getAttribute("aria-label") && !a.querySelector("img[alt]")
    );
    add("Link accessible names", badLinks.length ? "issue" : "pass",
        badLinks.length ? `${badLinks.length} unnamed link(s) found.` : "Detected links have accessible names.",
        "Use descriptive link text or an appropriate aria-label.",
        findLine(code, /<a\b/i), "WCAG 2.4.4 - Link Purpose");

    const main = doc.querySelector("main,[role='main']");
    add("Main content landmark", main ? "pass" : "manual",
        main ? "A main landmark was detected." : "No main landmark was detected.",
        "Consider placing the primary page content inside a <main> element.",
        findLine(code, /<body\b/i), "WCAG 1.3.1 - Info and Relationships");

    const tables = [...doc.querySelectorAll("table")];
    const badTables = tables.filter(t => !t.querySelector("th"));
    add("Table header structure", badTables.length ? "issue" : "pass",
        badTables.length ? `${badTables.length} table(s) have no detected header cells.` : "No missing table headers detected.",
        "Use <th> for table headers and appropriate scope attributes.",
        findLine(code, /<table\b/i), "WCAG 1.3.1 - Info and Relationships");

    const media = doc.querySelectorAll("audio,video");
    add("Media accessibility", media.length ? "manual" : "pass",
        media.length ? "Audio/video media requires manual caption and transcript review." : "No audio or video elements detected.",
        "Provide captions for video and transcripts where appropriate.",
        findLine(code, /<(audio|video)\b/i), "WCAG 1.2.2 - Captions (Prerecorded)");
}

function analyzeCSS(code) {
    const focus = /:focus-visible|:focus\b/.test(code);
    add("Keyboard focus indicator", focus ? "pass" : "manual",
        focus ? "A focus selector was found. Confirm that the indicator is visible and clear." : "No obvious focus selector detected.",
        ":focus-visible { outline: 3px solid #8f3d50; outline-offset: 3px; }",
        findLine(code, /:focus/i), "WCAG 2.4.7 - Focus Visible", "css");

    const reducedMotion = /prefers-reduced-motion/.test(code);
    add("Reduced motion support", reducedMotion ? "pass" : "manual",
        reducedMotion ? "Reduced-motion media query detected." : "Reduced-motion support was not detected.",
        "@media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }",
        findLine(code, /animation|transition/i), "WCAG 2.3.3 - Animation from Interactions", "css");

    const tiny = [...code.matchAll(/font-size\s*:\s*(\d+(?:\.\d+)?)px/gi)].filter(m => Number(m[1]) < 12);
    add("Very small font sizes", tiny.length ? "manual" : "pass",
        tiny.length ? `${tiny.length} font declaration(s) below 12px found. Review readability.` : "No font declarations below 12px found.",
        "Use readable text sizes and ensure text can be resized to 200%.",
        findLine(code, /font-size\s*:/i), "WCAG 1.4.4 - Resize Text", "css");

    const outlineRemoved = /outline\s*:\s*(none|0)\s*;/i.test(code);
    add("Focus outline removal", outlineRemoved ? "issue" : "pass",
        outlineRemoved ? "A CSS rule removes a focus outline. Check that a visible replacement exists." : "No obvious focus outline removal detected.",
        "Do not remove focus outlines without adding a visible replacement.",
        findLine(code, /outline\s*:\s*(none|0)/i), "WCAG 2.4.7 - Focus Visible", "css");

    analyzeContrast(code);
}

function parseColor(value) {
    value = value.trim().toLowerCase();
    const named = {black:"#000000",white:"#ffffff",red:"#ff0000",green:"#008000",blue:"#0000ff",yellow:"#ffff00",gray:"#808080",grey:"#808080",pink:"#ffc0cb",maroon:"#800000",purple:"#800080",orange:"#ffa500"};
    if (named[value]) value = named[value];
    let m = value.match(/^#([0-9a-f]{3})$/i);
    if (m) value = "#" + [...m[1]].map(c => c + c).join("");
    m = value.match(/^#([0-9a-f]{6})$/i);
    if (m) {
        const n = parseInt(m[1], 16);
        return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
    }
    m = value.match(/^rgba?\(\s*([\d.]+)\s*,\s*([\d.]+)\s*,\s*([\d.]+)/i);
    if (m) return [Number(m[1]), Number(m[2]), Number(m[3])];
    return null;
}

function luminance(rgb) {
    const values = rgb.map(v => {
        v = v / 255;
        return v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * values[0] + 0.7152 * values[1] + 0.0722 * values[2];
}
function contrastRatio(a, b) {
    const l1 = luminance(a), l2 = luminance(b);
    return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
}

function analyzeContrast(code) {
    const rules = [...code.matchAll(/([^{}]+)\{([^{}]+)\}/g)];
    let checked = 0;
    rules.forEach(rule => {
        const selector = rule[1].trim();
        const body = rule[2];
        const fg = body.match(/(?:^|;)\s*color\s*:\s*([^;]+)/i);
        const bg = body.match(/(?:^|;)\s*background(?:-color)?\s*:\s*([^;]+)/i);
        if (!fg || !bg) return;
        const foreground = parseColor(fg[1]);
        const background = parseColor(bg[1]);
        if (!foreground || !background) return;
        const ratio = contrastRatio(foreground, background);
        checked++;
        const line = code.slice(0, rule.index).split("\n").length;
        add("Color contrast: " + selector, ratio < 4.5 ? "issue" : "pass",
            `Calculated contrast ratio: ${ratio.toFixed(2)}:1. ${ratio < 4.5 ? "Below the 4.5:1 normal-text target." : "Meets the 4.5:1 normal-text target for this declared color pair."}`,
            "For normal text, target at least 4.5:1. Test the actual rendered foreground/background pair too.",
            line, "WCAG 1.4.3 - Contrast (Minimum)", "css");
    });
    if (!checked) {
        add("Color contrast analysis", "manual",
            "No simple foreground/background color pairs in the same CSS rule could be calculated.",
            "Test the rendered page. Background inheritance, gradients, opacity and external styles can affect the real contrast.",
            "Not identified", "WCAG 1.4.3 - Contrast (Minimum)", "css");
    }
}

function analyzeBasic(code, language) {
    if (language === "javascript") {
        const keyboard = /keydown|keyup|keypress/i.test(code);
        add("Keyboard event patterns", keyboard ? "manual" : "manual",
            keyboard ? "Keyboard event code was found. Verify that all interactive actions work with a keyboard." : "No keyboard event pattern detected; this does not prove keyboard support is absent.",
            "Ensure custom interactions have keyboard alternatives and visible focus.",
            findLine(code, /keydown|keyup|keypress/i), "WCAG 2.1.1 - Keyboard", "html");
        const naming = /aria-label|aria-labelledby/i.test(code);
        add("Accessible naming patterns", naming ? "manual" : "manual",
            naming ? "ARIA naming attributes were found; verify their values and relationships." : "No ARIA naming pattern detected. Native HTML labels may still be present.",
            "Ensure custom controls expose a meaningful accessible name.",
            findLine(code, /aria-label|aria-labelledby/i), "WCAG 4.1.2 - Name, Role, Value", "html");
    } else if (language === "php") {
        add("Generated HTML review", "manual",
            "PHP can generate HTML. Inspect the rendered page with the HTML analyzer and a screen reader.",
            "Check the generated HTML for page title, language, labels, headings, landmarks and alt text.",
            findLine(code, /echo|print/i), "WCAG review - rendered output", "html");
        add("Output escaping", /htmlspecialchars\s*\(/i.test(code) ? "pass" : "manual",
            /htmlspecialchars\s*\(/i.test(code) ? "htmlspecialchars() was detected. Review each dynamic output context." : "No htmlspecialchars() call detected. This is a security reminder, not an accessibility failure.",
            "Escape dynamic HTML text appropriately, for example with htmlspecialchars().",
            findLine(code, /htmlspecialchars/i), "Security review - not a WCAG criterion", "html");
    } else if (language === "python") {
        add("GUI framework review", "manual",
            "Python GUI framework accessibility requires framework-specific testing.",
            "Review accessibility guidance for the GUI framework used by this project.",
            findLine(code, /tkinter|PyQt|PySide|wxPython|kivy/i), "Framework-specific accessibility testing", "html");
        add("Keyboard support review", "manual",
            "Test every control using keyboard-only navigation.",
            "Provide keyboard alternatives for mouse-driven actions.",
            findLine(code, /bind\s*\(|keyPressEvent|keyboard/i), "Keyboard accessibility review", "html");
    }
}

function runAnalysis() {
    report = [];
    const code = htmlInput.value.trim();
    if (!code) {
        alert("Please paste or upload your source code first.");
        return;
    }
    if (currentLanguage === "html") {
        analyzeHTML(code);
        if (cssInput.value.trim()) analyzeCSS(cssInput.value);
    } else if (currentLanguage === "css") {
        analyzeCSS(code);
    } else {
        analyzeBasic(code, currentLanguage);
    }
    document.getElementById("fixPanel").style.display = "none";
    showResults();
saveAccessibilityReport();
}

function generateFix(item) {
    const code = item.source === "css" ? cssInput.value : htmlInput.value;
    let original = "";
    let corrected = "";
    let description = item.fix;
    const title = item.title.toLowerCase();

    if (title.includes("image alternative")) {
        const match = code.match(/<img\b[^>]*>/i);
        if (match) {
            original = match[0];
            corrected = /\balt\s*=/.test(original) ? original : original.replace(/<img\b/i, '<img alt="Describe the image"');
            description = "Add a meaningful description of the image. Use alt=\"\" only when the image is decorative.";
        }
    } else if (title.includes("document language")) {
        const match = code.match(/<html\b[^>]*>/i);
        if (match) {
            original = match[0];
            corrected = /\blang\s*=/.test(original) ? original.replace(/\blang\s*=\s*["'][^"']*["']/i, 'lang="en"') : original.replace(/<html\b/i, '<html lang="en"');
            description = "This example sets English as the page language. Change en if your page uses another language.";
        }
    } else if (title.includes("page title")) {
        const match = code.match(/<head\b[^>]*>/i);
        if (match) {
            original = match[0];
            corrected = original + "\n    <title>My Accessible Website</title>";
            description = "Add a meaningful page title inside the head element.";
        }
    } else if (title.includes("form field labels")) {
        const match = code.match(/<input\b[^>]*>/i);
        if (match) {
            original = match[0];
            const idMatch = original.match(/\bid\s*=\s*["']([^"']+)["']/i);
            const id = idMatch ? idMatch[1] : "accessibleField";
            const placeholderMatch = original.match(/\bplaceholder\s*=\s*["']([^"']+)["']/i);
            const labelText = placeholderMatch ? placeholderMatch[1] : "Enter information";
            const inputWithId = idMatch ? original : original.replace(/<input\b/i, '<input id="' + id + '"');
            corrected = '<label for="' + id + '">' + labelText + '</label>\n' + inputWithId;
            description = "Review the suggested label text and make sure the input ID is unique.";
        }
    } else if (title.includes("button accessible names")) {
        const match = code.match(/<button\b[^>]*>/i);
        if (match) {
            original = match[0];
            corrected = original.replace(/<button\b/i, '<button aria-label="Describe button action"');
            description = "Replace the example accessible name with the button's actual purpose.";
        }
    } else if (title.includes("link accessible names")) {
        const match = code.match(/<a\b[^>]*>/i);
        if (match) {
            original = match[0];
            corrected = original.replace(/<a\b/i, '<a aria-label="Describe link destination"');
            description = "Replace the example accessible name with a meaningful description of the link destination.";
        }
    } else if (title.includes("main content landmark")) {
        const match = code.match(/<body\b[^>]*>/i);
        if (match) {
            original = match[0];
            corrected = original + "\n<main>\n    <!-- Move your primary page content inside this element -->\n</main>";
            description = "This is a template only. Move the actual main page content inside the main element.";
        }
    } else if (title.includes("focus outline removal")) {
        const match = code.match(/outline\s*:\s*(none|0)\s*;/i);
        if (match) {
            original = match[0];
            corrected = "outline: 3px solid #8f3d50;\noutline-offset: 3px;";
            description = "Replace the removed outline with a visible focus indicator and test its contrast.";
        }
    } else if (title.includes("very small font")) {
        const match = code.match(/font-size\s*:\s*(\d+(?:\.\d+)?)px/i);
        if (match) {
            original = match[0];
            corrected = "font-size: 16px;";
            description = "16px is an example readable size. Choose a suitable size and test text resizing.";
        }
    } else if (title.includes("reduced motion")) {
        original = "No reduced-motion rule detected.";
        corrected = "@media (prefers-reduced-motion: reduce) {\n  *, *::before, *::after {\n    animation-duration: 0.01ms !important;\n    animation-iteration-count: 1 !important;\n    transition-duration: 0.01ms !important;\n    scroll-behavior: auto !important;\n  }\n}";
        description = "This CSS example reduces motion for users who request reduced motion.";
    } else if (title.includes("keyboard focus")) {
        original = "No clear focus selector detected.";
        corrected = ":focus-visible {\n  outline: 3px solid #8f3d50;\n  outline-offset: 3px;\n}";
    } else if (title.includes("color contrast")) {
        original = "Foreground/background color pair shown in the finding.";
        corrected = "Choose a foreground/background pair with a contrast ratio of at least 4.5:1 for normal text. Re-test the rendered page.";
        description = "A safe universal replacement cannot be selected without knowing the design and actual rendered colors.";
    }
    return {original, corrected, description};
}

function openFix(index) {
    const item = report[index];
    if (!item) return;
    const fix = generateFix(item);
    document.getElementById("fixTitle").textContent = item.title;
    document.getElementById("fixDescription").textContent = fix.description;
    document.getElementById("fixReference").textContent = "WCAG / Review reference: " + item.reference;
    document.getElementById("originalFixCode").value = fix.original || "No single source-code pattern could be isolated automatically.";
    document.getElementById("correctedFixCode").value = fix.corrected || item.fix;
    const panel = document.getElementById("fixPanel");
    panel.style.display = "block";
    panel.scrollIntoView({behavior: "smooth", block: "start"});
}

async function copyText(text) {
    try {
        await navigator.clipboard.writeText(text);
    } catch (error) {
        const temp = document.createElement("textarea");
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand("copy");
        temp.remove();
    }
}

document.getElementById("copyFix").addEventListener("click", async () => {
    await copyText(document.getElementById("correctedFixCode").value);
    alert("Suggested code copied. Review it before using.");
});
document.getElementById("closeFix").addEventListener("click", () => {
    document.getElementById("fixPanel").style.display = "none";
});
async function saveAccessibilityReport() {

    try {

        const response = await fetch(
            "save-accessibility-report.php",
            {
                method: "POST",

                headers: {
                    "Content-Type": "application/json"
                },

                body: JSON.stringify({
                    language: currentLanguage,
                    findings: report
                })
            }
        );

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || "Report could not be saved."
            );
        }

        alert(
            "Accessibility report saved successfully! " +
            "Scan ID: " + result.scan_id
        );

    } catch (error) {

        alert(
            "Report saving failed: " + error.message
        );

    }
}
function showResults() {
    const passed = report.filter(r => r.status === "pass").length;
    const issues = report.filter(r => r.status === "issue").length;
    const manual = report.filter(r => r.status === "manual").length;
    const score = passed + issues ? Math.round(passed / (passed + issues) * 100) : 0;

    document.getElementById("score").textContent = score + "%";
    document.getElementById("passed").textContent = passed;
    document.getElementById("issues").textContent = issues;
    document.getElementById("manual").textContent = manual;
    document.getElementById("reportInfo").textContent =
        currentLanguage.toUpperCase() + " analysis completed. Review the findings and suggested fixes. Manual checks are not included in the score.";
    document.getElementById("progressBar").style.width = score + "%";

    const list = document.getElementById("resultList");
    list.replaceChildren();

    report.forEach((item, index) => {
        const card = document.createElement("div");
        card.className = "result-item";

        const heading = document.createElement("div");
        heading.className = "result-head";

        const title = document.createElement("strong");
        title.textContent = item.title;

        const badge = document.createElement("span");
        badge.className = "badge " + item.status;
        badge.textContent = item.status === "manual" ? "MANUAL REVIEW" : item.status.toUpperCase();
        heading.append(title, badge);

        const description = document.createElement("p");
        description.textContent = item.description;
        const line = document.createElement("p");
        line.textContent = "Source line: " + item.line;
        const fix = document.createElement("p");
        fix.textContent = "Suggested action: " + item.fix;
        const reference = document.createElement("p");
        reference.textContent = "Reference: " + item.reference;
        card.append(heading, description, line, fix, reference);

        if (item.status !== "pass") {
            const button = document.createElement("button");
            button.type = "button";
            button.className = "view-fix-btn";
            button.textContent = "🛠 View Suggested Fix";
            button.addEventListener("click", () => openFix(index));
            card.appendChild(button);
        }
        list.appendChild(card);
    });

    document.getElementById("results").style.display = "block";
    document.getElementById("results").scrollIntoView({behavior: "smooth"});
}

document.getElementById("analyzeBtn").addEventListener("click", runAnalysis);

document.getElementById("clearBtn").addEventListener("click", () => {
    htmlInput.value = "";
    cssInput.value = "";
    document.getElementById("fileInput").value = "";
    document.getElementById("cssFile").value = "";
    document.getElementById("fileName").textContent = fileNames[currentLanguage];
    document.getElementById("results").style.display = "none";
    document.getElementById("fixPanel").style.display = "none";
    report = [];
    updateCounts();
});

document.getElementById("newBtn").addEventListener("click", () => {
    document.getElementById("results").style.display = "none";
    document.getElementById("fixPanel").style.display = "none";
    htmlInput.focus();
});

document.getElementById("downloadBtn").addEventListener("click", () => {
    let textReport = "ACCESSABLE - ACCESSIBILITY LAB REPORT\n";
    textReport += "=====================================\n\n";
    textReport += "Language: " + currentLanguage.toUpperCase() + "\n";
    textReport += "Date: " + new Date().toLocaleString() + "\n\n";
    report.forEach((item, index) => {
        textReport += (index + 1) + ". " + item.title + "\n";
        textReport += "Status: " + item.status + "\n";
        textReport += "Description: " + item.description + "\n";
        textReport += "Source line: " + item.line + "\n";
        textReport += "Suggested action: " + item.fix + "\n";
        textReport += "Reference: " + item.reference + "\n\n";
    });
    textReport += "Note: Static source analysis is not a complete WCAG conformance assessment.";
    const blob = new Blob([textReport], {type: "text/plain;charset=utf-8"});
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = "AccessAble-Accessibility-Report.txt";
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
});

const themeToggle = document.getElementById("themeToggle");
function applyTheme() {
    const dark = localStorage.getItem("accessable-dashboard-theme") === "dark";
    document.body.classList.toggle("dark", dark);
    themeToggle.textContent = dark ? "☀️ Light Mode" : "🌙 Dark Mode";
}
themeToggle.addEventListener("click", () => {
    const dark = !document.body.classList.contains("dark");
    localStorage.setItem("accessable-dashboard-theme", dark ? "dark" : "light");
    applyTheme();
});
applyTheme();

const wallpapers = [
    "https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=1800",
    "https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=1800",
    "https://images.unsplash.com/photo-1516321497487-e288fb19713f?w=1800",
    "https://images.unsplash.com/photo-1521737711867-e3b97375f902?w=1800"
];
let wallpaperIndex = 0;
function changeWallpaper() {
    document.getElementById("wallpaper").style.backgroundImage = 'url("' + wallpapers[wallpaperIndex] + '")';
    wallpaperIndex = (wallpaperIndex + 1) % wallpapers.length;
}
changeWallpaper();
setInterval(changeWallpaper, 6000);

const cursorDot = document.getElementById("cursorDot");
const cursorRing = document.getElementById("cursorRing");
if (window.matchMedia("(hover:hover) and (pointer:fine)").matches) {
    document.body.classList.add("custom-cursor");
    let mouseX = 0, mouseY = 0, ringX = 0, ringY = 0;
    document.addEventListener("mousemove", e => {
        mouseX = e.clientX;
        mouseY = e.clientY;
        cursorDot.style.left = mouseX + "px";
        cursorDot.style.top = mouseY + "px";
    });
    function animateCursor() {
        ringX += (mouseX - ringX) * 0.18;
        ringY += (mouseY - ringY) * 0.18;
        cursorRing.style.left = ringX + "px";
        cursorRing.style.top = ringY + "px";
        requestAnimationFrame(animateCursor);
    }
    animateCursor();
    document.querySelectorAll("button,a,label").forEach(element => {
        element.addEventListener("mouseenter", () => cursorRing.classList.add("active"));
        element.addEventListener("mouseleave", () => cursorRing.classList.remove("active"));
    });
}
updateCounts();
</script>
</body>
</html>
