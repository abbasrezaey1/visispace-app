<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/0.5.0-beta4/html2canvas.min.js"></script>
<style type="text/css">
.truncate {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 21%;
     text-transform:uppercase;
}
#top_form {
	position: fixed;
	top:0;
	left:0;
	width: 100%;
	font-family: Arial, sans-serif;
	font-weight:bold;
	margin:0;
	font-size:13px;
	z-index: 2100000000;
	-moz-user-select: none; 
	-khtml-user-select: none; 
	-webkit-user-select: none; 
	-o-user-select: none; 
	
	border-bottom:1px solid #151515;
background-color:white;
	
	height:50px;
	line-height:50px;
}
.vs-spacer {
    height: 50px;
}
.vs-btn {
    border: 1px solid rgba(0,0,0,0.14);
    background: #f3f4ff;
    color: #384778;
    border-radius: 999px;
    padding: 7px 10px;
    cursor: pointer;
    font-weight: 700;
}
.vs-btn:hover { background: #e9eaff; }

#vs-menu-btn {
    background: transparent;
    border: 0;
    padding: 0;
    cursor: pointer;
    height: 32px;
    display: inline-flex;
    align-items: center;
}
#vs-menu-btn img { height: 27px; }

#vs-menu {
    position: fixed;
    top: 50px;
    right: 10px;
    width: 320px;
    z-index: 2100000001;
    background: rgba(255, 255, 255, 0.98);
    border: 1px solid rgba(0,0,0,0.12);
    border-radius: 12px;
    box-shadow: 0 12px 30px rgba(0,0,0,0.12);
    font-family: Arial, sans-serif;
    font-size: 13px;
    line-height: 1.2;
    display: block;
    transform-origin: top right;
    transform: translateY(-8px) scale(0.98);
    opacity: 0;
    pointer-events: none;
    transition: transform 180ms ease, opacity 180ms ease;
}
#vs-menu.vs-open {
    transform: translateY(0) scale(1);
    opacity: 1;
    pointer-events: auto;
}
#vs-menu .vs-menu-header {
    padding: 10px 12px;
    border-bottom: 1px solid rgba(0,0,0,0.08);
    font-weight: 700;
}
#vs-menu .vs-menu-body { padding: 10px 12px; }
#vs-menu .vs-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 8px 0;
    border-bottom: 1px dashed rgba(0,0,0,0.08);
}
#vs-menu .vs-row:last-child { border-bottom: 0; }
#vs-menu .vs-row .vs-label { font-weight: 600; }
#vs-menu .vs-row .vs-sub { font-size: 11px; opacity: 0.7; margin-top: 2px; font-weight: 400; }
#vs-menu .vs-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    justify-content: flex-end;
    padding-top: 8px;
}

#vs-source-panel {
    position: fixed;
    left: 10px;
    right: 10px;
    bottom: 10px;
    height: 42vh;
    z-index: 2100000001;
    background: rgba(20, 20, 24, 0.96);
    color: #fff;
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.12);
    box-shadow: 0 12px 30px rgba(0,0,0,0.35);
    display: block;
    overflow: hidden;
    transform: translateY(calc(42vh + 20px));
    opacity: 0;
    pointer-events: none;
    transition: transform 220ms ease, opacity 220ms ease;
}
#vs-source-panel.vs-open {
    transform: translateY(0);
    opacity: 1;
    pointer-events: auto;
}
#vs-source-panel .vs-source-header {
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 12px;
    font-family: Arial, sans-serif;
    font-weight: 800;
}
#vs-source-panel pre {
    margin: 0;
    padding: 12px;
    height: calc(42vh - 42px);
    overflow: auto;
    white-space: pre;
    font-size: 12px;
}

#vs-heatmap-layer {
    position: fixed;
    inset: 0;
    z-index: 2100000001;
    pointer-events: none;
    display: none;
}
#vs-heatmap-layer.vs-open { display: block; }
.vs-heatmap-marker {
    position: absolute;
    transform: translate(-50%, -50%);
    opacity: 0.62;
    background-repeat: no-repeat;
    background-size: contain;
    background-position: center;
    filter: drop-shadow(0 6px 14px rgba(0,0,0,0.22));
}
.dropdown {
      position: relative;
      display: inline-block;
      width:94px;
      transition: opacity 1s; 
    }

    /* Style for the button that opens the dropdown */
    .dropdown-btn {
      background-color: #4CAF50;
      color: white;
      padding: 4px;
      border: none;
      cursor: pointer;
    }

    /* Style for the dropdown content */
    .dropdown-content {
      display: none;
      position: absolute;
      font-size:10px;
      background-color: #f9f9f9;
      box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
      z-index: 1;
    }

    /* Style for individual dropdown items */
    .dropdown-content a {
      color: black;
      padding: 0px 6px;
      text-decoration: none;
      display: block;
    }

    /* Change color on hover */
    .dropdown-content a:hover {
      background-color: #f1f1f1;
    }

    /* Show the dropdown content when the button is hovered */
    .dropdown:hover .dropdown-content {
      display: block;
    }
