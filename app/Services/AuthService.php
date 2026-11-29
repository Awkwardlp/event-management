<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Core\Validator;
use App\Repositories\UserRepository;

final class AuthService
{
    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    public function attemptLogin(string $email, string $password): array
    {
        $validator = (new Validator())
            ->required('email', $email, 'Email')
            ->email('email', $email, 'Email')
            ->required('password', $password, 'Kata Sandi');

        if ($validator->fails()) {
            return ['ok' => false, 'message' => $validator->firstError() ?? 'Data login tidak valid.'];
        }

        $user = $this->users->findByEmail($email);
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            return ['ok' => false, 'message' => 'Email atau kata sandi tidak sesuai.'];
        }

        if ((int) $user['is_active'] !== 1) {
            return ['ok' => false, 'message' => 'Akun Anda sedang dinonaktifkan. Hubungi panitia CONVERA.'];
        }

        $this->users->updateLastLogin((int) $user['id']);
        Session::setUser($user);

        return ['ok' => true, 'user' => $user];
    }

    public function registerParticipant(array $input): array
    {
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $institution = trim((string) ($input['institution'] ?? ''));
        $participantType = (string) ($input['participant_type'] ?? 'umum');
        $city = trim((string) ($input['city'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $passwordConfirm = (string) ($input['password_confirmation'] ?? '');

        $validator = (new Validator())
            ->required('full_name', $fullName, 'Nama Lengkap')
            ->minLength('full_name', $fullName, 3, 'Nama Lengkap')
            ->maxLength('full_name', $fullName, 120, 'Nama Lengkap')
            ->required('email', $email, 'Email')
            ->email('email', $email, 'Email')
            ->required('phone', $phone, 'Nomor WhatsApp/HP')
            ->indonesianPhone('phone', $phone, 'Nomor WhatsApp/HP')
            ->inArray('participant_type', $participantType, ['mahasiswa', 'akademisi', 'profesional', 'umum'], 'Kategori Peserta')
            ->required('password', $password, 'Kata Sandi')
            ->minLength('password', $password, 8, 'Kata Sandi')
            ->matches('password_confirmation', $passwordConfirm, $password, 'Konfirmasi Kata Sandi');

        if ($this->users->emailExists($email)) {
            $validator->addError('email', 'Email tersebut sudah terdaftar. Silakan masuk.');
        }

        if ($validator->fails()) {
            return ['ok' => false, 'errors' => $validator->errors(), 'message' => $validator->firstError()];
        }

        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        $hash = password_hash($password, $algo);

        $userId = $this->users->createParticipant([
            'full_name'        => $fullName,
            'email'            => $email,
            'phone'            => $phone,
            'institution'      => $institution,
            'participant_type' => $participantType,
            'city'             => $city,
            'password_hash'    => $hash,
        ]);

        $newUser = $this->users->findById($userId);
        if ($newUser) {
            Session::setUser($newUser);
        }

        return ['ok' => true, 'user' => $newUser];
    }
}
