</div>

<footer class="border-t border-base-300 py-4 text-center text-xs opacity-60">
    <?= e(config_app()['app_name'] ?? 'MyCinemax') ?> — catatan film & komik pribadi
</footer>

<script src="assets/js/liquid.js" defer></script>
<script>
    function syncThemeIcon() {
        var t = document.documentElement.dataset.theme;
        document.querySelectorAll('#theme-toggle, #theme-toggle-mobile').forEach(function (b) {
            b.textContent = t === 'light' ? '☀️' : '🌙';
        });
    }
    function toggleTheme() {
        var next = document.documentElement.dataset.theme === 'light' ? 'night' : 'light';
        document.documentElement.dataset.theme = next;
        try { localStorage.setItem('theme', next); } catch (e) {}
        syncThemeIcon();
    }
    document.querySelectorAll('#theme-toggle, #theme-toggle-mobile').forEach(function (b) {
        b.addEventListener('click', toggleTheme);
    });
    syncThemeIcon();
</script>
</body>
</html>
