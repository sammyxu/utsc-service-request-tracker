<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use Tests\Support\DockerIgnore;
use Tests\Support\GuardPatterns;
use Tests\Support\IgnorePatterns;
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
        ->and($files)->toContain('phpunit.xml', '.env.example', '.github/guards/weak-crypto.txt', '.github/workflows/ci.yml', 'compose.yaml', 'Dockerfile', 'docker/entrypoint.sh', 'tests/Arch/SourceScanTest.php')
        ->and($files)->not->toContain('.env');

    $filesWithKeys = array_values(array_filter(
        $files,
        fn (string $path): bool => ! str_ends_with($path, '.md') && preg_match($appKey, RepositoryFiles::read($path)) === 1,
    ));

    expect($filesWithKeys)->toBe([]);
})->group('f8');

// T-177 | Should | M0 | RC.3, SD-22
// Docker cannot read .gitignore, so .dockerignore carries its patterns between the
// gitignore markers, and this keeps the two equal. Read as Docker reads it, the file
// leaves every .env file, database and log out of the image, and keeps everything a
// clone has, so the suite also runs in the container.
test('T-177 .dockerignore carries every .gitignore pattern, so no .env file or database reaches the Docker image', function () {
    expect(DockerIgnore::block())->toBe(DockerIgnore::expectedBlock());

    $patterns = DockerIgnore::patterns();
    $dockerOnly = DockerIgnore::patterns(outsideBlockOnly: true);

    $leftOut = [
        '.env', '.env.backup', '.env.production', 'config/.env', 'database/database.sqlite',
        'database/database.sqlite-wal', 'database/testing.sqlite', 'storage/oauth-private.key', 'auth.json',
        'vendor/autoload.php', 'node_modules/package/index.js', 'storage/logs/laravel.log',
        'storage/framework/views/0a1b2c.php', 'storage/framework/sessions/session-id',
        'storage/framework/cache/data/0a/1b/0a1b2c', 'storage/framework/down', 'bootstrap/cache/config.php',
        'docs/copy.sqlite', '.git', '.git/HEAD', 'tmp/notes.txt',
    ];

    foreach ($leftOut as $path) {
        expect(IgnorePatterns::excludes($patterns, $path))->toBeTrue("{$path} would reach the image");
    }

    // The positive control: every committable file goes in, apart from any the
    // Docker-only lines leave out on purpose (a SQLite file outside database/).
    $kept = array_values(array_filter(RepositoryFiles::committable(), fn (string $path): bool => ! IgnorePatterns::excludes($dockerOnly, $path)));

    expect($kept)->toContain('.env.example', 'tests/Fixtures/empty.env', 'docker/entrypoint.sh', 'composer.lock', 'README.md', 'storage/logs/.gitignore', 'storage/framework/cache/data/.gitignore', 'bootstrap/cache/.gitignore');

    foreach ($kept as $path) {
        expect(IgnorePatterns::excludes($patterns, $path))->toBeFalse("{$path} would be left out of the image");
    }
})->group('f8');

// T-173 | Should | M1 | R1.5, R5.5, R7.10, RG.8
// Two architecture rules that arch() cannot see, because they are calls rather than
// dependencies: controllers never look a request up themselves (the route binding
// does, through visibleTo), and env() is read only in config/.
test('T-173 controllers never look requests up, and env() appears only in config', function () {
    $lookup = '~ServiceRequest::(query\(\)\s*->\s*)?find|->where\(\s*[\'"]id[\'"]~';
    $env = '~(?<![\w$>:])env\s*\(~';

    // The patterns must catch what they guard against and let the rest through.
    expect('ServiceRequest::findOrFail($id)')->toMatch($lookup)
        ->and('ServiceRequest::query()->find($id)')->toMatch($lookup)
        ->and("->where('id', \$id)")->toMatch($lookup)
        ->and('ServiceRequest::query()->visibleTo($user)')->not->toMatch($lookup)
        ->and("env('APP_KEY')")->toMatch($env)
        ->and("app()->environment('local')")->not->toMatch($env)
        ->and("\$this->app->environment(['local', 'testing'])")->not->toMatch($env)
        ->and(RepositoryFiles::read('config/app.php'))->toMatch($env);

    $controllers = RepositoryFiles::phpFilesIn('app/Http/Controllers');
    $outsideConfig = RepositoryFiles::phpFilesIn('app', 'bootstrap', 'database', 'lang', 'resources', 'routes');

    expect($controllers)->toContain('app/Http/Controllers/HealthController.php')
        ->and($outsideConfig)->toContain('app/Actions/TransitionServiceRequest.php', 'routes/web.php');

    $lookups = array_values(array_filter($controllers, fn (string $path): bool => preg_match($lookup, RepositoryFiles::read($path)) === 1));
    $envCalls = array_values(array_filter($outsideConfig, fn (string $path): bool => preg_match($env, RepositoryFiles::read($path)) === 1));

    expect($lookups)->toBe([])
        ->and($envCalls)->toBe([]);
})->group('f1', 'f5', 'f7');
