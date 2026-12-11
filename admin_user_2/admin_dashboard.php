<?php
    include 'functions.php'; requireAdmin(); $dbc = connectDB();
    pageTop('Admin Dashboard');
    $paid = "from ticket t join payment p on t.PAY_ID=p.PAY_ID where t.TIC_STATUS<>'Cancelled' and year(p.PAY_DATE)=year(curdate())";
    // a promotion with no start/end date (e.g. new user voucher) is always active
    $live = "(PRM_START_DATE is null or PRM_START_DATE<=curdate()) and (PRM_END_DATE is null or PRM_END_DATE>=curdate())";
    $cards = array(
        array('staff', 'Total employees', 'All office and zoo staff', (int)one($dbc, "select count(*) from staff"), 'liststaff.php'),
        array('sales', 'This month sales', 'Total sales for this month', 'RM'.number_format((float)one($dbc, "select sum(t.TIC_PRICE) $paid and month(p.PAY_DATE)=month(curdate())"), 2), 'report.php'),
        array('visit', 'This month visitors', 'Total visitors for this month', (int)one($dbc, "select count(*) from entry_log where ENT_STATUS='Entered' and year(ENT_DATETIME)=year(curdate()) and month(ENT_DATETIME)=month(curdate())"), 'report.php?tab=visitor'),
        array('promo', 'Current promotions', 'Numbers of active promotions &amp; vouchers', (int)one($dbc, "select count(*) from promotion where $live"), 'ticketpromo.php'));
    print '<div class="stats">';
    foreach ($cards as $c)
    {
        print '<div class="card"><div class="hd">'.icon($c[0], 40).'<div><b>'.$c[1].'</b><small>'.$c[2].'</small></div></div>
        <div class="inner"><span class="val">'.h($c[3]).'</span><a class="det" href="'.$c[4].'">Details &#10140;</a></div></div>';
    }
    print '</div>';
    $sales = array_fill(0, 12, 0); $days = array_fill(0, 7, 0);
    for ($i = (int)date('n'); $i < 12; $i++) { $sales[$i] = null; }   // months that have not happened yet stay empty
    $resSales = mysqli_query($dbc, "select month(p.PAY_DATE), sum(t.TIC_PRICE) $paid group by 1");
    if ($resSales) {
        foreach (mysqli_fetch_all($resSales) as $x) { $sales[$x[0]-1] = (float)$x[1]; }
    }
    // weekday(): 0 = Monday. Average over the days that had visitors
    $resDays = mysqli_query($dbc, "select weekday(ENT_DATETIME), count(*)/count(distinct date(ENT_DATETIME)) from entry_log where ENT_STATUS='Entered' group by 1");
    if ($resDays) {
        foreach (mysqli_fetch_all($resDays) as $x) { $days[$x[0]] = round((float)$x[1]); }
    }
?>
<div class="charts">
<div class="card"><div class="hd"><?=icon('line', 44);?><div><b style="font-size:28px">Annual sales report</b><small>This year's total earnings</small></div></div><div class="inner ch"><canvas id="a"></canvas></div></div>
<div class="card"><div class="hd"><?=icon('bars', 40);?><div><b style="font-size:18px">Average number of visitors</b><small>Estimate number of visitors</small></div></div><div class="inner ch"><canvas id="b"></canvas></div></div>
</div></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
var opt = {maintainAspectRatio:false, plugins:{legend:{display:false}}};
new Chart(document.getElementById('a'), {type:'line', data:{labels:['January','February','March','April','May','June','July','August','September','October','November','December'],
  datasets:[{data:<?=json_encode($sales);?>, borderColor:'#4a7294', backgroundColor:'#4a7294', tension:.4, pointRadius:3}]},
  options:Object.assign({}, opt, {scales:{y:{beginAtZero:true, title:{display:true, text:'Revenue (RM)'}}, x:{title:{display:true, text:'Month'}}}})});
new Chart(document.getElementById('b'), {type:'bar', data:{labels:['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'],
  datasets:[{data:<?=json_encode($days);?>, backgroundColor:'#4a7294', borderRadius:10}]}, options:Object.assign({}, opt, {indexAxis:'y'})});
</script></body></html>