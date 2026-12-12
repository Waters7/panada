<x-layouts::auth :title="'Masuk Petugas'">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="'Masuk Petugas PANADA'" :description="'Masukkan NIP dan kata sandi. Saat pertama masuk, kata sandi = NIP lalu wajib diganti.'" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <x-passkey-verify />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            <flux:input
                name="login"
                label="NIP"
                :value="old('login')"
                type="text"
                inputmode="numeric"
                required
                autofocus
                autocomplete="username"
                placeholder="18 digit NIP"
                description="Akun lama tanpa NIP bisa memakai email."
            />

            <div class="relative">
                <flux:input
                    name="password"
                    label="Kata sandi"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="Kata sandi"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute top-0 text-sm end-0" :href="route('password.request')" wire:navigate>
                        Lupa kata sandi?
                    </flux:link>
                @endif
            </div>

            <flux:checkbox name="remember" label="Ingat saya" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                    Masuk
                </flux:button>
            </div>
        </form>

        <div class="text-sm text-center text-zinc-600 dark:text-zinc-400">
            Akun petugas dibuat oleh super admin. Lulusan? <flux:link :href="route('lulusan.masuk')">Masuk dengan NIM</flux:link>
        </div>
    </div>
</x-layouts::auth>
