<?php
    include 'functions.php'; requireAdmin(); $dbc = connectDB();
    $tab  = (string)($_GET['tab'] ?? 'sales');
    if (!in_array($tab, array('sales', 'payment', 'visitor'), true)) { $tab = 'sales'; }
    $from = (string)($_GET['from'] ?? '');
    $to   = (string)($_GET['to'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $from = date('Y-m-01'); }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   { $to   = date('Y-m-t'); }
    $type  = trim((string)($_GET['type'] ?? ''));
    $promo = (int)($_GET['promo'] ?? 0);

    $extraSql = '';
    $params   = array($from, $to);
    $pTypes   = 'ss';
    if ($type !== '') {
        $extraSql .= ' AND t.TIC_TYPE = ?';
        $params[]  = $type;
        $pTypes   .= 's';
    }
    if ($promo > 0) {
        $extraSql .= ' AND t.PRM_ID = ?';
        $params[]  = $promo;
        $pTypes   .= 'i';
    }

    if ($tab === 'sales')
    {
        $head = array('Date', 'Ticket type', 'Quantity', 'Gross (RM)', 'Discount (RM)', 'Net (RM)');
        $g    = 'CASE WHEN IFNULL(m.PRM_DISCOUNT_PCENT, 0) >= 100 THEN t.TIC_PRICE ELSE t.TIC_PRICE / (1 - IFNULL(m.PRM_DISCOUNT_PCENT, 0) / 100) END';
        $sql  = "SELECT p.PAY_DATE, t.TIC_TYPE, COUNT(*), SUM($g), SUM(($g) - t.TIC_PRICE), SUM(t.TIC_PRICE)
                 FROM ticket t
                 JOIN payment p ON t.PAY_ID = p.PAY_ID
                 LEFT JOIN promotion m ON t.PRM_ID = m.PRM_ID
                 WHERE t.TIC_STATUS <> 'Cancelled' AND p.PAY_DATE BETWEEN ? AND ? $extraSql
                 GROUP BY p.PAY_DATE, t.TIC_TYPE
                 ORDER BY p.PAY_DATE, t.TIC_TYPE";
        $names = array('Net sales (RM)', 'Share by net sales', 'Sales by day and ticket type');
    }
    elseif ($tab === 'payment')
    {
        $head = array('Date', 'Method', 'Transactions', 'Tickets', 'Amount (RM)');
        $sql  = "SELECT p.PAY_DATE, p.PAY_METHOD, COUNT(DISTINCT p.PAY_ID), COUNT(*), SUM(t.TIC_PRICE)
                 FROM payment p
                 JOIN ticket t ON t.PAY_ID = p.PAY_ID
                 WHERE t.TIC_STATUS <> 'Cancelled' AND p.PAY_DATE BETWEEN ? AND ? $extraSql
                 GROUP BY p.PAY_DATE, p.PAY_METHOD
                 ORDER BY p.PAY_DATE, p.PAY_METHOD";
        $names = array('Payment received (RM)', 'Share by method', 'Payments by day and method');
    }
    else
    {
        $head = array('Visit date', 'Visitor type', 'Tickets bought', 'Entered', 'No-show');
        $x    = "SUM(EXISTS(SELECT 1 FROM entry_log e WHERE e.TIC_ID = t.TIC_ID AND e.ENT_STATUS = 'Entered'))";
        $sql  = "SELECT TIC_VISIT_DATE, TIC_TYPE, COUNT(*), $x, COUNT(*) - $x
                 FROM ticket t
                 WHERE TIC_STATUS <> 'Cancelled' AND TIC_VISIT_DATE BETWEEN ? AND ? $extraSql
                 GROUP BY TIC_VISIT_DATE, TIC_TYPE
                 ORDER BY TIC_VISIT_DATE, TIC_TYPE";
        $names = array('Visitors entered', 'Share by visitor', 'Visitors by day and type');
    }

    $stmt = mysqli_prepare($dbc, $sql);
    mysqli_stmt_bind_param($stmt, $pTypes, ...$params);
    mysqli_stmt_execute($stmt);
    $res  = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_NUM) : array();
    mysqli_stmt_close($stmt);

    $last  = count($head) - 1;
    $val   = ($tab === 'visitor') ? 3 : $last;
    $total = array_fill(0, 6, 0);
    $byDay = array();
    $share = array();
    foreach ($rows as $row)
    {
        for ($i = 2; $i <= $last; $i++) { $total[$i] += $row[$i]; }
        $d = date('j M', strtotime($row[0]));
        $byDay[$d]      = ($byDay[$d] ?? 0) + $row[$val];
        $share[$row[1]] = ($share[$row[1]] ?? 0) + $row[$val];
    }
    function avg($x, $n) { return $n ? $x / $n : 0; }
    function rm($x) { return 'RM'.number_format((float)$x, 2); }
    $t = $total;
    if ($tab === 'sales') {
        $cards = array(
            array('Total sales', rm($t[5]), 'All ticket type'),
            array('Tickets sold', $t[2], 'All ticket type'),
            array('Average per ticket', rm(avg($t[5], $t[2])), 'After promo discount'),
            array('Promo discount given', rm($t[4]), 'From active promotions'),
        );
    } elseif ($tab === 'payment') {
        $cards = array(
            array('Total received', rm($t[4]), 'All ticket type'),
            array('Transactions', $t[2], 'All ticket type'),
            array('Average payment', rm(avg($t[4], $t[2])), 'After promo discount'),
            array('Most used method', $share ? array_search(max($share), $share) : '-', ''),
        );
    } else {
        $dayTotals = array();
        foreach ($rows as $row) { $dayTotals[$row[0]] = ($dayTotals[$row[0]] ?? 0) + $row[3]; }
        $cards = array(
            array('Visitors entered', $t[3], ''),
            array('Tickets bought', $t[2], ''),
            array('No-show rate', number_format(avg($t[4], $t[2]) * 100, 1).'%', ''),
            array('Busiest days', $t[3] ? date('l', strtotime(array_search(max($dayTotals), $dayTotals))) : '-', ''),
        );
    }

    pageTop('Report', '', false, $dbc);
    print '<div class="rtop"><h2 class="title">Report</h2><div class="tabs noprint">';
    foreach (array('sales', 'payment', 'visitor') as $x) { print '<a class="'.($tab == $x ? 'on' : '').'" href="report.php?tab='.$x.'">'.ucfirst($x).' report</a>'; }
    print '</div></div><form class="bar noprint" method="get"><input type="hidden" name="tab" value="'.$tab.'"><div class="pills">';
    $quick = array('Today'=>array('today','today'), 'Last 7 days'=>array('-6 days','today'), 'This month'=>array('first day of this month','last day of this month'), 'Last month'=>array('first day of last month','last day of last month'));
    foreach ($quick as $label => $d)
    {
        $df = date('Y-m-d', strtotime($d[0])); $dt = date('Y-m-d', strtotime($d[1]));
        print '<a class="'.($df == $from && $dt == $to ? 'on' : '').'" href="report.php?tab='.$tab.'&from='.$df.'&to='.$dt.'">'.$label.'</a>';
    }
    print '</div><div class="flt"><div><label for="from">From</label><input type="date" id="from" name="from" value="'.h($from).'"></div><div><label for="to">To</label><input type="date" id="to" name="to" value="'.h($to).'"></div>
    <div><label for="type">Ticket type</label><select id="type" name="type"><option value="">All ticket type</option>';
    $types = array();
    foreach (mysqli_fetch_all(mysqli_query($dbc, 'SELECT TYP_NAME FROM ticket_type ORDER BY TYP_ID')) as $x) { $types[] = $x[0]; }
    foreach (mysqli_fetch_all(mysqli_query($dbc, 'SELECT DISTINCT TIC_TYPE FROM ticket')) as $x) { if (!in_array($x[0], $types, true)) { $types[] = $x[0]; } }
    foreach ($types as $x) { print '<option '.($type == $x ? 'selected' : '').'>'.h($x).'</option>'; }
    print '</select></div><div><label for="promo">Promotion</label><select id="promo" name="promo"><option value="0">All</option>';
    foreach (mysqli_fetch_all(mysqli_query($dbc, 'SELECT PRM_ID, PRM_NAME FROM promotion')) as $x) { print '<option value="'.(int)$x[0].'" '.($promo == $x[0] ? 'selected' : '').'>'.h($x[1]).'</option>'; }
    print '</select></div><button class="gen">Generate report</button><a class="rs" href="report.php?tab='.$tab.'">Reset</a></div></form><div class="rs4">';
    foreach ($cards as $c) { print '<div class="card"><label>'.$c[0].'</label><div class="inner">'.h($c[1]).'</div><small>'.h($c[2]).'</small></div>'; }
    print '</div><div class="rep2 noprint"><div class="card"><div class="hd">'.icon('line', 34).'<b style="font-size:18px;font-weight:400">'.$names[0].'</b></div><div class="inner ch"><canvas id="ca"></canvas></div></div>
    <div class="card"><div class="hd">'.icon('pie', 34).'<b style="font-size:18px;font-weight:400">'.$names[1].'</b></div><div class="inner ch"><canvas id="cb"></canvas></div></div></div>
    <div class="card"><div class="thead"><span style="font-size:17px">'.$names[2].'</span><div class="tools noprint"><input placeholder="Search..." aria-label="Search" oninput="find(this.value)"><button class="btn2" onclick="window.print()">Print</button><button class="btn2" onclick="window.print()">Export PDF</button></div></div>
    <table><tr>';
    foreach ($head as $i => $x) { print '<th class="'.($i >= 2 ? 'n' : '').'">'.h($x).'</th>'; }
    print '</tr>';
    foreach ($rows as $row)
    {
        print '<tr class="data">';
        foreach ($row as $i => $v)
        {
            if ($i == 0) { $v = date('j M Y', strtotime($v)); }
            elseif ($i >= 2 && strpos($head[$i], 'RM') !== false) { $v = number_format((float)$v, 2); }
            print '<td class="'.($i >= 2 ? 'n' : '').'">'.h($v).'</td>';
        }
        print '</tr>';
    }
    print '<tr class="tot"><td>TOTAL</td><td></td>';
    for ($i = 2; $i <= $last; $i++) { print '<td class="n">'.number_format((float)$total[$i], strpos($head[$i], 'RM') !== false ? 2 : 0).'</td>'; }
    print '</tr></table><div class="pg"><span id="info"></span><div class="noprint"><button id="prev" onclick="go(-1)">Prev</button> <span id="pginfo" style="color:#000;margin:0 8px"></span> <button id="next" onclick="go(1)">Next</button></div></div></div></div>';
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
var PS = 5, pg = 1, rows = [].slice.call(document.querySelectorAll('tr.data')), hit = rows;
function show() {
    var n = hit.length, pages = Math.max(1, Math.ceil(n / PS));
    if (pg > pages) { pg = pages; }
    rows.forEach(function (r) { r.hidden = true; });
    hit.slice((pg - 1) * PS, pg * PS).forEach(function (r) { r.hidden = false; });
    info.textContent = n ? 'Showing ' + ((pg - 1) * PS + 1) + '-' + Math.min(pg * PS, n) + ' of ' + n + ' records' : 'No records';
    pginfo.textContent = 'Page ' + pg + ' of ' + pages; prev.disabled = pg <= 1; next.disabled = pg >= pages;
}
function find(q) { q = q.toLowerCase(); hit = rows.filter(function (r) { return r.textContent.toLowerCase().indexOf(q) > -1; }); pg = 1; show(); }
function go(d) { pg += d; show(); }
window.onbeforeprint = function () { rows.forEach(function (r) { r.hidden = false; }); };
window.onafterprint = show;
show();
new Chart(document.getElementById('ca'), {type:'line', data:{labels:<?=json_encode(array_keys($byDay));?>, datasets:[{data:<?=json_encode(array_values($byDay));?>, fill:true, tension:.4, borderColor:'#7b9ab5', backgroundColor:'#7b9ab5', pointRadius:0}]},
    options:{maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}}}});
new Chart(document.getElementById('cb'), {type:'pie', data:{labels:<?=json_encode(array_keys($share));?>, datasets:[{data:<?=json_encode(array_values($share));?>, backgroundColor:['#7b9ab5','#b8cbe0','#a67fb5','#cdb3dc','#4a7294']}]},
    options:{maintainAspectRatio:false, plugins:{legend:{position:'bottom'}}}});
</script></body></html>