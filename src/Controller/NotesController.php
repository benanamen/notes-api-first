<?php
namespace App\Controller;

use App\Entity\Note;
use App\Model\NoteModel;
use PerfectApp\Routing\Route;

readonly class NotesController
{
    public function __construct(private NoteModel $noteModel) {}

    #[Route('/notes', ['GET'])]
    public function index(): void
    {
        $notes = $this->noteModel->findAll();
        header('Content-Type: application/json');
        echo json_encode($notes);
    }

    #[Route('/notes/(\d+)', ['GET'])]
    public function get(int $id): void
    {
        $note = $this->noteModel->find($id);

        if (!$note) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Note not found']);
            return;
        }

        header('Content-Type: application/json');
        echo json_encode($note);
    }

    #[Route('/notes', ['POST'])]
    public function create(): void
    {
        $json = file_get_contents('php://input');
        $requestData = json_decode($json, true);

        if (empty($requestData['title']) || empty($requestData['body'])) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Title and body are required']);
            return;
        }

        $note = new Note();
        $note->title = $requestData['title'];
        $note->body = $requestData['body'];
        $newId = $this->noteModel->create($note);
        $newNote = $this->noteModel->find($newId);

        http_response_code(201);
        header('Content-Type: application/json');
        echo json_encode($newNote);
    }

    #[Route('/notes/(\d+)', ['PUT'])]
    public function update(int $id): void
    {
        $existingNote = $this->noteModel->find($id);
        if (!$existingNote) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Note not found']);
            return;
        }

        $json = file_get_contents('php://input');
        $requestData = json_decode($json, true);

        if (isset($requestData['title'])) {
            $existingNote->title = $requestData['title'];
        }
        if (isset($requestData['body'])) {
            $existingNote->body = $requestData['body'];
        }

        $this->noteModel->update($existingNote);
        $updatedNote = $this->noteModel->find($id);

        header('Content-Type: application/json');
        echo json_encode($updatedNote);
    }

    #[Route('/notes/(\d+)', ['DELETE'])]
    public function delete(int $id): void
    {
        $note = $this->noteModel->find($id);
        if (!$note) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Note not found']);
            return;
        }

        $this->noteModel->delete($id);
        http_response_code(204);
    }

    #[Route('/', ['GET'])]
    public function home(): void
    {
        header('Content-Type: application/json');
        echo json_encode([
            'message' => 'Notes API is running!',
            'endpoints' => [
                'GET /notes' => 'Retrieve all notes',
                'POST /notes' => 'Create a new note',
                'GET /notes/{id}' => 'Retrieve a single note',
                'PUT /notes/{id}' => 'Update a note',
                'DELETE /notes/{id}' => 'Delete a note'
            ]
        ]);
    }
}
