<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profil')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = (string) Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate($this->profileRules($user->id));
        $validated['email'] = filled($validated['email'] ?? null) ? $validated['email'] : null;
        if ($user->nip) {
            unset($validated['name']);   // nama petugas ber-NIP mengikuti DUK, tidak diubah sendiri
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = $user->email ? null : now();
        }

        $user->save();

        Flux::toast(variant: 'success', text: 'Profil disimpan.');
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('admin.dasbor', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && Auth::user()->email && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        // Akun petugas dibuat & dihapus oleh super admin (menu Pengguna), bukan oleh petugas sendiri.
        return false;
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">Profil</flux:heading>

    <x-pages::settings.layout :heading="'Profil'" :subheading="'Nama mengikuti DUK. Email dipakai untuk notifikasi. Masuk tetap memakai NIP.'">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            @if (auth()->user()->nip)
                <flux:input :value="auth()->user()->nip" label="NIP (untuk masuk)" type="text" readonly disabled />
            @endif
            @if (auth()->user()->nip)
                <flux:input :value="auth()->user()->name" label="Nama (dari DUK)" description="Nama mengikuti DUK. Bila keliru, hubungi super admin." type="text" readonly disabled />
            @else
                <flux:input wire:model="name" label="Nama" type="text" required autofocus autocomplete="name" />
            @endif

            <div>
                <flux:input wire:model="email" label="Email (opsional)" type="email" autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                        @if (session('status') === 'verification-link-sent')
                            <flux:text class="mt-2 font-medium !dark:text-green-400 !text-green-600">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </flux:text>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full" data-test="update-profile-button">
                        Simpan
                    </flux:button>
                </div>

            </div>
        </form>

        @if ($this->showDeleteUser)
            <livewire:pages::settings.delete-user-form />
        @endif
    </x-pages::settings.layout>
</section>
