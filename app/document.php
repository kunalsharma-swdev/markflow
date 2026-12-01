<?php

class Document
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function save(
        int $userId,
        string $title,
        string $markdownContent,
        ?string $originalFilename = null
    ): int {

        $sql = "INSERT INTO documents
            (user_id, title, original_filename, markdown_content)
            VALUES
            (:user_id, :title, :original_filename, :markdown_content)";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'user_id' => $userId,
            'title' => $title,
            'original_filename' => $originalFilename,
            'markdown_content' => $markdownContent
        ]);

        return (int) $this->connection->lastInsertId();
    }

    public function listDocuments(int $userId): array
    {
        // Retrieve document metadata belonging to this user
        $sql = "SELECT id, title, original_filename, created_at
            FROM documents
            WHERE user_id = :user_id
        ORDER BY created_at DESC";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'user_id' => $userId,
        ]);

        return $stmt->fetchAll();
    }

    public function retrieveDocument(int $documentId, int $userId): ?array
    {
        /**
        * Retrieves a document by its ID and user ID.
        */

        // retrieve document belonging to this user
        $sql = "SELECT id, user_id, title, original_filename, markdown_content, created_at
            FROM documents
            WHERE id = :id AND user_id = :user_id";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id' => $documentId,
            'user_id' => $userId,
        ]);

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function update(
        int $documentId,
        int $userId,
        string $title,
        string $markdownContent
    ): bool {

        // Update the document
        $sql = "UPDATE documents
            SET title = :title, markdown_content = :markdown_content
        WHERE id = :id AND user_id = :user_id";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id' => $documentId,
            'user_id' => $userId,
            'title' => $title,
            'markdown_content' => $markdownContent
        ]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $documentId, int $userId): bool
    {

        // Delete the document belonging to this user
        $sql = "DELETE FROM documents
        WHERE id = :id AND user_id = :user_id";

        $stmt = $this->connection->prepare($sql);

        $stmt->execute([
            'id' => $documentId,
            'user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

}
