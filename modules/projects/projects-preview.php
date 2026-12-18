<?php
declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

// Shared sample content for the project list and project detail fragments.
return [
    'task-monitor' => [
        'title' => 'Task Monitor',
        'category' => 'Development',
        'initials' => 'TM',
        'accent' => 'violet',
        'status' => 'active',
        'label' => 'In progress',
        'description' => 'Build a simpler way to organize daily tasks and keep work moving.',
        'due_days' => 10,
        'tasks' => [
            ['title' => 'Finish the task board', 'status' => 'complete', 'due_days' => -3, 'priority' => 'medium'],
            ['title' => 'Review the Projects page', 'status' => 'ongoing', 'due_days' => 0, 'priority' => 'high'],
            ['title' => 'Build the project task list', 'status' => 'ongoing', 'due_days' => 2, 'priority' => 'medium'],
            ['title' => 'Plan collaborator permissions', 'status' => 'pending', 'due_days' => 4, 'priority' => 'high'],
            ['title' => 'Connect projects to the database', 'status' => 'pending', 'due_days' => 8, 'priority' => 'medium'],
            ['title' => 'Review the validation messages', 'status' => 'ongoing', 'due_days' => -2, 'priority' => 'low'],
        ],
        'collaborators' => [
            ['name' => 'AJ', 'initials' => 'AJ', 'role' => 'Owner', 'you' => true, 'accent' => 'amber'],
            ['name' => 'Sam Rivera', 'initials' => 'SR', 'role' => 'Collaborator', 'you' => false, 'accent' => 'blue'],
            ['name' => 'Alex Cruz', 'initials' => 'AC', 'role' => 'Collaborator', 'you' => false, 'accent' => 'violet'],
        ],
    ],
    'portfolio-website' => [
        'title' => 'Portfolio website',
        'category' => 'Personal',
        'initials' => 'PW',
        'accent' => 'blue',
        'status' => 'active',
        'label' => 'In progress',
        'description' => 'Collect recent work and create a personal space to share it.',
        'due_days' => 18,
        'tasks' => [
            ['title' => 'Choose featured work', 'status' => 'complete', 'due_days' => -1, 'priority' => 'medium'],
            ['title' => 'Design the home page', 'status' => 'ongoing', 'due_days' => 3, 'priority' => 'high'],
            ['title' => 'Write project descriptions', 'status' => 'pending', 'due_days' => 7, 'priority' => 'low'],
            ['title' => 'Publish the first version', 'status' => 'pending', 'due_days' => 18, 'priority' => 'medium'],
        ],
        'collaborators' => [
            ['name' => 'AJ', 'initials' => 'AJ', 'role' => 'Owner', 'you' => true, 'accent' => 'amber'],
            ['name' => 'Alex Cruz', 'initials' => 'AC', 'role' => 'Collaborator', 'you' => false, 'accent' => 'violet'],
        ],
    ],
    'learning-roadmap' => [
        'title' => 'Learning roadmap',
        'category' => 'Learning',
        'initials' => 'LR',
        'accent' => 'amber',
        'status' => 'planning',
        'label' => 'Planning',
        'description' => 'Make time for PHP, JavaScript, and a few small practice projects.',
        'due_days' => 30,
        'tasks' => [
            ['title' => 'Choose the next topics', 'status' => 'pending', 'due_days' => 5, 'priority' => 'medium'],
            ['title' => 'Set a weekly study schedule', 'status' => 'pending', 'due_days' => 7, 'priority' => 'low'],
            ['title' => 'Build a small practice app', 'status' => 'pending', 'due_days' => 30, 'priority' => 'high'],
        ],
        'collaborators' => [
            ['name' => 'AJ', 'initials' => 'AJ', 'role' => 'Owner', 'you' => true, 'accent' => 'amber'],
        ],
    ],
    'workspace-setup' => [
        'title' => 'Workspace setup',
        'category' => 'Personal',
        'initials' => 'WS',
        'accent' => 'green',
        'status' => 'complete',
        'label' => 'Complete',
        'description' => 'Get the tools, folders, and daily routine ready for focused work.',
        'due_days' => -3,
        'tasks' => [
            ['title' => 'Organize project folders', 'status' => 'complete', 'due_days' => -5, 'priority' => 'low'],
            ['title' => 'Set up the local environment', 'status' => 'complete', 'due_days' => -4, 'priority' => 'high'],
            ['title' => 'Prepare the daily task list', 'status' => 'complete', 'due_days' => -3, 'priority' => 'medium'],
        ],
        'collaborators' => [
            ['name' => 'AJ', 'initials' => 'AJ', 'role' => 'Owner', 'you' => true, 'accent' => 'amber'],
        ],
    ],
];
