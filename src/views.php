<?php
declare(strict_types=1);

function e(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render(Forum $forum, ?array $user, string $lang, string $page, int $id, ?string $error, Closure $in): void
{
    $t = static fn(string $key): string => e(word($key, $lang));
    $link = static fn(string $to, string $label, int $target = 0): string =>
        '<a href="?p=' . $to . ($target ? "&amp;id=$target" : '') . '">' . $label . '</a>';
    $form = static fn(string $action, int $target, string $fields, string $button, string $what = ''): string =>
        '<form method="post"><input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '"><input type="hidden" name="action" value="' . $action
        . '"><input type="hidden" name="id" value="' . $target . '"><input type="hidden" name="what" value="' . $what . '">' . $fields . '<button>' . $button . '</button></form>';
    $input = static fn(string $name, string $label, string $type = 'text', string $value = ''): string =>
        '<label>' . $label . '<input type="' . $type . '" name="' . $name . '" value="' . e($value) . '" required></label>';
    $area = static fn(string $name, string $label, string $value = ''): string =>
        '<label>' . $label . '<textarea name="' . $name . '" rows="5" maxlength="10000">' . e($value) . '</textarea></label>';

    $number = max(1, (int) $in('n'));
    $offset = ($number - 1) * Forum::PER_PAGE;
    $limit = ' LIMIT ' . (Forum::PER_PAGE + 1) . " OFFSET $offset";
    $pager = static function (array &$rows) use ($page, $id, $number, $t, $in): string {
        $more = count($rows) > Forum::PER_PAGE;
        $rows = array_slice($rows, 0, Forum::PER_PAGE);
        $url = static fn(int $n): string => e('?' . http_build_query(['p' => $page, 'id' => $id, 'q' => $in('q'), 'n' => $n]));
        return '<nav>' . ($number > 1 ? '<a href="' . $url($number - 1) . '">' . $t('prev') . '</a>' : '')
            . ($more ? '<a href="' . $url($number + 1) . '">' . $t('next') . '</a>' : '') . '</nav>';
    };
    $topicList = static function (array $topics) use ($link, $t): string {
        $html = '';
        foreach ($topics as $topic) {
            $html .= '<section>' . ($topic['pinned'] ? '📌 ' : '') . ($topic['locked'] ? '🔒 ' : '') . $link('topic', e($topic['title']), $topic['id']) . '</section>';
        }
        return $html ?: '<p>' . $t('empty') . '</p>';
    };

    $body = $error ? '<p class="error" role="alert">' . $t($error) . '</p>' : '';

    if ($page === 'home') {
        foreach ($forum->rows('SELECT c.*, COUNT(t.id) n FROM categories c LEFT JOIN topics t ON t.category_id = c.id GROUP BY c.id ORDER BY c.name') as $c) {
            $body .= '<section>' . $link('category', e($c['name']), $c['id']) . ' <small>' . $c['n'] . ' ' . $t('topics') . '</small></section>';
        }
    } elseif ($page === 'category' && ($category = $forum->row('SELECT * FROM categories WHERE id = ?', [$id]))) {
        $topics = $forum->rows('SELECT * FROM topics WHERE category_id = ? ORDER BY pinned DESC, updated DESC' . $limit, [$id]);
        $nav = $pager($topics);
        $body .= '<h2>' . e($category['name']) . '</h2>' . $topicList($topics) . $nav;
        if ($user) {
            $body .= '<h3>' . $t('new_topic') . '</h3>' . $form('topic', $id, $input('title', $t('title'), 'text', $in('title')) . $area('body', $t('message'), $in('body')), $t('send'));
        }
    } elseif ($page === 'topic' && ($topic = $forum->row('SELECT * FROM topics WHERE id = ?', [$id]))) {
        $posts = $forum->rows('SELECT p.*, u.name FROM posts p JOIN users u ON u.id = p.user_id WHERE topic_id = ? ORDER BY p.id' . $limit, [$id]);
        $nav = $pager($posts);
        $body .= '<h2>' . e($topic['title']) . '</h2>';
        if ($user && $user['is_admin']) {
            $body .= '<div class="tools">' . $form('moderate', $id, '', $t('lock'), 'lock') . $form('moderate', $id, '', $t('pin'), 'pin') . '</div>';
        }
        foreach ($posts as $post) {
            $mine = $user && ($user['is_admin'] || ($user['id'] === $post['user_id'] && !$topic['locked']));
            $body .= '<article><header>' . $link('user', e($post['name']), $post['user_id']) . ' <small>' . gmdate('Y-m-d H:i', $post['created']) . ' UTC'
                . ($post['edited'] ? ' · ' . $t('edited') : '') . '</small></header><p>' . e($post['body']) . '</p><div class="tools">'
                . ($mine ? $link('edit', $t('edit'), $post['id']) . $form('delete', $post['id'], '', $t('delete')) : '')
                . ($user ? $form('report', $post['id'], '', $t('report')) : '') . '</div></article>';
        }
        $body .= $nav;
        if ($topic['locked']) {
            $body .= '<p>' . $t('locked') . '</p>';
        }
        if ($user && (!$topic['locked'] || $user['is_admin'])) {
            $body .= $form('reply', $id, $area('body', $t('reply'), $in('body')), $t('send'));
        }
    } elseif ($page === 'edit') {
        try {
            $post = $forum->ownPost($user, $id);
            $body .= $form('edit', $id, $area('body', $t('message'), $post['body']), $t('save'));
        } catch (Problem $problem) {
            http_response_code(403);
            $body .= '<p class="error">' . $t($problem->getMessage()) . '</p>';
        }
    } elseif (($page === 'login' || $page === 'register') && !$user) {
        $trap = $page === 'register' ? '<input class="trap" name="website" tabindex="-1" autocomplete="off">' : '';
        $body .= '<h2>' . $t($page) . '</h2>' . $form($page, 0, $input('name', $t('name'), 'text', $in('name')) . $input('password', $t('password'), 'password') . $trap, $t($page));
    } elseif ($page === 'user' && ($member = $forum->row('SELECT * FROM users WHERE id = ?', [$id]))) {
        $body .= '<h2>' . e($member['name']) . '</h2><p>' . e($member['bio']) . '</p><small>' . $t('member_since') . ': ' . gmdate('Y-m-d', $member['created']) . '</small>';
        if ($user && $user['id'] === $id) {
            $body .= $form('bio', 0, $area('bio', $t('bio'), $user['bio']), $t('save'))
                . $form('password', 0, $input('old', $t('old_password'), 'password') . $input('new', $t('new_password'), 'password'), $t('save'));
        } elseif ($user && $user['is_admin'] && !$member['is_admin']) {
            $body .= $form('moderate', $id, '', $t('ban'), 'ban');
        }
    } elseif ($page === 'search') {
        $topics = $forum->search($in('q'), $number);
        $nav = $pager($topics);
        $body .= $topicList($topics) . $nav;
    } elseif ($page === 'admin' && $user && $user['is_admin']) {
        $body .= '<h2>' . $t('new_category') . '</h2>' . $form('category', 0, $input('name', $t('title')), $t('save')) . '<h2>' . $t('reports') . '</h2>';
        $reports = $forum->rows('SELECT p.id, p.topic_id, p.body, COUNT(*) n FROM reports r JOIN posts p ON p.id = r.post_id GROUP BY p.id ORDER BY n DESC LIMIT 50');
        foreach ($reports as $r) {
            $body .= '<article><p>' . e(mb_substr($r['body'], 0, 200)) . '</p>' . $link('topic', '#' . $r['topic_id'] . ' (' . $r['n'] . ')', $r['topic_id'])
                . $form('moderate', $r['id'], '', $t('dismiss'), 'dismiss') . '</article>';
        }
    } else {
        http_response_code(404);
        $body .= '<p>' . $t('missing') . '</p>';
    }

    $menu = $link('home', $t('home'));
    if ($user) {
        $menu .= $link('user', e($user['name']), $user['id']) . ($user['is_admin'] ? $link('admin', $t('admin')) : '') . $form('logout', 0, '', $t('logout'));
    } else {
        $menu .= $link('login', $t('login')) . $link('register', $t('register'));
    }
    $other = $lang === 'tr' ? 'en' : 'tr';

    echo '<!doctype html><html lang="' . $lang . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Forum</title><link rel="stylesheet" href="style.css"></head><body><header class="top"><h1>Forum</h1><nav>' . $menu
        . '<a href="?lang=' . $other . '">' . strtoupper($other) . '</a></nav></header>'
        . '<form class="search"><input type="hidden" name="p" value="search"><input name="q" value="' . e($in('q')) . '" aria-label="' . $t('search') . '" maxlength="80"><button>' . $t('search') . '</button></form>'
        . '<main>' . $body . '</main></body></html>';
}
