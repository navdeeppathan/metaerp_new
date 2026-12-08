@extends('layouts.app')

@section('title', 'Profile')

@section('content')
<div class="-m-6 min-h-full bg-[#f1f5f9]" x-data="profilePage()">
    <!-- Header (Exact React FusePageSimple Header) -->
    <div class="bg-white border-b border-slate-200 flex flex-col">
        <img
            class="h-40 object-cover w-full"
            src="{{ asset('assets/images/profile-wallpaper.jpg') }}"
            alt="Profile Cover"
        />

        <div class="flex flex-col items-center max-w-5xl w-full mx-auto px-8">
            <!-- Avatar overlapping cover -->
            <div class="-mt-20 rounded-full">
                @php
                    $displayName = $user->display_name ?: ($user->name ?: 'Root');
                    $avatarLetter = strtoupper(substr($user->username ?: $displayName, 0, 1));
                    if (strtolower($user->username ?? '') === 'root@root.com') {
                        $avatarLetter = 'U';
                    }
                @endphp
                <div class="w-32 h-32 rounded-full border-4 border-white bg-[#bdbdbd] text-white flex items-center justify-center text-3xl font-normal overflow-hidden shadow-sm select-none">
                    @if(!empty($user->photo_url))
                        <img
                            src="{{ $user->photo_url }}"
                            alt="User avatar"
                            class="w-full h-full object-cover"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                        />
                        <span class="hidden w-full h-full items-center justify-center">{{ $avatarLetter }}</span>
                    @else
                        <span>{{ $avatarLetter }}</span>
                    @endif
                </div>
            </div>

            <!-- Name & Email -->
            <div class="flex flex-col items-center mt-4 text-center">
                <div class="text-lg font-bold leading-none text-slate-900">{{ $displayName }}</div>
                <div class="text-sm text-slate-500 mt-1">{{ $user->username }}</div>
            </div>

            <!-- Tabs -->
            <div class="flex items-center justify-center gap-2 mt-4 pb-3 flex-wrap">
                <button
                    type="button"
                    @click="selectedTab = 0"
                    :class="selectedTab === 0 ? 'bg-slate-200/80 text-slate-900' : 'text-slate-600 hover:bg-slate-100'"
                    class="text-sm font-semibold min-h-[40px] px-4 py-2 rounded-full transition-colors cursor-pointer"
                >
                    Two-factor Authentication
                </button>
                <button
                    type="button"
                    @click="selectedTab = 1"
                    :class="selectedTab === 1 ? 'bg-slate-200/80 text-slate-900' : 'text-slate-600 hover:bg-slate-100'"
                    class="text-sm font-semibold min-h-[40px] px-4 py-2 rounded-full transition-colors cursor-pointer"
                >
                    Change password
                </button>
                <button
                    type="button"
                    @click="selectedTab = 2"
                    :class="selectedTab === 2 ? 'bg-slate-200/80 text-slate-900' : 'text-slate-600 hover:bg-slate-100'"
                    class="text-sm font-semibold min-h-[40px] px-4 py-2 rounded-full transition-colors cursor-pointer"
                >
                    Signature
                </button>
            </div>
        </div>
    </div>

    <!-- Content -->
    <div class="flex justify-center w-full max-w-5xl mx-auto p-6 sm:p-8">
        <!-- Tab 0: Two-factor Authentication -->
        <div x-show="selectedTab === 0" class="flex flex-col items-center mt-4 w-full">
            <h2 class="text-lg font-bold leading-none text-slate-900 mb-3">Enable Two Factor Authenticator</h2>

            <template x-if="enable2fa">
                <div class="mb-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Two-Factor Authentication is Active
                </div>
            </template>

            <!-- QR Code (Rendered from otpauth://totp/... URL) -->
            <div id="totp-qr-container" class="bg-white p-2 inline-flex items-center justify-center rounded-sm shadow-2xs"></div>

            <form @submit.prevent="submit2fa()" class="flex flex-col justify-center mt-8 w-80 max-w-full" novalidate>
                <div class="relative mb-6 mt-4">
                    <label
                        for="totp-code-input"
                        class="absolute -top-2.5 left-3 bg-[#f1f5f9] px-1 text-xs text-slate-600 z-10"
                    >
                        Enter authentication code (6 numbers) *
                    </label>
                    <input
                        id="totp-code-input"
                        type="text"
                        inputmode="numeric"
                        maxlength="6"
                        x-model="totpCode"
                        @input="totpError = ''"
                        placeholder=" "
                        class="w-full px-3.5 py-3.5 text-sm bg-transparent border rounded text-slate-900 focus:outline-none focus:ring-1"
                        :class="totpError ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : 'border-slate-400/70 focus:border-[#4f46e5] focus:ring-[#4f46e5]'"
                    />
                    <p x-show="totpError" x-text="totpError" class="mt-1 text-xs text-red-600"></p>
                </div>

                <button
                    type="submit"
                    :disabled="totpSubmitting"
                    class="w-full py-3 px-6 rounded-full bg-[#4f46e5] hover:bg-[#4338ca] text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer disabled:opacity-60"
                >
                    <span x-text="totpSubmitting ? 'Sending...' : 'Send code'"></span>
                </button>
            </form>

            <template x-if="enable2fa">
                <button
                    type="button"
                    @click="disable2fa()"
                    :disabled="totpSubmitting"
                    class="mt-4 text-xs font-semibold text-rose-600 hover:text-rose-700 hover:underline cursor-pointer"
                >
                    Disable Two-Factor Authentication
                </button>
            </template>
        </div>

        <!-- Tab 1: Change password -->
        <div x-show="selectedTab === 1" x-cloak class="flex flex-col items-center mt-4 w-full">
            <div class="mt-6">
                <h2 class="text-lg font-bold leading-none text-slate-900">Change password</h2>
            </div>

            <form @submit.prevent="submitPassword()" class="flex flex-col justify-center mt-8 w-80 max-w-full" novalidate>
                <div class="relative mb-6">
                    <label
                        for="new-password-input"
                        class="absolute -top-2.5 left-3 bg-[#f1f5f9] px-1 text-xs z-10"
                        :class="passwordError ? 'text-red-600' : 'text-slate-600'"
                    >
                        New password *
                    </label>
                    <input
                        id="new-password-input"
                        type="password"
                        x-model="password"
                        @input="passwordDirty = true"
                        class="w-full px-3.5 py-3.5 text-sm bg-transparent border rounded text-slate-900 focus:outline-none focus:ring-1"
                        :class="passwordError ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : 'border-slate-400/70 focus:border-[#4f46e5] focus:ring-[#4f46e5]'"
                    />
                    <p x-show="passwordError" x-text="passwordError" class="mt-1 text-xs text-red-600"></p>
                </div>

                <div class="relative mt-2 mb-4">
                    <label
                        for="confirm-password-input"
                        class="absolute -top-2.5 left-3 bg-[#f1f5f9] px-1 text-xs z-10"
                        :class="passwordConfirmationError ? 'text-red-600' : 'text-slate-600'"
                    >
                        New password Confirmation *
                    </label>
                    <input
                        id="confirm-password-input"
                        type="password"
                        x-model="passwordConfirmation"
                        @input="passwordDirty = true"
                        class="w-full px-3.5 py-3.5 text-sm bg-transparent border rounded text-slate-900 focus:outline-none focus:ring-1"
                        :class="passwordConfirmationError ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : 'border-slate-400/70 focus:border-[#4f46e5] focus:ring-[#4f46e5]'"
                    />
                    <p x-show="passwordConfirmationError" x-text="passwordConfirmationError" class="mt-1 text-xs text-red-600"></p>
                </div>

                <button
                    type="submit"
                    :disabled="!canSubmitPassword || passwordSubmitting"
                    :class="canSubmitPassword && !passwordSubmitting
                        ? 'bg-[#4f46e5] hover:bg-[#4338ca] text-white cursor-pointer shadow-sm'
                        : 'bg-[#d4d6db] text-slate-500 cursor-not-allowed'"
                    class="w-full mt-4 py-3 px-6 rounded-full text-sm font-semibold transition-colors"
                >
                    <span x-text="passwordSubmitting ? 'Saving...' : 'Change password'"></span>
                </button>
            </form>
        </div>

        <!-- Tab 2: Signature -->
        <div x-show="selectedTab === 2" x-cloak class="flex flex-col items-center mt-4">
            <div class="flex flex-col items-center border border-gray-500 p-2 rounded-md bg-transparent">
                <div class="text-lg font-bold leading-none text-slate-900 mt-1">Signature</div>
                <div class="text-sm text-slate-500 mt-1 mb-2">( click to update )</div>

                <div class="relative flex items-center justify-center w-[300px] min-h-[256px] border-4 border-white overflow-hidden bg-white">
                    <label for="signature-file-input" class="absolute inset-0 flex items-center justify-center z-20 cursor-pointer hover:bg-black/5 transition-colors">
                        <input
                            id="signature-file-input"
                            type="file"
                            accept="image/png,image/jpeg,image/jpg"
                            class="hidden"
                            @change="uploadSignature($event)"
                        />
                        <!-- Camera Icon (Heroicons outline camera in red, matching React) -->
                        <svg class="w-6 h-6 text-red-500 drop-shadow-sm" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                        </svg>
                    </label>

                    <template x-if="signatureDataUri">
                        <img :src="signatureDataUri" alt="User signature" class="max-w-full max-h-[248px] object-contain" />
                    </template>
                    <template x-if="!signatureDataUri">
                        <div class="text-xs text-slate-400 select-none">No signature uploaded</div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
<script>
function profilePage() {
    return {
        selectedTab: 0,
        qrUrl: @json($qrUrl),
        enable2fa: @json((bool) $user->enable2fa),
        totpCode: '',
        totpError: '',
        totpSubmitting: false,

        password: '123456',
        passwordConfirmation: '123456',
        passwordDirty: false,
        passwordSubmitting: false,

        signatureDataUri: @json($signatureDataUri),
        signatureUploading: false,

        init() {
            this.$nextTick(() => this.renderQrCode());
        },

        renderQrCode() {
            const container = document.getElementById('totp-qr-container');
            if (!container || !this.qrUrl || typeof qrcode === 'undefined') return;
            const qr = qrcode(0, 'M');
            qr.addData(this.qrUrl);
            qr.make();
            container.innerHTML = qr.createSvgTag({ cellSize: 5, margin: 2 });
            const svg = container.querySelector('svg');
            if (svg) {
                svg.style.width = '240px';
                svg.style.height = '240px';
                svg.style.display = 'block';
            }
        },

        get passwordError() {
            if (!this.passwordDirty) return '';
            if (!this.password) return 'You must enter a password';
            if (this.password.length < 5) return 'The password must be at least 5 characters';
            return '';
        },

        get passwordConfirmationError() {
            if (!this.passwordDirty) return '';
            if (!this.passwordConfirmation) return 'Please retype your password.';
            if (this.passwordConfirmation !== this.password) return 'Passwords must match';
            return '';
        },

        get canSubmitPassword() {
            return this.passwordDirty &&
                this.password.length >= 5 &&
                this.passwordConfirmation === this.password;
        },

        notify(message, type = 'success') {
            if (typeof window.showToast === 'function') {
                window.showToast(message, type);
            } else {
                alert(message);
            }
        },

        async submit2fa() {
            this.totpError = '';
            if (!/^\d{6}$/.test((this.totpCode || '').trim())) {
                this.totpError = 'Invalid code, try again.';
                this.notify('Invalid code, try again.', 'error');
                return;
            }

            this.totpSubmitting = true;
            try {
                const res = await fetch(@json(route('profile.toggle-2fa')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ code: this.totpCode.trim() }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    const msg = data.message || 'Invalid code, try again.';
                    this.totpError = msg;
                    this.notify(msg, 'error');
                    return;
                }
                this.enable2fa = true;
                this.totpCode = '';
                this.notify(data.message || 'User two-factor authentication has been enabled', 'success');
            } catch (err) {
                this.notify('Error verifying 2FA code.', 'error');
            } finally {
                this.totpSubmitting = false;
            }
        },

        async disable2fa() {
            this.totpSubmitting = true;
            try {
                const res = await fetch(@json(route('profile.toggle-2fa')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ action: 'disable' }),
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.enable2fa = false;
                    this.notify(data.message || 'Two-factor authentication has been disabled.', 'info');
                }
            } catch (err) {
                this.notify('Error disabling 2FA.', 'error');
            } finally {
                this.totpSubmitting = false;
            }
        },

        async submitPassword() {
            if (!this.canSubmitPassword) return;
            this.passwordSubmitting = true;
            try {
                const res = await fetch(@json(route('profile.password')), {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        password: this.password,
                        password_confirmation: this.passwordConfirmation,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    const msg = data.message || 'Failed to update password.';
                    this.notify(msg, 'error');
                    return;
                }
                this.notify(data.message || 'User data have been saved', 'success');
                setTimeout(() => {
                    window.location.href = data.redirect || @json(route('home'));
                }, 600);
            } catch (err) {
                this.notify('Error updating password.', 'error');
            } finally {
                this.passwordSubmitting = false;
            }
        },

        async uploadSignature(event) {
            const file = event.target.files[0];
            if (!file) return;

            if (!['image/jpeg', 'image/png', 'image/jpg'].includes(file.type)) {
                this.notify('Only JPEG and PNG files are allowed for signatures', 'error');
                event.target.value = '';
                return;
            }

            const formData = new FormData();
            formData.append('file', file);

            this.signatureUploading = true;
            try {
                const res = await fetch(@json(route('profile.signature')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: formData,
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    this.notify(data.message || 'Failed to upload signature', 'error');
                    return;
                }
                this.signatureDataUri = data.dataUri;
                this.notify(data.message || 'Signature have been uploaded', 'success');
            } catch (err) {
                this.notify('Error uploading signature.', 'error');
            } finally {
                this.signatureUploading = false;
                event.target.value = '';
            }
        }
    };
}
</script>
@endpush
