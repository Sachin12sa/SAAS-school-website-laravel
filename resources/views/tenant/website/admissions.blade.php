@extends('tenant.website.layouts.app')
@php
    $adm = $sections['admission']       ?? [];
    $fld = $sections['fields_setting']  ?? [];
    $opt = $sections['options']         ?? [];

    $activeFields   = $fld['active']   ?? [];
    $requiredFields = $fld['required'] ?? [];

    // All possible admission form fields mapped to input configs
    $allFields = [
        'Last Name'               => ['type'=>'text',   'name'=>'last_name',             'label'=>'Last Name'],
        'Gender'                  => ['type'=>'select', 'name'=>'gender',                'label'=>'Gender', 'opts'=>['Male','Female','Other']],
        'Birthday'                => ['type'=>'date',   'name'=>'birthday',              'label'=>'Date of Birth'],
        'Admission Date'          => ['type'=>'date',   'name'=>'admission_date',        'label'=>'Admission Date'],
        'Category'                => ['type'=>'text',   'name'=>'category',              'label'=>'Category'],
        'Section'                 => ['type'=>'text',   'name'=>'section',               'label'=>'Section'],
        'Religion'                => ['type'=>'text',   'name'=>'religion',              'label'=>'Religion'],
        'Caste'                   => ['type'=>'text',   'name'=>'caste',                 'label'=>'Caste'],
        'Blood Group'             => ['type'=>'select', 'name'=>'blood_group',           'label'=>'Blood Group', 'opts'=>['A+','A-','B+','B-','AB+','AB-','O+','O-']],
        'Mother Tongue'           => ['type'=>'text',   'name'=>'mother_tongue',         'label'=>'Mother Tongue'],
        'Present Address'         => ['type'=>'textarea','name'=>'present_address',      'label'=>'Present Address'],
        'Permanent Address'       => ['type'=>'textarea','name'=>'permanent_address',    'label'=>'Permanent Address'],
        'City'                    => ['type'=>'text',   'name'=>'city',                  'label'=>'City'],
        'State'                   => ['type'=>'text',   'name'=>'state',                 'label'=>'State'],
        'Student Email'           => ['type'=>'email',  'name'=>'student_email',         'label'=>'Student Email'],
        'Student Mobile No'       => ['type'=>'tel',    'name'=>'student_mobile',        'label'=>'Student Mobile No'],
        'Student Photo'           => ['type'=>'file',   'name'=>'student_photo',         'label'=>'Student Photo'],
        'Previous School Details' => ['type'=>'textarea','name'=>'previous_school',      'label'=>'Previous School Details'],
        'Guardian Name'           => ['type'=>'text',   'name'=>'guardian_name',         'label'=>'Guardian Name'],
        'Guardian Relation'       => ['type'=>'text',   'name'=>'guardian_relation',     'label'=>'Relation to Student'],
        'Father Name'             => ['type'=>'text',   'name'=>'father_name',           'label'=>'Father\'s Name'],
        'Mother Name'             => ['type'=>'text',   'name'=>'mother_name',           'label'=>'Mother\'s Name'],
        'Guardian Occupation'     => ['type'=>'text',   'name'=>'guardian_occupation',   'label'=>'Guardian Occupation'],
        'Guardian Income'         => ['type'=>'text',   'name'=>'guardian_income',       'label'=>'Annual Income'],
        'Guardian Education'      => ['type'=>'text',   'name'=>'guardian_education',    'label'=>'Education'],
        'Guardian Email'          => ['type'=>'email',  'name'=>'guardian_email',        'label'=>'Guardian Email'],
        'Guardian Mobile No'      => ['type'=>'tel',    'name'=>'guardian_mobile',       'label'=>'Guardian Mobile No'],
        'Guardian Address'        => ['type'=>'textarea','name'=>'guardian_address',     'label'=>'Guardian Address'],
        'Guardian Photo'          => ['type'=>'file',   'name'=>'guardian_photo',        'label'=>'Guardian Photo'],
        'Upload Documents'        => ['type'=>'file',   'name'=>'documents',             'label'=>'Upload Documents'],
        'Guardian City'           => ['type'=>'text',   'name'=>'guardian_city',         'label'=>'Guardian City'],
        'Guardian State'          => ['type'=>'text',   'name'=>'guardian_state',        'label'=>'Guardian State'],
    ];

    // Show active fields (if none configured, show all)
    $showFields = !empty($activeFields) ? $activeFields : array_keys($allFields);
