@component('mail::message')
# Hello {{ $user->name }},

{!! $bodyHtml !!}

Thanks,<br>
{{ config('app.name') }}
@endcomponent
