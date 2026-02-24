<?php
declare(strict_types=1);

namespace App\Model;

use App\Entity\Note;
use PDO;


readonly class NoteModel
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return Note[]
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM notes ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_CLASS, Note::class);
    }

    public function find(int $id): ?Note
    {
        $stmt = $this->pdo->prepare("SELECT * FROM notes WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $stmt->setFetchMode(PDO::FETCH_CLASS, Note::class);
        return $stmt->fetch() ?: null;
    }

    public function create(Note $note): int
    {
        $stmt = $this->pdo->prepare("INSERT INTO notes (title, body) VALUES (:title, :body)");
        $stmt->execute(['title' => $note->title, 'body' => $note->body]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(Note $note): bool
    {
        // Only allow updating title and body
        $stmt = $this->pdo->prepare("UPDATE notes SET title = :title, body = :body WHERE id = :id");
        return $stmt->execute(['id' => $note->id, 'title' => $note->title, 'body' => $note->body]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM notes WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
