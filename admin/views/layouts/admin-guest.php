<!doctype html>
<html lang="<?= e(current_locale()) ?>">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= e(($title ?? 'Login') . ' – Lightweight CMS') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= e(asset_url('/css/admin.css')) ?>" />
  </head>
  <body class="admin-body">
    <?= $content ?>
  </body>
</html>
