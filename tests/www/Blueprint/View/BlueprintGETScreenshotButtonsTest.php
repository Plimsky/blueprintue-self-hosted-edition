<?php

declare(strict_types=1);

namespace tests\www\Blueprint\View;

use PHPUnit\Framework\TestCase;
use Rancoud\Database\DatabaseException;
use Rancoud\Session\Session;
use tests\Common;

/**
 * @internal
 */
class BlueprintGETScreenshotButtonsTest extends TestCase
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

    public function testBlueprintGETScreenshotButtons(): void
    {
        static::setDatabase();
        static::$db->exec('TRUNCATE TABLE blueprints');
        static::$db->exec('TRUNCATE TABLE blueprints_version');
        static::$db->exec("INSERT INTO blueprints (id_author, slug, file_id, title, current_version, created_at, published_at, exposure) VALUES (1, 'slug_public', 'a', 'screenshot buttons', 1, utc_timestamp(), utc_timestamp(), 'public')");
        static::$db->exec("INSERT INTO blueprints_version (id_blueprint, version, reason, created_at, published_at) VALUES (1, 1, 'First commit', utc_timestamp(), utc_timestamp())");

        $response = $this->getResponseFromApplication('GET', '/blueprint/slug_public/');
        $this->doTestHasResponseWithStatusCode($response, 200);
        $this->doTestHtmlMain($response, 'id="screenshot-download"');
        $this->doTestHtmlMain($response, '>Download PNG</button>');
        $this->doTestHtmlMain($response, 'id="screenshot-copy"');
        $this->doTestHtmlMain($response, '>Copy image</button>');
        $this->doTestHtmlBody($response, '<script src="/screenshot.js"></script>');
        $this->doTestHtmlBody($response, '<script src="/html2canvas.min.js"></script>');
    }
}
