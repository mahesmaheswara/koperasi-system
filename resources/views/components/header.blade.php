<header class="bg-blue-950 text-white p-4 shadow-md flex justify-between items-center border-b border-blue-900/50">
    <div class="flex items-center space-x-3">
        <h1 class="text-xl font-bold tracking-tight text-blue-50">@yield('title', 'Dashboard')</h1>
    </div>
    <div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="group flex items-center bg-red-500/10 hover:bg-red-600 border border-red-500/50 hover:border-red-600 px-4 py-1.5 rounded-lg text-red-500 hover:text-white text-sm font-semibold transition-all duration-200">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                Logout
            </button>
        </form>
    </div>
</header>