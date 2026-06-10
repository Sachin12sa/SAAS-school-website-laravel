<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $headerTitle ?? 'Shikshara' }}</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 40px 20px; color: #1a1a2e; }
        .container { max-width: 580px; margin: 0 auto; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        .header { background: linear-gradient(135deg, {{ $accentFrom ?? '#0C447C' }} 0%, {{ $accentTo ?? '#185FA5' }} 100%); padding: 36px 40px; text-align: center; }
        .header h1 { color: #fff; font-size: 22px; margin: 0; font-weight: 700; }
        .header p { color: #cbd5e1; font-size: 13px; margin: 8px 0 0; }
        .body { padding: 36px 40px; }
        .greeting { font-size: 16px; color: #1e293b; margin-bottom: 20px; }
        .lead { color: #475569; font-size: 14px; line-height: 1.7; }
        .info-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px 24px; margin: 24px 0; }
        .info-box h3 { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #94a3b8; margin: 0 0 14px; }
        .info-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: #64748b; font-weight: 500; }
        .info-value { color: #0f172a; font-family: monospace; font-weight: 600; text-align: right; }
        .btn { display: inline-block; background: #185FA5; color: #F1EFE8; text-decoration: none; padding: 14px 32px; border-radius: 10px; font-weight: 700; font-size: 15px; margin: 24px 0; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger  { background: #fee2e2; color: #991b1b; }
        .badge-warning { background: #fef9c3; color: #854d0e; }
        .notice { border-radius: 8px; padding: 12px 16px; font-size: 12px; margin-top: 20px; }
        .notice-warning { background: #fef9c3; border: 1px solid #fde047; color: #713f12; }
        .notice-danger  { background: #fee2e2; border: 1px solid #fecaca; color: #7f1d1d; }
        .notice-info    { background: #e0f2fe; border: 1px solid #bae6fd; color: #075985; }
        .footer { padding: 24px 40px; background: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 11px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ $headerTitle ?? 'Shikshara' }}</h1>
            <p>{{ $headerSubtitle ?? 'Bridge of Education' }}</p>
        </div>
        <div class="body">
            @yield('content')
        </div>
        <div class="footer">
            Shikshara · SaaS School Management System<br>
            You received this email regarding your school's account on our platform.
        </div>
    </div>
</body>
</html>
