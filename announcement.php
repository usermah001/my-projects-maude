<?php 
require __DIR__.'/app/bootstrap.php';

$id = (int)($_GET['id'] ?? 0);

// If NO ID is provided, show ALL announcements (The "See All" view)
if ($id === 0) {
    layout_header('All Announcements');
    $stmt = $pdo->query("SELECT * FROM announcements WHERE published = 1 AND audience IN ('public', 'all') ORDER BY created_at DESC");
    $allAnnouncements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>

    <div class="maude-home" style="background: #f5f9ff; min-height: 80vh; padding: 40px 0;">
        <div class="maude-section-container" style="max-width: 1000px;">
            <a href="index.php#news" style="color: #0755bd; text-decoration: none; font-weight: 700; display: inline-block; margin-bottom: 20px;">
               Back to Home
            </a>
            
            <div class="maude-section-heading" style="text-align: left; margin-bottom: 30px; max-width: none;">
                <span class="maude-eyebrow" style="color: #b17b0b; text-transform: uppercase; font-size: 12px; font-weight: 800;">Stay Informed</span>
                <h1 style="color: #062c70; font-size: 36px; margin: 10px 0;">All School Announcements</h1>
                <p style="color: #61718d;">Important news, school activities and updates from Maude International School Academy.</p>
            </div>

            <div class="maude-news-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 22px;">
                <?php if ($allAnnouncements): ?>
                    <?php foreach ($allAnnouncements as $news): ?>
                        <article class="maude-news-card" style="display: flex; flex-direction: column; padding: 25px; border: 1px solid #e7edf4; border-radius: 11px; background: white;">
                            <div style="color: #b47c0c; font-size: 12px; font-weight: 800; text-transform: uppercase; margin-bottom: 12px;">
                                <i class="far fa-calendar-alt"></i> <?= date('M d, Y', strtotime($news['created_at'])) ?>
                            </div>
                            <h3 style="color: #062c70; font-size: 19px; margin: 0 0 12px;"><?= e($news['title']) ?></h3>
                            <p style="color: #61718d; line-height: 1.75; margin: 0; flex-grow: 1;">
                                <?= nl2br(e(mb_strimwidth(strip_tags($news['body']), 0, 120, '...'))) ?>
                            </p>
                            <a href="announcement.php?id=<?= $news['id'] ?>" style="color: #0755bd; font-weight: 700; text-decoration: none; margin-top: 15px; display: inline-block;">
                                Read More <i class="fas fa-arrow-right"></i>
                            </a>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 40px; background: #fff; border-radius: 12px; border: 1px solid #e7edf4;">
                        <i class="far fa-bell" style="font-size: 30px; color: #0755bd; margin-bottom: 15px;"></i>
                        <p style="color: #61718d; margin: 0;">There are currently no new announcements.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php 
    layout_footer(); 
    exit;
}

// If an ID IS provided, show the SINGLE announcement view
$stmt = $pdo->prepare("SELECT * FROM announcements WHERE id = ? AND published = 1");
$stmt->execute([$id]);
$ann = $stmt->fetch();

if (!$ann) {
    flash('error', 'Announcement not found.');
    redirect('announcement.php');
}

layout_header($ann['title']);
?>

<div class="maude-home" style="background: #f5f9ff; min-height: 80vh; padding: 40px 0;">
    <div class="maude-section-container" style="max-width: 800px;">
        <a href="announcement.php" style="color: #0755bd; text-decoration: none; font-weight: 700; display: inline-block; margin-bottom: 20px;">
             Back to All Announcements
        </a>
        
        <div class="card" style="background: #fff; padding: 40px; border-radius: 12px; border: 1px solid #d5e5fb; box-shadow: 0 4px 15px rgba(8,54,125,.05);">
            <div style="color: #b17b0b; font-size: 12px; font-weight: 800; text-transform: uppercase; margin-bottom: 10px;">
                <i class="far fa-calendar-alt"></i> <?= date('M d, Y', strtotime($ann['created_at'])) ?>
            </div>
            
            <h1 style="color: #062c70; font-size: 32px; margin: 0 0 20px 0;"><?= e($ann['title']) ?></h1>
            
            <?php if (!empty($ann['image'])): ?>
                <img src="<?= url('public/uploads/announcements/'.$ann['image']) ?>" alt="<?= e($ann['title']) ?>" style="width: 100%; max-height: 400px; object-fit: cover; border-radius: 8px; margin-bottom: 25px;">
            <?php endif; ?>

            <div style="color: #10264d; font-size: 16px; line-height: 1.8;">
                <?= nl2br(e($ann['body'])) ?>
            </div>
        </div>
    </div>
</div>

<?php layout_footer(); ?>