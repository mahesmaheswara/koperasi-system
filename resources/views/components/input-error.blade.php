@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'text-xs text-red-600 dark:text-red-400 space-y-1 mt-1 font-medium']) }}>
        @foreach ((array) $messages as $message)
            <li class="flex items-center">
                <span class="mr-1">●</span> {{ $message }}
            </li>
        @endforeach
    </ul>
@endif