<?php if (!empty($user)): ?>
    </div>
  </div>
<?php endif; ?>

<footer class="site-footer <?= empty($user) ? 'public-footer' : '' ?>">
  Made for focused teamwork <span>✦</span>
</footer>

<script src="<?= e(url('/assets/js/app.js?v=4')) ?>" defer></script>
</body>
</html>
