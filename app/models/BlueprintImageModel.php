<?php

declare(strict_types=1);

namespace app\models;

use Rancoud\Model\Field;
use Rancoud\Model\FieldException;
use Rancoud\Model\Model;

class BlueprintImageModel extends Model
{
    /** @throws FieldException */
    protected function setFields(): void
    {
        $this->fields = [
            'id'           => new Field('int', ['not_null', 'unsigned', 'pk']),
            'id_blueprint' => new Field('int', ['not_null', 'unsigned', 'fk']),
            'filename'     => new Field('varchar', ['not_null', 'max:255']),
            'caption'      => new Field('varchar', ['max:255']),
            'sort_order'   => new Field('int', ['not_null', 'unsigned']),
            'created_at'   => new Field('datetime', ['not_null']),
        ];
    }

    protected function setTable(): void
    {
        $this->table = 'blueprint_images';
    }

    /**
     * @throws \Rancoud\Database\DatabaseException
     * @throws \Rancoud\Model\ModelException
     */
    public function getAllWithBlueprintID(int $blueprintID): ?array
    {
        $sql = <<<'SQL'
            SELECT *
            FROM blueprint_images
            WHERE id_blueprint = :blueprintID
            ORDER BY sort_order ASC, id ASC;
        SQL;
        $params = ['blueprintID' => $blueprintID];

        $rows = $this->database->selectAll($sql, $params);

        if (empty($rows)) {
            return null;
        }

        foreach ($rows as $k => $row) {
            $rows[$k] = $this->formatValues($row);
        }

        return $rows;
    }

    /** @throws \Rancoud\Database\DatabaseException */
    public function countWithBlueprintID(int $blueprintID): int
    {
        $sql = <<<'SQL'
            SELECT COUNT(id)
            FROM blueprint_images
            WHERE id_blueprint = :blueprintID;
        SQL;
        $params = ['blueprintID' => $blueprintID];

        return (int) $this->database->count($sql, $params);
    }

    /** @throws \Rancoud\Database\DatabaseException */
    public function deleteWithBlueprintID(int $blueprintID): void
    {
        $sql = <<<'SQL'
            DELETE FROM blueprint_images
            WHERE id_blueprint = :blueprintID;
        SQL;
        $params = ['blueprintID' => $blueprintID];

        $this->database->delete($sql, $params);
    }
}
