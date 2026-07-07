<?php

namespace App\Services;

use App\Mail\SchoolWelcomeMail;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\SchoolRegistration;
use App\Models\Tenant;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends and tracks the "your school is ready" notifications fired when a
 * registration is approved. Email is live; SMS is scaffolded for when the
 * SMS gateway API is added (see sendWelcomeSms()).
 *
 * Every send records its outcome back onto the registration row so Super
 * Admin can see delivery status and re-send if needed.
 */
class RegistrationNotifier
{
    public function __construct(private TenantProvisioningService $provisioning) {}

    /**
     * Send the welcome email for an approved registration and record the result.
     * Never throws — a mail failure must not roll back an approval.
     */
    public function sendWelcomeEmail(SchoolRegistration $reg, Tenant $tenant, ?string $plainPassword = null): bool
    {
        try {
            Mail::to($reg->admin_email, $reg->admin_name)->send($this->buildMail($reg, $tenant, $plainPassword));

            $reg->forceFill([
                'welcome_email_status' => 'sent',
                'welcome_email_sent_at' => now(),
                'welcome_email_error' => null,
            ])->save();

            return true;
        } catch (\Throwable $e) {
            report($e);
            $reg->forceFill([
                'welcome_email_status' => 'failed',
                'welcome_email_error' => mb_substr($e->getMessage(), 0, 480),
            ])->save();

            return false;
        }
    }

    /**
     * Send a welcome SMS. Placeholder until the SMS gateway is configured —
     * records 'skipped' so the UI can show "SMS pending (no gateway)". When
     * the API is ready, replace the body of the try block with the real call.
     */
    public function sendWelcomeSms(SchoolRegistration $reg, Tenant $tenant): bool
    {
        if (blank($reg->admin_phone)) {
            return false;
        }

        // TODO: integrate SMS gateway (e.g. Sparrow / AakashSMS). For now log + mark skipped.
        Log::info('Welcome SMS pending — no SMS gateway configured', [
            'registration_id' => $reg->id,
            'phone' => $reg->admin_phone,
            'message' => $this->smsBody($reg, $tenant),
        ]);

        $reg->forceFill(['welcome_sms_status' => 'skipped'])->save();

        return false;
    }

    /** Build the fully-populated welcome mailable for a registration. */
    public function buildMail(SchoolRegistration $reg, Tenant $tenant, ?string $plainPassword = null): SchoolWelcomeMail
    {
        $centralDomain = Tenant::centralDomain();
        $loginUrl = $this->provisioning->loginUrl($tenant);

        return new SchoolWelcomeMail(
            schoolName: $reg->school_name,
            adminName: $reg->admin_name,
            adminEmail: $reg->admin_email,
            adminPhone: $reg->admin_phone,
            subdomain: $reg->subdomain,
            siteUrl: 'https://'.$reg->subdomain.'.'.$centralDomain,
            loginUrl: $loginUrl,
            resetUrl: 'https://'.$reg->subdomain.'.'.$centralDomain.'/password/request',
            planName: $this->planName($reg->plan_slug),
            billingCycle: $reg->billing_cycle ? ucfirst($reg->billing_cycle) : 'Monthly',
            supportEmail: PlatformSetting::get('support_email', config('mail.from.address') ?: 'support@shikshara.com'),
            adminPassword: $plainPassword,
        );
    }

    private function planName(?string $slug): string
    {
        if (! $slug) {
            return 'Shikshara';
        }

        return Plan::where('slug', $slug)->value('name')
            ?? 'Shikshara '.ucfirst($slug);
    }

    private function smsBody(SchoolRegistration $reg, Tenant $tenant): string
    {
        $url = $reg->subdomain.'.'.Tenant::centralDomain();

        return "Shikshara: {$reg->school_name} is live! Login at {$url}/login with your registered email. Welcome aboard.";
    }
}
