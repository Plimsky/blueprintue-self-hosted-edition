<?php

declare(strict_types=1);

namespace tests\www\Blueprint\View;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rancoud\Database\DatabaseException;
use Rancoud\Session\Session;
use tests\Common;

/**
 * @internal
 */
class BlueprintPOSTEditNotesTest extends TestCase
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

    public static function provideBlueprintPOSTEditNotesDataCases(): iterable
    {
        yield 'anonymous session owner - OK' => [
            'sqlQueries' => [
                'TRUNCATE TABLE blueprints',
                'TRUNCATE TABLE blueprints_version',
                "INSERT INTO blueprints (id, id_author, slug, file_id, title, current_version, created_at, published_at, exposure) VALUES (10, 2, 'slug_anon', 'a', 'anon bp', 1, utc_timestamp(), utc_timestamp(), 'public')",
                "INSERT INTO blueprints_version (id_blueprint, version, reason, created_at, published_at) VALUES (10, 1, 'First commit', utc_timestamp(), utc_timestamp())",
            ],
            'slug'                 => 'slug_anon',
            'userID'               => null,
            'anonymousBlueprints'  => [10],
            'params'               => [
                'form-edit_notes-hidden-csrf'           => 'csrf_is_replaced',
                'form-edit_notes-textarea-description'  => 'session owner notes',
            ],
            'isFormSuccess' => true,
            'expectedNotes' => 'session owner notes',
        ];

        yield 'stranger - KO' => [
            'sqlQueries' => [
                'TRUNCATE TABLE blueprints',
                'TRUNCATE TABLE blueprints_version',
                "INSERT INTO blueprints (id, id_author, slug, file_id, title, current_version, created_at, published_at, exposure) VALUES (10, 2, 'slug_anon', 'a', 'anon bp', 1, utc_timestamp(), utc_timestamp(), 'public')",
                "INSERT INTO blueprints_version (id_blueprint, version, reason, created_at, published_at) VALUES (10, 1, 'First commit', utc_timestamp(), utc_timestamp())",
            ],
            'slug'                => 'slug_anon',
            'userID'              => null,
            'anonymousBlueprints' => [],
            'params'              => [
                'form-edit_notes-hidden-csrf'           => 'csrf_is_replaced',
                'form-edit_notes-textarea-description'  => 'stolen notes',
            ],
            'isFormSuccess' => false,
            'expectedNotes' => null,
        ];

        yield 'logged-in author - OK' => [
            'sqlQueries' => [
                'TRUNCATE TABLE blueprints',
                'TRUNCATE TABLE blueprints_version',
                "INSERT INTO blueprints (id, id_author, slug, file_id, title, current_version, created_at, published_at, exposure) VALUES (11, 1, 'slug_member', 'b', 'member bp', 1, utc_timestamp(), utc_timestamp(), 'public')",
                "INSERT INTO blueprints_version (id_blueprint, version, reason, created_at, published_at) VALUES (11, 1, 'First commit', utc_timestamp(), utc_timestamp())",
            ],
            'slug'                => 'slug_member',
            'userID'              => 1,
            'anonymousBlueprints' => [],
            'params'              => [
                'form-edit_notes-hidden-csrf'           => 'csrf_is_replaced',
                'form-edit_notes-textarea-description'  => 'author notes',
            ],
            'isFormSuccess' => true,
            'expectedNotes' => 'author notes',
        ];
    }

    /**
     * @throws \Exception
     * @throws DatabaseException
     */
    #[DataProvider('provideBlueprintPOSTEditNotesDataCases')]
    public function testBlueprintPOSTEditNotes(array $sqlQueries, string $slug, ?int $userID, array $anonymousBlueprints, array $params, bool $isFormSuccess, ?string $expectedNotes): void
    {
        static::setDatabase();
        foreach ($sqlQueries as $sqlQuery) {
            static::$db->exec($sqlQuery);
        }

        $session = [
            'set'    => [],
            'remove' => ['userID', 'anonymous_blueprints'],
        ];
        if ($userID !== null) {
            $session['set']['userID'] = $userID;
            $session['remove'] = ['anonymous_blueprints'];
        }
        if ($anonymousBlueprints !== []) {
            $session['set']['anonymous_blueprints'] = $anonymousBlueprints;
            $session['remove'] = \array_values(\array_diff($session['remove'], ['anonymous_blueprints']));
        }

        $this->getResponseFromApplication('GET', '/', [], $session);
        $params['form-edit_notes-hidden-csrf'] = $_SESSION['csrf'];

        $response = $this->getResponseFromApplication('POST', '/blueprint/' . $slug . '/', $params);
        $this->doTestHasResponseWithStatusCode($response, 301);

        $description = static::$db->selectVar('SELECT description FROM blueprints WHERE slug = :slug', ['slug' => $slug]);
        if ($isFormSuccess) {
            static::assertSame($expectedNotes, $description);
            $this->doTestHtmlMain($this->getResponseFromApplication('GET', '/blueprint/' . $slug . '/'), 'Notes saved');
        } else {
            static::assertNull($description);
        }
    }
}
