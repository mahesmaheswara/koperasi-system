<header class="bg-gray-900 text-white p-4 flex justify-between items-center">
    <h1 class="text-lg font-semibold">@yield('title', 'Dashboard')</h1>
    <div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="bg-red-600 px-3 py-1 rounded">Logout</button>
        </form>
    </div>
</header>