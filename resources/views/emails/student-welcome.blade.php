<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to {{ $schoolName }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f4f6fb; font-family: 'Segoe UI', Arial, sans-serif; color: #333; }
        .wrapper { max-width: 600px; margin: 40px auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        .header { background: linear-gradient(135deg, #1d4ed8 0%, #0ea5e9 100%); padding: 40px 40px 32px; text-align: center; }
        .header .logo-icon { font-size: 48px; margin-bottom: 12px; }
        .header h1 { color: #fff; font-size: 22px; font-weight: 700; letter-spacing: -.3px; }
        .header p { color: rgba(255,255,255,.8); font-size: 14px; margin-top: 6px; }
        .body { padding: 36px 40px; }
        .greeting { font-size: 18px; font-weight: 600; color: #111; margin-bottom: 12px; }
        .intro { font-size: 14px; color: #555; line-height: 1.7; margin-bottom: 28px; }
        .credentials-box { background: #f0f7ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 24px 28px; margin-bottom: 28px; }
        .credentials-box h3 { font-size: 13px; font-weight: 700; color: #1d4ed8; text-transform: uppercase; letter-spacing: .8px; margin-bottom: 16px; }
        .cred-row { display: flex; align-items: center; margin-bottom: 12px; gap: 12px; }
        .cred-row:last-child { margin-bottom: 0; }
        .cred-label { font-size: 12px; font-weight: 600; color: #6b7280; width: 90px; flex-shrink: 0; }
        .cred-value { font-size: 15px; font-weight: 700; color: #111; font-family: 'Courier New', monospace; background: #fff; border: 1px solid #e5e7eb; padding: 6px 12px; border-radius: 6px; flex: 1; word-break: break-all; }
        .cta-wrapper { text-align: center; margin-bottom: 28px; }
        .cta-btn { display: inline-block; background: linear-gradient(135deg, #1d4ed8, #0ea5e9); color: #fff; text-decoration: none; padding: 14px 36px; border-radius: 8px; font-size: 15px; font-weight: 600; letter-spacing: .2px; }
        .notice { background: #fffbeb; border-left: 4px solid #f59e0b; padding: 14px 18px; border-radius: 6px; font-size: 13px; color: #78350f; line-height: 1.6; margin-bottom: 28px; }
        .footer { border-top: 1px solid #f0f0f0; padding: 24px 40px; text-align: center; font-size: 12px; color: #9ca3af; line-height: 1.8; }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Header -->
        <div class="header">
            <div class="logo-icon">🎓</div>
            <h1>Welcome to {{ $schoolName }}</h1>
            <p>Your student account has been created</p>
        </div>

        <!-- Body -->
        <div class="body">
            <p class="greeting">Hello, {{ $studentName }}!</p>
            <p class="intro">
                Your student account has been successfully set up at <strong>{{ $schoolName }}</strong>.
                Below are your login credentials to access the student portal. Please keep them safe.
            </p>

            <!-- Credentials -->
            <div class="credentials-box">
                <h3>Your Login Credentials</h3>
                <div class="cred-row">
                    <span class="cred-label">Username</span>
                    <span class="cred-value">{{ $username }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Password</span>
                    <span class="cred-value">{{ $password }}</span>
                </div>
            </div>

            <!-- CTA -->
            <div class="cta-wrapper">
                <a href="{{ $loginUrl }}" class="cta-btn">Log In to Your Portal</a>
            </div>

            <!-- Notice -->
            <div class="notice">
                <strong>Important:</strong> For security, please change your password after your first login.
                Do not share your credentials with anyone. If you did not expect this email, contact your school administrator.
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>This is an automated email sent on behalf of <strong>{{ $schoolName }}</strong>.</p>
            <p>Please do not reply to this email.</p>
            <p style="margin-top:8px; color:#d1d5db;">Powered by Shikshara — Where schools find their flow.</p>
        </div>
    </div>
</body>
</html>
