<?php /** @var string $site */ ?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title><?= esc($site) ?></title>
</head>
<body style="margin:0;padding:0;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#0f1b33;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f7fb;padding:24px 12px;">
  <tr><td align="center">
    <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e3e9f3;">
      <tr><td style="background:#10294d;padding:22px 28px;">
        <span style="font-size:20px;font-weight:700;color:#ffffff;letter-spacing:.3px;"><?= esc($site) ?></span>
        <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#ff7a1a;margin-left:6px;"></span>
      </td></tr>
      <tr><td style="padding:30px 28px 10px;">
        <?= $this->renderSection('body') ?>
      </td></tr>
      <tr><td style="padding:16px 28px 26px;border-top:1px solid #e3e9f3;">
        <p style="margin:0;line-height:1.5;font-size:12px;color:#5b6b86;"><?= $this->renderSection('footer') ?></p>
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
