@php
    $brandName = $brandName ?? ($landingSettings['landing_brand_name'] ?? 'Shikshara');
    $seoTitle = $seoTitle ?? ($landingSettings['landing_meta_title'] ?? "{$brandName} - AI School Management Software");
    $seoDescription = $seoDescription ?? ($landingSettings['landing_meta_description'] ?? "{$brandName} is an AI-assisted school management platform for admissions, attendance, fees, exams, communication, analytics and school websites.");
    $seoUrl = $seoUrl ?? url()->current();
    $seoType = $seoType ?? 'website';
    $seoImage = $seoImage ?? asset('brand/shikshara-og.svg');
    $seoKeywords = $seoKeywords ?? 'school management software, school ERP Nepal, AI school management system, attendance software, fee management software, exam management software';
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<meta name="keywords" content="{{ $seoKeywords }}">
<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
<meta name="theme-color" content="{{ $landingTheme['primary'] ?? '#2D6A4F' }}">
<link rel="canonical" href="{{ $seoUrl }}">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<meta property="og:site_name" content="{{ $brandName }}">
<meta property="og:type" content="{{ $seoType }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoUrl }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'SoftwareApplication',
    'name' => $brandName,
    'applicationCategory' => 'EducationalApplication',
    'operatingSystem' => 'Web, Android, iOS',
    'url' => $seoUrl,
    'description' => $seoDescription,
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'NPR',
        'availability' => 'https://schema.org/InStock',
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
</script>
