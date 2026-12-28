<?php
declare(strict_types=1);

// Lets the PHP built-in server serve static files.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) && !str_ends_with(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '.php')) {
    return false;
}

require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/views.php';

ini_set('display_errors', '0');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
if ($https) {
    header('Strict-Transport-Security: max-age=31536000');
}
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https, 'path' => '/']);
session_name('forum');
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

// Only strings are accepted from the request; arrays become empty.
$in = static fn(string $key): string => is_string($_POST[$key] ?? $_GET[$key] ?? null) ? ($_POST[$key] ?? $_GET[$key]) : '';
$lang = in_array($in('lang'), ['tr', 'en'], true) ? $in('lang') : ($_SESSION['lang'] ?? 'tr');
$_SESSION['lang'] = $lang;
$page = $in('p') ?: 'home';
$id = (int) $in('id');
$error = null;
$user = null;

function go(string $page, int $id = 0): never
{
    header('Location: ?p=' . $page . ($id ? "&id=$id" : ''), true, 303);
    exit;
}

function sign_in(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $user['id'];
    $_SESSION['key'] = hash('sha256', $user['password']); // changes with the password
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

try {
    $forum = new Forum(database(data_file()));
    if (isset($_SESSION['uid'])) {
        $user = $forum->row('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']]);
        if (!$user || $user['banned'] || !hash_equals(hash('sha256', $user['password']), $_SESSION['key'] ?? '')) {
            unset($_SESSION['uid'], $_SESSION['key']);
            $user = null;
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'], $in('csrf'))) {
            throw new Problem('csrf');
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        switch ($in('action')) {
            case 'register':
                if ($in('website') !== '') {
                    go('home'); // honeypot filled in by bots
                }
                $forum->throttle("register:$ip", 5, 3600);
                $new = $forum->register($in('name'), $in('password'));
                sign_in($forum->row('SELECT * FROM users WHERE id = ?', [$new]));
                go('home');
            case 'login':
                $forum->throttle('login:' . $ip . ':' . mb_strtolower($in('name')), 5, 900);
                $forum->throttle("login-ip:$ip", 30, 900);
                sign_in($forum->login($in('name'), $in('password')));
                go('home');
            case 'logout':
                $_SESSION = [];
                session_regenerate_id(true);
                go('home');
            case 'topic':
                go('topic', $forum->createTopic($user, $id, $in('title'), $in('body')));
            case 'reply':
                $forum->reply($user, $id, $in('body'));
                go('topic', $id);
            case 'edit':
                go('topic', $forum->editPost($user, $id, $in('body')));
            case 'delete':
                $topic = $forum->deletePost($user, $id);
                $topic ? go('topic', $topic) : go('home');
            case 'report':
                $forum->report($user, $id);
                go('home');
            case 'moderate':
                $forum->moderate($user, $in('what'), $id);
                go($in('what') === 'ban' ? 'user' : ($in('what') === 'dismiss' ? 'admin' : 'topic'), $in('what') === 'dismiss' ? 0 : $id);
            case 'category':
                $forum->createCategory($user, $in('name'));
                go('home');
            case 'bio':
                $forum->setBio($user ?? throw new Problem('forbidden'), $in('bio'));
                go('user', $user['id']);
            case 'password':
                $user ?? throw new Problem('forbidden');
                $forum->throttle("password:{$user['id']}", 5, 900);
                $user['password'] = $forum->changePassword($user, $in('old'), $in('new'));
                sign_in($user);
                go('user', $user['id']);
            default:
                throw new Problem('missing');
        }
    }
} catch (Problem $e) {
    $error = $e->getMessage();
    http_response_code(match ($error) { 'forbidden', 'csrf', 'locked' => 403, 'missing' => 404, 'slow' => 429, default => 422 });
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    exit(word('server', $lang));
}

render($forum, $user, $lang, $page, $id, $error, $in);
