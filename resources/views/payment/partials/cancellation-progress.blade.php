@php
    $steps = ['Request', 'Summary', 'Confirm'];
@endphp
<nav aria-label="Cancellation progress" class="mb-6">
    <ol class="flex items-center justify-center">
        @foreach ($steps as $index => $step)
            <li class="flex items-center {{ ! $loop->last ? 'flex-1' : '' }}">
                <div class="flex flex-col items-center gap-2">
                    <span @class([
                        'flex h-9 w-9 items-center justify-center rounded-full text-sm font-bold',
                        'bg-blue-700 text-white' => $index + 1 <= $activeStep,
                        'bg-slate-200 text-slate-500' => $index + 1 > $activeStep,
                    ])>
                        @if ($index + 1 < $activeStep)
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                        @else
                            {{ $index + 1 }}
                        @endif
                    </span>
                    <span @class([
                        'text-xs font-semibold',
                        'text-blue-800' => $index + 1 <= $activeStep,
                        'text-slate-500' => $index + 1 > $activeStep,
                    ])>{{ $step }}</span>
                </div>
                @if (! $loop->last)
                    <span @class([
                        'mx-3 mb-5 h-0.5 flex-1',
                        'bg-blue-500' => $index + 1 < $activeStep,
                        'bg-slate-200' => $index + 1 >= $activeStep,
                    ]) aria-hidden="true"></span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
