<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/services/siakad_service.php';
require_once dirname(__DIR__) . '/queries/auth_queries.php';

/**
 * Hash BCRYPT tiruan untuk menyamakan waktu password_verify ketika
 * username tidak ditemukan. Bukan password siapa pun.
 */
const AUTH_DUMMY_PASSWORD_HASH = '$2y$10$CwTycUXWue0Thq9StjUM0uJ8Q9y6NzW1J7ZAc1VF3yZJXhF2wJq3e';

/**
 * Akun demo mahasiswa untuk uji alur tanpa SIAKAD (tanpa data pribadi).
 * Diatur lewat .env, contoh:
 *   DEMO_MAHASISWA="254107060901|Mahasiswa Demo 1|<hash>,254107060902|Mahasiswa Demo 2|<hash>"
 * Hash dibuat dengan password_hash(). Kosongkan nilainya untuk mematikan fitur ini.
 *
 * @return array<string, array{nama: string, hash: string}> NIM => data akun
 */
function auth_demo_students(): array
{
    $raw = $_SERVER['DEMO_MAHASISWA'] ?? getenv('DEMO_MAHASISWA');

    if (!is_string($raw) || trim($raw) === '') {
        $raw = $_ENV['DEMO_MAHASISWA'] ?? '';
    }

    // docker --env-file tidak membuang tanda kutip, jadi dibuang di sini.
    $raw = trim(trim((string) $raw), "\"'");
    $accounts = [];

    foreach (explode(',', $raw) as $entry) {
        $parts = array_map('trim', explode('|', $entry));

        if (count($parts) !== 3) {
            continue;
        }

        [$nim, $nama, $hash] = $parts;

        if (
            preg_match('/^[0-9]{8,20}$/D', $nim) !== 1
            || $nama === ''
            || !str_starts_with($hash, '$2y$')
        ) {
            continue;
        }

        $accounts[$nim] = ['nama' => $nama, 'hash' => $hash];
    }

    return $accounts;
}

function authenticate_user(string $identifier, string $password): array
{
    $identifier = trim($identifier);

    if ($identifier === '' || $password === '') {
        return [
            'success' => false,
            'message' => 'NIM/username dan password wajib diisi.',
        ];
    }

    // Mahasiswa: NIM hanya berisi 8-20 digit.
    if (preg_match('/^[0-9]+$/D', $identifier) === 1) {
        if (preg_match('/^[0-9]{8,20}$/D', $identifier) !== 1) {
            return [
                'success' => false,
                'message' => 'Format NIM tidak valid.',
            ];
        }

        // Akun demo (DEMO_MAHASISWA di .env): dicek lokal, tidak diteruskan ke SIAKAD.
        $demoStudents = auth_demo_students();

        if (isset($demoStudents[$identifier])) {
            $demo = $demoStudents[$identifier];

            if (!password_verify($password, $demo['hash'])) {
                return [
                    'success' => false,
                    'message' => 'NIM atau password salah.',
                ];
            }

            $user = save_or_update_active_student($identifier, $demo['nama']);

            if ($user === null) {
                return [
                    'success' => false,
                    'message' => 'Akun TitikTemu tidak aktif. Hubungi petugas atau administrator.',
                ];
            }

            return [
                'success' => true,
                'user' => $user,
            ];
        }

        $siakadResult = siakad_login($identifier, $password);

        if (($siakadResult['success'] ?? false) !== true) {
            return [
                'success' => false,
                'message' => $siakadResult['message'] ?? 'Autentikasi SIAKAD gagal.',
            ];
        }

        $profile = $siakadResult['data'] ?? null;

        if (
            !is_array($profile)
            || ($profile['nim'] ?? null) !== $identifier
            || !is_string($profile['nama'] ?? null)
            || trim($profile['nama']) === ''
        ) {
            return [
                'success' => false,
                'message' => 'Data mahasiswa dari SIAKAD tidak valid.',
            ];
        }

        $user = save_or_update_active_student(
            $identifier,
            trim($profile['nama'])
        );

        if ($user === null) {
            return [
                'success' => false,
                'message' => 'Akun TitikTemu tidak aktif. Hubungi petugas atau administrator.',
            ];
        }

        return [
            'success' => true,
            'user' => $user,
        ];
    }

    // Petugas/admin: username lokal dengan format sesuai constraint database.
    if (preg_match('/^[A-Za-z][A-Za-z0-9._-]{3,49}$/D', $identifier) !== 1) {
        return [
            'success' => false,
            'message' => 'NIM atau username tidak valid.',
        ];
    }

    $user = find_staff_by_username($identifier);

    $storedHash = is_string($user['password_hash'] ?? null)
        ? (string) $user['password_hash']
        : '';

    // Hash tiruan agar waktu respons sama saat username tidak ada,
    // sehingga keberadaan username tidak bisa disimpulkan dari timing.
    if ($storedHash === '') {
        $storedHash = AUTH_DUMMY_PASSWORD_HASH;
    }

    if (!password_verify($password, $storedHash)) {
        return [
            'success' => false,
            'message' => 'Username atau password salah.',
        ];
    }

    if (
        $user === null
        || !$user['is_active']
        || $user['password_hash'] === null
        || $user['password_hash'] === ''
    ) {
        return [
            'success' => false,
            'message' => 'Username atau password salah.',
        ];
    }

    update_staff_last_login((int) $user['id_pengguna']);

    unset($user['password_hash']);

    return [
        'success' => true,
        'user' => $user,
    ];
}
