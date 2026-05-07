<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\View;

class WebsiteTemplate
{
    public static function key(): string
    {
        $key = tenant('website_template') ?: SiteSetting::get('website_template', 'template_1');

        return $key === 'template_2' ? 'template_2' : 'template_1';
    }

    public static function folder(): string
    {
        return self::key() === 'template_2' ? 'website2' : 'website';
    }

    public static function view(string $name): string
    {
        $candidate = 'tenant.website.templates.' . self::folder() . ".{$name}";

        return View::exists($candidate) ? $candidate : "tenant.website.{$name}";
    }
}
