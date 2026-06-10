<style>
.security-cookie{position:fixed;left:24px;right:24px;bottom:24px;z-index:1100;display:none;align-items:center;justify-content:center;pointer-events:none}.security-cookie.show{display:flex}.security-cookie-card{pointer-events:auto;width:min(760px,100%);background:rgba(255,248,238,.97);border:1px solid var(--border,#E7DCCB);border-radius:18px;box-shadow:0 24px 70px rgba(35,41,31,.18);padding:18px;display:grid;grid-template-columns:auto 1fr auto;gap:16px;align-items:center;color:var(--text,#23291F);backdrop-filter:blur(16px)}.security-cookie-icon{width:46px;height:46px;border-radius:14px;background:var(--navy,#2D6A4F);color:#fff;display:grid;place-items:center;font-size:22px}.security-cookie-title{font-weight:900;font-size:16px;margin-bottom:4px;color:var(--navy,#2D6A4F)}.security-cookie-copy{margin:0;font-size:13px;line-height:1.6;color:var(--muted,#66705F)}.security-cookie-actions{display:flex;gap:8px;align-items:center}.security-cookie-actions button{border:0;border-radius:10px;padding:10px 14px;font-weight:800;font-size:13px;cursor:pointer;white-space:nowrap}.security-cookie-accept{background:var(--navy,#2D6A4F);color:#fff}.security-cookie-essential{background:#fff;color:var(--navy,#2D6A4F);border:1px solid var(--border,#E7DCCB)!important}@media(max-width:720px){.security-cookie{left:14px;right:14px;bottom:14px}.security-cookie-card{grid-template-columns:1fr;padding:16px}.security-cookie-icon{display:none}.security-cookie-actions{display:grid;grid-template-columns:1fr 1fr}.security-cookie-actions button{width:100%}}@media(max-width:420px){.security-cookie-actions{grid-template-columns:1fr}}
</style>
<div class="security-cookie" id="securityCookie" role="dialog" aria-live="polite" aria-label="Security and cookie notice">
    <div class="security-cookie-card">
        <div class="security-cookie-icon"><i class="bi bi-shield-check"></i></div>
        <div>
            <div class="security-cookie-title">Security & cookies</div>
            <p class="security-cookie-copy">We use essential cookies and local storage to keep login, registration, CSRF security, preferences, and basic site reliability working. No school data is shared from this notice.</p>
        </div>
        <div class="security-cookie-actions">
            <button type="button" class="security-cookie-essential" data-cookie-choice="essential">Essential only</button>
            <button type="button" class="security-cookie-accept" data-cookie-choice="accepted">Accept</button>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const key = 'shikshara_security_cookie_consent';
    const banner = document.getElementById('securityCookie');
    if (!banner || localStorage.getItem(key)) return;
    window.setTimeout(function () { banner.classList.add('show'); }, 500);
    banner.querySelectorAll('[data-cookie-choice]').forEach(function (button) {
        button.addEventListener('click', function () {
            localStorage.setItem(key, JSON.stringify({
                choice: button.getAttribute('data-cookie-choice'),
                acceptedAt: new Date().toISOString(),
                version: 1
            }));
            banner.classList.remove('show');
        });
    });
});
</script>
