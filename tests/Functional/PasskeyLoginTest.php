<?php

declare(strict_types=1);

namespace Actualizer\SuluPasskey\Tests\Functional;

use Actualizer\SuluPasskey\Entity\PasskeyCredential;
use Actualizer\SuluPasskey\Tests\Application\PostAuthUserChecker;

final class PasskeyLoginTest extends FunctionalTestCase
{
    public function testAPasskeyLogsAUserWithEmailCodeInWithoutTheCode(): void
    {
        $user = $this->createUser(twoFactorMethod: 'email');

        $this->passkeyLogin($this->enroll($user));

        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/admin/passkey/credentials');
        self::assertResponseIsSuccessful();
        self::assertEmailCount(0);
    }

    public function testAPasswordLoginOfTheSameKindOfUserStillAsksForTheCode(): void
    {
        $user = $this->createUser(twoFactorMethod: 'email');

        $this->passwordLogin($user);

        self::assertResponseIsSuccessful();
        /** @var array{completed: bool} $body */
        $body = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertFalse($body['completed']);
        $this->client->request('GET', '/admin/passkey/credentials');
        self::assertResponseStatusCodeSame(401);
    }

    public function testTheAnswerIsTheOneSulusAdminExpectsFromALogin(): void
    {
        $user = $this->createUser();

        $this->passkeyLogin($this->enroll($user));

        self::assertResponseIsSuccessful();
        $body = $this->json();
        self::assertSame($user->getUsername(), $body['username'] ?? null);
        self::assertTrue($body['completed'] ?? null);
    }

    public function testALockedUserIsRefused(): void
    {
        $user = $this->createUser();
        $authenticator = $this->enroll($user);
        $user->setLocked(true);
        $this->entityManager()->flush();

        $this->passkeyLogin($authenticator);

        self::assertResponseStatusCodeSame(401);
        $this->assertNotLoggedIn();
    }

    public function testADisabledUserIsRefused(): void
    {
        $user = $this->createUser();
        $authenticator = $this->enroll($user);
        $user->setEnabled(false);
        $this->entityManager()->flush();

        $this->passkeyLogin($authenticator);

        self::assertResponseStatusCodeSame(401);
        $this->assertNotLoggedIn();
    }

    public function testAUserWithoutARoleInTheAdminSystemIsRefused(): void
    {
        $this->passkeyLogin($this->enroll($this->createUser(system: 'Website')));

        self::assertResponseStatusCodeSame(401);
        $this->assertNotLoggedIn();
    }

    public function testAUserTheFirewallsUserCheckerRefusesAfterAuthenticationIsRefused(): void
    {
        $user = $this->createUser();
        $user->setUsername(PostAuthUserChecker::REFUSED_PREFIX . $user->getUsername());
        $this->entityManager()->flush();

        $this->passkeyLogin($this->enroll($user));

        self::assertResponseStatusCodeSame(401);
        // The bundle's own refusal, not whatever the firewall's entry point answers to an exception it catches.
        self::assertSame('Passkey login failed.', $this->json()['message'] ?? null);
        $this->assertNotLoggedIn();
        $this->entityManager()->clear();
        $passkey = $this->entityManager()->getRepository(PasskeyCredential::class)->findOneBy(['user' => $user->getId()]);
        self::assertNotNull($passkey);
        self::assertNull($passkey->getLastUsedAt());
    }

    public function testThePasswordLoginRefusesTheSameUser(): void
    {
        $user = $this->createUser();
        $user->setUsername(PostAuthUserChecker::REFUSED_PREFIX . $user->getUsername());
        $this->entityManager()->flush();

        $this->passwordLogin($user);

        self::assertResponseStatusCodeSame(401);
        $this->assertNotLoggedIn();
    }

    public function testAnotherUsersEmailEqualToTheUsernameDoesNotBlockTheLogin(): void
    {
        $user = $this->createUser();
        $authenticator = $this->enroll($user);
        $other = $this->createUser();
        $other->setEmail($user->getUsername());
        $this->entityManager()->flush();

        $this->passkeyLogin($authenticator);

        self::assertResponseIsSuccessful();
        $this->assertLoggedIn();
        self::assertStringContainsString($user->getUsername(), $this->currentUserIdentifier());
    }

    public function testARefusedLoginDoesNotLookLikeARecentUse(): void
    {
        $user = $this->createUser();
        $authenticator = $this->enroll($user);
        $user->setLocked(true);
        $this->entityManager()->flush();

        $this->passkeyLogin($authenticator);

        $this->entityManager()->clear();
        $passkey = $this->entityManager()->getRepository(PasskeyCredential::class)->findOneBy(['user' => $user->getId()]);
        self::assertNotNull($passkey);
        self::assertNull($passkey->getLastUsedAt());
    }

