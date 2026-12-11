<?php
    // compose email page for a staff member
    include 'functions.php'; requireAdmin(); $dbc = connectDB();
    $sid = clean($dbc, isset($_GET['id']) ? $_GET['id'] : '');
    $row = mysqli_fetch_assoc(mysqli_query($dbc, "select * from staff where STF_ID='$sid'"));
    if (!$row) { done(false, '', 'liststaff.php'); }
    $me = mysqli_fetch_assoc(mysqli_query($dbc, "select * from staff where STF_ID='".clean($dbc, $_SESSION['STF_ID'])."'"));

    $subject = ''; $message = ''; $status = ''; $ok = false;
    if ($_SERVER['REQUEST_METHOD'] == 'POST')
    {
        // remove line breaks from header fields (prevents header injection)
        $subject = trim(str_replace(array("\r","\n"), ' ', isset($_POST['subject']) ? $_POST['subject'] : ''));
        $message = trim(isset($_POST['message']) ? $_POST['message'] : '');
        if ($subject == '' || $message == '') { $status = 'Please fill in the subject and message.'; }
        else
        {
            $from = ($me && $me['STF_EMAIL']) ? $me['STF_EMAIL'] : 'noreply@localhost';
            $headers = "From: ".str_replace(array("\r","\n"), '', $from)."\r\nContent-Type: text/plain; charset=UTF-8";
            $ok = @mail($row['STF_EMAIL'], $subject, $message, $headers);
            $status = $ok ? 'Email sent to '.$row['STF_EMAIL'].'.'
                          : 'The server could not send the email (mail is not configured on localhost). Use "Open in Gmail" or "Open in mail app" below instead.';
        }
    }
    pageTop('Email Staff');
?>
<a href="liststaff.php">&#8592; Back</a>
<?php if ($status) { print '<p class="'.($ok ? 'success' : 'error').'">'.h($status).'</p>'; } ?>
<form method="post" class="box mailbox" id="mailForm">
<div class="row"><span>To</span><b><?=h($row['STF_NAME']);?></b> &lt;<?=h($row['STF_EMAIL']);?>&gt;</div>
<div class="row"><span>Role</span><?=h($row['STF_ROLE']);?> (ID: <?=h($row['STF_ID']);?>)</div>
<label class="row"><span>Subject</span><input name="subject" id="subject" value="<?=h($subject);?>" required></label>
<label class="row"><span>Message</span><textarea name="message" id="message" rows="9" required><?=h($message);?></textarea></label>
<p>
<button type="submit">Send email</button>
<button type="button" onclick="openGmail()">Open in Gmail</button>
<button type="button" class="grey" onclick="openMailApp()">Open in mail app</button>
</p>
</form>
<script>
var to = <?=json_encode($row['STF_EMAIL']);?>;
function q(){ return 'subject='+encodeURIComponent(subject.value)+'&body='+encodeURIComponent(message.value); }
function openGmail(){ window.open('https://mail.google.com/mail/?view=cm&fs=1&to='+encodeURIComponent(to)+'&'+q().replace('subject=','su='), '_blank'); }
function openMailApp(){ window.location.href='mailto:'+to+'?'+q(); }
</script>
</div></body></html>
