<footer class="mt-5 pt-3 border-top border-secondary text-muted small text-center">
  © 2026 Bolang.com ERP Admin Panel — PHP Native &amp; MySQL.
</footer>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Real-time polling perubahan transaksi tiap 8 detik
(function () {
  let last = null;
  setInterval(async () => {
    if (document.hidden) return;
    try {
      const r = await fetch('poll.php', {cache: 'no-store'});
      const d = await r.json();
      if (last === null) { last = d.sig; return; }
      if (d.sig === last) return;
      last = d.sig;
      if (!document.getElementById('live-toast')) {
        document.body.insertAdjacentHTML('beforeend',
          '<div id="live-toast" class="alert alert-success shadow position-fixed bottom-0 end-0 m-3" style="z-index:2000">Ada pembaruan transaksi baru. <a href="javascript:location.reload()" class="alert-link">Muat ulang</a></div>');
      }
    } catch (e) {}
  }, 8000);
})();
</script>
</body></html>
