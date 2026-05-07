@props(['user', 'size' => 36])

@if ($user->profile_pic && file_exists(storage_path('app/public/' . $user->profile_pic)))
    <img src="{{ $user->profileUrl() }}"
        style="width:{{ $size }}px;height:{{ $size }}px;border-radius:50%;object-fit:cover"
        alt="{{ $user->name }}">
@else
    <div
        style="
        width:{{ $size }}px;height:{{ $size }}px;border-radius:50%;
        background:var(--color-background-info);
        color:var(--color-text-info);
        display:flex;align-items:center;justify-content:center;
        font-weight:500;font-size:{{ round($size * 0.38) }}px;
        flex-shrink:0
    ">
        {{ $user->initials() }}</div>
@endif
