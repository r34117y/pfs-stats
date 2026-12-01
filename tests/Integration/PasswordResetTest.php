<?php

namespace App\Tests\Integration;

use App\Kernel;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Email;

final class PasswordResetTest extends TestCase
{
    private Kernel $kernel;
    private Connection $db;
    private Session $session;
    private string $schema;
    /** @var list<Email> */
    private array $messages = [];
    private array $originalEnv = [];

    protected function setUp(): void
    {
        $url = getenv('PASSWORD_RESET_TEST_DATABASE_URL');
        if (!$url) {
            self::markTestSkipped('Set PASSWORD_RESET_TEST_DATABASE_URL to an isolated *_test PostgreSQL database.');
        }
        if (!str_ends_with(basename((string) parse_url($url, PHP_URL_PATH)), '_test') || $url === getenv('DATABASE_URL')) {
            self::fail('Password reset tests require a separate *_test database.');
        }
        foreach (['DATABASE_URL', 'APP_PUBLIC_URL'] as $name) {
            $this->originalEnv[$name] = [$_SERVER[$name] ?? null, $_ENV[$name] ?? null];
        }
        $_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = $url;
        $_SERVER['APP_PUBLIC_URL'] = $_ENV['APP_PUBLIC_URL'] = 'https://stats.example.com';
        $this->kernel = new Kernel('test', true);
        $this->kernel->boot();
        $this->kernel->getContainer()->get('test.service_container')->get('cache.rate_limiter')->clear();
        $this->db = $this->kernel->getContainer()->get('doctrine')->getConnection();
        $this->schema = 'password_reset_'.bin2hex(random_bytes(6));
        $this->db->executeStatement('CREATE SCHEMA '.$this->schema);
        $this->db->executeStatement('SET search_path TO '.$this->schema);
        // Build only the auth schema, using the actual migrations under test.
        foreach (['20260218233000', '20260312110000', '20261201000100'] as $version) {
            require_once dirname(__DIR__, 2).'/migrations/Version'.$version.'.php';
            $class = 'DoctrineMigrations\\Version'.$version;
            $migration = new $class($this->db, new NullLogger());
            $migration->up(new Schema());
            foreach ($migration->getSql() as $query) {
                $this->db->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
            }
        }
        $this->db->insert('app_user', [
            'email' => 'user@example.com', 'roles' => '[]',
            'password' => password_hash('OldPassword123', PASSWORD_BCRYPT, ['cost' => 4]),
        ]);
        $this->session = new Session(new MockArraySessionStorage());
        $this->kernel->getContainer()->get('event_dispatcher')->addListener(MessageEvent::class, function (MessageEvent $event): void {
            $message = $event->getMessage();
            if ($message instanceof Email) {
                $this->messages[] = $message;
            }
        });
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            $this->db->executeStatement('DROP SCHEMA '.$this->schema.' CASCADE');
        }
        if (isset($this->kernel)) {
            $this->kernel->shutdown();
        }
        foreach ($this->originalEnv as $name => [$serverValue, $envValue]) {
            if (null === $serverValue) {
                unset($_SERVER[$name]);
            } else {
                $_SERVER[$name] = $serverValue;
            }
            if (null === $envValue) {
                unset($_ENV[$name]);
            } else {
                $_ENV[$name] = $envValue;
            }
        }
    }

    public static function accountStates(): iterable
    {
        yield 'established account' => [false];
        yield 'first login pending' => [true];
    }

    #[DataProvider('accountStates')]
    public function testResetFlowUsesEmailTokenOnlyOnceAndAllowsLoginWithNewPassword(bool $requiresPasswordChange): void
    {
        if (!$requiresPasswordChange) {
            $this->db->executeStatement('UPDATE app_user SET requires_password_change = FALSE');
        }
        self::assertStringContainsString('Zmień hasło', $this->http('/login')->getContent());
        $this->requestReset();
        self::assertCount(1, $this->messages);
        $token = $this->emailToken();
        self::assertSame(hash('sha256', $token), $this->db->fetchOne('SELECT password_reset_token_hash FROM app_user'));
        $lifetime = (int) $this->db->fetchOne('SELECT EXTRACT(EPOCH FROM (password_reset_expires_at - CURRENT_TIMESTAMP))::int FROM app_user');
        self::assertGreaterThan(1790, $lifetime);
        self::assertLessThanOrEqual(1800, $lifetime);
        self::assertSame('admin@wordsontheboards.com', $this->messages[0]->getFrom()[0]->getAddress());
        self::assertStringContainsString('https://stats.example.com/reset-password/token/', $this->messages[0]->getTextBody());

        $landing = $this->http('/reset-password/token/'.$token);
        self::assertSame('/reset-password/new', $landing->headers->get('Location'));
        self::assertSame('no-referrer', $landing->headers->get('Referrer-Policy'));
        self::assertStringContainsString('no-store', $landing->headers->get('Cache-Control'));
        $form = $this->http('/reset-password/new');
        self::assertStringNotContainsString($token, $form->getContent());
        $success = $this->http('/reset-password/new', 'POST', [
            '_csrf_token' => $this->csrf($form), 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123',
        ]);
        self::assertSame('/login', $success->headers->get('Location'));
        $row = $this->db->fetchAssociative('SELECT * FROM app_user');
        self::assertTrue(password_verify('NewPassword123', $row['password']));
        self::assertFalse(password_verify('OldPassword123', $row['password']));
        self::assertFalse($row['requires_password_change']);
        self::assertNull($row['password_reset_token_hash']);
        self::assertSame(400, $this->http('/reset-password/token/'.$token)->getStatusCode());
        $login = $this->http('/login');
        self::assertStringContainsString('Hasło zostało zmienione', $login->getContent());
        $loggedIn = $this->http('/login', 'POST', ['email' => 'user@example.com', 'password' => 'NewPassword123', '_csrf_token' => $this->csrf($login)]);
        self::assertSame('/user/profile', $loggedIn->headers->get('Location'));
    }

    public function testUnknownAndLimitedAddressesGetSameConfirmationWithoutEmail(): void
    {
        $known = $this->requestReset();
        $unknown = $this->requestReset('missing@example.com');
        self::assertSame($known->headers->get('Location'), $unknown->headers->get('Location'));
        self::assertCount(1, $this->messages);
        $this->requestReset();
        $this->requestReset();
        $latestHash = $this->db->fetchOne('SELECT password_reset_token_hash FROM app_user');
        $limited = $this->requestReset();
        self::assertSame($known->headers->get('Location'), $limited->headers->get('Location'));
        self::assertCount(3, $this->messages);
        self::assertSame($latestHash, $this->db->fetchOne('SELECT password_reset_token_hash FROM app_user'));
    }

    public function testNewRequestInvalidatesPreviousLinkAndExpiredLinksFail(): void
    {
        $this->requestReset();
        $old = $this->emailToken();
        $this->requestReset();
        self::assertSame(400, $this->http('/reset-password/token/'.$old)->getStatusCode());
        self::assertSame(302, $this->http('/reset-password/token/'.$this->emailToken())->getStatusCode());
        $this->db->executeStatement("UPDATE app_user SET password_reset_expires_at = CURRENT_TIMESTAMP - INTERVAL '1 second'");
        self::assertSame(400, $this->http('/reset-password/new')->getStatusCode());
        self::assertSame(400, $this->http('/reset-password/token/'.$this->emailToken())->getStatusCode());
        self::assertSame(400, $this->http('/reset-password/token/invalid')->getStatusCode());
    }

    public function testCsrfAndPasswordValidationDoNotChangePasswordOrConsumeToken(): void
    {
        $this->http('/reset-password', 'POST', ['email' => 'user@example.com', '_csrf_token' => 'wrong']);
        self::assertCount(0, $this->messages);
        $this->requestReset();
        $token = $this->emailToken();
        $this->http('/reset-password/token/'.$token);
        $form = $this->http('/reset-password/new');
        foreach ([['wrong', 'NewPassword123', 'NewPassword123'], [$this->csrf($form), 'short', 'short'], [$this->csrf($form), 'NewPassword123', 'DifferentPassword']] as [$csrf, $password, $confirmation]) {
            $response = $this->http('/reset-password/new', 'POST', ['_csrf_token' => $csrf, 'password' => $password, 'password_confirmation' => $confirmation]);
            self::assertSame(200, $response->getStatusCode());
            self::assertStringContainsString('message is-danger', $response->getContent());
            self::assertSame(hash('sha256', $token), $this->db->fetchOne('SELECT password_reset_token_hash FROM app_user'));
            self::assertTrue(password_verify('OldPassword123', $this->db->fetchOne('SELECT password FROM app_user')));
        }
    }

    public function testDeliveryFailureRevokesTokenAndKeepsGenericConfirmation(): void
    {
        $this->kernel->getContainer()->get('event_dispatcher')->addListener(MessageEvent::class, static function (): void {
            throw new TransportException('Simulated SMTP failure');
        }, 1000);
        $this->requestReset();
        self::assertNull($this->db->fetchOne('SELECT password_reset_token_hash FROM app_user'));
        self::assertTrue(password_verify('OldPassword123', $this->db->fetchOne('SELECT password FROM app_user')));
        self::assertStringContainsString('Jeśli konto z podanym adresem istnieje', $this->http('/reset-password/sent')->getContent());
    }

    public function testFirstLoginStillRequiresPasswordChangeAndRevokesOutstandingResetLink(): void
    {
        $this->requestReset();
        $login = $this->http('/login');
        $loggedIn = $this->http('/login', 'POST', ['email' => 'user@example.com', 'password' => 'OldPassword123', '_csrf_token' => $this->csrf($login)]);
        self::assertSame('/user/change-password', $loggedIn->headers->get('Location'));
        $form = $this->http('/user/change-password');
        self::assertStringContainsString('Przy pierwszym logowaniu', $form->getContent());
        $changed = $this->http('/user/change-password', 'POST', [
            '_csrf_token' => $this->csrf($form), 'password' => 'FirstLoginPassword123', 'password_confirmation' => 'FirstLoginPassword123',
        ]);
        self::assertSame('/user/profile', $changed->headers->get('Location'));
        self::assertNull($this->db->fetchOne('SELECT password_reset_token_hash FROM app_user'));
        self::assertTrue(password_verify('FirstLoginPassword123', $this->db->fetchOne('SELECT password FROM app_user')));
    }

    private function requestReset(string $email = 'user@example.com'): Response
    {
        $form = $this->http('/reset-password');
        $response = $this->http('/reset-password', 'POST', ['email' => $email, '_csrf_token' => $this->csrf($form)]);
        self::assertSame('/reset-password/sent', $response->headers->get('Location'));

        return $response;
    }

    private function emailToken(): string
    {
        preg_match('~/reset-password/token/([a-f0-9]{64})~', $this->messages[array_key_last($this->messages)]->getTextBody(), $matches);
        self::assertArrayHasKey(1, $matches);

        return $matches[1];
    }

    private function csrf(Response $response): string
    {
        preg_match('/name="_csrf_token" value="([^"]+)"/', $response->getContent(), $matches);
        self::assertArrayHasKey(1, $matches);

        return html_entity_decode($matches[1], ENT_QUOTES);
    }

    private function http(string $path, string $method = 'GET', array $parameters = []): Response
    {
        $request = Request::create('https://attacker.example'.$path, $method, $parameters, [
            $this->session->getName() => $this->session->getId(),
        ]);
        $request->setSession($this->session);
        $response = $this->kernel->handle($request);
        $this->kernel->terminate($request, $response);

        return $response;
    }
}