#top_form input[name=url] {
	width: 550px;
	height: 20px;
	padding: 5px;
	font: 13px "Helvetica Neue",Helvetica,Arial,sans-serif;
	border: 0px none;
}

</style>

<script>
var url_text_selected = false;

function smart_select(ele){

	ele.onblur = function(){
		url_text_selected = false;
	};
	
	ele.onclick = function(){
		if(url_text_selected == false){
			this.focus();
			this.select();
			url_text_selected = true;
		}
	};
}
</script> 
<div id="top_form">
 

    <div style="width:100%; margin:0 auto; display:flex; align-items:center; justify-content:space-around">
       
       
        <a href="index.php" style="height:35px"><img src="./img/logo.svg" style="height:35px"></a>
        <?php echo '<span class="truncate">Title: '.($title ? $title :'Empty').'</span> | <span class="truncate">Keywords: '.($keywords ? $keywords : 'Empty').'</span> | <span class="truncate">Description: '.($description ? $description : 'Empty'). '</span> | <span class="truncate">URL: '.$url.'</span><div class="dropdown"> <img src="./img/screen.png" style="height:27px">   
        <div class="dropdown-content">
          <a href="#">iPhone SE</a>
          <a href="#">Sumsung XR</a>
          <a href="#">Chrome Desktop</a>
          <a href="#">Mozila Desktop</a>
        </div> 
        </div>
        <button id="vs-menu-btn" title="Tools">
            <img src="./img/hamburger.png" alt="Menu">
        </button>' ?>
           </div>
	
</div>
<div class="vs-spacer" aria-hidden="true"></div>

<div id="vs-menu" role="dialog" aria-label="VisiSpace tools">
    <div class="vs-menu-header">Tools</div>
    <div class="vs-menu-body">
        <div class="vs-row">
            <div>
                <div class="vs-label">Heatmap overlay</div>
                <div class="vs-sub">Adds visual markers on links/buttons</div>
            </div>
            <label>
                <input type="checkbox" id="vs-toggle-heatmap">
            </label>
        </div>
        <div class="vs-row">
            <div>
                <div class="vs-label">Page source panel</div>
                <div class="vs-sub">Shows current HTML (safe, copy/download)</div>
            </div>
            <label>
                <input type="checkbox" id="vs-toggle-source">
            </label>
        </div>
        <div class="vs-actions">
            <button class="vs-btn" id="vs-capture">Capture</button>
            <button class="vs-btn" id="vs-close-menu">Close</button>
        </div>
    </div>
</div>

<div id="vs-source-panel" aria-label="Page source panel">
    <div class="vs-source-header">
        <div id="vs-source-title">Page source</div>
        <div style="display:flex; gap:8px; align-items:center;">
            <button class="vs-btn" id="vs-copy-source" style="background:#2b2c36;color:#fff;border-color:rgba(255,255,255,0.2)">Copy</button>
            <button class="vs-btn" id="vs-download-source" style="background:#2b2c36;color:#fff;border-color:rgba(255,255,255,0.2)">Download</button>
            <button class="vs-btn" id="vs-close-source" style="background:#2b2c36;color:#fff;border-color:rgba(255,255,255,0.2)">Close</button>
        </div>
    </div>
    <pre id="vs-source-pre"></pre>
</div>

<div id="vs-heatmap-layer" aria-hidden="true"></div>

<script type="application/json" id="vs-meta"><?php
echo json_encode([
    'title' => $title ?? '',
    'keywords' => $keywords ?? '',
    'description' => $description ?? '',
    'url' => $url ?? '',
], JSON_UNESCAPED_SLASHES);
?></script>

<script type="text/javascript">

