<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class CreateNewUser implements \Laravel\Fortify\Contracts\CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Tahap 1: Registrasi Akun Pengguna Baru.
     * Hanya membutuhkan data akun dasar (nama, email, phone, password).
     * Data kepesertaan lomba diisi di Tahap 2 setelah login.
     */
    public function create(array $input): User
    {
        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],

            'phone' => ['nullable', 'string', 'max:20'],

            'account_type' => ['nullable', 'string', Rule::in(['public', 'pic'])],

            'pic_category' => [
                'nullable',
                'required_if:account_type,pic',
                'string',
                Rule::in(array_keys(User::PIC_REGISTRATION_CATEGORIES)),
            ],

            'password' => $this->passwordRules(),
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'account_type.in' => 'Jenis akun yang dipilih tidak valid.',
            'pic_category.required_if' => 'Silakan pilih peran PIC institusi Anda.',
            'pic_category.in' => 'Kategori PIC yang dipilih tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ])->validate();

        $accountType = $validated['account_type'] ?? 'public';
        $isPic = $accountType === 'pic';
        $picCategory = $isPic ? $validated['pic_category'] : null;

        $user = User::create([
            'name'           => $validated['name'],
            'email'          => $validated['email'],
            'password'       => Hash::make($validated['password']),
            'account_type'   => $accountType,
            'account_status' => $isPic ? 'pending_approval' : 'active',
            'pic_category'   => $picCategory,
        ]);

        // Simpan nomor HP jika diisi
        if (! empty($validated['phone'])) {
            $user->person()->update([
                'phone' => $validated['phone'],
            ]);
        }

        // Berikan role sesuai tipe pendaftaran ('pengunjung' atau role PIC terkait)
        $targetRole = $isPic ? $picCategory : 'pengunjung';
        if ($targetRole && Role::where('name', $targetRole)->where('guard_name', 'web')->exists()) {
            $user->assignRole($targetRole);
        }

        // Kirim OTP verifikasi email via Gmail SMTP
        app(OtpService::class)->send($user);

        return $user;
    }
}
