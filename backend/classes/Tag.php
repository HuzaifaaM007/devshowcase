<?php

namespace DevShowcase\Classes;

class Tag extends Model
{
    protected string $table = 'tags';

    /**
     * Get all tags with project counts
     */
    public function getAllWithCounts(): array
    {
        $stmt = $this->db->query("
            SELECT t.id, t.name, t.color, COUNT(pt.project_id) AS project_count
            FROM tags t
            LEFT JOIN project_tags pt ON pt.tag_id = t.id
            LEFT JOIN projects p ON p.id = pt.project_id AND p.status = 'published'
            GROUP BY t.id, t.name, t.color
            HAVING project_count > 0
            ORDER BY project_count DESC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Get all tag names (for autocomplete)
     */
    public function getAllNames(): array
    {
        $stmt = $this->db->query("SELECT name, color FROM tags ORDER BY name ASC");
        return $stmt->fetchAll();
    }
}
