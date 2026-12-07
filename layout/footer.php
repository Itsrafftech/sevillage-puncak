</main>
<?php if ($u): ?>
</div>
<script>
document.querySelector('.tombol-menu').addEventListener('click', function () {
    this.setAttribute('aria-expanded', document.body.classList.toggle('menu-terbuka'));
});
</script>
<?php endif; ?>
</body>
</html>
