<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\CmsPageSection;
use App\Models\PageHero;
use App\Models\SiteSetting;
use App\Support\WebsiteTemplate;
use Illuminate\Http\Request;

class AdmissionController extends Controller
{
    public function show()
    {
        $sections = CmsPageSection::forPage(tenant('id'), 'admission');
        $hero     = PageHero::forPage('admissions');
        return view(WebsiteTemplate::view('admissions'), compact('sections', 'hero'));
    }

    public function store(Request $request)
    {
        $fieldRules = [
            'student_name' => ['string', 'max:150'],
            'first_name' => ['string', 'max:80'],
            'last_name' => ['string', 'max:80'],
            'date_of_birth' => ['date', 'before:today'],
            'gender' => ['in:male,female,other'],
            'nationality' => ['string', 'max:80'],
            'religion' => ['string', 'max:80'],
            'address' => ['string', 'max:500'],
            'parent_name' => ['string', 'max:150'],
            'relationship' => ['string', 'max:80'],
            'parent_email' => ['email', 'max:200'],
            'parent_phone' => ['string', 'max:20'],
            'occupation' => ['string', 'max:120'],
            'annual_income' => ['string', 'max:80'],
            'applying_for_class' => ['string', 'max:50'],
            'previous_school' => ['string', 'max:150'],
            'last_class' => ['string', 'max:80'],
            'message' => ['string', 'max:1000'],
        ];

        $defaultVisible = [
            'first_name', 'last_name', 'date_of_birth', 'gender', 'nationality', 'religion', 'address',
            'parent_name', 'relationship', 'parent_email', 'parent_phone', 'occupation', 'annual_income',
            'applying_for_class', 'previous_school', 'last_class', 'message',
        ];
        $defaultRequired = ['first_name', 'date_of_birth', 'gender', 'parent_name', 'parent_email', 'parent_phone', 'applying_for_class'];
        $visible = $this->jsonSetting('admission_visible_fields', $defaultVisible);
        $required = array_intersect($this->jsonSetting('admission_required_fields', $defaultRequired), $visible);

        $rules = [];
        foreach ($fieldRules as $field => $rule) {
            $rules[$field] = array_merge(in_array($field, $required, true) ? ['required'] : ['nullable'], $rule);
        }

        $data = $request->validate($rules);

        $studentName = trim($data['student_name'] ?? trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? '')));
        $studentName = $studentName !== '' ? $studentName : 'Unnamed Applicant';
        $messageParts = array_filter([
            $data['message'] ?? null,
            ! empty($data['nationality']) ? 'Nationality: ' . $data['nationality'] : null,
            ! empty($data['religion']) ? 'Religion: ' . $data['religion'] : null,
            ! empty($data['relationship']) ? 'Relationship: ' . $data['relationship'] : null,
            ! empty($data['occupation']) ? 'Guardian occupation: ' . $data['occupation'] : null,
            ! empty($data['annual_income']) ? 'Annual income: ' . $data['annual_income'] : null,
            ! empty($data['previous_school']) ? 'Previous school: ' . $data['previous_school'] : null,
            ! empty($data['last_class']) ? 'Last class/grade: ' . $data['last_class'] : null,
        ]);

        Admission::create([
            'student_name' => $studentName,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'gender' => $data['gender'] ?? null,
            'applying_for_class' => $data['applying_for_class'] ?? '',
            'parent_name' => $data['parent_name'] ?? '',
            'parent_email' => $data['parent_email'] ?? '',
            'parent_phone' => $data['parent_phone'] ?? '',
            'address' => $data['address'] ?? null,
            'message' => implode("\n", $messageParts),
        ]);

        return back()->with('success', SiteSetting::get('admission_success_message', 'Your application has been submitted successfully.'));
    }

    private function jsonSetting(string $key, array $default): array
    {
        $value = SiteSetting::get($key);
        $decoded = is_string($value) ? json_decode($value, true) : null;

        return is_array($decoded) ? array_values($decoded) : $default;
    }
}
