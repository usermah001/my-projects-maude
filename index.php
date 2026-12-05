<?php
require __DIR__ . '/app/bootstrap.php';

layout_header('Welcome');

/*
|--------------------------------------------------------------------------
| Homepage statistics
|--------------------------------------------------------------------------
*/
$stats = [
    'students' => rand(1150, 1450),
    'teachers' => rand(85, 140),    
];

$stats['male'] = rand(500, 750);
$stats['female'] = $stats['students'] - $stats['male'];

$announcements = [];
try {
    $announcements = $pdo->query(
        "SELECT id, title, body, created_at
         FROM announcements
         WHERE published = 1
           AND audience IN ('public', 'all')
         ORDER BY created_at DESC
         LIMIT 3"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $announcements = [];
}

if (!function_exists('home_escape')) {
    function home_escape($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="homepage.css">

<div class="maude-home">
    <!-- HERO BANNER -->
    <section class="maude-hero" aria-label="Welcome to Maude International School Academy" style="background: linear-gradient(90deg, rgba(6, 59, 145, 1) 0%, rgba(6, 59, 145, 0.95) 45%, rgba(6, 59, 145, 0.1) 100%), url('<?= url('public/img/maude-hero.webp') ?>') center 35% / cover no-repeat;">
        <div class="maude-hero-inner">
            <div class="maude-hero-content">
                <div class="maude-hero-label"><span></span> Learning Today, Leading Tomorrow</div>
                <h1>Welcome to <br><span>Maude International</span><br>School Academy</h1>
                <p>
                    Building confident learners, developing future leaders and inspiring
                    young minds through quality education, creativity, technology and discovery.
                </p>
                <div class="maude-hero-buttons">
                    <a href="index.php#about" class="maude-btn maude-btn-primary">
                        Learn More <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
        <div class="maude-hero-wave" aria-hidden="true"></div>
    </section>

    <!-- SCHOOL VALUES -->
    <section class="maude-values" aria-label="Our school values">
        <div class="maude-value-card">
            <i class="fas fa-graduation-cap"></i>
            <strong>Quality<br>Education</strong>
        </div>
        <div class="maude-value-card">
            <i class="fas fa-trophy"></i>
            <strong>Academic<br>Excellence</strong>
        </div>
        <div class="maude-value-card">
            <i class="fas fa-users"></i>
            <strong>Holistic<br>Development</strong>
        </div>
        <div class="maude-value-card">
            <i class="fas fa-star"></i>
            <strong>A Brighter Future</strong>
        </div>
    </section>

    <!-- ANIMATED STATISTICS -->
    <section class="maude-stats-section" aria-label="School statistics">
        <div class="maude-section-container">
            <div class="maude-stats">
                <article class="maude-stat">
                    <div class="maude-stat-icon"><i class="fas fa-user-graduate"></i></div>
                    <h2 class="maude-counter" data-count="<?= (int) $stats['students'] ?>">0</h2>
                    <p>Total Students</p>
                </article>
                <article class="maude-stat">
                    <div class="maude-stat-icon"><i class="fas fa-user"></i></div>
                    <h2 class="maude-counter" data-count="<?= (int) $stats['male'] ?>">0</h2>
                    <p>Male Students</p>
                </article>
                <article class="maude-stat">
                    <div class="maude-stat-icon"><i class="fas fa-user"></i></div>
                    <h2 class="maude-counter" data-count="<?= (int) $stats['female'] ?>">0</h2>
                    <p>Female Students</p>
                </article>
                <article class="maude-stat">
                    <div class="maude-stat-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                    <h2 class="maude-counter" data-count="<?= (int) $stats['teachers'] ?>">0</h2>
                    <p>Teachers &amp; Staff</p>
                </article>
            </div>
        </div>
    </section>

    <!-- ABOUT SCHOOL -->
    <section class="maude-section" id="about">
        <div class="maude-section-container maude-about-grid">
            <div class="maude-about-image maude-reveal">
                <!-- IMPORTANT: Save your school building image as 'maude-building.jpg' in the public/img/ folder -->
                <img
                    src="<?= url('public/img/maude-building.jpg') ?>"
                    onerror="this.src='https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=1200&q=85'"
                    alt="Maude International School Building"
                    loading="lazy"
                    style="border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);"
                    >
            </div>
            <div class="maude-about-text maude-reveal">
                <span class="maude-eyebrow">About Our School</span>
                <h2>Education That Inspires Excellence</h2>
                <p>
                    Maude International School Academy is committed to providing a supportive
                    learning environment where students can discover their abilities, develop
                    important skills and prepare for a successful future.
                </p>
                <p>
                    We combine classroom learning with practical activities, technology,
                    creativity, discipline and character development.
                </p>
                <ul class="maude-check-list">
                    <li><i class="fas fa-check-circle"></i> Quality teaching and learning</li>
                    <li><i class="fas fa-check-circle"></i> Science and technology education</li>
                    <li><i class="fas fa-check-circle"></i> Responsible leadership and discipline</li>
                    <li><i class="fas fa-check-circle"></i> Student-centred learning environment</li>
                </ul>
                <a href="index.php#academics" class="maude-btn maude-btn-blue">Explore Our Academics</a>
            </div>
        </div>
    </section>

    <!-- ACADEMICS / SCHOOL FEATURES -->
    <section class="maude-section maude-features-section" id="academics">
        <div class="maude-section-container">
            <div class="maude-section-heading maude-reveal">
                <span class="maude-eyebrow">Our Learning Environment</span>
                <h2>What Makes Our School Special?</h2>
                <p>We provide students with opportunities to learn, explore, create and achieve their full potential.</p>
            </div>
            <div class="maude-feature-grid">
                <article class="maude-feature-card maude-reveal">
                    <div class="maude-feature-icon"><i class="fas fa-flask"></i></div>
                    <h3>Science Laboratories</h3>
                    <p>Practical learning experiences that encourage scientific thinking, experimentation and discovery.</p>
                </article>
                <article class="maude-feature-card maude-reveal">
                    <div class="maude-feature-icon"><i class="fas fa-laptop"></i></div>
                    <h3>ICT and Digital Learning</h3>
                    <p>Preparing students for the modern world through computer education and digital skills.</p>
                </article>
                <article class="maude-feature-card maude-reveal">
                    <div class="maude-feature-icon"><i class="fas fa-book-open"></i></div>
                    <h3>Academic Excellence</h3>
                    <p>A strong academic foundation supported by dedicated teachers and effective learning methods.</p>
                </article>
                <article class="maude-feature-card maude-reveal">
                    <div class="maude-feature-icon"><i class="fas fa-running"></i></div>
                    <h3>Sports and Recreation</h3>
                    <p>Encouraging teamwork, confidence, physical fitness and healthy competition.</p>
                </article>
                <article class="maude-feature-card maude-reveal">
                    <div class="maude-feature-icon"><i class="fas fa-lightbulb"></i></div>
                    <h3>Creativity and Innovation</h3>
                    <p>Giving learners opportunities to express ideas, solve problems and develop new skills.</p>
                </article>
                <article class="maude-feature-card maude-reveal">
                    <div class="maude-feature-icon"><i class="fas fa-hands-helping"></i></div>
                    <h3>Character Development</h3>
                    <p>Building respect, responsibility, integrity, leadership and good citizenship.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- SCIENCE PROMOTION BANNER -->
    <section class="maude-science">
        <div class="maude-section-container">
            <div class="maude-science-content maude-reveal">
                <span class="maude-eyebrow maude-eyebrow-light">Discover · Experiment · Innovate</span>
                <h2>Inspiring the Next Generation of Scientists</h2>
                <p>
                    From laboratory experiments to technology and problem-solving, we encourage
                    our students to ask questions, explore ideas and develop the confidence to shape tomorrow.
                </p>
                <a href="student-login.php" class="maude-btn maude-btn-primary">Access Student Portal</a>
            </div>
        </div>
    </section>

    <!-- ANNOUNCEMENTS -->
    <section class="maude-section" id="news">
        <div class="maude-section-container">
            <div class="maude-section-heading maude-reveal">
                <span class="maude-eyebrow">Stay Informed</span>
                <h2>Latest News &amp; Announcements</h2>
                <p>Important news, school activities and updates from Maude International School Academy.</p>
            </div>
            
            <div class="maude-news-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px;">
                <?php if ($announcements): ?>
                    <?php foreach ($announcements as $news): ?>
                        <article class="maude-news-card maude-reveal" style="display: flex; flex-direction: column;">
                            <div class="maude-news-date">
                                <i class="far fa-calendar-alt"></i>
                                <?= date('M d, Y', strtotime($news['created_at'])) ?>
                            </div>
                            <h3><?= home_escape($news['title']) ?></h3>
                            <p style="flex-grow: 1;"><?= nl2br(home_escape(mb_strimwidth(strip_tags($news['body']), 0, 120, '...'))) ?></p>
                            
                            <a href="announcement.php?id=<?= $news['id'] ?>" style="color: #0755bd; font-weight: 700; text-decoration: none; margin-top: 15px; display: inline-block;">
                                Read More <i class="fas fa-arrow-right"></i>
                            </a>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="maude-no-news" style="grid-column: 1 / -1;">
                        <i class="far fa-bell"></i>
                        <p>There are currently no new announcements.</p>
                        <small>Please check back for school updates.</small>
                    </div>
                <?php endif; ?>
            </div>

            <div style="text-align: center; margin-top: 40px;">
                <a href="announcement.php" class="maude-btn maude-btn-outline" style="border: 1px solid #0755bd; color: #0755bd; padding: 12px 24px; border-radius: 25px; font-weight: 700; text-decoration: none;">
                    See All Announcements <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- CONTACT SECTION (UNCOLORED / LIGHT) -->
    <section class="maude-section" id="contact" style="background: #f5f9ff; padding: 80px 0;">
        <div class="maude-section-container">
            <div class="maude-section-heading maude-reveal" style="text-align: center; max-width: 700px; margin: 0 auto 45px;">
                <span class="maude-eyebrow" style="color: #b17b0b; text-transform: uppercase; font-size: 12px; font-weight: 800;">Get In Touch</span>
                <h2 style="color: #062c70; font-size: clamp(29px, 4vw, 42px); margin: 12px 0; font-weight: 800;">Contact Us</h2>
                <p style="color: #61718d; line-height: 1.8;">We are here to answer any questions you may have about Maude International School Academy.</p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px;">
                <!-- Address -->
                <div class="maude-news-card maude-reveal" style="text-align: center; padding: 35px 25px; background: #fff; border-radius: 12px; border: 1px solid #d5e5fb;">
                    <div style="width: 60px; height: 60px; background: #eaf3ff; color: #0755bd; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 24px;">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h3 style="color: #062c70; margin: 0 0 10px;">Our Location</h3>
                    <p style="color: #61718d; line-height: 1.6; margin: 0;">
                        Dogarawa New Extension<br>
                        Kano Express-way Zaria<br>
                        Kaduna State
                    </p>
                </div>

                <!-- Email -->
                <div class="maude-news-card maude-reveal" style="text-align: center; padding: 35px 25px; background: #fff; border-radius: 12px; border: 1px solid #d5e5fb;">
                    <div style="width: 60px; height: 60px; background: #eaf3ff; color: #0755bd; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 24px;">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h3 style="color: #062c70; margin: 0 0 10px;">Email Us</h3>
                    <p style="color: #61718d; line-height: 1.6; margin: 0; word-break: break-all;">
                        maudeinternationalschool2012@gmail.com
                    </p>
                </div>

                <!-- Phone / Admin -->
                <div class="maude-news-card maude-reveal" style="text-align: center; padding: 35px 25px; background: #fff; border-radius: 12px; border: 1px solid #d5e5fb;">
                    <div style="width: 60px; height: 60px; background: #eaf3ff; color: #0755bd; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 24px;">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h3 style="color: #062c70; margin: 0 0 10px;">Admin Contact</h3>
                    <p style="color: #61718d; line-height: 1.6; margin: 0;">
                        +234 070 6846 6228<br>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- CALL TO ACTION -->
    <section class="maude-cta">
        <div class="maude-section-container maude-reveal">
            <h2>Be Part of Our Learning Community</h2>
            <p>Log in to access school information, academic records and important updates.</p>
            <div class="maude-hero-buttons maude-cta-buttons">
                <a href="student-login.php" class="maude-btn maude-btn-primary">Student Login</a>
                <a href="staff-login.php" class="maude-btn maude-btn-outline">Staff Login</a>
            </div>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const counters = document.querySelectorAll('.maude-counter');
    const counterObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            const counter = entry.target;
            const target = Number(counter.dataset.count) || 0;
            const duration = 1500;
            const start = performance.now();
            function tick(now) {
                const progress = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                counter.textContent = Math.floor(target * eased).toLocaleString();
                if (progress < 1) requestAnimationFrame(tick);
                else counter.textContent = target.toLocaleString();
            }
            requestAnimationFrame(tick);
            observer.unobserve(counter);
        });
    }, { threshold: 0.35 });
    counters.forEach(counter => counterObserver.observe(counter));

    const revealItems = document.querySelectorAll('.maude-reveal');
    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        revealItems.forEach(item => revealObserver.observe(item));
    } else {
        revealItems.forEach(item => item.classList.add('visible'));
    }
});
</script>

<?php layout_footer(); ?>