<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Guest Wi-Fi</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:#F8FAFC;color:#0F172A;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.25rem}
.card{background:#fff;border:1.5px solid #E8EDF2;border-radius:18px;padding:2rem 1.4rem;max-width:400px;width:100%;text-align:center}
.ico{width:70px;height:70px;border-radius:50%;background:#FEF2F2;color:#B91C1C;display:flex;align-items:center;justify-content:center;font-size:1.8rem;margin:0 auto 1rem}
h1{font-size:1.15rem;font-weight:900;margin-bottom:.5rem}
p{font-size:.85rem;color:#64748B;line-height:1.6}
a{display:inline-flex;align-items:center;gap:.5rem;margin-top:1.25rem;padding:.8rem 1.25rem;border-radius:12px;background:#0F172A;color:#fff;font-weight:800;font-size:.85rem;text-decoration:none}
</style>
</head>
<body>
<div class="card">
  <div class="ico"><i class="fa fa-wifi"></i></div>
  <h1>Wi-Fi unavailable</h1>
  <p><?= esc($message ?? 'Guest Wi-Fi is not available right now. Please ask a staff member for help.') ?></p>
  <a href="<?= base_url() ?>"><i class="fa fa-house"></i> Go to home</a>
</div>
</body>
</html>
