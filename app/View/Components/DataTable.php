<?php

namespace App\View\Components;

use Illuminate\View\Component;

class DataTable extends Component
{
    public function __construct(
        public string  $title       = '',
        public         $rows        = null,
        public array   $columns     = [],
        public ?string $exportUrl   = null,
        public ?string $searchUrl   = null,
        public ?string $createUrl   = null,
        public string  $createText  = 'Add new',
        public string  $createIcon  = 'bi-plus-circle-fill',
        public string  $emptyMsg    = 'No records found',
        // Search field config: [['name'=>'name','placeholder'=>'Search name...','type'=>'text'], ...]
        public array   $searchFields = [],
    ) {}

    public function render()
    {
        return view('components.data-table');
    }
}