<?php

namespace DevShowcase\Classes;

use PDO;

class Project extends Model
{
    protected string $table = 'projects';

    /**
     * Get all published projects with vote counts, tags, and author info
     */
    public function getPublished(
        int $limit = 12,
        int $offset = 0,
        string $sort = 'latest',
        ?string $tag = null
    ): array {
        $tagJoin  = '';
        $tagWhere = '';
        $params   = [];

        if ($tag) {
            $tagJoin  = "JOIN project_tags pt ON pt.project_id = p.id
                         JOIN tags t ON t.id = pt.tag_id";
            $tagWhere = "AND t.name = :tag";
            $params[':tag'] = $tag;
        }

        $orderBy = match ($sort) {
            'popular' => 'vote_count DESC',
            'views'   => 'p.views DESC',
            default   => 'p.created_at DESC',
        };

        $sql = "
            SELECT 
                p.*,
                u.username,
                u.avatar_url,
                COALESCE(v.vote_count, 0) AS vote_count,
                GROUP_CONCAT(DISTINCT tg.name ORDER BY tg.name SEPARATOR ',') AS tags,
                GROUP_CONCAT(DISTINCT tg.color ORDER BY tg.name SEPARATOR ',') AS tag_colors
            FROM projects p
            JOIN users u ON u.id = p.user_id
            {$tagJoin}
            LEFT JOIN (
                SELECT project_id, COUNT(*) AS vote_count FROM votes GROUP BY project_id
            ) v ON v.project_id = p.id
            LEFT JOIN project_tags ptg ON ptg.project_id = p.id
            LEFT JOIN tags tg ON tg.id = ptg.tag_id
            WHERE p.status = 'published'
            {$tagWhere}
            GROUP BY p.id, u.username, u.avatar_url, v.vote_count
            ORDER BY {$orderBy}
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get a single project by slug with full details
     */
    public function getBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare("
            SELECT 
                p.*,
                u.username,
                u.avatar_url,
                u.bio AS author_bio,
                u.github_url AS author_github,
                COALESCE(v.vote_count, 0) AS vote_count,
                GROUP_CONCAT(DISTINCT t.name ORDER BY t.name SEPARATOR ',') AS tags,
                GROUP_CONCAT(DISTINCT t.color ORDER BY t.name SEPARATOR ',') AS tag_colors
            FROM projects p
            JOIN users u ON u.id = p.user_id
            LEFT JOIN (SELECT project_id, COUNT(*) AS vote_count FROM votes GROUP BY project_id) v ON v.project_id = p.id
            LEFT JOIN project_tags pt ON pt.project_id = p.id
            LEFT JOIN tags t ON t.id = pt.tag_id
            WHERE p.slug = :slug AND p.status = 'published'
            GROUP BY p.id, u.username, u.avatar_url, u.bio, u.github_url, v.vote_count
        ");
        $stmt->execute([':slug' => $slug]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Create a new project
     */
    public function create(array $data, int $userId): ?array
    {
        $slug = $this->generateSlug($data['title']);

        $stmt = $this->db->prepare("
            INSERT INTO projects 
                (user_id, title, slug, description, long_description, thumbnail_url, live_url, github_url, status)
            VALUES 
                (:user_id, :title, :slug, :description, :long_description, :thumbnail_url, :live_url, :github_url, 'published')
        ");

        $stmt->execute([
            ':user_id'          => $userId,
            ':title'            => $data['title'],
            ':slug'             => $slug,
            ':description'      => $data['description'],
            ':long_description' => $data['long_description'] ?? null,
            ':thumbnail_url'    => $data['thumbnail_url'] ?? null,
            ':live_url'         => $data['live_url'] ?? null,
            ':github_url'       => $data['github_url'] ?? null,
        ]);

        $projectId = $this->lastInsertId();

        // Attach tags
        if (!empty($data['tags'])) {
            $this->syncTags($projectId, $data['tags']);
        }

        return $this->find($projectId);
    }

    /**
     * Increment view count
     */
    public function incrementViews(int $projectId): void
    {
        $this->db->prepare("UPDATE projects SET views = views + 1 WHERE id = :id")
                 ->execute([':id' => $projectId]);
    }

    /**
     * Get projects by a specific user
     */
    public function getByUser(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, COALESCE(v.vote_count, 0) AS vote_count,
                   GROUP_CONCAT(DISTINCT t.name SEPARATOR ',') AS tags
            FROM projects p
            LEFT JOIN (SELECT project_id, COUNT(*) AS vote_count FROM votes GROUP BY project_id) v ON v.project_id = p.id
            LEFT JOIN project_tags pt ON pt.project_id = p.id
            LEFT JOIN tags t ON t.id = pt.tag_id
            WHERE p.user_id = :user_id AND p.status = 'published'
            GROUP BY p.id, v.vote_count
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Search projects by keyword
     */
    public function search(string $query, int $limit = 12): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, u.username, COALESCE(v.vote_count, 0) AS vote_count,
                   GROUP_CONCAT(DISTINCT t.name SEPARATOR ',') AS tags
            FROM projects p
            JOIN users u ON u.id = p.user_id
            LEFT JOIN (SELECT project_id, COUNT(*) AS vote_count FROM votes GROUP BY project_id) v ON v.project_id = p.id
            LEFT JOIN project_tags pt ON pt.project_id = p.id
            LEFT JOIN tags t ON t.id = pt.tag_id
            WHERE p.status = 'published'
              AND (p.title LIKE :q OR p.description LIKE :q OR t.name LIKE :q)
            GROUP BY p.id, u.username, v.vote_count
            ORDER BY vote_count DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':q', "%{$query}%");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Sync tags for a project
     */
    private function syncTags(int $projectId, array $tagNames): void
    {
        // Remove old tags
        $this->db->prepare("DELETE FROM project_tags WHERE project_id = :id")
                 ->execute([':id' => $projectId]);

        foreach ($tagNames as $tagName) {
            $tagName = trim($tagName);
            if (!$tagName) continue;

            // Insert tag if not exists
            $this->db->prepare("INSERT IGNORE INTO tags (name) VALUES (:name)")
                     ->execute([':name' => $tagName]);

            $tag = $this->db->prepare("SELECT id FROM tags WHERE name = :name");
            $tag->execute([':name' => $tagName]);
            $tagId = $tag->fetchColumn();

            if ($tagId) {
                $this->db->prepare("INSERT IGNORE INTO project_tags (project_id, tag_id) VALUES (:pid, :tid)")
                         ->execute([':pid' => $projectId, ':tid' => $tagId]);
            }
        }
    }

    /**
     * Generate a unique URL slug from title
     */
    private function generateSlug(string $title): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        $original = $slug;
        $counter  = 1;

        while ($this->findBy('slug', $slug)) {
            $slug = $original . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Count total published projects
     */
    public function countPublished(?string $tag = null): int
    {
        if ($tag) {
            $stmt = $this->db->prepare("
                SELECT COUNT(DISTINCT p.id) FROM projects p
                JOIN project_tags pt ON pt.project_id = p.id
                JOIN tags t ON t.id = pt.tag_id
                WHERE p.status = 'published' AND t.name = :tag
            ");
            $stmt->execute([':tag' => $tag]);
        } else {
            $stmt = $this->db->query("SELECT COUNT(*) FROM projects WHERE status = 'published'");
        }
        return (int) $stmt->fetchColumn();
    }
}
