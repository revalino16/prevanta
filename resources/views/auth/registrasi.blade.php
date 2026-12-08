@extends('layouts.auth')

@section('title', 'Daftar Akun Orang Tua - Prevanta Posyandu Jambu 77')
@section('card_max_width', 'max-w-lg')

@section('side_title')
    Pantau Tumbuh Kembang<br>Si Kecil Bersama Kami
@endsection

@section('side_subtitle')
    Bergabung dengan ribuan orang tua di Posyandu Jambu 77 dalam mewujudkan generasi bebas stunting.
@endsection

@section('mobile_hero_title', 'Pantau Tumbuh Kembang Si Kecil Bersama Kami')
@section('mobile_hero_subtitle', 'Posyandu Jambu 77 · Wujudkan generasi bebas stunting.')

@section('mobile_back_link')
    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 min-h-[44px] text-xs font-semibold text-[#7a2137]/80 hover:text-[#7a2137] transition">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        <span>Kembali ke Masuk</span>
    </a>
@endsection

@section('content')
    <!-- Header -->
    <div class="mb-6 lg:mb-7">
        <a href="{{ route('login') }}"
            class="hidden lg:inline-flex items-center gap-1.5 text-white/65 text-xs font-medium hover:text-white transition mb-5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Kembali ke Masuk
        </a>
        <p class="text-white/75 text-xs sm:text-sm font-semibold tracking-wide">Daftar Akun Orang Tua</p>
        <h1 class="text-2xl sm:text-3xl xl:text-4xl font-black text-white mt-1 leading-tight">
            Bergabung Bersama <br class="hidden sm:inline">Prevanta
        </h1>
        <p class="text-white/70 text-xs sm:text-sm mt-2 leading-relaxed">
            Daftarkan akun Anda untuk memantau tumbuh kembang anak serta mendapatkan informasi dan edukasi kesehatan.
        </p>
    </div>

    <!-- Session Errors (from server validation) -->
    @if ($errors->any())
        <div class="alert-box mb-5">
            <div class="flex items-center gap-2 mb-2">
                <svg class="w-4 h-4 text-red-300 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                        clip-rule="evenodd" />
                </svg>
                <span class="text-red-200 text-xs font-semibold">Mohon periksa kembali data Anda:</span>
            </div>
            <ul class="space-y-1">
                @foreach ($errors->all() as $error)
                    <li class="text-red-200 text-xs flex items-start gap-1.5">
                        <span class="text-red-300 mt-0.5">&bull;</span>
                        <span>{{ $error }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Registration Form -->
    <form id="registerForm" action="{{ route('registrasi.post') }}" method="POST" novalidate>
        @csrf

        <!-- Alert Box (client-side validation) -->
        <div id="clientAlert" class="alert-box hidden mb-5">
            <div class="flex items-center gap-2 mb-1.5">
                <svg class="w-4 h-4 text-red-300 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                        clip-rule="evenodd" />
                </svg>
                <span class="text-red-200 text-xs font-semibold">Mohon lengkapi semua field berikut:</span>
            </div>
            <ul id="clientAlertList" class="space-y-1"></ul>
        </div>

        <!-- Row 1: Nama + NIK -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
            <!-- Nama -->
            <div>
                <label class="label" for="name">Nama Lengkap Orang Tua</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-white/55 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </span>
                    <input type="text" id="name" name="name"
                        class="input-field @error('name') error @enderror" placeholder="Masukkan nama lengkap"
                        value="{{ old('name') }}" minlength="2" maxlength="60" autocomplete="name">
                </div>
                @error('name')
                    <p class="error-msg">
                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd" />
                        </svg>
                        {{ $message }}
                    </p>
                @enderror
                <p class="error-msg hidden" id="name-err"></p>
            </div>

            <!-- NIK -->
            <div>
                <label class="label" for="nik">NIK</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-white/55 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" />
                        </svg>
                    </span>
                    <input type="text" id="nik" name="nik"
                        class="input-field @error('nik') error @enderror" placeholder="16 digit angka"
                        value="{{ old('nik') }}" maxlength="16" inputmode="numeric">
                </div>
                @error('nik')
                    <p class="error-msg">
                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd" />
                        </svg>
                        {{ $message }}
                    </p>
                @enderror
                <p class="error-msg hidden" id="nik-err"></p>
            </div>
        </div>

        <!-- Row 2: Email + No HP (Paired contact fields so Password & Confirm stay together on mobile) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
            <!-- Email -->
            <div>
                <label class="label" for="email">Email</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-white/55 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </span>
                    <input type="email" id="email" name="email"
                        class="input-field @error('email') error @enderror" placeholder="Masukkan email"
                        value="{{ old('email') }}" maxlength="100" autocomplete="email">
                </div>
                @error('email')
                    <p class="error-msg">
                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd" />
                        </svg>
                        {{ $message }}
                    </p>
                @enderror
                <p class="error-msg hidden" id="email-err"></p>
            </div>

            <!-- No HP -->
            <div>
                <label class="label" for="no_hp">No. HP</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-white/55 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                    </span>
                    <input type="text" id="no_hp" name="no_hp"
                        class="input-field @error('no_hp') error @enderror" placeholder="08xxxxxxxxxx"
                        value="{{ old('no_hp') }}" maxlength="13" inputmode="numeric">
                </div>
                @error('no_hp')
                    <p class="error-msg">
                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd" />
                        </svg>
                        {{ $message }}
                    </p>
                @enderror
                <p class="error-msg hidden" id="no_hp-err"></p>
            </div>
        </div>

        <!-- Row 3: Password + Konfirmasi Password -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
            <!-- Password -->
            <div>
                <label class="label" for="password">Kata Sandi</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-white/55 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </span>
                    <input type="password" id="password" name="password"
                        class="input-field @error('password') error @enderror !pr-12"
                        placeholder="8–64 karakter" minlength="8" maxlength="64" autocomplete="new-password">
                    <button type="button" onclick="togglePass('password','eyePass')"
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                        class="absolute right-0.5 top-1/2 -translate-y-1/2 w-11 h-11 flex items-center justify-center text-white/65 hover:text-white transition cursor-pointer">
                        <svg id="eyePass" class="w-4 h-4" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="error-msg">
                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd" />
                        </svg>
                        {{ $message }}
                    </p>
                @enderror
                <p class="error-msg hidden" id="password-err"></p>
            </div>

            <!-- Konfirmasi Password -->
            <div>
                <label class="label" for="password_confirmation">Konfirmasi Kata Sandi</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-white/55 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </span>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                        class="input-field !pr-12" placeholder="Ulangi kata sandi"
                        minlength="8" maxlength="64" autocomplete="new-password">
                    <button type="button" onclick="togglePass('password_confirmation','eyeConfirm')"
                        aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                        class="absolute right-0.5 top-1/2 -translate-y-1/2 w-11 h-11 flex items-center justify-center text-white/65 hover:text-white transition cursor-pointer">
                        <svg id="eyeConfirm" class="w-4 h-4" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                <p class="error-msg hidden" id="password_confirmation-err"></p>
            </div>
        </div>

        <!-- Row 4: Jenis Kelamin + Hubungan dg Balita -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
            <!-- Jenis Kelamin -->
            <div>
                <label class="label" for="jenis_kelamin">Jenis Kelamin</label>
                <div class="relative">
                    <select id="jenis_kelamin" name="jenis_kelamin"
                        class="select-field @error('jenis_kelamin') error @enderror">
                        <option value="" disabled {{ old('jenis_kelamin') ? '' : 'selected' }}>Pilih jenis kelamin</option>
                        <option value="laki-laki" {{ old('jenis_kelamin') == 'laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="perempuan" {{ old('jenis_kelamin') == 'perempuan' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-white/60 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </div>
                @error('jenis_kelamin')
                    <p class="error-msg">
                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd" />
                        </svg>
                        {{ $message }}
                    </p>
                @enderror
                <p class="error-msg hidden" id="jenis_kelamin-err"></p>
            </div>

            <!-- Hubungan dengan Balita -->
            <div>
                <label class="label" for="hubungan_dengan_balita">Hubungan dengan Balita</label>
                <div class="relative">
                    <select id="hubungan_dengan_balita" name="hubungan_dengan_balita"
                        class="select-field @error('hubungan_dengan_balita') error @enderror">
                        <option value="" disabled {{ old('hubungan_dengan_balita') ? '' : 'selected' }}>Pilih hubungan</option>
                        <option value="orangtua" {{ old('hubungan_dengan_balita') == 'orangtua' ? 'selected' : '' }}>Orang Tua</option>
                        <option value="wali" {{ old('hubungan_dengan_balita') == 'wali' ? 'selected' : '' }}>Wali</option>
                    </select>
                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-white/60 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </div>
                @error('hubungan_dengan_balita')
                    <p class="error-msg">
                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd" />
                        </svg>
                        {{ $message }}
                    </p>
                @enderror
                <p class="error-msg hidden" id="hubungan_dengan_balita-err"></p>
            </div>
        </div>

        <!-- Row 5: Alamat Lengkap -->
        <div class="mb-6">
            <label class="label" for="alamat">Alamat Lengkap Domisili</label>
            <div class="relative">
                <span class="absolute left-3.5 top-3.5 text-white/55 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </span>
                <textarea id="alamat" name="alamat" rows="2"
                    class="input-field resize-none @error('alamat') error @enderror"
                    placeholder="Contoh: Jl. Melati No. 12, RT 02/RW 01, Desa Rowo Indah"
                    minlength="5" maxlength="500" autocomplete="street-address">{{ old('alamat') }}</textarea>
            </div>
            @error('alamat')
                <p class="error-msg">
                    <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                            clip-rule="evenodd" />
                    </svg>
                    {{ $message }}
                </p>
            @enderror
            <p class="error-msg hidden" id="alamat-err"></p>
        </div>

        <!-- Submit Button -->
        <button type="submit" id="submitBtn"
            class="w-full min-h-[50px] py-3.5 rounded-full bg-white/20 border border-white/30 text-white font-bold text-base tracking-wide hover:bg-white hover:text-[#9b2c45] active:scale-[0.99] transition-all duration-200 shadow-lg cursor-pointer">
            Daftar
        </button>

        <!-- Login link -->
        <p class="text-center text-white/75 text-sm mt-5">
            Sudah punya akun?
            <a href="{{ route('login') }}"
                class="inline-flex items-center min-h-[44px] px-1 font-bold text-white hover:text-rose-200 transition underline underline-offset-4">
                Masuk di sini
            </a>
        </p>
    </form>
@endsection

@push('scripts')
    <script>
        // --- Toggle Password Visibility ---
        function togglePass(fieldId, iconId) {
            const field = document.getElementById(fieldId);
            const icon = document.getElementById(iconId);
            const isHidden = field.type === 'password';
            field.type = isHidden ? 'text' : 'password';
            icon.innerHTML = isHidden ?
                '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>' :
                '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>';
        }

        // --- Live NIK: allow only digits ---
        document.getElementById('nik').addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '');
        });

        // --- Live No HP: allow only digits ---
        document.getElementById('no_hp').addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '');
        });

        // --- Live Name: allow only letters and spaces (max 60 chars) ---
        document.getElementById('name').addEventListener('input', function() {
            this.value = this.value
                .replace(/[^a-zA-Z\s]/g, '')
                .replace(/^\s+/, '')
                .replace(/\s{2,}/g, ' ')
                .slice(0, 60);
        });

        // --- Client-side validation on submit ---
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const errors = [];
            const fields = {
                name: { el: document.getElementById('name'), label: 'Nama Lengkap' },
                nik: { el: document.getElementById('nik'), label: 'NIK' },
                email: { el: document.getElementById('email'), label: 'Email' },
                no_hp: { el: document.getElementById('no_hp'), label: 'No. HP' },
                jenis_kelamin: { el: document.getElementById('jenis_kelamin'), label: 'Jenis Kelamin' },
                hubungan_dengan_balita: { el: document.getElementById('hubungan_dengan_balita'), label: 'Hubungan dengan Balita' },
                alamat: { el: document.getElementById('alamat'), label: 'Alamat Lengkap' },
                password: { el: document.getElementById('password'), label: 'Kata Sandi' },
                password_confirmation: { el: document.getElementById('password_confirmation'), label: 'Konfirmasi Kata Sandi' },
            };

            Object.keys(fields).forEach(key => {
                const errEl = document.getElementById(key + '-err');
                if (errEl) {
                    errEl.classList.add('hidden');
                    errEl.textContent = '';
                }
                fields[key].el.classList.remove('error');
            });

            function addErr(key, msg) {
                fields[key].el.classList.add('error');
                const errEl = document.getElementById(key + '-err');
                if (errEl) {
                    errEl.textContent = msg;
                    errEl.classList.remove('hidden');
                }
                errors.push(msg);
            }

            const nameVal = fields.name.el.value.trim().replace(/\s+/g, ' ');
            fields.name.el.value = nameVal;
            if (!nameVal) {
                addErr('name', 'Nama lengkap wajib diisi.');
            } else if (nameVal.length < 2) {
                addErr('name', 'Nama lengkap minimal 2 karakter.');
            } else if (nameVal.length > 60) {
                addErr('name', 'Nama lengkap maksimal 60 karakter.');
            } else if (!/^[a-zA-Z]+(?:\s[a-zA-Z]+)*$/.test(nameVal)) {
                addErr('name', 'Nama lengkap hanya boleh berisi huruf dan spasi.');
            }

            const nikVal = fields.nik.el.value.trim();
            if (!nikVal) {
                addErr('nik', 'NIK wajib diisi.');
            } else if (!/^\d{16}$/.test(nikVal)) {
                addErr('nik', 'NIK harus tepat 16 digit angka.');
            }

            const emailVal = fields.email.el.value.trim();
            if (!emailVal) {
                addErr('email', 'Email wajib diisi.');
            } else if (emailVal.length > 100) {
                addErr('email', 'Email maksimal 100 karakter.');
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
                addErr('email', 'Format email tidak valid.');
            }

            const hpVal = fields.no_hp.el.value.trim();
            if (!hpVal) {
                addErr('no_hp', 'No. HP wajib diisi.');
            } else if (!/^\d{8,13}$/.test(hpVal)) {
                addErr('no_hp', 'No. HP harus antara 8-13 digit angka.');
            }

            if (!fields.jenis_kelamin.el.value) {
                addErr('jenis_kelamin', 'Jenis kelamin wajib dipilih.');
            }

            if (!fields.hubungan_dengan_balita.el.value) {
                addErr('hubungan_dengan_balita', 'Hubungan dengan balita wajib dipilih.');
            }

            const alamatVal = fields.alamat.el.value.trim();
            fields.alamat.el.value = alamatVal;
            if (!alamatVal) {
                addErr('alamat', 'Alamat lengkap wajib diisi.');
            } else if (alamatVal.length < 5) {
                addErr('alamat', 'Alamat lengkap minimal 5 karakter.');
            } else if (alamatVal.length > 500) {
                addErr('alamat', 'Alamat lengkap maksimal 500 karakter.');
            }

            const passVal = fields.password.el.value;
            if (!passVal) {
                addErr('password', 'Kata sandi wajib diisi.');
            } else if (passVal.length < 8) {
                addErr('password', 'Kata sandi minimal 8 karakter.');
            } else if (passVal.length > 64) {
                addErr('password', 'Kata sandi maksimal 64 karakter.');
            }

            const confirmVal = fields.password_confirmation.el.value;
            if (!confirmVal) {
                addErr('password_confirmation', 'Konfirmasi kata sandi wajib diisi.');
            } else if (passVal && confirmVal !== passVal) {
                addErr('password_confirmation', 'Konfirmasi kata sandi tidak cocok.');
            }

            const alertBox = document.getElementById('clientAlert');
            const alertList = document.getElementById('clientAlertList');
            if (errors.length > 0) {
                e.preventDefault();
                alertList.innerHTML = errors.map(msg =>
                    `<li class="text-red-200 text-xs flex items-start gap-1.5"><span class="text-red-300 mt-0.5">&bull;</span><span>${msg}</span></li>`
                ).join('');
                alertBox.classList.remove('hidden');
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                alertBox.classList.add('hidden');
            }
        });
    </script>
@endpush
