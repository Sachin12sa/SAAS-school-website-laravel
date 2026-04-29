@component('mail::message')
# {{ $title }}

{{ $body ?: 'You have a new school notification.' }}

@if ($url)
@component('mail::button', ['url' => $url])
Open
@endcomponent
@endif

Thanks,<br>
{{ $schoolName }}
@endcomponent
