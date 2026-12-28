<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$failed = 0;
function check(bool $ok, string $name): void
{
    global $failed;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n";
    $failed += $ok ? 0 : 1;
}
function refused(callable $action, string $key): bool
{
    try {
        $action();
    } catch (Problem $e) {
        return $e->getMessage() === $key;
    }
    return false;
}

$forum = new Forum(database(':memory:'));
$user = fn(int $id) => $forum->row('SELECT * FROM users WHERE id = ?', [$id]);
$ali = $forum->register('ali', 'correct-horse-1');
$veli = $forum->register('veli', 'correct-horse-2');
$boss = $forum->register('boss', 'correct-horse-3');
$forum->run('UPDATE users SET is_admin = 1 WHERE id = ?', [$boss]);

check($user($ali)['password'] !== 'correct-horse-1', 'passwords are hashed');
check(refused(fn() => $forum->register('ALI', 'correct-horse-9'), 'taken'), 'names are unique ignoring case');
check(refused(fn() => $forum->register('x<script>', 'correct-horse-9'), 'name_rule'), 'unsafe names rejected');
check(refused(fn() => $forum->register('kisa', '123'), 'password_rule'), 'short passwords rejected');
check(refused(fn() => $forum->login('ali', 'wrong'), 'bad_login') && refused(fn() => $forum->login('nobody', 'wrong'), 'bad_login'), 'same error for bad name and bad password');
check(refused(fn() => $forum->createCategory($user($ali), 'Genel'), 'forbidden'), 'only admins create categories');
$forum->createCategory($user($boss), 'Genel');
$topic = $forum->createTopic($user($ali), 1, 'Merhaba', 'ilk mesaj');
$forum->reply($user($veli), $topic, 'selam');
check(refused(fn() => $forum->editPost($user($veli), 1, 'hack'), 'forbidden'), 'cannot edit others');
check(refused(fn() => $forum->deletePost($user($ali), 1), 'has_replies'), 'author cannot remove others replies');
check(count($forum->search("%' OR 1=1 --", 1)) === 0 && count($forum->search('selam', 1)) === 1, 'search is safe and works');
$forum->moderate($user($boss), 'lock', $topic);
check(refused(fn() => $forum->reply($user($veli), $topic, 'tekrar'), 'locked'), 'locked topics refuse replies');
$forum->moderate($user($boss), 'ban', $veli);
check(refused(fn() => $forum->reply($user($veli), $topic, 'tekrar'), 'forbidden') && refused(fn() => $forum->login('veli', 'correct-horse-2'), 'bad_login'), 'banned users are locked out');
for ($i = 0; $i < 3; $i++) {
    $forum->throttle('t', 3, 60);
}
check(refused(fn() => $forum->throttle('t', 3, 60), 'slow'), 'rate limit works');

exit($failed ? 1 : 0);
