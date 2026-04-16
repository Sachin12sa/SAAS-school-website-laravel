<?php

namespace App\View\Components;

use Illuminate\View\Component;

class FormPage extends Component
{
    public function __construct(
        public string  $title       = '',
        public string  $subtitle    = '',
        public ?string $backUrl     = null,
        public string  $action      = '',
        public string  $method      = 'POST',
        public bool    $enctype     = false,
        public string  $icon        = 'bi-person-badge-fill',
        public string  $iconColor   = 'primary',
        public string  $submitText  = 'Save',
        public string  $submitIcon  = 'bi-floppy-fill',
        public string  $submitColor = 'btn-primary',
        public         $record      = null,
    ) {}

    public function render()
    {
        return view('components.form-page');
    }
}