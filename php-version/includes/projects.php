<?php
/**
 * SECRET.AI - Projects Repository & Sequential Numbering
 */

function get_published_projects(): array
{
    try {
        $pdo = get_db();
        $stmt = $pdo->query(
            "SELECT id, project_number, sort_order, project_name, before_image_path, after_image_path,
                    ai_prompt, description, status, created_at, updated_at
             FROM projects
             WHERE status = 'published'
             ORDER BY sort_order ASC, id ASC"
        );
        $rows = $stmt->fetchAll();

        // Assign contiguous display numbers 01, 02, 03... for public visitors
        $idx = 1;
        foreach ($rows as &$row) {
            $row['display_number'] = $idx;
            $row['display_label'] = format_project_number($idx);
            $idx++;
        }
        unset($row);
        return $rows;
    } catch (Throwable $e) {
        error_log('SECRET.AI get_published_projects error: ' . $e->getMessage());
        return array();
    }
}

function get_all_projects(): array
{
    $pdo = get_db();
    $stmt = $pdo->query(
        'SELECT id, project_number, sort_order, project_name, before_image_path, after_image_path,
                ai_prompt, description, status, created_at, updated_at
         FROM projects
         ORDER BY sort_order ASC, id ASC'
    );
    return $stmt->fetchAll();
}

function get_project_by_id(int $id): ?array
{
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = :id LIMIT 1');
    $stmt->execute(array(':id' => $id));
    $row = $stmt->fetch();
    return $row ? $row : null;
}

/**
 * Re-assign clean sequential project_number and sort_order values (1, 2, 3, ...).
 */
function renumber_projects(?array $orderedIds = null): void
{
    $pdo = get_db();
    $ownTx = !$pdo->inTransaction();
    if ($ownTx) {
        $pdo->beginTransaction();
    }

    try {
        $all = $pdo->query('SELECT id FROM projects ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_COLUMN);
        $existingIds = array_map('intval', $all);

        $finalOrder = array();
        if (is_array($orderedIds)) {
            $lookup = array_flip($existingIds);
            foreach ($orderedIds as $rawId) {
                $id = (int)$rawId;
                if (isset($lookup[$id]) && !in_array($id, $finalOrder, true)) {
                    $finalOrder[] = $id;
                }
            }
        }
        foreach ($existingIds as $id) {
            if (!in_array($id, $finalOrder, true)) {
                $finalOrder[] = $id;
            }
        }

        $stmt = $pdo->prepare('UPDATE projects SET project_number = :num, sort_order = :ord WHERE id = :id');
        $pos = 1;
        foreach ($finalOrder as $id) {
            $stmt->execute(array(
                ':num' => $pos,
                ':ord' => $pos,
                ':id'  => $id,
            ));
            $pos++;
        }

        if ($ownTx) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($ownTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function get_project_stats(): array
{
    $pdo = get_db();
    $row = $pdo->query(
        "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) AS published,
            SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) AS draft
         FROM projects"
    )->fetch();

    return array(
        'total'     => (int)(isset($row['total']) ? $row['total'] : 0),
        'published' => (int)(isset($row['published']) ? $row['published'] : 0),
        'draft'     => (int)(isset($row['draft']) ? $row['draft'] : 0),
    );
}
