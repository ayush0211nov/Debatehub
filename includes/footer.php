</div><!-- /page-wrap if any -->
<footer>
  Built with &#10084; by <span>DebateHub</span> &mdash; Where Ideas Clash &amp; Truth Wins &nbsp;|&nbsp;
  <a href="<?php echo BASE_URL; ?>/index.php" style="color:var(--muted);text-decoration:none;">Home</a> &middot;
  <a href="<?php echo BASE_URL; ?>/debates.php" style="color:var(--muted);text-decoration:none;">Debates</a> &middot;
  <a href="<?php echo BASE_URL; ?>/leaderboard.php" style="color:var(--muted);text-decoration:none;">Rankings</a>
</footer>
<script>
function toggleTheme(){
  const h=document.documentElement;
  const c=h.getAttribute('data-theme');
  h.setAttribute('data-theme',c==='dark'?'light':'dark');
  localStorage.setItem('dh_theme',c==='dark'?'light':'dark');
}
(function(){
  const t=localStorage.getItem('dh_theme');
  if(t) document.documentElement.setAttribute('data-theme',t);
})();
</script>
</body>
</html>
