<?php

declare(strict_types=1);

namespace tests\www\SoloMode;

use PHPUnit\Framework\TestCase;
use Rancoud\Database\DatabaseException;
use Rancoud\Session\Session;
use tests\Common;

/**
 * @internal
 */
class SoloModeTest extends TestCase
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

    public function testSoloModeSignsInHouseUserAndHidesLogin(): void
    {
        $response = $this->getResponseFromApplication('GET', '/', [], [], [], [], [], [], [], 'tests-solo.env');
        $this->doTestHasResponseWithStatusCode($response, 200);
        $this->doTestHtmlBody($response, '>Profile</a>');
        $this->doTestHtmlBodyNot($response, 'href="#popin-login">Log in</a>');
        $this->doTestHtmlBodyNot($response, 'href="#popin-register">Register</a>');
        static::assertSame(1, (int) $_SESSION['userID']);
    }

    public function testSoloModeCanEditLeftoverAnonymousNotes(): void
    {
        static::setDatabase();
        static::$db->exec('TRUNCATE TABLE blueprints');
        static::$db->exec('TRUNCATE TABLE blueprints_version');
        static::$db->exec("INSERT INTO blueprints (id, id_author, slug, file_id, title, current_version, created_at, published_at, exposure) VALUES (10, 2, 'slug_anon', 'a', 'anon bp', 1, utc_timestamp(), utc_timestamp(), 'public')");
        static::$db->exec("INSERT INTO blueprints_version (id_blueprint, version, reason, created_at, published_at) VALUES (10, 1, 'First commit', utc_timestamp(), utc_timestamp())");

        $this->getResponseFromApplication('GET', '/', [], [], [], [], [], [], [], 'tests-solo.env');
        $params = [
            'form-edit_notes-hidden-csrf'          => $_SESSION['csrf'],
            'form-edit_notes-textarea-description' => 'solo leftover notes',
        ];
        $response = $this->getResponseFromApplication('POST', '/blueprint/slug_anon/', $params, [], [], [], [], [], [], 'tests-solo.env');
        $this->doTestHasResponseWithStatusCode($response, 301);
        static::assertSame('solo leftover notes', static::$db->selectVar('SELECT description FROM blueprints WHERE id = 10'));
    }
}
