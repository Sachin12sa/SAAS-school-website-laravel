<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Shikshara</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #F1EFE8; margin: 0; padding: 32px 16px; color: #23291F; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 6px 28px rgba(31,111,91,.12); }
        .header { background: linear-gradient(135deg, #1B5E3F 0%, #2D6A4F 100%); padding: 40px 40px 34px; text-align: center; position: relative; }
        .header .spark { display: inline-block; width: 44px; height: 44px; line-height: 44px; border-radius: 12px; background: #F5A623; color: #fff; font-size: 22px; margin-bottom: 14px; }
        .header h1 { color: #fff; font-size: 23px; margin: 0; font-weight: 800; letter-spacing: -.02em; }
        .header p { color: #C8E6D5; font-size: 13px; margin: 8px 0 0; }
        .body { padding: 34px 40px; }
        .greeting { font-size: 17px; color: #1B5E3F; font-weight: 700; margin-bottom: 12px; }
        .lead { color: #4b5563; font-size: 14.5px; line-height: 1.7; margin: 0 0 8px; }
        .box { border: 1px solid #E7DCCB; border-radius: 12px; padding: 20px 22px; margin: 22px 0; }
        .box h3 { font-size: 11px; text-transform: uppercase; letter-spacing: .1em; color: #F5A623; margin: 0 0 14px; font-weight: 800; }
        .row { padding: 9px 0; border-bottom: 1px solid #F1EFE8; font-size: 14px; }
        .row:last-child { border-bottom: none; }
        .label { color: #66705F; font-weight: 600; display: block; font-size: 12px; margin-bottom: 2px; }
        .value { color: #23291F; font-weight: 700; word-break: break-all; }
        .value.mono { font-family: 'SF Mono', Consolas, monospace; }
        .value a { color: #2D6A4F; text-decoration: none; }
        .btn-wrap { text-align: center; margin: 26px 0 8px; }
        .btn { display: inline-block; background: #2D6A4F; color: #ffffff !important; text-decoration: none; padding: 15px 40px; border-radius: 999px; font-weight: 800; font-size: 15px; }
        .steps { margin: 24px 0 6px; padding: 0; }
        .steps h3 { font-size: 11px; text-transform: uppercase; letter-spacing: .1em; color: #F5A623; margin: 0 0 12px; font-weight: 800; }
        .step { display: block; padding: 9px 0 9px 30px; position: relative; font-size: 14px; color: #3a4432; line-height: 1.5; }
        .step .n { position: absolute; left: 0; top: 8px; width: 20px; height: 20px; line-height: 20px; text-align: center; border-radius: 50%; background: #E9F3EC; color: #2D6A4F; font-size: 11px; font-weight: 800; }
        .note { background: #FFF7E6; border: 1px solid #FFE0A3; border-radius: 10px; padding: 13px 16px; font-size: 12.5px; color: #7a5312; margin-top: 22px; line-height: 1.6; }
        .help { font-size: 13px; color: #66705F; line-height: 1.7; margin-top: 22px; }
        .help a { color: #2D6A4F; font-weight: 700; text-decoration: none; }
        .footer { padding: 22px 40px 26px; background: #F8F6F0; border-top: 1px solid #E7DCCB; font-size: 11.5px; color: #98a08e; text-align: center; line-height: 1.6; }
        .footer b { color: #2D6A4F; }
        @media (max-width: 480px) { .body, .header, .footer { padding-left: 22px; padding-right: 22px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <span class="spark">✦</span>
            <h1>Welcome to Shikshara</h1>
            <p>Run your school, the smart way.</p>
        </div>

        <div class="body">
            <p class="greeting">Namaste {{ $adminName }},</p>
            <p class="lead">
                Great news, <strong>{{ $schoolName }}</strong> has been approved and is now live on Shikshara.
                Your admin panel is fully set up and ready to use. Everything you need to sign in is below.
            </p>

            {{-- Account & login details --}}
            <div class="box">
                <h3>Your Account</h3>
                <div class="row">
                    <span class="label">School Panel URL</span>
                    <span class="value mono"><a href="{{ $loginUrl }}">{{ $loginUrl }}</a></span>
                </div>
                <div class="row">
                    <span class="label">Login Email</span>
                    <span class="value mono">{{ $adminEmail }}</span>
                </div>
                <div class="row">
                    <span class="label">Password</span>
                    <span class="value mono">{{ $adminPassword ?? 'The password set by your administrator.' }}</span>
                </div>
                <div class="row">
                    <span class="label">Public Website</span>
                    <span class="value mono"><a href="{{ $siteUrl }}">{{ $siteUrl }}</a></span>
                </div>
            </div>

            {{-- Subscription details --}}
            <div class="box">
                <h3>Your Subscription</h3>
                <div class="row">
                    <span class="label">Plan</span>
                    <span class="value">{{ $planName }}</span>
                </div>
                <div class="row">
                    <span class="label">Billing Cycle</span>
                    <span class="value">{{ $billingCycle }}</span>
                </div>
                @if($adminPhone)
                <div class="row">
                    <span class="label">Registered Phone</span>
                    <span class="value mono">{{ $adminPhone }}</span>
                </div>
                @endif
            </div>

            <div class="btn-wrap">
                <a href="{{ $loginUrl }}" class="btn">Log in to your dashboard →</a>
            </div>

            {{-- First steps --}}
            <div class="steps">
                <h3>Your First Few Steps</h3>
                <span class="step"><span class="n">1</span> Log in and set up your <strong>school profile &amp; logo</strong> under Settings.</span>
                <span class="step"><span class="n">2</span> Create your <strong>academic session, classes and subjects</strong>.</span>
                <span class="step"><span class="n">3</span> Import your <strong>students and staff</strong>, a spreadsheet works via the Import Hub.</span>
                <span class="step"><span class="n">4</span> Start taking <strong>attendance and fees</strong> the same day.</span>
            </div>

            <div class="note">
                🔒 <strong>Security tip:</strong> please change this password after your first login. You can
                reset it anytime at
                <a href="{{ $resetUrl }}" style="color:#7a5312;font-weight:700;">{{ $resetUrl }}</a>.
            </div>

            <p class="help">
                Need a hand getting started? Reply to this email or reach us at
                <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>, we're happy to help with setup,
                data migration or a walkthrough.
            </p>
        </div>

        <div class="footer">
            <b>Shikshara</b> · Bridge of Education<br>
            You received this email because <b>{{ $schoolName }}</b> was registered and approved on our platform.
        </div>
    </div>
</body>
</html>
