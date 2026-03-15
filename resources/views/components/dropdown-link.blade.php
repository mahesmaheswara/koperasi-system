<a {{ $attributes->merge(['class' => 'block w-full px-4 py-2.5 text-start text-sm leading-5 text-gray-700 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:text-blue-700 dark:hover:text-blue-400 focus:outline-none focus:bg-blue-50 dark:focus:bg-blue-900/20 transition duration-150 ease-in-out font-medium']) }}>
    {{ $slot }}
</a>