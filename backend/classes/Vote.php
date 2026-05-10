<?php

namespace DevShowcase\Classes;

class Vote extends Model
{
    protected string $table = 'votes';

    /**
     * Toggle vote: add if not voted, remove if already voted
     * Returns ['voted' => bool, 'count' => int]
     */
    public function toggle(int $projectId, int $userId): array
    {
        $existing = $this->db->prepare(
            "SELECT id FROM votes WHERE project_id = :pid AND user_id = :uid"
        );
        $existing->execute([':pid' => $projectId, ':uid' => $userId]);

        if ($existing->fetch()) {
            // Remove vote
            $this->db->prepare(
                "DELETE FROM votes WHERE project_id = :pid AND user_id = :uid"
            )->execute([':pid' => $projectId, ':uid' => $userId]);

            $voted = false;
        } else {
            // Add vote
            $this->db->prepare(
                "INSERT INTO votes (project_id, user_id) VALUES (:pid, :uid)"
            )->execute([':pid' => $projectId, ':uid' => $userId]);

            $voted = true;
        }

        return [
            'voted' => $voted,
            'count' => $this->getCount($projectId),
        ];
    }

    /**
     * Get vote count for a project
     */
    public function getCount(int $projectId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM votes WHERE project_id = :pid"
        );
        $stmt->execute([':pid' => $projectId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Check if a user has voted for a project
     */
    public function hasVoted(int $projectId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM votes WHERE project_id = :pid AND user_id = :uid"
        );
        $stmt->execute([':pid' => $projectId, ':uid' => $userId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Get all projects a user has voted for
     */
    public function getUserVotes(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT project_id FROM votes WHERE user_id = :uid"
        );
        $stmt->execute([':uid' => $userId]);
        return array_column($stmt->fetchAll(), 'project_id');
    }
}
