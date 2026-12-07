@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi - Prevanta Posyandu Jambu 77')

@section('side_title')
    Pulihkan Akses Akun<br>Prevanta Anda
@endsection

@section('side_subtitle')
    Posyandu Jambu 77 melindungi keamanan data tumbuh kembang si kecil dengan verifikasi kode OTP melalui email.
@endsection

@section('mobile_hero_title', 'Pulihkan Akses Akun Prevanta Anda')
@section('mobile_hero_subtitle', 'Verifikasi keamanan 6 digit kode OTP melalui email terdaftar.')

@section('mobile_back_link')
    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 min-h-[44px] text-xs font-semibold text-[#7a2137]/80 hover:text-[#7a2137] transition">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        <span>Kembali ke Masuk</span>
    </a>
@endsection

@section('content')
    <!-- Header -->
    <div class="mb-6 lg:mb-8">
        <div class="flex flex-col items-start gap-3 mb-3">
            <a href="{{ route('login') }}" class="hidden lg:inline-flex items-center gap-1.5 text-white/65 text-xs font-medium hover:text-white transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Kembali ke Halaman Masuk
            </a>

            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/25 text-white/90 text-xs font-semibold">
                <span>Langkah 1 dari 3</span>
            </div>
        </div>

        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-white leading-tight">
            Lupa Kata Sandi?
        </h1>
        <p class="text-white/75 text-xs sm:text-sm mt-2 leading-relaxed">
            Masukkan alamat email akun Anda yang terdaftar. Kami akan mengirimkan 6 digit kode OTP ke email tersebut.
        </p>
    </div>

    <!-- Errors -->
    @if ($errors->any())
        <div class="bg-red-400/15 border border-red-300/40 rounded-2xl p-4 mb-6">
            <div class="flex items-center gap-2 mb-1.5">
                <svg class="w-4 h-4 text-red-300 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <span class="text-red-200 text-sm font-semibold">Permintaan Belum Berhasil</span>
            </div>
            @foreach ($errors->all() as $error)
                <p class="text-red-200 text-xs leading-relaxed">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Form -->
    <form id="forgotForm" action="{{ route('password.otp.send') }}" method="POST" class="space-y-5">
        @csrf

        <div>
            <label class="label" for="email">Email Akun Terdaftar</label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-white/55 pointer-events-none">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </span>
                <input type="email" id="email" name="email"
                       maxlength="100"
                       class="input-field @error('email') error @enderror"
                       placeholder="contoh@gmail.com"
                       value="{{ old('email') }}"
                       autocomplete="email" required autofocus>
            </div>
            @error('email')
                <p class="error-msg">
                    <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    {{ $message }}
                </p>
            @enderror
        </div>

        <button id="submitBtn" type="submit"
                class="w-full min-h-[50px] py-3.5 rounded-full bg-white/20 border border-white/30 text-white font-bold text-base tracking-wide hover:bg-white hover:text-[#9b2c45] active:scale-[0.99] transition-all duration-200 shadow-lg disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
            Kirim Kode OTP
        </button>

        <p class="text-center text-white/70 text-xs leading-relaxed pt-1">
            Pastikan email tersebut aktif di HP Anda agar kode OTP mudah dibaca.
        </p>
    </form>
@endsection

@push('scripts')
<script>
document.getElementById('forgotForm')?.addEventListener('submit', function () {
    const btn = document.getElementById('submitBtn');
    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Mengirim Kode OTP...';
    }
});
</script>
@endpush
