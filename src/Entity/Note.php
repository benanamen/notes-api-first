<?php
declare(strict_types=1);


namespace App\Entity;

// This class mirrors the 'Note' schema in your openapi.yaml

class Note
{
    // These properties MUST be public for PDO::FETCH_CLASS to work.
    public ?int $id = null;
    public string $title = '';
    public string $body = '';
    public ?string $created_at = null; // This must match the DB column name exactly

}
