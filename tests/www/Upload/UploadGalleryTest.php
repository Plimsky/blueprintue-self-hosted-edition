<?php

declare(strict_types=1);

namespace tests\www\Upload;

use PHPUnit\Framework\TestCase;
use Rancoud\Database\DatabaseException;
use Rancoud\Http\Message\UploadedFile;
use Rancoud\Session\Session;
use tests\Common;

/**
 * @internal
 */
class UploadGalleryTest extends TestCase
{
    use Common;

    /** @throws DatabaseException */
    public static function setUpBeforeClass(): void
    {
        static::setDatabaseEmptyStructure();
        static::addUsers();
        static::$db->exec("INSERT INTO blueprints (id, id_author, slug, file_id, title, type, ue_version, current_version, created_at, exposure) VALUES (965, 1, '9ov193uu', 'file', 'title', 'blueprint', '4.0', 1, UTC_TIMESTAMP(), 'public')");
    }

    protected function tearDown(): void
    {
        if (Session::isReadOnly() === false) {
            Session::commit();
        }
    }

    public function testUploadGalleryAsAuthor(): void
    {
        $medias = \dirname(__DIR__, 2) . \DIRECTORY_SEPARATOR . 'medias';
        if (!\is_dir($medias) && !\mkdir($medias) && !\is_dir($medias)) {
            self::fail('could not create medias folder');
        }

        $sessionValues = [
            'set'    => ['userID' => 1],
            'remove' => [],
        ];
        $this->getResponseFromApplication('GET', '/', [], $sessionValues);

        $fixture = \dirname(__DIR__, 2) . \DIRECTORY_SEPARATOR . 'uploaded_files' . \DIRECTORY_SEPARATOR . '1x1.png';
        $tmpFile = \tmpfile();
        $tmpPath = \stream_get_meta_data($tmpFile)['uri'];
        \copy($fixture, $tmpPath);
        $_FILES['gallery'] = ['tmp_name' => $tmpPath];

        $params = ['csrf' => $_SESSION['csrf']];
        $files = [
            'gallery' => new UploadedFile($tmpPath, 82, \UPLOAD_ERR_OK, '1x1.png', 'image/png'),
        ];
        $folders = ['MEDIAS_BLUEPRINTS' => $medias . \DIRECTORY_SEPARATOR];

        $response = $this->getResponseFromApplication('POST', '/upload/blueprint/965/gallery/', $params, [], [], [], $files, $folders);
        $this->doTestHasResponseWithStatusCode($response, 200);
        static::assertSame(1, (int) static::$db->count('SELECT COUNT(id) FROM blueprint_images WHERE id_blueprint = 965'));
    }

    public function testUploadGalleryForbiddenForStranger(): void
    {
        $sessionValues = [
            'set'    => ['userID' => 2],
            'remove' => [],
        ];
        $this->getResponseFromApplication('GET', '/', [], $sessionValues);

        $params = ['csrf' => $_SESSION['csrf']];
        $response = $this->getResponseFromApplication('POST', '/upload/blueprint/965/gallery/', $params);
        $this->doTestHasResponseWithStatusCode($response, 400);
        static::assertStringContainsString('user not author', (string) $response->getBody());
    }
}
