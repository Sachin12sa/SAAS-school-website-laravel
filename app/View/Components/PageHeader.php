<?php

namespace App\View\Components;

use Illuminate\View\Component;

class PageHeader extends Component
{
    public function __construct(
        public string  $title = '',
        public array   $breadcrumbs = [],
        public ?string $action = null,
        public string  $actionText = 'Add new',
        public string  $actionIcon = 'bi-plus-lg',
    ) {}

    public function render()
    {
        return view('components.page-header');
    }
}