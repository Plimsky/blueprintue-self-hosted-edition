<?php

declare(strict_types=1);

namespace tests\www\Blueprint\View;

use PHPUnit\Framework\TestCase;
use Rancoud\Database\DatabaseException;
use Rancoud\Http\Message\UploadedFile;
use Rancoud\Session\Session;
use tests\Common;

/**
 * @internal
 */
class BlueprintPOSTGalleryTest extends TestCase
{
    use Common;

    /** @throws DatabaseException */
    public static function setUpBeforeClass(): void
    {
        static::setDatabaseEmptyStructure();
        static::addUsers();
    }

    protected function tearDown(): void
    {
        if (Session::isReadOnly() === false) {
            Session::commit();
        }
    }

    public function testAnonymousOwnerCanUploadAndDeleteGalleryImage(): void
    {
        static::setDatabase();
        static::$db->exec('TRUNCATE TABLE blueprints');
        static::$db->exec('TRUNCATE TABLE blueprints_version');
        static::$db->exec('TRUNCATE TABLE blueprint_images');
        static::$db->exec("INSERT INTO blueprints (id, id_author, slug, file_id, title, current_version, created_at, published_at, exposure) VALUES (10, 2, 'slug_anon', 'a', 'anon bp', 1, utc_timestamp(), utc_timestamp(), 'public')");
        static::$db->exec("INSERT INTO blueprints_version (id_blueprint, version, reason, created_at, published_at) VALUES (10, 1, 'First commit', utc_timestamp(), utc_timestamp())");

        $medias = \dirname(__DIR__, 2) . \DIRECTORY_SEPARATOR . 'medias';
        if (!\is_dir($medias) && !\mkdir($medias) && !\is_dir($medias)) {
            self::fail('could not create medias folder');
        }

        $session = [
            'set'    => ['anonymous_blueprints' => [10]],
            'remove' => ['userID'],
        ];
        $this->getResponseFromApplication('GET', '/', [], $session);

        $fixture = \dirname(__DIR__, 2) . \DIRECTORY_SEPARATOR . 'uploaded_files' . \DIRECTORY_SEPARATOR . '1x1.png';
        $tmpFile = \tmpfile();
        $tmpPath = \stream_get_meta_data($tmpFile)['uri'];
        \copy($fixture, $tmpPath);
        $_FILES['form-add_gallery-file'] = ['tmp_name' => $tmpPath];

        $params = ['form-add_gallery-hidden-csrf' => $_SESSION['csrf']];
        $files = [
            'form-add_gallery-file' => new UploadedFile($tmpPath, 82, \UPLOAD_ERR_OK, '1x1.png', 'image/png'),
        ];
        $folders = ['MEDIAS_BLUEPRINTS' => $medias . \DIRECTORY_SEPARATOR];

        $response = $this->getResponseFromApplication('POST', '/blueprint/slug_anon/', $params, [], [], [], $files, $folders);
        $this->doTestHasResponseWithStatusCode($response, 301);

        $rows = static::$db->selectAll('SELECT * FROM blueprint_images WHERE id_blueprint = 10');
        static::assertCount(1, $rows);
        static::assertFileExists($medias . \DIRECTORY_SEPARATOR . $rows[0]['filename']);

        $this->getResponseFromApplication('GET', '/', [], $session);
        $deleteParams = [
            'form-delete_gallery-hidden-csrf' => $_SESSION['csrf'],
            'form-delete_gallery-hidden-id'   => (string) $rows[0]['id'],
        ];
        $deleteResponse = $this->getResponseFromApplication('POST', '/blueprint/slug_anon/', $deleteParams, [], [], [], [], $folders);
        $this->doTestHasResponseWithStatusCode($deleteResponse, 301);
        static::assertSame(0, (int) static::$db->count('SELECT COUNT(id) FROM blueprint_images WHERE id_blueprint = 10'));
        static::assertFileDoesNotExist($medias . \DIRECTORY_SEPARATOR . $rows[0]['filename']);
    }

    public function testStrangerCannotUploadGalleryImage(): void
    {
        static::setDatabase();
        static::$db->exec('TRUNCATE TABLE blueprints');
        static::$db->exec('TRUNCATE TABLE blueprints_version');
        static::$db->exec('TRUNCATE TABLE blueprint_images');
        static::$db->exec("INSERT INTO blueprints (id, id_author, slug, file_id, title, current_version, created_at, published_at, exposure) VALUES (10, 2, 'slug_anon', 'a', 'anon bp', 1, utc_timestamp(), utc_timestamp(), 'public')");
        static::$db->exec("INSERT INTO blueprints_version (id_blueprint, version, reason, created_at, published_at) VALUES (10, 1, 'First commit', utc_timestamp(), utc_timestamp())");

        $session = [
            'set'    => [],
            'remove' => ['userID', 'anonymous_blueprints'],
        ];
        $this->getResponseFromApplication('GET', '/', [], $session);

        $params = ['form-add_gallery-hidden-csrf' => $_SESSION['csrf']];
        $response = $this->getResponseFromApplication('POST', '/blueprint/slug_anon/', $params);
        $this->doTestHasResponseWithStatusCode($response, 301);
        static::assertSame(0, (int) static::$db->count('SELECT COUNT(id) FROM blueprint_images WHERE id_blueprint = 10'));
    }
}