@endphp
@section('title', ($opt['page_title'] ?? 'Admissions') . ' — ' . ($settings['school_name'] ?? ''))
@section('meta_description', $opt['meta_description'] ?? '')

@section('content')

    {{-- Banner --}}
    <div class="bg-navy py-16 px-6 relative overflow-hidden">
        @if(!empty($opt['banner_photo']))
            <img src="{{ asset('storage/'.$opt['banner_photo']) }}" alt=""
                 class="absolute inset-0 w-full h-full object-cover opacity-20">
        @endif
        <div class="max-w-7xl mx-auto relative">
            <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-2">Online Admission</p>
            <h1 class="font-display text-5xl font-bold text-white">
                {{ $adm['title'] ?? 'Make An Online Admission' }}
            </h1>
            @if(!empty($adm['description']))
                <p class="text-white/70 mt-4 max-w-2xl text-lg">{{ $adm['description'] }}</p>
            @endif
        </div>
    </div>

    <div class="max-w-5xl mx-auto px-6 py-14">

        {{-- Success message --}}
        @if(session('success'))
            <div class="mb-8 p-5 bg-green-50 border border-green-200 rounded-xl text-green-800 font-medium flex items-center gap-3">
                <svg class="w-5 h-5 flex-shrink-0 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                {{ session('success') }}
            </div>
        @endif

        {{-- Fee notice --}}
        @if(!empty($adm['fees']))
            @php $fees = collect($adm['fees'])->filter(fn($f) => !empty($f['class'])); @endphp
            @if($fees->count())
            <div class="mb-8 bg-gold-pale border border-gold/30 rounded-xl p-6">
                <h3 class="font-display text-lg font-semibold text-navy mb-4">Admission Fees</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($fees as $fee)
                    <div class="flex items-center justify-between bg-white rounded-lg px-4 py-3 shadow-sm border border-gold/10">
                        <span class="text-sm font-medium text-navy">{{ $fee['class'] }}</span>
                        @if($fee['status'] === 'Free')
                            <span class="text-xs font-bold text-green-600 bg-green-50 px-2 py-1 rounded">Free</span>
                        @else
                            <span class="text-sm font-bold text-gold">Rs. {{ number_format($fee['amount']) }}</span>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        @endif

        {{-- Application Form --}}
        <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
            <div class="bg-navy px-8 py-5">
                <h2 class="font-display text-2xl text-white font-semibold">Application Form</h2>
                <p class="text-white/60 text-sm mt-1">Fill in the details below to apply for admission</p>
            </div>

            <form method="POST" action="{{ route('admissions.store') }}" enctype="multipart/form-data" class="p-8 space-y-8">
                @csrf

                {{-- Student Information --}}
                <div>
                    <h3 class="font-semibold text-navy text-base mb-4 pb-2 border-b border-gray-100 flex items-center gap-2">
                        <span class="w-7 h-7 rounded-full bg-navy text-white text-xs flex items-center justify-center font-bold">1</span>
                        Student Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        {{-- First Name always shown --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">First Name *</label>
                            <input name="student_name" type="text" required value="{{ old('student_name') }}"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                                   placeholder="Student's first name">
                            @error('student_name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Applying For Class --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Applying For Class *</label>
                            <input name="applying_for_class" type="text" required value="{{ old('applying_for_class') }}"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                                   placeholder="e.g. Class 5, Grade 10">
                            @error('applying_for_class')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>

                        {{-- Dynamic fields --}}
                        @foreach($showFields as $fname)
                            @if(isset($allFields[$fname]))
                            @php
                                $f = $allFields[$fname];
                                $isRequired = in_array($fname, $requiredFields);
                            @endphp
                            <div @if(in_array($f['type'], ['textarea'])) class="md:col-span-2" @endif>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                    {{ $f['label'] }} {!! $isRequired ? '<span class="text-red-500">*</span>' : '' !!}
                                </label>
                                @if($f['type'] === 'select')
                                    <select name="{{ $f['name'] }}" {{ $isRequired ? 'required' : '' }}
                                            class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all bg-white">
                                        <option value="">Select {{ $f['label'] }}</option>
                                        @foreach($f['opts'] as $opt_val)
                                            <option value="{{ $opt_val }}" {{ old($f['name']) == $opt_val ? 'selected' : '' }}>{{ $opt_val }}</option>
                                        @endforeach
                                    </select>
                                @elseif($f['type'] === 'textarea')
                                    <textarea name="{{ $f['name'] }}" rows="3" {{ $isRequired ? 'required' : '' }}
                                              class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all resize-none"
                                              placeholder="{{ $f['label'] }}">{{ old($f['name']) }}</textarea>
                                @elseif($f['type'] === 'file')
                                    <input type="file" name="{{ $f['name'] }}" {{ $isRequired ? 'required' : '' }}
                                           class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-navy file:text-white hover:file:bg-navy-mid cursor-pointer">
                                @else
                                    <input type="{{ $f['type'] }}" name="{{ $f['name'] }}" {{ $isRequired ? 'required' : '' }}
                                           value="{{ old($f['name']) }}"
                                           class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                                           placeholder="{{ $f['label'] }}">
                                @endif
                                @error($f['name'])<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Parent/Guardian --}}
                <div>
                    <h3 class="font-semibold text-navy text-base mb-4 pb-2 border-b border-gray-100 flex items-center gap-2">
                        <span class="w-7 h-7 rounded-full bg-navy text-white text-xs flex items-center justify-center font-bold">2</span>
                        Parent / Guardian Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Parent / Guardian Name *</label>
                            <input name="parent_name" type="text" required value="{{ old('parent_name') }}"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                                   placeholder="Full name">
                            @error('parent_name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Email *</label>
                            <input name="parent_email" type="email" required value="{{ old('parent_email') }}"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                                   placeholder="parent@email.com">
                            @error('parent_email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Phone *</label>
                            <input name="parent_phone" type="tel" required value="{{ old('parent_phone') }}"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                                   placeholder="+977-98XXXXXXXX">
                            @error('parent_phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Address</label>
                            <input name="address" type="text" value="{{ old('address') }}"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all"
                                   placeholder="Street / City">
                        </div>
                    </div>
                </div>

                {{-- Additional message --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Additional Message</label>
                    <textarea name="message" rows="4"
                              class="w-full px-4 py-3 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all resize-none"
                              placeholder="Any additional information you'd like to provide...">{{ old('message') }}</textarea>
                </div>

                {{-- Terms --}}
                @if(!empty($adm['terms_title']) || !empty($adm['terms_description']))
                <div class="bg-gray-50 rounded-xl p-5 border border-gray-100">
                    <h4 class="font-semibold text-navy mb-2">{{ $adm['terms_title'] ?? 'Terms & Conditions' }}</h4>
                    @if(!empty($adm['terms_description']))
                        <div class="text-sm text-gray-600 leading-relaxed max-h-40 overflow-y-auto">
                            {{ $adm['terms_description'] }}
                        </div>
                    @endif
                    <label class="flex items-start gap-3 mt-4 cursor-pointer">
                        <input type="checkbox" name="terms" required class="mt-0.5 accent-navy w-4 h-4 flex-shrink-0">
                        <span class="text-sm text-gray-700">I have read and agree to the terms and conditions</span>
                    </label>
                </div>
                @endif

                {{-- Download admission form --}}
                @if(!empty($adm['admission_form']))
                <div class="flex items-center gap-3 p-4 bg-navy/5 rounded-xl border border-navy/10">
                    <svg class="w-8 h-8 text-red-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd"/>
                    </svg>
                    <div>
                        <p class="text-sm font-medium text-navy">Admission Application Form</p>
                        <a href="{{ asset('storage/'.$adm['admission_form']) }}" target="_blank"
                           class="text-xs text-gold hover:text-gold-light font-medium transition-colors">Download PDF →</a>
                    </div>
                </div>
                @endif

                <button type="submit"
                        class="w-full py-4 bg-navy hover:bg-navy-mid text-white font-semibold rounded-xl transition-all hover:-translate-y-0.5 hover:shadow-lg text-base">
                    Submit Application →
                </button>
            </form>
        </div>
    </div>

@endsection
