<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

// T-170 | Must | M0 | RC.1, SD-01
test('T-170 the hash driver is argon2id and new hashes start with $argon2id$', function () {
    expect(config('hashing.driver'))->toBe('argon2id');

    // A literal rather than env(), so no .env file can switch it back to bcrypt (D-21).
    expect(file_get_contents(config_path('hashing.php')))->toContain("'driver' => 'argon2id',");

    $hash = Hash::make('example-password');

    expect($hash)->toStartWith('$argon2id$')
        ->and(Hash::check('example-password', $hash))->toBeTrue()
        ->and(Hash::check('wrong-password', $hash))->toBeFalse();

    // The User model's hashed cast goes through the same driver.
    $user = new User;
    $user->password = 'example-password';

    expect($user->password)->toStartWith('$argon2id$');
})->group('f1');

// T-171 | Must | M0 | RC.2, SD-02
test('T-171 the cipher is AES-256-GCM and an encrypted payload carries a GCM tag', function () {
    expect(config('app.cipher'))->toBe('AES-256-GCM');

    $plainText = 'Wi-Fi keeps dropping in the library';
    $payload = Crypt::encryptString($plainText);
    $parts = json_decode((string) base64_decode($payload, true), true, flags: JSON_THROW_ON_ERROR);

    // GCM is authenticated encryption: a 16-byte tag takes the place of a separate MAC.
    expect(strlen((string) base64_decode($parts['tag'], true)))->toBe(16)
        ->and($parts['mac'])->toBe('')
        ->and(strlen((string) base64_decode($parts['iv'], true)))->toBe(12)
        ->and(Crypt::decryptString($payload))->toBe($plainText);

    // A payload whose tag has been changed does not decrypt.
    $parts['tag'] = base64_encode(str_repeat("\0", 16));
    $tampered = base64_encode(json_encode($parts, JSON_THROW_ON_ERROR));

    expect(fn () => Crypt::decryptString($tampered))->toThrow(DecryptException::class);
})->group('f1');
