<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\SchoolRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegistrationController extends Controller
{
    public function store(Request $request)
    {
        // Auto-slug the subdomain before validation
        if ($request->filled('subdomain')) {
            $request->merge(['subdomain' => Str::slug(strtolower((string) $request->subdomain))]);
        }

        $activePlanSlugs = Plan::where('is_active', true)
            ->whereNotIn('slug', ['demo'])
            ->pluck('slug')
            ->toArray();

        $validator = Validator::make($request->all(), [
            'school_name' => ['required', 'string', 'max:150'],
            'subdomain' => [
                'required',
                'string',
                'max:63',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                'unique:school_registrations,subdomain',
                'unique:tenants,subdomain',
            ],
            'admin_name' => ['required', 'string', 'max:150'],
            'admin_email' => ['required', 'email', 'unique:school_registrations,admin_email'],
            'admin_phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'school_type' => ['required', Rule::in(['primary', 'secondary', 'higher_secondary', 'university', 'other'])],
            'student_count_range' => ['nullable', 'string'],
            'plan_slug' => ['required', Rule::in($activePlanSlugs)],
            'billing_cycle' => ['nullable', Rule::in(['monthly', 'quarterly', 'yearly'])],
            'password' => ['required', 'string', \Illuminate\Validation\Rules\Password::defaults(), 'confirmed'],
            'notes' => ['nullable', 'string'],
            // Consent is required at registration — schools enter children's
            // data, so explicit agreement is a launch requirement.
            'agree_terms' => ['accepted'],
        ], [
            'subdomain.unique' => 'This subdomain is already taken. Please choose a different one.',
            'admin_email.unique' => 'A registration with this email already exists.',
            'plan_slug.in' => 'Please select a valid plan.',
            'agree_terms.accepted' => 'You must agree to the Terms of Service and Privacy Policy to register.',
        ]);

        // On error, send the user straight back to the registration form
        // (#register) instead of the top of the page (the hero).
        if ($validator->fails()) {
            return redirect(route('landing').'#register')
                ->withErrors($validator)
                ->withInput();
        }

        $data = $validator->validated();

        $reg = SchoolRegistration::create([
            'school_name' => $data['school_name'],
            'subdomain' => $data['subdomain'],
            'admin_name' => $data['admin_name'],
            'admin_email' => $data['admin_email'],
            'admin_phone' => $data['admin_phone'],
            'address' => $data['address'] ?? null,
            'school_type' => $data['school_type'],
            'student_count_range' => $data['student_count_range'] ?? null,
            'plan_slug' => $data['plan_slug'],
            'billing_cycle' => $data['billing_cycle'] ?? 'monthly',
            'admin_password' => Hash::make($data['password']),
            'request_type' => 'registration',
            'status' => 'pending',
            'notes' => $data['notes'] ?? null,
        ]);

        // Send confirmation email
        try {
            Mail::raw(
                "Dear {$data['admin_name']},\n\nThank you for registering {$data['school_name']} on Shikshara!\n\nYour application has been received and is under review. You will receive your login credentials via email once approved.\n\nApplication ID: #{$reg->id}\nSubdomain requested: {$data['subdomain']}.yoursaas.com\n\nWe'll review your application within 24 hours.\n\nBest regards,\nThe Shikshara Team",
                function ($message) use ($data) {
                    $message->to($data['admin_email'], $data['admin_name'])
                        ->subject('Shikshara — Your registration request is under review');
                }
            );
        } catch (\Throwable) {
            // Mail failure should not block registration
        }

        $successMessage = "Your registration request has been submitted! We'll review it within 24 hours and email you at {$data['admin_email']}.";

        return redirect(route('landing').'#register')
            ->with('reg_success', $successMessage);
    }

    public function demo(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email'],
            'phone' => ['required', 'string', 'max:20'],
            'school_name' => ['required', 'string', 'max:150'],
        ]);

        if ($validator->fails()) {
            return redirect(route('landing').'#demo')
                ->withErrors($validator)
                ->withInput();
        }

        $data = $validator->validated();

        SchoolRegistration::create([
            'school_name' => $data['school_name'],
            'subdomain' => Str::slug(strtolower($data['school_name'])).'-demo-'.Str::random(4),
            'admin_name' => $data['name'],
            'admin_email' => $data['email'],
            'admin_phone' => $data['phone'],
            'admin_password' => Hash::make(Str::random(16)),
            'request_type' => 'demo',
            'status' => 'pending',
        ]);

        return redirect(route('landing').'#demo')
            ->with('demo_success', "Demo request received! We'll contact you at {$data['email']} to schedule your walkthrough.");
    }

    public function contact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email'],
            'phone' => ['required', 'string', 'max:20'],
            'school_name' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        SchoolRegistration::create([
            'school_name' => $data['school_name'] ?: 'Contact inquiry',
            'subdomain' => 'contact-'.Str::random(10),
            'admin_name' => $data['name'],
            'admin_email' => $data['email'],
            'admin_phone' => $data['phone'],
            'admin_password' => Hash::make(Str::random(16)),
            'request_type' => 'demo',
            'status' => 'pending',
            'notes' => "Contact page inquiry:\n\n".$data['message'],
        ]);

        return redirect(route('landing.contact'))
            ->with('contact_success', "Message received! We'll contact you at {$data['email']}.");
    }
}
