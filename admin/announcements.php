<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('admin');

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Fetch image to delete it from folder
    $imgStmt = $pdo->prepare("SELECT image FROM announcements WHERE id = ?");
    $imgStmt->execute([$id]);
    $img = $imgStmt->fetchColumn();
    if ($img && file_exists(__DIR__.'/../public/uploads/announcements/'.$img)) {
        unlink(__DIR__.'/../public/uploads/announcements/'.$img);
    }
    
    $pdo->prepare("DELETE FROM announcements WHERE id = ?")->execute([$id]);
    flash('success', 'Announcement deleted successfully.');
    redirect('admin/announcements.php');
}

// Handle Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $aud = $_POST['audience'] ?? 'public';
    
    if ($title && $body && in_array($aud, ['public', 'students', 'staff', 'all'], true)) {
        // Handle Image Upload
        $imageName = $_POST['existing_image'] ?? null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../public/uploads/announcements/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $newName = "ann_" . time() . "." . $ext;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $newName)) {
                // Delete old image if it exists
                if ($imageName && file_exists($uploadDir . $imageName)) {
                    unlink($uploadDir . $imageName);
                }
                $imageName = $newName;
            }
        }

        if ($id > 0) {
            // Update
            $q = $pdo->prepare('UPDATE announcements SET title=?, body=?, audience=?, image=? WHERE id=?');
            $q->execute([$title, $body, $aud, $imageName, $id]);
            flash('success', 'Announcement updated.');
        } else {
            // Insert
            $q = $pdo->prepare('INSERT INTO announcements(title, body, audience, image, created_by) VALUES(?,?,?,?,?)');
            $q->execute([$title, $body, $aud, $imageName, $u['id']]);
            flash('success', 'Announcement published.');
        }
    }
    redirect('admin/announcements.php');
}

// Fetch for Edit
$editAnn = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM announcements WHERE id = ?');
    $q->execute([(int)$_GET['edit']]);
    $editAnn = $q->fetch();
}

$rows = $pdo->query('SELECT * FROM announcements ORDER BY id DESC')->fetchAll();
portal_layout('Announcements', 'admin', 'Announcements', $u['full_name']);
?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    
    <!-- Form -->
    <form class="card form-grid" method="post" enctype="multipart/form-data" style="height: fit-content;">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $editAnn ? $editAnn['id'] : 0 ?>">
        <input type="hidden" name="existing_image" value="<?= $editAnn ? $editAnn['image'] : '' ?>">
        
        <h2 style="grid-column: 1/-1; margin-top: 0; color: #0755bd;">
            <?= $editAnn ? 'Edit Announcement' : 'Create New Announcement' ?>
        </h2>
        
        <label class="span-all">Title
            <input name="title" required value="<?= $editAnn ? e($editAnn['title']) : '' ?>">
        </label>
        
        <label class="span-all">Announcement
            <textarea name="body" rows="5" required><?= $editAnn ? e($editAnn['body']) : '' ?></textarea>
        </label>
        
        <label class="span-all">Image (Optional)
            <input type="file" name="image" accept="image/*">
            <?php if($editAnn && $editAnn['image']): ?>
                <small style="color: #0755bd; margin-top: 5px;">Current: <?= e($editAnn['image']) ?></small>
            <?php endif; ?>
        </label>
        
        <label>Audience
            <select name="audience">
                <option value="public" <?= $editAnn && $editAnn['audience']=='public'?'selected':'' ?>>Public homepage</option>
                <option value="students" <?= $editAnn && $editAnn['audience']=='students'?'selected':'' ?>>Students</option>
                <option value="staff" <?= $editAnn && $editAnn['audience']=='staff'?'selected':'' ?>>Staff</option>
                <option value="all" <?= $editAnn && $editAnn['audience']=='all'?'selected':'' ?>>Everyone</option>
            </select>
        </label>
        
        <button class="button" style="align-self: end;">
            <?= $editAnn ? 'Update Announcement' : 'Publish Announcement' ?>
        </button>
        
        <?php if($editAnn): ?>
            <a href="announcements.php" class="button outline" style="align-self: end; text-align: center;">Cancel</a>
        <?php endif; ?>
    </form>

    <!-- List -->
    <div class="news-grid" style="grid-template-columns: 1fr;">
        <?php foreach($rows as $r): ?>
            <article class="card" style="display: flex; flex-direction: column;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <small style="color: #61718d;"><?= e($r['audience']) ?> · <?= e(date('d M Y',strtotime($r['created_at']))) ?></small>
                    <div>
                        <a href="?edit=<?= $r['id'] ?>" style="color: #0755bd; margin-right: 10px; text-decoration: none;"><i class="fas fa-edit"></i> Edit</a>
                        <a href="?delete=<?= $r['id'] ?>" style="color: #991b1b; text-decoration: none;" onclick="return confirm('Delete this announcement?');"><i class="fas fa-trash"></i> Delete</a>
                    </div>
                </div>
                <h3 style="margin-top: 10px;"><?= e($r['title']) ?></h3>
                <p style="font-size: 13px;"><?= nl2br(e($r['body'])) ?></p>
                <?php if($r['image']): ?>
                    <img src="<?= url('public/uploads/announcements/'.$r['image']) ?>" style="width: 100%; height: 100px; object-fit: cover; border-radius: 6px; margin-top: 10px;">
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>

</div>

<?php portal_end(); ?>