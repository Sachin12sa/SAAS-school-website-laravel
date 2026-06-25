<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HeroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'badge_text'             => ['nullable', 'string', 'max:120'],
            'heading'                => ['required', 'string', 'max:200'],
            'subheading'             => ['nullable', 'string', 'max:500'],
            'primary_button_text'    => ['nullable', 'string', 'max:60'],
            'primary_button_url'     => ['nullable', 'string', 'max:255'],
            'secondary_button_text'  => ['nullable', 'string', 'max:60'],
            'secondary_button_url'   => ['nullable', 'string', 'max:255'],
            'bg_image'               => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'bg_image_opacity'       => ['required', 'numeric', 'min:0', 'max:1'],
            // Template 1 only — the editor hides these on Template 2, so a missing
            // value must not fail validation (the saved value is simply kept).
            'bg_overlay_style'       => ['nullable', 'in:dark,light,gold'],
            'badge_style'            => ['nullable', 'in:white,gold'],
            'template_style'          => ['nullable', 'in:aurora,glass,orbital,stellar,image'],
            // Union of both templates' motion sets: Template 2 (Aurora) + Template 1 (editorial).
            'animation_style'         => ['nullable', 'in:reveal,float,drift,pulse,still,zoom,shimmer,parallax,orbit,fade,rise,underline,kenburns,sheen,none'],
            'min_height'             => ['required', 'string', 'max:20'],
            'text_align'             => ['required', 'in:center,left'],
            'show_rings'             => ['nullable', 'boolean'],
            'meta_title'             => ['nullable', 'string', 'max:120'],
            'meta_description'       => ['nullable', 'string', 'max:320'],
            'is_active'              => ['nullable', 'boolean'],
            'stats'                  => ['nullable', 'array', 'max:6'],
            'stats.*.value'          => ['required_with:stats', 'string', 'max:20'],
            'stats.*.label'          => ['required_with:stats', 'string', 'max:40'],
        ];
    }
}
