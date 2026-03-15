<x-guest-layout>

<div class="relative min-h-screen flex items-center justify-center overflow-hidden">

    <!-- Background gradient -->
    <div class="absolute inset-0 bg-gradient-to-br from-blue-200 via-white to-blue-300 animate-gradient"></div>

    <!-- floating icons -->
    <div class="absolute w-full h-full pointer-events-none">
        <div class="floating-icon left-10 top-20">🪙</div>
        <div class="floating-icon right-16 top-32">🏦</div>
        <div class="floating-icon left-1/4 bottom-20">💰</div>
        <div class="floating-icon right-1/4 bottom-10">📊</div>
    </div>

    <!-- Login Card -->
    <div class="relative w-full max-w-md backdrop-blur-lg bg-white/60 dark:bg-gray-900/60 shadow-2xl rounded-2xl p-8 border border-white/30">

        <!-- Maskot -->
        <div class="flex justify-center mb-6">
            <div id="mascot" class="relative w-24 h-24">

                <!-- kepala -->
                <div class="w-24 h-24 bg-blue-500 rounded-full flex items-center justify-center shadow-xl">

                    <!-- tangan -->
                    <div id="hand-left" class="hand left-1"></div>
                    <div id="hand-right" class="hand right-1"></div>

                    <!-- mata -->
                    <div class="flex space-x-4">
                        <div class="eye"></div>
                        <div class="eye"></div>
                    </div>

                </div>

            </div>
        </div>


        <!-- Title -->
        <div class="mb-8 text-center">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                Selamat Datang Kembali
            </h2>

            <p class="text-sm text-gray-600 dark:text-gray-400 mt-2">
                Masuk ke Sistem Koperasi Tirta
            </p>
        </div>


        <x-auth-session-status class="mb-4" :status="session('status')" />


        <!-- Form -->
        <form method="POST" action="{{ route('login') }}" class="space-y-5">

            @csrf

            <!-- Email -->
            <div>

                <x-input-label for="email" :value="__('Email')" />

                <x-text-input
                    id="email"
                    class="block mt-1 w-full"
                    type="email"
                    name="email"
                    :value="old('email')"
                    required
                    autofocus
                    placeholder="nama@email.com"
                />

                <x-input-error :messages="$errors->get('email')" class="mt-2" />

            </div>


            <!-- Password -->
            <div>

                <x-input-label for="password" :value="__('Password')" />

                <x-text-input
                    id="password"
                    class="block mt-1 w-full"
                    type="password"
                    name="password"
                    required
                    placeholder="••••••••"
                />

                <x-input-error :messages="$errors->get('password')" class="mt-2" />

            </div>


            <!-- Remember -->
            <div class="flex items-center justify-between">

                <label class="flex items-center text-sm">
                    <input type="checkbox" name="remember" class="rounded border-gray-300 text-blue-600">
                    <span class="ml-2 text-gray-600 dark:text-gray-400">
                        Ingat saya
                    </span>
                </label>

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}"
                       class="text-sm font-semibold text-blue-600 hover:text-blue-700">
                        Lupa sandi?
                    </a>
                @endif

            </div>


            <!-- Button -->
            <x-primary-button class="w-full justify-center py-3 shadow-lg shadow-blue-500/30">
                Masuk ke Dashboard
            </x-primary-button>

        </form>



    </div>

</div>


<style>

.eye{
width:10px;
height:10px;
background:white;
border-radius:50%;
transition:all .2s;
}

.hand{
position:absolute;
width:18px;
height:18px;
background:#2563eb;
border-radius:50%;
top:-5px;
transition:.3s;
}

.hand.left-1{left:-5px}
.hand.right-1{right:-5px}

.hand.cover{
transform:translateY(18px);
}

.floating-icon{
position:absolute;
font-size:28px;
animation:float 6s ease-in-out infinite;
opacity:.5;
}

@keyframes float{
0%{transform:translateY(0)}
50%{transform:translateY(-20px)}
100%{transform:translateY(0)}
}

.animate-gradient{
background-size:400% 400%;
animation:gradientMove 10s ease infinite;
}

@keyframes gradientMove{
0%{background-position:0% 50%}
50%{background-position:100% 50%}
100%{background-position:0% 50%}
}

</style>


<script>

document.addEventListener("mousemove",function(e){

const eyes=document.querySelectorAll(".eye")

eyes.forEach(eye=>{

const rect=eye.getBoundingClientRect()

const x=e.clientX-rect.left
const y=e.clientY-rect.top

eye.style.transform=`translate(${x*0.02}px,${y*0.02}px)`

})

})


const password=document.getElementById("password")
const hands=document.querySelectorAll(".hand")

password.addEventListener("focus",()=>{

hands.forEach(h=>h.classList.add("cover"))

})

password.addEventListener("blur",()=>{

hands.forEach(h=>h.classList.remove("cover"))

})

</script>


</x-guest-layout>