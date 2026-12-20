{{-- For 500/503 pages. No composers, no database, no Vite: everything the page needs is inline. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Something went wrong')</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:#F5F7FA;color:#1D2939;font-family:'Plus Jakarta Sans','Hind Vadodara',system-ui,-apple-system,'Segoe UI',sans-serif;line-height:1.6}
        .card{max-width:520px;width:100%;background:#fff;border:1px solid #E4E7EC;border-radius:24px;padding:40px 32px;text-align:center}
        .code{font-size:14px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#C2410C}
        h1{margin:8px 0 12px;font-size:32px;line-height:1.15;letter-spacing:-.02em;color:#0F2A44}
        p{margin:0 0 24px;color:#475467}
        a.button{display:inline-block;padding:14px 24px;border-radius:14px;background:#0F2A44;color:#fff;font-weight:700;text-decoration:none}
        a.button:focus-visible{outline:3px solid #C2410C;outline-offset:2px}
    </style>
</head>
<body>
    <main class="card" id="content">
        @yield('content')
    </main>
</body>
</html>
