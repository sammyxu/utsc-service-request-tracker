<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Request;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * The same steps as the framework's createApplication(), plus one: tests never
     * read .env. They load the empty tests/Fixtures/empty.env instead, so a fresh
     * clone with no .env behaves exactly like a working copy that has one, and
     * Pest prints no missing-file warning for every test. Test settings live in
     * phpunit.xml. Calling parent::createApplication() first would not work: it
     * bootstraps the application, and so reads .env, before it returns. (This
     * project does not use WithCachedConfig or WithCachedRoutes, the framework's
     * optional speed-ups, so those steps are left out.)
     */
    public function createApplication(): Application
    {
        /** @var Application $app */
        $app = require Application::inferBasePath().'/bootstrap/app.php';

        $this->traitsUsedByTest = class_uses_recursive(static::class);

        $app->useEnvironmentPath(__DIR__.'/Fixtures')->loadEnvironmentFrom('empty.env');
        $app->make(Kernel::class)->bootstrap();

        $config = $app->make('config');

        // composer test must work straight after composer install. With no key,
        // tests use a throwaway one, so no key is ever committed.
        if (blank($config->get('app.key'))) {
            $config->set('app.key', 'base64:'.base64_encode(Encrypter::generateKey('aes-256-gcm')));
            $app->forgetInstance('encrypter');
        }

        // Never let a test touch a real database. The settings are read the way
        // Laravel reads them when it connects, so a DB_URL set in the shell or in
        // CI, which phpunit.xml cannot override, is checked as well. Only the
        // database's own name counts: for SQLite that is the file name, so a
        // folder such as latest-build/ does not let a file through. This check
        // lives here, not in beforeRefreshingDatabase(): RefreshDatabase declares
        // that hook too, and the trait's version would hide an override here.
        $connection = $config->get('database.default');
        $settings = (array) $config->get("database.connections.{$connection}");
        $database = (new ConfigurationUrlParser)->parseConfiguration($settings)['database'] ?? null;
        $database = is_string($database) ? $database : '';

        if ($database !== ':memory:' && ! str_contains(basename($database), 'test')) {
            throw new RuntimeException('Tests must use an in-memory or test database; refusing to use '.$database.'.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // The sign-in timebox would otherwise really sleep in failed-credential tests.
        Sleep::fake();

        // The app makes no outbound HTTP calls; any that slip in fail the test.
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        // Outside local and testing, the trustHosts() middleware (SD-27) puts its
        // host list into a static of Symfony's Request, which the framework's
        // clean-up between tests leaves set: a test that switches to production
        // or staging and sends a request (as T-151, T-157, T-178 and T-179 do)
        // would pass that list to every later test, and any other host would then
        // get a 400. Clearing it as each test ends, failed or not, means no test
        // starts with a list another one set, the tests on Pest's own test case
        // included. This is the one place it is cleared.
        Request::setTrustedHosts([]);

        parent::tearDown();
    }
}
