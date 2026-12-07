  </main>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-brand">
        <a class="brand brand-footer" href="<?= e(url('index.php')) ?>">
          <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
          <span class="brand-name">Campus<span>Pulse</span></span>
        </a>
        <p>One home for campus events, registrations, and tickets.</p>
      </div>
      <div class="footer-links">
        <h2>Explore</h2>
        <a href="<?= e(url('index.php#events')) ?>">Upcoming events</a>
        <a href="<?= e(url('my-registrations.php')) ?>">Find my tickets</a>
      </div>
      <div class="footer-links">
        <h2>Organizers</h2>
        <a href="<?= e(url('admin/login.php')) ?>">Admin sign in</a>
        <a href="<?= e(url('admin/index.php')) ?>">Dashboard</a>
      </div>
      <div class="footer-note">
        <p class="footer-kicker">CSE 3120 · Web Programming</p>
        <p>Made for the ULAB campus community.</p>
        <p class="footer-year">© <?= e((string) date('Y')) ?> CampusPulse</p>
      </div>
    </div>
  </footer>

  <script src="<?= e(asset('js/main.js')) ?>" defer></script>
</body>
</html>
