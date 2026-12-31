<?php

/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

declare(strict_types=1);

namespace Blockberg\Symfony\Tests\Controller;

use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Symfony\Tests\Fixtures\FailingStorage;
use Blockberg\Symfony\Tests\Fixtures\Png;
use Blockberg\Symfony\Tests\Fixtures\RecordingLogger;
use Blockberg\Symfony\Tests\Support\BootsTestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class MediaControllerTest extends WebTestCase
{
    use BootsTestKernel;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        (new Filesystem())->remove(self::uploadDirectory());
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
        (new Filesystem())->remove(self::uploadDirectory());

        parent::tearDown();
    }

    public function testRefusesAnAnonymousVisitorUnderTheDefaultAccess(): void
    {
        $client = $this->client(['security' => true, 'blockberg' => ['media' => ['directory' => self::uploadDirectory()]]]);

        $this->upload($client, Png::bytes(), $this->token($client));

        self::assertSame(403, $client->getResponse()->getStatusCode());
        self::assertSame('You are not allowed to upload files.', $this->json($client)['error']);
        self::assertFileDoesNotExist(self::uploadDirectory());
    }

    public function testAcceptsALoggedInUserUnderTheDefaultAccess(): void
    {
        $client = $this->client(['security' => true, 'blockberg' => ['media' => ['directory' => self::uploadDirectory()]]]);
        $client->loginUser(new InMemoryUser('alice', 'secret', ['ROLE_USER']), 'main');

        $this->upload($client, Png::bytes(), $this->token($client));

        self::assertSame(200, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
    }

    public function testRefusesAUserWithoutTheConfiguredRole(): void
    {
        $client = $this->client(['security' => true, 'blockberg' => ['media' => [
            'directory' => self::uploadDirectory(),
            'access' => 'ROLE_EDITOR',
        ]]]);
        $client->loginUser(new InMemoryUser('alice', 'secret', ['ROLE_USER']), 'main');

        $this->upload($client, Png::bytes(), $this->token($client));

        self::assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testRefusesARequestWithoutTheCsrfHeader(): void
    {
        $client = $this->openClient();

        $this->upload($client, Png::bytes(), null);

        self::assertSame(403, $client->getResponse()->getStatusCode());
        self::assertStringContainsString('reload the page', $this->json($client)['error']);
    }

    public function testRefusesAnInvalidCsrfToken(): void
    {
        $client = $this->openClient();

        $this->upload($client, Png::bytes(), 'forged-token');

        self::assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testAcceptsASameOriginUploadWhenCsrfProtectionIsOff(): void
    {
        $client = $this->openClient(['csrf' => false]);

        $this->upload($client, Png::bytes(), null, server: ['HTTP_ORIGIN' => 'http://localhost']);

        self::assertSame(200, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
    }

    public function testAcceptsTheRefererWhenThereIsNoOriginAndCsrfProtectionIsOff(): void
    {
        $client = $this->openClient(['csrf' => false]);

        $this->upload($client, Png::bytes(), null, server: ['HTTP_REFERER' => 'http://localhost/admin/posts/1/edit']);

        self::assertSame(200, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function foreignOriginProvider(): iterable
    {
        yield 'no Origin and no Referer' => [[]];
        yield 'Origin null' => [['HTTP_ORIGIN' => 'null']];
        yield 'other host' => [['HTTP_ORIGIN' => 'http://evil.example']];
        yield 'other port' => [['HTTP_ORIGIN' => 'http://localhost:8080']];
        yield 'other scheme' => [['HTTP_ORIGIN' => 'https://localhost']];
        yield 'Referer of another host' => [['HTTP_REFERER' => 'http://evil.example/page']];
    }

    /**
     * @param array<string, string> $server
     */
    #[DataProvider('foreignOriginProvider')]
    public function testRefusesAnUploadWithoutASameOriginWhenCsrfProtectionIsOff(array $server): void
    {
        $client = $this->openClient(['csrf' => false]);

        $this->upload($client, Png::bytes(), null, server: $server);

        self::assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testOriginWinsOverTheRefererWhenCsrfProtectionIsOff(): void
    {
        $client = $this->openClient(['csrf' => false]);

        $this->upload($client, Png::bytes(), null, server: [
            'HTTP_ORIGIN' => 'http://evil.example',
            'HTTP_REFERER' => 'http://localhost/admin',
        ]);

        self::assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testAnswers422WhenNoFileIsSent(): void
    {
        $client = $this->openClient();

        $client->request('POST', '/blockberg/media', [], [], ['HTTP_X_CSRF_TOKEN' => $this->token($client)]);

        self::assertSame(422, $client->getResponse()->getStatusCode());
        self::assertSame('No file was uploaded.', $this->json($client)['error']);
    }

    #[DataProvider('tooLargeErrorProvider')]
    public function testAnswers422WhenPhpRejectedTheUploadForItsSize(int $error): void
    {
        $client = $this->openClient();

        $this->upload($client, Png::bytes(), $this->token($client), 'big.png', error: $error);

        self::assertSame(422, $client->getResponse()->getStatusCode());
        self::assertSame(
            'The file big.png is larger than the server accepts. Upload a smaller file.',
            $this->json($client)['error'],
        );
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function tooLargeErrorProvider(): iterable
    {
        yield 'upload_max_filesize' => [UPLOAD_ERR_INI_SIZE];
        yield 'MAX_FILE_SIZE' => [UPLOAD_ERR_FORM_SIZE];
    }

    public function testAnswersNoFileUploadedForAnotherUploadError(): void
    {
        $client = $this->openClient();

        $this->upload($client, Png::bytes(), $this->token($client), 'photo.png', error: UPLOAD_ERR_PARTIAL);

        self::assertSame(422, $client->getResponse()->getStatusCode());
        self::assertSame('No file was uploaded.', $this->json($client)['error']);
    }

    public function testAnswers422WithTheValidationMessageForADisallowedType(): void
    {
        $client = $this->openClient();

        $this->upload($client, "just text\n", $this->token($client), 'notes.txt', 'text/plain');

        self::assertSame(422, $client->getResponse()->getStatusCode());
        self::assertStringContainsString('text/plain', $this->json($client)['error']);
        self::assertStringContainsString('not allowed', $this->json($client)['error']);
    }

    public function testAnswers422ForAnImageOverTheConfiguredDimensions(): void
    {
        $client = $this->openClient(['blockberg' => ['media' => [
            'directory' => self::uploadDirectory(),
            'access' => null,
            'max_width' => 1,
        ]]]);

        $this->upload($client, Png::bytes(2, 3), $this->token($client));

        self::assertSame(422, $client->getResponse()->getStatusCode());
    }

    public function testStoresAValidUploadAndAnswersItsMediaItem(): void
    {
        $client = $this->openClient();
        $bytes = Png::bytes(2, 3);

        $this->upload($client, $bytes, $this->token($client));

        $id = date('Y') . '/' . date('m') . '/' . substr(hash('sha256', $bytes), 0, 12) . '.png';
        self::assertSame(200, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        self::assertSame([
            'id' => $id,
            'url' => '/uploads/blockberg/' . $id,
            'alt' => '',
            'width' => 2,
            'height' => 3,
            'mime' => 'image/png',
        ], $this->json($client));
        self::assertSame($bytes, file_get_contents(self::uploadDirectory() . '/' . $id));
    }

    public function testAnswers500AndLogsWhenTheStorageFails(): void
    {
        $client = $this->openClient([
            'services' => ['app.storage' => FailingStorage::class, 'logger' => RecordingLogger::class],
            'aliases' => [MediaStorageInterface::class => 'app.storage'],
        ]);

        $this->upload($client, Png::bytes(), $this->token($client));

        self::assertSame(500, $client->getResponse()->getStatusCode());
        self::assertSame('The file could not be stored. Try again later, or ask the site administrator.', $this->json($client)['error']);
        $logger = static::getContainer()->get('logger');
        self::assertInstanceOf(RecordingLogger::class, $logger);
        $errors = array_values(array_filter(
            $logger->records,
            static fn (array $record): bool => str_contains($record['message'], 'Blockberg could not store an upload'),
        ));
        self::assertCount(1, $errors);
        self::assertSame('error', $errors[0]['level']);
        self::assertSame('Disk is on fire.', $errors[0]['context']['message']);
    }

    public function testFailsLoudlyWhenAccessIsSetButSecurityBundleIsMissing(): void
    {
        $client = $this->client([]);
        $client->catchExceptions(false);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('SecurityBundle is not enabled');

        $this->upload($client, Png::bytes(), $this->token($client));
    }

    public function testDoesNotAllowGet(): void
    {
        $client = $this->openClient();

        $client->request('GET', '/blockberg/media');

        self::assertSame(405, $client->getResponse()->getStatusCode());
    }

    private static function uploadDirectory(): string
    {
        return sys_get_temp_dir() . '/blockberg-symfony-tests/uploads';
    }

    /**
     * @param array<string, mixed> $options
     */
    private function client(array $options): KernelBrowser
    {
        $client = static::createClient($options);
        $client->disableReboot();

        return $client;
    }

    /**
     * A client whose uploads anyone may make and that writes below the test directory.
     *
     * @param array<string, mixed> $options
     */
    private function openClient(array $options = []): KernelBrowser
    {
        return $this->client($options + ['blockberg' => ['media' => [
            'directory' => self::uploadDirectory(),
            'access' => null,
        ]]]);
    }

    private function token(KernelBrowser $client): string
    {
        $client->request('GET', '/_csrf-token');

        return (string) $client->getResponse()->getContent();
    }

    private function upload(
        KernelBrowser $client,
        string $bytes,
        ?string $token,
        string $name = 'photo.png',
        string $clientMime = 'image/png',
        array $server = [],
        int $error = UPLOAD_ERR_OK,
    ): void {
        $path = (string) tempnam(sys_get_temp_dir(), 'bbg');
        file_put_contents($path, $bytes);
        $this->tempFiles[] = $path;

        $client->request(
            'POST',
            '/blockberg/media',
            [],
            ['file' => new UploadedFile($path, $name, $clientMime, $error, true)],
            ($token === null ? [] : ['HTTP_X_CSRF_TOKEN' => $token]) + $server,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function json(KernelBrowser $client): array
    {
        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }
}
