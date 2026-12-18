@props([
    'title' => '',
    'description' => '',
    'backUrl' => null,
    'backText' => 'Kembali',
])

<div class="mobile-section-header bg-white p-4 rounded-sm border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        @if($backUrl)
            <div class="mb-1">
                <a href="{{ $backUrl }}" class="text-xs text-gray-500 hover:text-gray-900 inline-flex items-center gap-1 font-medium">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i> {{ $backText }}
                </a>
            </div>
        @endif
        @if($title)
            <h3 class="text-sm font-semibold text-gray-900">{{ $title }}</h3>
        @endif
        @if($description)
            <p class="text-xs text-gray-500 mt-0.5">{{ $description }}</p>
        @endif
    </div>

    @if(isset($actions))
        <div {{ $actions->attributes->class(['flex flex-wrap items-center gap-2']) }}>
            {{ $actions }}
        </div>
    @endif
</div>
