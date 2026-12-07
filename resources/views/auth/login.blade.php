@extends('layouts.auth')

@section('title', 'Masuk - Prevanta Posyandu Jambu 77')

@section('side_title')
    Pantau Tumbuh Kembang<br>Si Kecil Bersama Kami
@endsection

@section('side_subtitle')
    Bergabung dengan ribuan orang tua di Posyandu Jambu 77 dalam mewujudkan generasi bebas stunting.
@endsection

@section('mobile_hero_title', 'Pantau Tumbuh Kembang Si Kecil Bersama Kami')
@section('mobile_hero_subtitle', 'Posyandu Jambu 77 · Wujudkan generasi bebas stunting.')

@section('mobile_back_link')
    <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 min-h-[44px] text-xs font-semibold text-[#7a2137]/80 hover:text-[#7a2137] transition">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        <span>Kembali ke Beranda</span>
    </a>
@endsection

@section('content')
    <!-- Header -->
    <div class="mb-6 lg:mb-8">
        <a href="{{ url('/') }}" class="hidden lg:inline-flex items-center gap-1.5 text-white/65 text-xs font-medium hover:text-white transition mb-5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Kembali ke Beranda
        </a>
        <p class="text-white/75 text-xs sm:text-sm font-semibold tracking-wide">Selamat Datang</p>
        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-white mt-1 leading-tight">
            Masuk ke Akun Anda
        </h1>
        <p class="text-white/70 text-xs sm:text-sm mt-2 leading-relaxed">
            Lanjutkan perjalanan bersama Prevanta <br class="hidden sm:inline">untuk mendukung tumbuh kembang si kecil.
        </p>
    </div>

    <!-- Session success -->
    @if (session('success'))
        <div class="bg-emerald-400/20 border border-emerald-300/45 rounded-2xl p-4 mb-6">
            <div class="flex items-start gap-2.5">
                <svg class="w-4 h-4 text-emerald-200 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <p class="text-emerald-100 text-xs leading-relaxed font-medium">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    <!-- Session errors -->
    @if ($errors->any())
        <div class="bg-red-400/15 border border-red-300/40 rounded-2xl p-4 mb-6">
            <div class="flex items-center gap-2 mb-2">
                <svg class="w-4 h-4 text-red-300 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <span class="text-red-200 text-sm font-semibold">Login Gagal</span>
            </div>
            @foreach ($errors->all() as $error)
                <p class="text-red-200 text-xs">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Form -->
    <form action="{{ route('login.post') }}" method="POST" class="space-y-4 sm:space-y-5">
        @csrf

        <!-- Email -->
        <div>
            <label class="label" for="email">Email</label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-white/55 pointer-events-none">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </span>
                <input type="email" id="email" name="email"
                       class="input-field @error('email') error @enderror"
                       placeholder="Masukkan email"
                       value="{{ old('email') }}"
                       autocomplete="email" required>
            </div>
            @error('email')
                <p class="error-msg">
                    <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    {{ $message }}
                </p>
            @enderror
        </div>

        <!-- Kata Sandi -->
        <div>
            <label class="label" for="password">Kata Sandi</label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-white/55 pointer-events-none">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
                <input type="password" id="password" name="password"
                       class="input-field @error('password') error @enderror !pr-12"
                       placeholder="Masukkan kata sandi"
                       autocomplete="current-password" required>
                <button type="button" onclick="togglePass()" aria-label="Tampilkan atau sembunyikan kata sandi"
                        class="absolute right-0.5 top-1/2 -translate-y-1/2 w-11 h-11 flex items-center justify-center text-white/65 hover:text-white transition cursor-pointer">
                    <svg id="eyeIcon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="error-msg">
                    <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    {{ $message }}
                </p>
            @enderror
        </div>

        <!-- Lupa Kata Sandi -->
        <div class="flex justify-end -mt-1">
            <a href="{{ route('password.request') }}" class="inline-flex items-center min-h-[44px] text-xs text-white/75 hover:text-white font-medium transition">
                Lupa kata sandi?
            </a>
        </div>

        <!-- Submit -->
        <button type="submit"
                class="w-full min-h-[50px] py-3.5 rounded-full bg-white/20 border border-white/30 text-white font-bold text-base tracking-wide hover:bg-white hover:text-[#9b2c45] active:scale-[0.99] transition-all duration-200 shadow-lg cursor-pointer">
            Masuk
        </button>

        <!-- Divider -->
        <div class="relative flex items-center gap-4 my-2">
            <div class="flex-1 h-px bg-white/20"></div>
            <span class="text-white/60 text-xs font-medium">Atau</span>
            <div class="flex-1 h-px bg-white/20"></div>
        </div>

        <!-- Register link -->
        <p class="text-center text-white/75 text-sm leading-relaxed">
            Belum punya akun?
            <a href="{{ route('registrasi') }}" class="inline-flex items-center min-h-[44px] px-1 font-extrabold text-white hover:text-rose-200 transition underline underline-offset-4 decoration-white/50">
                Daftar
            </a>
            sebagai
            <span class="font-bold text-rose-200">Orang Tua</span>
        </p>
    </form>
@endsection

@push('scripts')
<script>
function togglePass() {
    const field = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    const isHidden = field.type === 'password';
    field.type = isHidden ? 'text' : 'password';
    icon.innerHTML = isHidden
        ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>'
        : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>';
}
</script>
@endpush
