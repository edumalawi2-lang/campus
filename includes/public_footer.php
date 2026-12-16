    <footer class="news-footer">
        <div class="news-container">
            <div class="news-footer-main">
                <div>
                    <a class="news-wordmark news-wordmark-footer" href="index">
                        <img class="news-brand-image" src="../assets/images/campus-buzz%20logo.jpg" alt="">
                        <span class="news-wordmark-copy">
                            <span class="news-wordmark-title">Campus<span>Buzz</span></span>
                            <span class="news-wordmark-subtitle">MEDIA · MZUZU UNIVERSITY</span>
                        </span>
                    </a>
                    <p>Independent student media sharing the people, ideas and stories shaping life at Mzuzu University.</p>
                </div>
                <div class="news-footer-links">
                    <h2>Explore</h2>
                    <a href="news">News & stories</a>
                    <a href="about">About Campus Buzz</a>
                    <a href="team">Our Team</a>
                    <a href="contact">Contact</a>
                </div>
                <div class="news-footer-links">
                    <h2>Categories</h2>
                    <a href="login">Member sign in</a>
                    <?php foreach (news_categories() as $category): ?>
                        <a href="category?category=<?= e(rawurlencode($category['slug'])) ?>"><?= e($category['name']) ?></a>
                    <?php endforeach; ?>
                    <span>Contact an administrator to request an account.</span>
                </div>
            </div>
            <div class="news-footer-bottom">
                <span>© <?= date('Y') ?> CAMPUS BUZZ MEDIA</span>
                <span>STUDENT-LED MEDIA · MZUZU UNIVERSITY</span>
            </div>
        </div>
    </footer>
</body>
</html>
