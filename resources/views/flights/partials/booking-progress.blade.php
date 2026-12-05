@php
    $steps = [
        ['Select Flight', 'M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z'],
        ['Passenger Details', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm-7 9a7 7 0 0 1 14 0'],
        ['Seats', 'M7 3v10a5 5 0 0 0 5 5h8v-2a3 3 0 0 0-3-3H9V3M11 18v3M18 18v3'],
        ['ADD-ONS', 'M4 7h16v14H4zM9 7V4h6v3M4 12h16M9 12v2M15 12v2'],
        ['Booking Review', 'M8 4H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2M9 4a3 3 0 0 1 6 0v2H9V4zm1 10 2 2 4-4'],
        ['Payment', 'M3 6h18v12H3zM3 10h18m4 5h.01'],
        ['Confirmation', 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zm-5-10 3 3 7-7'],
    ];
    $completedSegments = max(0, min($activeStep - 1, count($steps) - 1));
    $progressPercent = count($steps) > 1 ? ($completedSegments / (count($steps) - 1)) * 100 : 0;
@endphp

<nav aria-label="Booking progress" class="mb-0 overflow-x-auto bg-white px-4 pb-3 pt-3 sm:px-6">
    <div class="relative min-w-[740px] lg:min-w-0" style="position:relative;min-width:740px;">
        <div class="absolute left-[7.142857%] right-[7.142857%] top-6 h-0.5 bg-blue-100" style="position:absolute;left:7.142857%;right:7.142857%;top:24px;height:2px;background-color:#dbeafe;" aria-hidden="true">
            <span class="absolute inset-y-0 left-0 bg-[#9ec5ff]" style="position:absolute;inset-block:0;left:0;width:{{ $progressPercent }}%;background-color:#9ec5ff;"></span>
        </div>
        <ol class="grid grid-cols-7 text-center" style="display:flex;text-align:center;">
            @foreach ($steps as $index => [$step, $path])
                <li class="relative z-10 flex flex-col items-center gap-1.5" style="position:relative;z-index:10;display:flex;flex:1 1 0%;flex-direction:column;align-items:center;gap:6px;">
                    <span @class([
                        'flex h-12 w-12 items-center justify-center rounded-full',
                        'bg-[#1265d8] text-white' => $index < $activeStep,
                        'bg-[#e9f3ff] text-[#1265d8]' => $index >= $activeStep,
                    ]) style="display:flex;width:48px;height:48px;align-items:center;justify-content:center;border-radius:9999px;background-color:{{ $index < $activeStep ? '#1265d8' : '#e9f3ff' }};color:{{ $index < $activeStep ? '#ffffff' : '#1265d8' }};">
                        <svg class="h-[17px] w-[17px]" style="width:17px;height:17px;" viewBox="0 0 24 24" fill="{{ $index === 0 ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                    </span>
                    <span @class([
                        'whitespace-nowrap text-[10px] font-medium',
                        'text-[#1265d8]' => $index < $activeStep,
                        'text-slate-400' => $index >= $activeStep,
                    ]) style="white-space:nowrap;font-size:10px;font-weight:500;color:{{ $index < $activeStep ? '#1265d8' : '#94a3b8' }};">{{ $step }}</span>
                </li>
            @endforeach
        </ol>
    </div>
</nav>
