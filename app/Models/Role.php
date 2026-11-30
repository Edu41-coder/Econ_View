<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

final class Role extends Model
{
    protected string $table = 'roles';

    public function all(): array
    {
        $statement = $this->database->query(
            'SELECT id, code, name, description, created_at FROM roles ORDER BY name',
        );
        return $statement->fetchAll();
    }

    public function codes(): array
    {
        $statement = $this->database->query('SELECT code FROM roles ORDER BY code');
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }
}

