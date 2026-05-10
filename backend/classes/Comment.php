<?php

namespace DevShowcase\Classes;

class Comment extends Model
{
    protected string $table = 'comments';

    /**
     * Get all comments for a project with author info
     */
    public function getForProject(int $projectId): array
    {
        $stmt = $this->db->prepare("
            SELECT c.*, u.username, u.avatar_url
            FROM comments c
            JOIN users u ON u.id = c.user_id
            WHERE c.project_id = :pid
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([':pid' => $projectId]);
        return $stmt->fetchAll();
    }

    /**
     * Add a comment
     */
    public function add(int $projectId, int $userId, string $content): ?array
    {
        $content = trim($content);
        if (strlen($content) < 2 || strlen($content) > 2000) {
            return null;
        }

        $stmt = $this->db->prepare("
            INSERT INTO comments (project_id, user_id, content) VALUES (:pid, :uid, :content)
        ");
        $stmt->execute([
            ':pid'     => $projectId,
            ':uid'     => $userId,
            ':content' => $content,
        ]);

        return $this->find($this->lastInsertId());
    }

    /**
     * Delete a comment (only if owner)
     */
    public function deleteOwned(int $commentId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM comments WHERE id = :id AND user_id = :uid"
        );
        return $stmt->execute([':id' => $commentId, ':uid' => $userId]);
    }
}
