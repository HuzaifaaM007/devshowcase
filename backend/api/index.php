<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use DevShowcase\Classes\{Router, Auth, Response, User, Project, Vote, Comment, Tag};

// Load .env
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        [$key, $val] = array_map('trim', explode('=', $line, 2));
        $_ENV[$key] = $val;
        putenv("{$key}={$val}");
    }
}

// Global headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');

$router = new Router('/api');
$auth   = new Auth();

// ─── Helper: parse JSON body ────────────────────────────────────────────────
function body(): array {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

// ─── AUTH ROUTES ─────────────────────────────────────────────────────────────

// POST /api/auth/register
$router->post('/auth/register', function () use ($auth) {
    $data = body();
    $user = new User();

    $errors = [];
    if (empty($data['username']) || strlen($data['username']) < 3) $errors[] = 'Username must be at least 3 characters.';
    if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (empty($data['password']) || strlen($data['password']) < 6) $errors[] = 'Password must be at least 6 characters.';

    if ($errors) return Response::error('Validation failed', 422, $errors);
    if ($user->usernameExists($data['username'])) return Response::error('Username already taken.', 409);
    if ($user->emailExists($data['email'])) return Response::error('Email already registered.', 409);

    $created = $user->create($data);
    $token   = $auth->generateToken($created);

    Response::success(['token' => $token, 'user' => array_diff_key($created, ['password_hash' => ''])], 'Registered successfully', 201);
});

// POST /api/auth/login
$router->post('/auth/login', function () use ($auth) {
    $data = body();
    $user = new User();

    if (empty($data['email']) || empty($data['password'])) {
        return Response::error('Email and password required.', 400);
    }

    $found = $user->verifyCredentials($data['email'], $data['password']);
    if (!$found) return Response::error('Invalid email or password.', 401);

    $token = $auth->generateToken($found);
    Response::success(['token' => $token, 'user' => $found], 'Logged in successfully');
});

// GET /api/auth/me
$router->get('/auth/me', function () use ($auth) {
    $current = $auth->requireAuth();
    $user    = new User();
    $profile = $user->getPublicProfile($current['sub']);
    $stats   = $user->getStats($current['sub']);
    Response::success(array_merge($profile, ['stats' => $stats]));
});

// ─── PROJECT ROUTES ───────────────────────────────────────────────────────────

// GET /api/projects  (with ?sort=popular&tag=React&page=1&search=)
$router->get('/projects', function () use ($auth) {
    $project = new Project();
    $page    = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 12;
    $offset  = ($page - 1) * $perPage;
    $sort    = $_GET['sort'] ?? 'latest';
    $tag     = $_GET['tag']  ?? null;
    $search  = $_GET['search'] ?? null;

    if ($search) {
        $results = $project->search($search);
        Response::success(['projects' => $results, 'total' => count($results)]);
        return;
    }

    $projects = $project->getPublished($perPage, $offset, $sort, $tag);
    $total    = $project->countPublished($tag);

    // If user is authed, attach their votes
    $userVotes = [];
    $current   = $auth->getCurrentUser();
    if ($current) {
        $vote      = new Vote();
        $userVotes = $vote->getUserVotes($current['sub']);
    }

    foreach ($projects as &$p) {
        $p['tags']      = $p['tags']       ? explode(',', $p['tags'])       : [];
        $p['tag_colors'] = $p['tag_colors'] ? explode(',', $p['tag_colors']) : [];
        $p['has_voted'] = in_array($p['id'], $userVotes);
    }

    Response::paginated($projects, $total, $page, $perPage);
});

// POST /api/projects
$router->post('/projects', function () use ($auth) {
    $current = $auth->requireAuth();
    $data    = body();

    $errors = [];
    if (empty($data['title']) || strlen($data['title']) < 3) $errors[] = 'Title must be at least 3 characters.';
    if (empty($data['description']) || strlen($data['description']) < 20) $errors[] = 'Description must be at least 20 characters.';

    if ($errors) return Response::error('Validation failed', 422, $errors);

    $project = new Project();
    $created = $project->create($data, $current['sub']);

    Response::success($created, 'Project submitted successfully', 201);
});

// GET /api/projects/:slug
$router->get('/projects/:slug', function (array $params) use ($auth) {
    $project = new Project();
    $found   = $project->getBySlug($params['slug']);

    if (!$found) return Response::error('Project not found.', 404);

    $project->incrementViews($found['id']);

    $found['tags']      = $found['tags']       ? explode(',', $found['tags'])       : [];
    $found['tag_colors'] = $found['tag_colors'] ? explode(',', $found['tag_colors']) : [];

    // Comments
    $comment = new Comment();
    $found['comments'] = $comment->getForProject($found['id']);

    // User vote status
    $current = $auth->getCurrentUser();
    $vote    = new Vote();
    $found['has_voted'] = $current ? $vote->hasVoted($found['id'], $current['sub']) : false;

    Response::success($found);
});

// ─── VOTE ROUTES ──────────────────────────────────────────────────────────────

// POST /api/projects/:slug/vote
$router->post('/projects/:slug/vote', function (array $params) use ($auth) {
    $current = $auth->requireAuth();
    $project = new Project();
    $found   = $project->getBySlug($params['slug']);
    if (!$found) return Response::error('Project not found.', 404);

    $vote   = new Vote();
    $result = $vote->toggle($found['id'], $current['sub']);
    Response::success($result);
});

// ─── COMMENT ROUTES ───────────────────────────────────────────────────────────

// POST /api/projects/:slug/comments
$router->post('/projects/:slug/comments', function (array $params) use ($auth) {
    $current = $auth->requireAuth();
    $data    = body();
    $project = new Project();
    $found   = $project->getBySlug($params['slug']);
    if (!$found) return Response::error('Project not found.', 404);

    $comment = new Comment();
    $created = $comment->add($found['id'], $current['sub'], $data['content'] ?? '');
    if (!$created) return Response::error('Comment content invalid (2-2000 chars).', 422);

    Response::success($created, 'Comment added', 201);
});

// DELETE /api/comments/:id
$router->delete('/comments/:id', function (array $params) use ($auth) {
    $current = $auth->requireAuth();
    $comment = new Comment();
    $deleted = $comment->deleteOwned((int) $params['id'], $current['sub']);
    if (!$deleted) return Response::error('Comment not found or not yours.', 403);
    Response::success(null, 'Comment deleted');
});

// ─── TAG ROUTES ───────────────────────────────────────────────────────────────

// GET /api/tags
$router->get('/tags', function () {
    $tag  = new Tag();
    $tags = $tag->getAllWithCounts();
    Response::success($tags);
});

// ─── USER ROUTES ──────────────────────────────────────────────────────────────

// GET /api/users/:username
$router->get('/users/:username', function (array $params) {
    $user = new User();
    $found = $user->findBy('username', $params['username']);
    if (!$found) return Response::error('User not found.', 404);

    $profile = $user->getPublicProfile($found['id']);
    $stats   = $user->getStats($found['id']);
    $project = new Project();
    $projects = $project->getByUser($found['id']);

    foreach ($projects as &$p) {
        $p['tags'] = $p['tags'] ? explode(',', $p['tags']) : [];
    }

    Response::success(array_merge($profile, [
        'stats'    => $stats,
        'projects' => $projects,
    ]));
});

// ─── DISPATCH ────────────────────────────────────────────────────────────────
$router->dispatch();
