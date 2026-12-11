<?php
    include 'staffcommon.php';
    requireStaff('gatekeeper');
    $dbc = staffDB();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tic'])) {
        header('Content-Type: application/json');
        if (!csrfVerify()) {
            http_response_code(403);
            echo json_encode(array('ok' => false, 'msg' => 'Session expired. Reload page.', 'code' => '', 'type' => '', 'time' => date('g:i A'), 'entered' => todayEnteredCount($dbc)));
            exit;
        }
        echo json_encode(checkTicket($dbc, $_POST['tic']));
        exit;
    }

    $in = todayEnteredCount($dbc);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Gate scanner</title><meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}body{margin:0;background:#eee;font-family:'DM Sans',Arial,sans-serif;color:#234}
.ph{max-width:375px;min-height:100vh;margin:0 auto;background:#fff;display:flex;flex-direction:column}
.hd{background:#4a7294;color:#fff;padding:10px 12px;display:flex;justify-content:space-between;align-items:flex-start}
.hd .left{display:flex;flex-direction:column;gap:6px}.hd .bk{color:#fff;text-decoration:none;font-size:13px;opacity:.92;display:inline-flex;align-items:center;gap:4px}
.hd b{font-size:22px}.hd .n{text-align:right;font-size:20px;font-weight:700;line-height:1.1}.hd .n span{display:block;font-size:40px}
.cam{background:#0d3f66;height:318px;position:relative;overflow:hidden;color:#fff;text-align:center}.cam video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.cam i{position:absolute;width:56px;height:56px;border:0 solid #eee}.cam .a{left:70px;top:55px;border-width:6px 0 0 6px}.cam .b{right:70px;top:55px;border-width:6px 6px 0 0}.cam .c{left:70px;bottom:52px;border-width:0 0 6px 6px}.cam .d{right:70px;bottom:52px;border-width:0 6px 6px 0}
#msg{position:absolute;left:0;right:0;bottom:12px;font-size:14px;padding:4px}
.row{display:flex;gap:10px;padding:16px 18px 6px}.row input{flex:1;min-width:0;padding:10px;border:1.5px solid #333;border-radius:6px;font:inherit;font-size:14px}.row button{background:#4a7294;color:#fff;border:0;border-radius:20px;padding:0 20px;font:inherit;cursor:pointer}
h4{color:#4a7294;margin:14px 18px 6px;font-size:14px}ul{list-style:none;margin:0;padding:0 18px}
li{display:flex;justify-content:space-between;align-items:center;padding:8px 0}li b{font-weight:400;font-size:20px;display:block;color:#000}li small{color:#777;font-size:14px}
.pill{border-radius:20px;padding:5px 0;width:105px;text-align:center;font-size:14px;background:#f9d0d0;color:#e0102f}.pill.ok{background:#c5e5c0;color:#1a9a3a}
.out{margin:auto 14px 14px auto;color:#e0102f;line-height:0}
dialog{border:0;border-radius:16px;padding:22px 24px;width:300px;max-width:90vw;text-align:center;box-shadow:0 12px 32px rgba(0,0,0,.22)}
dialog::backdrop{background:rgba(0,0,0,.4)}dialog b{display:block;font-size:20px;color:#e0102f;margin:8px 0 6px}dialog p{margin:0 0 16px;font-size:14px;color:#444}
dialog button{display:block;width:100%;border:0;border-radius:20px;padding:10px;font:inherit;font-weight:700;cursor:pointer}
dialog .red{background:#e0102f;color:#fff;margin-bottom:8px}dialog .grey{background:#e5e7eb;color:#222}
</style></head><body><div class="ph">
<div class="hd"><div class="left"><a class="bk" href="scanticket.php">&larr; Back to scans</a><b>Gate scanner</b></div><div class="n"><span id="cnt"><?=$in;?></span>Entered today</div></div>
<div class="cam"><video id="v" playsinline muted></video><i class="a"></i><i class="b"></i><i class="c"></i><i class="d"></i><div id="msg">Scan the visitor’s QR code</div></div>
<form class="row" onsubmit="check(tic.value);tic.value='';return false"><input id="tic" placeholder="QR not working? Type ticket ID" autocomplete="off"><button>CHECK</button></form>
<h4>Recent scans</h4><ul id="list">
<?php foreach (scans($dbc, 6) as $x) { print '<li><div><b>' . h(fid('TIC', $x['TIC_ID'])) . '</b><small>' . h($x['TIC_TYPE']) . ' &nbsp;' . h(date('g:i A', strtotime($x['ENT_DATETIME']))) . '</small></div><span class="pill ' . ($x['ENT_STATUS'] === 'Entered' ? 'ok">Valid' : '">Invalid') . '</span></li>'; } ?>
</ul>
<a class="out" href="#" aria-label="Log out" onclick="outBox.showModal();return false"><?=icon('out', 36);?></a></div>
<dialog id="outBox"><b>Log Out</b><p>Are you sure you want to log out?</p><form action="logout.php"><button class="red">Log Out</button></form><button type="button" class="grey" onclick="outBox.close()">Cancel</button></dialog>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jsQR/1.4.0/jsQR.min.js"></script>
<script>
var CSRF = <?=json_encode(csrfToken());?>;
var busy = false, last = '', lastT = 0, cv = document.createElement('canvas'), idle = msg.textContent;
function check(code) {
    code = code.trim(); if (!code || busy) { return; } busy = true;
    fetch('scanner.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'tic=' + encodeURIComponent(code) + '&csrf_token=' + encodeURIComponent(CSRF)
    })
    .then(function (r) { return r.json(); }).then(function (r) {
        msg.textContent = (r.code ? r.code + ' - ' : '') + r.msg;
        msg.style.background = r.ok ? '#1a9a3a' : '#e0102f';
        if (typeof r.entered === 'number') { cnt.textContent = r.entered; }
        else if (r.ok) { cnt.textContent = +cnt.textContent + 1; }
        if (r.code) {
            var li = document.createElement('li'), d = document.createElement('div'), b = document.createElement('b'), s = document.createElement('small'), p = document.createElement('span');
            b.textContent = r.code; s.textContent = r.type + '  ' + r.time; p.className = 'pill' + (r.ok ? ' ok' : ''); p.textContent = r.ok ? 'Valid' : 'Invalid';
            d.appendChild(b); d.appendChild(s); li.appendChild(d); li.appendChild(p); list.insertBefore(li, list.firstChild);
        }
        setTimeout(function () { msg.textContent = idle; msg.style.background = ''; }, 3500);
    }).catch(function () { msg.textContent = 'Could not check. Try again.'; }).then(function () { busy = false; });
}
function tick() {
    if (v.readyState === v.HAVE_ENOUGH_DATA && !busy) {
        cv.width = v.videoWidth; cv.height = v.videoHeight; var x = cv.getContext('2d'); x.drawImage(v, 0, 0);
        var q = jsQR(x.getImageData(0, 0, cv.width, cv.height).data, cv.width, cv.height);
        if (q && q.data && (q.data !== last || Date.now() - lastT > 4000)) { last = q.data; lastT = Date.now(); check(q.data); }
    }
    requestAnimationFrame(tick);
}
if (navigator.mediaDevices) { navigator.mediaDevices.getUserMedia({video: {facingMode: 'environment'}}).then(function (s) { v.srcObject = s; v.play(); tick(); }).catch(function () { msg.textContent = 'Camera not available. Type the ticket ID below.'; }); }
</script></body></html>