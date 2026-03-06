<?php
require_once 'includes/config.php';
$pageTitle = '404 Not Found';
http_response_code(404);
include 'includes/header.php';
?>
<div style="min-height:calc(100vh - 200px);display:flex;align-items:center;justify-content:center;text-align:center;padding:3rem 2rem;">
  <div>
    <div style="font-family:'Syne',sans-serif;font-size:8rem;font-weight:800;line-height:1;background:linear-gradient(135deg,var(--accent),var(--accent2));-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:1rem;">404</div>
    <div style="font-family:'Syne',sans-serif;font-size:1.5rem;font-weight:700;margin-bottom:0.75rem;">Page Not Found</div>
    <div style="color:var(--muted);margin-bottom:2rem;">The page you are looking for does not exist or has been moved.</div>
    <div style="display:flex;gap:1rem;justify-content:center;">
      <a href="index.php" class="btn btn-primary">Go Home</a>
      <a href="debates.php" class="btn btn-ghost">Browse Debates</a>
    </div>
  </div>
</div>
<?php include 'includes/footer.php';?>