    public function testASuccessfulLoginIsStamped(): void
    {
        $user = $this->createUser();

        $this->passkeyLogin($this->enroll($user));

        $passkey = $this->entityManager()->getRepository(PasskeyCredential::class)->findOneBy(['user' => $user->getId()]);
        self::assertNotNull($passkey);
        self::assertNotNull($passkey->getLastUsedAt());
    }

    public function testTheLoginChangesTheSessionId(): void
    {
        $authenticator = $this->enroll($this->createUser());
        // The options start no session, so the one a login could be fixed to comes from someone signed in before.
        $this->passwordLogin($this->createUser());
        $created = $this->loginOptions();
        $cookie = $this->client->getRequest()->getSession()->getName();
        $before = $this->client->getCookieJar()->get($cookie, '/admin')?->getValue();
        self::assertNotNull($before);

        $this->client->jsonRequest('POST', '/admin/p/passkey/login', [
            'challengeId' => $created['challengeId'],
            'credential' => $authenticator->sign($created['options']),
        ]);

        self::assertResponseIsSuccessful();
        self::assertNotSame($before, $this->client->getCookieJar()->get($cookie, '/admin')?->getValue());
    }

    public function testAChallengeOfAnotherBrowserIsRefused(): void
    {
        $authenticator = $this->enroll($this->createUser());
        $created = $this->loginOptions();
        $this->client->getCookieJar()->clear();

        $this->client->jsonRequest('POST', '/admin/p/passkey/login', [
            'challengeId' => $created['challengeId'],
            'credential' => $authenticator->sign($created['options']),
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testAMalformedLoginIsRefused(): void
    {
        $this->client->jsonRequest('POST', '/admin/p/passkey/login', ['credential' => ['no' => 'string']]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testAskingForLoginOptionsStartsNoSession(): void
    {
        $this->loginOptions();

        $cookies = $this->client->getResponse()->headers->getCookies();
        self::assertCount(1, $cookies);
        self::assertSame('__Host-sulu_passkey_binding', $cookies[0]->getName());
        self::assertTrue($cookies[0]->isSecure());
        self::assertTrue($cookies[0]->isHttpOnly());
        self::assertSame('strict', $cookies[0]->getSameSite());
        self::assertSame('/', $cookies[0]->getPath());
        self::assertNull($cookies[0]->getDomain());
    }

    public function testTheBrowserKeepsItsBinding(): void
    {
        $this->loginOptions();
        $this->loginOptions();

        self::assertSame([], $this->client->getResponse()->headers->getCookies());
    }

    public function testABodyThatIsNotSentAsJsonIsNotRead(): void
    {
        $authenticator = $this->enroll($this->createUser());
        $created = $this->loginOptions();

        $this->client->request('POST', '/admin/p/passkey/login', server: ['CONTENT_TYPE' => 'text/plain'], content: (string) json_encode([
            'challengeId' => $created['challengeId'],
            'credential' => $authenticator->sign($created['options']),
        ]));

        self::assertResponseStatusCodeSame(401);
    }

    public function testWhateverTheParserTripsOverIsARefusalNotAServerError(): void
    {
        $malformed = [
            'x',
            'null',
            '[]',
            '{}',
            '{"id":1,"rawId":[],"type":null,"response":{}}',
            '{"id":"eA","rawId":"eA","type":"public-key","response":{"clientDataJSON":5,"authenticatorData":[],"signature":null}}',
            '{"id":"eA","rawId":"eA","type":"public-key","response":{"clientDataJSON":"e30","authenticatorData":"AA","signature":"AA","userHandle":5}}',
            '{"id":"eA","rawId":"eA","type":"public-key","response":{"clientDataJSON":"e30","attestationObject":"AA"}}',
        ];

        foreach ($malformed as $credential) {
            $created = $this->loginOptions();
            $this->client->jsonRequest('POST', '/admin/p/passkey/login', ['challengeId' => $created['challengeId'], 'credential' => $credential]);

            self::assertResponseStatusCodeSame(401, $credential);
        }
    }

    private function currentUserIdentifier(): string
    {
        $this->client->request('GET', '/admin/api/profile');
        self::assertResponseIsSuccessful();
        $username = $this->json()['username'] ?? null;
        \assert(\is_string($username));

        return $username;
    }

    private function assertNotLoggedIn(): void
    {
        $this->client->request('GET', '/admin/passkey/credentials');
        self::assertResponseStatusCodeSame(401);
    }
}
