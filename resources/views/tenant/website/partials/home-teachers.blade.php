<section class="py-20 px-6">
    <div class="max-w-7xl mx-auto">
        <div class="flex items-end justify-between mb-12">
            <div>
                <p class="section-tag text-gold text-xs font-semibold uppercase tracking-widest mb-2">Our faculty</p>
                <h2 class="font-display text-4xl font-bold text-navy">Meet our <em class="italic text-gold">educators</em>
                </h2>
            </div>
            <a href="{{ route('teachers.index') }}"
                class="text-sm font-semibold text-gold flex items-center gap-1.5 hover:gap-3 transition-all">All teachers
                →</a>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            @foreach ($teachers as $teacher)
                <div
                    class="bg-white border border-gray-100 rounded-xl overflow-hidden text-center hover:-translate-y-1 hover:shadow-xl transition-all duration-300">
                    <div
                        class="aspect-[4/3] bg-gradient-to-br from-navy-light to-navy flex items-center justify-center">
                        @if ($teacher->photo)
                            <img src="{{ asset($teacher->photo) }}" class="w-full h-full object-cover"
                                alt="{{ $teacher->name }}">
                        @else
                            <div
                                class="w-16 h-16 rounded-full bg-gold/25 border-2 border-gold/40 flex items-center justify-center font-display text-2xl font-bold text-gold-light">
                                {{ strtoupper(substr($teacher->name, 0, 1)) }}{{ strtoupper(substr(strstr($teacher->name, ' '), 1, 1)) }}
                            </div>
                        @endif
                    </div>
                    <div class="p-5">
                        <h3 class="font-display font-semibold text-navy text-[16px] mb-0.5">{{ $teacher->name }}</h3>
                        <p class="text-gold text-[13px] font-medium mb-1">{{ $teacher->designation }}</p>
                        @if ($teacher->department)
                            <p class="text-gray-400 text-xs">{{ $teacher->department }}</p>
                        @endif
                        <div class="flex justify-center gap-2 mt-4 pt-4 border-t border-gray-100">
                            @if ($teacher->facebook)
                                <a href="{{ $teacher->facebook }}" target="_blank"
                                    class="w-7 h-7 rounded-md border border-gray-200 bg-gray-50 flex items-center justify-center text-[11px] text-gray-500 hover:bg-navy hover:text-white hover:border-navy transition-all">f</a>
                            @endif
                            @if ($teacher->twitter)
                                <a href="{{ $teacher->twitter }}" target="_blank"
                                    class="w-7 h-7 rounded-md border border-gray-200 bg-gray-50 flex items-center justify-center text-[11px] text-gray-500 hover:bg-navy hover:text-white hover:border-navy transition-all">t</a>
                            @endif
                            @if ($teacher->email)
                                <a href="mailto:{{ $teacher->email }}"
                                    class="w-7 h-7 rounded-md border border-gray-200 bg-gray-50 flex items-center justify-center text-[11px] text-gray-500 hover:bg-navy hover:text-white hover:border-navy transition-all">✉</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
