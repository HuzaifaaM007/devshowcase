<?php

namespace DevShowcase\Classes;

class User extends Model
{
    protected string $table = 'users';

    /**
     * Create a new user
     */
    public function create(array $data): ?array
    {
        $stmt = $this->db->prepare("
            INSERT INTO users (username, email, password_hash, bio, github_url, website_url)
            VALUES (:username, :email, :password_hash, :bio, :github_url, :website_url)
        ");

        $stmt->execute([
            ':username'      => $data['username'],
            ':email'         => $data['email'],
            ':password_hash' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            ':bio'           => $data['bio'] ?? null,
            ':github_url'    => $data['github_url'] ?? null,
            ':website_url'   => $data['website_url'] ?? null,
        ]);

        return $this->find($this->lastInsertId());
    }

    /**
     * Verify login credentials
     */
    public function verifyCredentials(string $email, string $password): ?array
    {
        $user = $this->findBy('email', $email);

        if ($user && password_verify($password, $user['password_hash'])) {
            unset($user['password_hash']);
            return $user;
        }

        return null;
    }

    /**
     * Check if username already exists
     */
    public function usernameExists(string $username): bool
    {
        return $this->findBy('username', $username) !== null;
    }

    /**
     * Check if email already exists
     */
    public function emailExists(string $email): bool
    {
        return $this->findBy('email', $email) !== null;
    }

    /**
     * Update user profile
     */
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [':id' => $id];

        $allowed = ['bio', 'github_url', 'website_url', 'avatar_url'];

        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $fields[] = "{$field} = :{$field}";
                $params[":{$field}"] = $data[$field];
            }
        }

        if (empty($fields)) return false;

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Get user public profile (no password)
     */
    public function getPublicProfile(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT id, username, bio, github_url, website_url, avatar_url, created_at
            FROM users WHERE id = :id
        ");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get user stats (project count, total votes received)
     */
    public function getStats(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(DISTINCT p.id) as project_count,
                COALESCE(SUM(v.vote_count), 0) as total_votes
            FROM projects p
            LEFT JOIN (
                SELECT project_id, COUNT(*) as vote_count 
                FROM votes GROUP BY project_id
            ) v ON v.project_id = p.id
            WHERE p.user_id = :user_id AND p.status = 'published'
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch() ?: ['project_count' => 0, 'total_votes' => 0];
    }
}
