<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to VidyaSetu</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 40px 20px; color: #1a1a2e; }
        .container { max-width: 580px; margin: 0 auto; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        .header { background: linear-gradient(135deg, #0d1b2e 0%, #1d3557 100%); padding: 36px 40px; text-align: center; }
        .header img { height: 40px; margin-bottom: 16px; }
        .header h1 { color: #fff; font-size: 22px; margin: 0; font-weight: 700; }
        .header p { color: #94a3b8; font-size: 13px; margin: 8px 0 0; }
        .body { padding: 36px 40px; }
        .greeting { font-size: 16px; color: #1e293b; margin-bottom: 20px; }
        .creds-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px 24px; margin: 24px 0; }
        .creds-box h3 { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #94a3b8; margin: 0 0 14px; }
        .cred-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        .cred-row:last-child { border-bottom: none; }
        .cred-label { color: #64748b; font-weight: 500; }
        .cred-value { color: #0f172a; font-family: monospace; font-weight: 600; }
        .btn { display: inline-block; background: #00d4a0; color: #0a0a0f; text-decoration: none; padding: 14px 32px; border-radius: 10px; font-weight: 700; font-size: 15px; margin: 24px 0; }
        .warning { background: #fef9c3; border: 1px solid #fde047; border-radius: 8px; padding: 12px 16px; font-size: 12px; color: #713f12; margin-top: 20px; }
        .footer { padding: 24px 40px; background: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 11px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Welcome to VidyaSetu</h1>
            <p>Bridge of Education — Run Your School, The Smart Way</p>
        </div>
        <div class="body">
            <p class="greeting">Hello {{ $adminName }},</p>
            <p style="color:#475569;font-size:14px;line-height:1.7;">
                Your school <strong>{{ $schoolName }}</strong> has been successfully provisioned on VidyaSetu.
                Your admin panel is ready — use the credentials below to log in.
            </p>

            <div class="creds-box">
                <h3>Your Login Credentials</h3>
                <div class="cred-row">
                    <span class="cred-label">School URL</span>
                    <span class="cred-value">{{ $loginUrl }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Email</span>
                    <span class="cred-value">{{ $adminEmail }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Password</span>
                    <span class="cred-value">{{ $adminPassword }}</span>
                </div>
            </div>

            <div style="text-align:center;">
                <a href="{{ $loginUrl }}" class="btn">Login to Your Dashboard →</a>
            </div>

            <div class="warning">
                ⚠️ For your security, please change your password immediately after your first login.
            </div>
        </div>
        <div class="footer">
            VidyaSetu · SaaS School Management System<br>
            You received this email because your school was registered on our platform.
        </div>
    </div>
</body>
</html>
