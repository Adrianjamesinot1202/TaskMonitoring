<?php
declare(strict_types=1);

/** Validate the project ID; zero is accepted only for personal tasks or new projects. */
function projects_id(mixed $value, bool $allowZero = false): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $allowZero ? 0 : 1]]);
    if ($id === false) {
        throw new AppValidationException('Invalid project ID.');
    }
    return $id;
}

/** Resolve the current user's role, locking the project before any mutation. */
function projects_require_access(PDO $conn, int $projectID, string $userID, string $permission = 'read'): array
{
    if ($permission !== 'read') {
        $stmt = $conn->prepare('SELECT id FROM public.dbprojects WHERE id = ? FOR UPDATE');
        $stmt->execute([$projectID]);
        $stmt->closeCursor();
    }

    $stmt = $conn->prepare("
        SELECT p.*, CASE WHEN p.owner_id = ? THEN 'OWNER' ELSE c.role END AS member_role
        FROM public.dbprojects p
        LEFT JOIN public.dbproject_collaborators c ON c.project_id = p.id AND c.user_id = ?
        WHERE p.id = ? AND (p.owner_id = ? OR c.user_id IS NOT NULL)
    ");
    $stmt->execute([$userID, $userID, $projectID, $userID]);
    $project = $stmt->fetch();

    if (!$project) {
        throw new AppValidationException('Project not found or you no longer have access.');
    }
    $role = $project['member_role'];
    if (($permission === 'owner' && $role !== 'OWNER')
        || ($permission === 'write' && !in_array($role, ['OWNER', 'COLLABORATOR'], true))) {
        throw new AppValidationException('You do not have permission to make this change.');
    }
    return $project;
}

/** Return projects visible to the user, with task totals calculated from dbtasks. */
function projects_list(PDO $conn, string $userID): PDOStatement
{
    $stmt = $conn->prepare("
        SELECT p.*,
               COALESCE(t.total_tasks, 0) AS total_tasks,
               COALESCE(t.completed_tasks, 0) AS completed_tasks,
               CASE WHEN p.owner_id = ? THEN 'OWNER' ELSE c.role END AS member_role
        FROM public.dbprojects p
        LEFT JOIN public.dbproject_collaborators c ON c.project_id = p.id AND c.user_id = ?
        LEFT JOIN (
            SELECT project_id, COUNT(*) AS total_tasks,
                   SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) AS completed_tasks
            FROM public.dbtasks
            WHERE project_id IS NOT NULL
            GROUP BY project_id
        ) t ON t.project_id = p.id
        WHERE p.owner_id = ? OR c.user_id IS NOT NULL
        ORDER BY p.updated_at DESC, p.id DESC
    ");
    $stmt->execute([$userID, $userID, $userID]);
    return $stmt;
}

/** Convert stored project status to the existing list and filter labels. */
function projects_status_display(string $status): array
{
    return match ($status) {
        'ONGOING' => ['active', 'In progress'],
        'COMPLETED' => ['complete', 'Complete'],
        default => ['planning', 'Planning'],
    };
}

/** Derive the initials displayed inside a project symbol or collaborator avatar. */
function projects_initials(string $name): string
{
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    $initials = '';
    foreach (array_slice($words ?: [], 0, 2) as $word) {
        $initials .= mb_substr($word, 0, 1);
    }
    return $initials === '' ? '?' : mb_strtoupper($initials);
}

