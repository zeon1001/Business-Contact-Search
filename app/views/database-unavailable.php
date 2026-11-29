<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Unavailable - Business Contact Search</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #f8fafc; color: #1e293b; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; line-height: 1.6; }
        main { width: 100%; max-width: 560px; padding: 40px; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 20px 25px rgba(0, 0, 0, .06); }
        .brand { margin: 0 0 24px; color: #4f46e5; font-weight: 700; }
        .status { color: #64748b; font-size: 14px; }
        h1 { margin: 8px 0 16px; font-size: 28px; line-height: 1.25; }
        p { margin: 0 0 16px; }
        .help { color: #64748b; }
        button { margin-top: 8px; padding: 12px 20px; border: 0; border-radius: 8px; background: #4f46e5; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        button:hover { background: #4338ca; }
        button:focus-visible { outline: 3px solid #818cf8; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <p class="brand">Business Contact Search</p>
        <span class="status">503 &middot; Service temporarily unavailable</span>
        <h1>We can't connect to the database</h1>
        <p>Business Contact Search needs a database connection to load this page. The database may be offline or temporarily unreachable.</p>
        <p>Please wait a moment, then try again.</p>
        <p class="help">If this keeps happening, contact your administrator so they can check the database service and connection settings.</p>
        <button type="button" onclick="window.location.reload()">Try again</button>
    </main>
</body>
</html>
