<?php
require_once __DIR__ . '/Router.php';

$input = $_GET['route'] ?? '';
$resolved = $input ? Router::resolve($input) : null;
$encoded = $resolved ? Router::encode($resolved) : '';
$redirectUrl = $encoded ? Router::makeRedirectUrl($resolved) : '';

$routeMap = Router::getRouteMap();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Route Builder</title>
    <style>
        body { font-family: Inter, sans-serif; margin: 24px; color: #111827; }
        input, button { font: inherit; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 10px; }
        button { background: #16a34a; color: white; cursor: pointer; }
        code { display: block; padding: 10px; background: #f3f4f6; border-radius: 10px; overflow-x: auto; }
        .box { margin: 18px 0; }
        .badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 10px; background: #ecfccb; border-radius: 9999px; color: #365314; font-size: 0.9rem; }
    </style>
</head>
<body>
    <h1>Router helper</h1>
    <p>Enter a route alias or a safe frontend path to generate an encoded redirect URL.</p>
    <form method="get">
        <div class="box">
            <label for="route">Route alias or path</label><br>
            <input id="route" name="route" value="<?= htmlspecialchars($input) ?>" style="width:320px; margin-top:8px;">
            <button type="submit">Encode</button>
        </div>
    </form>

    <?php if ($input !== ''): ?>
        <div class="box">
            <p class="badge">Resolved path</p>
            <code><?= htmlspecialchars($resolved ?? 'Invalid route or path') ?></code>
        </div>
        <?php if ($resolved): ?>
            <div class="box">
                <p class="badge">Encoded URL token</p>
                <code><?= htmlspecialchars($encoded) ?></code>
            </div>
            <div class="box">
                <p class="badge">Redirect page</p>
                <code><?= htmlspecialchars($redirectUrl) ?></code>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <h2>Supported route aliases</h2>
    <ul>
        <?php foreach ($routeMap as $name => $path): ?>
            <li><strong><?= htmlspecialchars($name) ?></strong>: <code><?= htmlspecialchars($path) ?></code></li>
        <?php endforeach; ?>
    </ul>
</body>
</html>
