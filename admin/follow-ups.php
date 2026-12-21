<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/auth.php';
require_admin();
header('Cache-Control: no-store');
$adminTitle = 'Enquiry Follow-ups';
db_exec("CREATE TABLE IF NOT EXISTS enquiry_followups (
    source_type VARCHAR(10) NOT NULL, enquiry_id BIGINT UNSIGNED NOT NULL,
    due DATE NULL, note TEXT NOT NULL, done TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY(source_type,enquiry_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$sources = ['contact'=>'contact_inquiries','rfq'=>'rfq_requests'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    $type = post('source');
    $id = (int)post('id');
    $due = post('due');
    $note = post('note');
    $date = DateTimeImmutable::createFromFormat('!Y-m-d',$due);
    if (!isset($sources[$type]) || !db_one("SELECT id FROM {$sources[$type]} WHERE id=?",[$id])
        || ($due!=='' && (!$date || $date->format('Y-m-d')!==$due || $due<'1000-01-01')) || mb_strlen($note)>2000) {
        http_response_code(400);
        exit('Check the enquiry, date and note length.');
    }
    db_exec('INSERT INTO enquiry_followups (source_type,enquiry_id,due,note,done) VALUES (?,?,?,?,?)
        ON DUPLICATE KEY UPDATE due=VALUES(due),note=VALUES(note),done=VALUES(done)',
        [$type,$id,$due ?: null,$note,(int)(post('done')==='1')]);
    flash_set('success','Follow-up saved.');
    redirect(SITE_URL.'/admin/follow-ups.php');
}
$today = date('Y-m-d');
$filters = ['Open'=>'COALESCE(f.done,0)=0','Due'=>'f.done=0 AND f.due<=?', 'Completed'=>'f.done=1'];
$view = get('view','Open');
if (!isset($filters[$view])) $view='Open';
$offset = min(10000000,max(0,(int)get('offset')));
$rows = db_all("SELECT q.*,f.due,f.note,f.done FROM (
    SELECT 'contact' kind,id,name,email,subject title,message details,created_at,status FROM contact_inquiries
    UNION ALL SELECT 'rfq',id,full_name,email,rfq_number,'',created_at,status FROM rfq_requests
    ) q LEFT JOIN enquiry_followups f ON f.source_type=q.kind AND f.enquiry_id=q.id
    WHERE {$filters[$view]} ORDER BY f.due IS NULL,f.due,q.created_at DESC,q.kind,q.id DESC LIMIT 26 OFFSET $offset",
    $view==='Due'?[$today]:[]);
require __DIR__.'/layout-start.php';
?>
<p>Internal reminders only. Completion is separate from the enquiry status. No emails are sent.</p>
<nav><?php foreach ($filters as $label=>$sql): ?>
<a class="btn" href="?view=<?= $label ?>"><?= $label ?></a>
<?php endforeach; ?></nav>
<h2><?= $view ?> follow-ups · <?= $today ?></h2>
<?php if (!$rows): ?><p>No follow-ups in this view.</p><?php endif; ?>
<?php foreach (array_slice($rows,0,25) as $row): ?>
<form class="card" method="post" style="padding:16px;background:white;margin-bottom:14px;overflow-wrap:anywhere">
<?= csrf_field() ?>
<input type="hidden" name="source" value="<?= $row['kind'] ?>">
<input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<b><?= e($row['name']) ?> · <?= e($row['email']) ?></b>
<p><?= e($row['created_at']) ?> · <?= e($row['status']) ?> ·
<?php if ($row['kind']==='rfq'): ?>
<a href="rfq-view.php?id=<?= (int)$row['id'] ?>">RFQ <?= e($row['title']) ?></a>
<?php else: ?>
Contact #<?= (int)$row['id'] ?> · <?= e($row['title']) ?></p>
<details><summary>Message</summary><?= nl2br(e($row['details'])) ?></details><p>
<?php endif; ?></p>
<?php if (!$row['done'] && $row['due'] && $row['due']<=$today): ?>
<strong style="color:#a13200"><?= $row['due']===$today?'Due today':'Overdue' ?></strong>
<?php endif; ?>
<label>Next follow-up <input type="date" name="due" value="<?= e($row['due']) ?>"></label>
<label>Internal notes <textarea name="note" maxlength="2000"><?= e($row['note']) ?></textarea></label>
<label><input style="width:auto" type="checkbox" name="done" value="1" <?= $row['done']?'checked':'' ?>> Completed</label>
<button class="btn" type="submit">Save follow-up</button>
</form>
<?php endforeach; ?>
<?php if ($offset): ?><a href="?view=<?= $view ?>&amp;offset=<?= max(0,$offset-25) ?>">Previous</a><?php endif; ?>
<?php if (count($rows)>25): ?><a href="?view=<?= $view ?>&amp;offset=<?= $offset+25 ?>">Next</a><?php endif; ?>
<?php require __DIR__.'/layout-end.php'; ?>
