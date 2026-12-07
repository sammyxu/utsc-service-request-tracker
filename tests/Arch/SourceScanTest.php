<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use Tests\Support\GuardPatterns;
use Tests\Support\RepositoryFiles;

// T-174 | Should | M0 | RC.1, RC.2, SD-29
// The same patterns and folders as the weak-crypto guard in the CI quality job,
// over PHP files only, skipping the generated files in bootstrap/cache.
test('T-174 the weak-crypto patterns find nothing in project code', function () {
    $patterns = GuardPatterns::load('weak-crypto.txt');

    // The patterns must catch weak cryptography and let the approved kind through,
    // or a clean scan would prove nothing.
    $weak = [
        'md5($value)',
        'sha1_file($path)',
        "hash('md5', \$value)",
        "hash_hmac('SHA1', \$value, \$key)",
        "'cipher' => 'AES-256-CBC',",
        "openssl_encrypt(\$data, 'des-ede3-cbc', \$key)",
        "'rc4'",
        "'aes-128-ecb'",
    ];
    $approved = [
        "hash('sha256', \$value)",
        "hash_hmac('sha256', \$value, \$key)",
        "'cipher' => 'AES-256-GCM',",
        "'driver' => 'argon2id',",
        'sodium_crypto_sign_detached($message, $secretKey)',
    ];

    expect($patterns)->toHaveCount(3);

    foreach ($weak as $sample) {
        expect(GuardPatterns::matchesAny($patterns, $sample))->toBeTrue("The patterns miss {$sample}");
    }

    foreach ($approved as $sample) {
        expect(GuardPatterns::matchesAny($patterns, $sample))->toBeFalse("The patterns flag {$sample}");
    }

    $projectCode = RepositoryFiles::phpFilesIn('app', 'bootstrap', 'config', 'database', 'routes');

    expect($projectCode)->toContain('config/app.php', 'config/hashing.php')
        ->and(GuardPatterns::findIn($patterns, $projectCode))->toBe([]);
})->group('f1');

// T-177 | Should | M0 | RC.3, SD-22
test('T-177 .env.example holds no secrets and no committable file holds an app key', function () {
    $settings = Dotenv::parse(RepositoryFiles::read('.env.example'));

    expect($settings)->toHaveKey('APP_KEY')
        ->and($settings['APP_KEY'])->toBe('')
        ->and($settings['APP_DEBUG'] ?? null)->toBe('false');

    foreach ($settings as $name => $value) {
        if (preg_match('/(^|_)(KEY|SECRET|PASSWORD|TOKEN)(_|$)/', $name) === 1) {
            expect($value)->toBeIn(['', 'null'], "{$name} in .env.example must be empty");
        }
    }

    // A Laravel app key is "base64:" and 44 characters. Markdown is skipped, as in
    // the CI guard, so the docs can describe the format.
    $appKey = '~base64:[A-Za-z0-9+/]{43}=~';
    $files = RepositoryFiles::committable();

    expect('APP_KEY=base64:'.base64_encode(random_bytes(32)))->toMatch($appKey)
        ->and($files)->toContain('phpunit.xml', '.env.example', '.github/guards/weak-crypto.txt', 'tests/Arch/SourceScanTest.php')
        ->and($files)->not->toContain('.env');

    $filesWithKeys = array_values(array_filter(
        $files,
        fn (string $path): bool => ! str_ends_with($path, '.md') && preg_match($appKey, RepositoryFiles::read($path)) === 1,
    ));

    expect($filesWithKeys)->toBe([]);

    // Once the Docker path ships, its .dockerignore keeps .env and the database out of images.
    if (is_file(RepositoryFiles::root().'/.dockerignore')) {
        $ignored = array_map('trim', explode("\n", RepositoryFiles::read('.dockerignore')));

        expect($ignored)->toContain('.env', 'database/*.sqlite*');
    }
})->group('f8');