document.addEventListener('DOMContentLoaded', function () {
    var menuBtn = document.getElementById('vs-menu-btn');
    var menu = document.getElementById('vs-menu');
    var closeMenu = document.getElementById('vs-close-menu');
    var captureBtn = document.getElementById('vs-capture');
    var toggleHeatmap = document.getElementById('vs-toggle-heatmap');
    var toggleSource = document.getElementById('vs-toggle-source');

    var sourcePanel = document.getElementById('vs-source-panel');
    var sourcePre = document.getElementById('vs-source-pre');
    var closeSource = document.getElementById('vs-close-source');
    var copySource = document.getElementById('vs-copy-source');
    var downloadSource = document.getElementById('vs-download-source');
    var sourceTitle = document.getElementById('vs-source-title');

    var heatmapLayer = document.getElementById('vs-heatmap-layer');

    function openMenu(open) {
        if (!menu) return;
        if (open) menu.classList.add('vs-open');
        else menu.classList.remove('vs-open');
    }

    if (menuBtn) menuBtn.addEventListener('click', function () {
        openMenu(!menu.classList.contains('vs-open'));
    });
    if (closeMenu) closeMenu.addEventListener('click', function () { openMenu(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            openMenu(false);
            if (sourcePanel) sourcePanel.classList.remove('vs-open');
            if (toggleSource) toggleSource.checked = false;
        }
    });
    document.addEventListener('click', function (e) {
        if (!menu || !menuBtn) return;
        if (!menu.classList.contains('vs-open')) return;
        if (menu.contains(e.target) || menuBtn.contains(e.target)) return;
        openMenu(false);
    });

    // Capture
    if (captureBtn && typeof html2canvas === 'function') {
        captureBtn.addEventListener('click', function () {
            openMenu(false);
            html2canvas(document.body).then(function (canvas) {
                var link = document.createElement('a');
                link.href = canvas.toDataURL('image/png');
                link.download = 'screenshot.png';
                link.click();
            });
        });
    }

    // Source panel (real current HTML, truncated to keep it fast)
    function getCurrentHtml() {
        try {
            var html = document.documentElement ? document.documentElement.outerHTML : '';
            if (!html) return '';
            var max = 200000; // ~200KB
            if (html.length > max) {
                return html.slice(0, max) + '\n\n<!-- TRUNCATED: ' + (html.length - max) + ' more chars -->\n';
            }
            return html;
        } catch (_) {
            return '';
        }
    }
    function openSource(open) {
        if (!sourcePanel) return;
        if (open) {
            sourcePanel.classList.add('vs-open');
            if (sourceTitle) sourceTitle.textContent = 'Page source (current HTML)';
            if (sourcePre) sourcePre.textContent = getCurrentHtml() || 'Unable to read HTML.';
        } else {
            sourcePanel.classList.remove('vs-open');
        }
    }
    if (toggleSource) toggleSource.addEventListener('change', function () {
        openSource(!!toggleSource.checked);
        openMenu(false);
    });
    if (closeSource) closeSource.addEventListener('click', function () {
        openSource(false);
        if (toggleSource) toggleSource.checked = false;
    });
    if (copySource) copySource.addEventListener('click', async function () {
        if (!sourcePre) return;
        try {
            await navigator.clipboard.writeText(sourcePre.textContent || '');
            copySource.textContent = 'Copied';
            setTimeout(function () { copySource.textContent = 'Copy'; }, 900);
        } catch (_) {
            // fallback
            var ta = document.createElement('textarea');
            ta.value = sourcePre.textContent || '';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); } catch (_) {}
            ta.remove();
        }
    });
    if (downloadSource) downloadSource.addEventListener('click', function () {
        if (!sourcePre) return;
        var blob = new Blob([sourcePre.textContent || ''], { type: 'text/html;charset=utf-8' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'page-source.html';
        a.click();
        setTimeout(function () { URL.revokeObjectURL(url); }, 2000);
    });

    // Heatmap overlay layer (robust: doesn't depend on page element layout)
    var heatmapEnabled = false;
    var heatmapEls = [];
    var heatmapRaf = 0;

    function isEligible(el) {
        if (!el) return false;
        if (el.closest('#top_form') || el.closest('#vs-menu') || el.closest('#vs-source-panel')) return false;
        var rect = el.getBoundingClientRect();
        if (!rect || rect.width < 18 || rect.height < 10) return false;
        if (rect.bottom < 0 || rect.right < 0 || rect.top > window.innerHeight || rect.left > window.innerWidth) return false;
        return true;
    }

    function collectTargets() {
        var nodes = Array.prototype.slice.call(document.querySelectorAll('a, button, input[type="button"], input[type="submit"]'));
        return nodes.filter(isEligible);
    }

    function renderHeatmap() {
        heatmapRaf = 0;
        if (!heatmapEnabled || !heatmapLayer) return;
        heatmapLayer.innerHTML = '';
        heatmapEls = collectTargets();
        heatmapEls.forEach(function (el) {
            var r = el.getBoundingClientRect();
            var marker = document.createElement('div');
            marker.className = 'vs-heatmap-marker';
            // Make it feel like the first version: big and obvious.
            var size = 70 + Math.floor(Math.random() * 120);
            marker.style.width = size + 'px';
            marker.style.height = size + 'px';
            marker.style.left = (r.left + r.width / 2) + 'px';
            marker.style.top = (r.top + r.height / 2) + 'px';
            marker.style.backgroundImage = 'url("img/heat-' + (1 + Math.floor(Math.random() * 7)) + '.png")';
            heatmapLayer.appendChild(marker);
        });
    }

    function scheduleHeatmapRender() {
        if (!heatmapEnabled) return;
        if (heatmapRaf) return;
        heatmapRaf = requestAnimationFrame(renderHeatmap);
    }

    function setHeatmap(enabled) {
        heatmapEnabled = !!enabled;
        if (!heatmapLayer) return;
        if (heatmapEnabled) {
            heatmapLayer.classList.add('vs-open');
            renderHeatmap();
        } else {
            heatmapLayer.classList.remove('vs-open');
            heatmapLayer.innerHTML = '';
        }
    }

    window.addEventListener('scroll', scheduleHeatmapRender, { passive: true });
    window.addEventListener('resize', scheduleHeatmapRender, { passive: true });
    var mo = new MutationObserver(function () { scheduleHeatmapRender(); });
    try { mo.observe(document.documentElement, { childList: true, subtree: true, attributes: true }); } catch (_) {}
    if (toggleHeatmap) toggleHeatmap.addEventListener('change', function () {
        setHeatmap(!!toggleHeatmap.checked);
        openMenu(false);
    });
});
</script>

