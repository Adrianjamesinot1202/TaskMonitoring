<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/projects/projects-helpers.php';

/** Restrict personal tasks to their owner and project tasks to authorized project members. */
function tasks_record_scope(PDO $conn, int $projectID, string $userID, string $permission = 'read'): array
{
    if ($projectID > 0) {
        $project = projects_require_access($conn, $projectID, $userID, $permission);
        return ['project_id = ?', $projectID, $project['member_role']];
    }

    return ['user_id = ? AND project_id IS NULL', $userID, 'OWNER'];
}

function tasks_description_content(string $description): array {
    if (!str_starts_with($description, '{"format":"task-description",')) {
        return [
            'value' => $description,
            'text' => $description,
            'html' => nl2br(htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false),
        ];
    }

    if (strlen($description) > 262144) {
        throw new AppValidationException('Description formatting is too large.');
    }

    try {
        $document = json_decode($description, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new AppValidationException('Invalid description formatting.');
    }

    if (($document['version'] ?? null) !== 1 || !is_array($document['ops'] ?? null)
        || !array_is_list($document['ops']) || count($document['ops']) > 2000) {
        throw new AppValidationException('Invalid description formatting.');
    }

    $operations = [];
    $inlineTags = ['bold' => 'strong', 'italic' => 'em', 'underline' => 'u', 'strike' => 's'];

    foreach ($document['ops'] as $operation) {
        if (!is_array($operation) || !is_string($operation['insert'] ?? null)
            || array_diff(array_keys($operation), ['insert', 'attributes'])) {
            throw new AppValidationException('Invalid description formatting.');
        }

        $attributes = $operation['attributes'] ?? [];

        if (!is_array($attributes)
            || array_diff(array_keys($attributes), ['bold', 'italic', 'underline', 'strike', 'list'])) {
            throw new AppValidationException('Unsupported description formatting.');
        }

        foreach ($attributes as $format => $setting) {
            if (($format === 'list' && !in_array($setting, ['ordered', 'bullet'], true))
                || ($format !== 'list' && !is_bool($setting))) {
                throw new AppValidationException('Invalid description formatting.');
            }
        }

        if ($operation['insert'] !== '') {
            $normalized = ['insert' => $operation['insert']];

            if ($attributes) {
                $normalized['attributes'] = $attributes;
            }

            $operations[] = $normalized;
        }
    }

    if (!$operations || !str_ends_with($operations[array_key_last($operations)]['insert'], "\n")) {
        $operations[] = ['insert' => "\n"];
    }

    $html = '';
    $text = '';
    $line = '';
    $listTag = '';

    foreach ($operations as $operation) {
        $attributes = $operation['attributes'] ?? [];
        $segments = explode("\n", $operation['insert']);

        foreach ($segments as $index => $segment) {
            $formatted = htmlspecialchars($segment, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            foreach ($inlineTags as $format => $tag) {
                if ($attributes[$format] ?? false) {
                    $formatted = '<' . $tag . '>' . $formatted . '</' . $tag . '>';
                }
            }

            $line .= $formatted;
            $text .= $segment;

            if ($index === count($segments) - 1) {
                continue;
            }

            $nextList = isset($attributes['list'])
                ? ($attributes['list'] === 'bullet' ? 'ul' : 'ol')
                : '';

            if ($listTag !== $nextList) {
                $html .= $listTag !== '' ? '</' . $listTag . '>' : '';
                $html .= $nextList !== '' ? '<' . $nextList . '>' : '';
                $listTag = $nextList;
            }

            $tag = $listTag !== '' ? 'li' : 'p';
            $html .= '<' . $tag . '>' . ($line !== '' ? $line : '<br>') . '</' . $tag . '>';
            $text .= "\n";
            $line = '';
        }
    }

    $html .= $listTag !== '' ? '</' . $listTag . '>' : '';
    $text = substr($text, 0, -1);

    if (trim($text) === '') {
        return ['value' => '', 'text' => '', 'html' => ''];
    }

    return [
        'value' => json_encode(
            ['format' => 'task-description', 'version' => 1, 'ops' => $operations],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ),
        'text' => $text,
        'html' => $html,
    ];
}
