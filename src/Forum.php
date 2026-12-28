<?php
declare(strict_types=1);

/** Thrown with a translation key as the message. */
final class Problem extends RuntimeException
{
}

/** All rules and permissions live here, so they can be tested without a web server. */
final class Forum
{
    public const PER_PAGE = 20;

    public function __construct(private PDO $db)
    {
    }

    public function run(string $sql, array $args = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($args);
        return $statement;
    }

    public function row(string $sql, array $args = []): ?array
    {
        return $this->run($sql, $args)->fetch() ?: null;
    }

    public function rows(string $sql, array $args = []): array
    {
        return $this->run($sql, $args)->fetchAll();
    }

    /** Allows $max actions per $seconds for a key. */
    public function throttle(string $key, int $max, int $seconds): void
    {
        $this->run('DELETE FROM hits WHERE at < ?', [time() - 3600]);
        $count = $this->row('SELECT COUNT(*) n FROM hits WHERE key = ? AND at > ?', [$key, time() - $seconds])['n'];
        if ($count >= $max) {
            throw new Problem('slow');
        }
        $this->run('INSERT INTO hits VALUES (?, ?)', [$key, time()]);
    }

    private function text(string $value, int $min, int $max): string
    {
        $value = trim(str_replace("\r\n", "\n", $value));
        if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value) < $min || mb_strlen($value) > $max) {
            throw new Problem('length');
        }
        return $value;
    }

    private function password(string $password): string
    {
        // bcrypt ignores everything after 72 bytes.
        if (strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new Problem('password_rule');
        }
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public function register(string $name, string $password): int
    {
        if (!preg_match('/^[A-Za-z0-9_]{3,20}$/D', $name)) {
            throw new Problem('name_rule');
        }
        $hash = $this->password($password);
        if ($this->row('SELECT 1 FROM users WHERE name = ?', [$name])) {
            throw new Problem('taken');
        }
        $this->run('INSERT INTO users (name, password, created) VALUES (?, ?, ?)', [$name, $hash, time()]);
        return (int) $this->db->lastInsertId();
    }

    public function login(string $name, string $password): array
    {
        $user = $this->row('SELECT * FROM users WHERE name = ?', [$name]);
        // Verify against a dummy hash too, so timing does not reveal which names exist.
        static $dummy = null;
        $dummy ??= password_hash('dummy-password', PASSWORD_DEFAULT);
        if (!password_verify($password, $user['password'] ?? $dummy) || !$user || $user['banned']) {
            throw new Problem('bad_login');
        }
        return $user;
    }

    public function changePassword(array $user, string $old, string $new): string
    {
        if (!password_verify($old, $user['password'])) {
            throw new Problem('bad_login');
        }
        $hash = $this->password($new);
        $this->run('UPDATE users SET password = ? WHERE id = ?', [$hash, $user['id']]);
        return $hash;
    }

    public function setBio(array $user, string $bio): void
    {
        $this->run('UPDATE users SET bio = ? WHERE id = ?', [$this->text($bio, 0, 300), $user['id']]);
    }

    private function active(?array $user): array
    {
        if (!$user || $user['banned']) {
            throw new Problem('forbidden');
        }
        return $user;
    }

    private function admin(?array $user): void
    {
        if (!$this->active($user)['is_admin']) {
            throw new Problem('forbidden');
        }
    }

    public function createCategory(?array $user, string $name): void
    {
        $this->admin($user);
        $this->run('INSERT OR IGNORE INTO categories (name) VALUES (?)', [$this->text($name, 2, 50)]);
    }

    public function createTopic(?array $user, int $category, string $title, string $body): int
    {
        $user = $this->active($user);
        $title = $this->text($title, 3, 120);
        $body = $this->text($body, 2, 10000);
        if (!$this->row('SELECT 1 FROM categories WHERE id = ?', [$category])) {
            throw new Problem('missing');
        }
        $this->throttle("post:{$user['id']}", 5, 60);
        $this->run('INSERT INTO topics (category_id, user_id, title, updated) VALUES (?, ?, ?, ?)', [$category, $user['id'], $title, time()]);
        $id = (int) $this->db->lastInsertId();
        $this->run('INSERT INTO posts (topic_id, user_id, body, created) VALUES (?, ?, ?, ?)', [$id, $user['id'], $body, time()]);
        return $id;
    }

    public function topic(int $id): array
    {
        return $this->row('SELECT * FROM topics WHERE id = ?', [$id]) ?? throw new Problem('missing');
    }

    public function reply(?array $user, int $topicId, string $body): void
    {
        $user = $this->active($user);
        if ($this->topic($topicId)['locked'] && !$user['is_admin']) {
            throw new Problem('locked');
        }
        $body = $this->text($body, 2, 10000);
        $this->throttle("post:{$user['id']}", 5, 60);
        $this->run('INSERT INTO posts (topic_id, user_id, body, created) VALUES (?, ?, ?, ?)', [$topicId, $user['id'], $body, time()]);
        $this->run('UPDATE topics SET updated = ? WHERE id = ?', [time(), $topicId]);
    }

    /** Returns the post if the user may change it. */
    public function ownPost(?array $user, int $id): array
    {
        $user = $this->active($user);
        $post = $this->row('SELECT * FROM posts WHERE id = ?', [$id]) ?? throw new Problem('missing');
        if (!$user['is_admin'] && ($post['user_id'] !== $user['id'] || $this->topic($post['topic_id'])['locked'])) {
            throw new Problem('forbidden');
        }
        return $post;
    }

    public function editPost(?array $user, int $id, string $body): int
    {
        $post = $this->ownPost($user, $id);
        $this->run('UPDATE posts SET body = ?, edited = ? WHERE id = ?', [$this->text($body, 2, 10000), time(), $id]);
        return $post['topic_id'];
    }

    /** Deleting the first post deletes the whole topic. Returns the topic id if it survives. */
    public function deletePost(?array $user, int $id): ?int
    {
        $post = $this->ownPost($user, $id);
        $first = $this->row('SELECT MIN(id) id FROM posts WHERE topic_id = ?', [$post['topic_id']])['id'];
        if ($first !== $id) {
            $this->run('DELETE FROM posts WHERE id = ?', [$id]);
            return $post['topic_id'];
        }
        // An author may not remove other people's replies along with the topic.
        $others = $this->row('SELECT 1 FROM posts WHERE topic_id = ? AND user_id != ?', [$post['topic_id'], $user['id']]);
        if ($others && !$user['is_admin']) {
            throw new Problem('has_replies');
        }
        $this->run('DELETE FROM topics WHERE id = ?', [$post['topic_id']]);
        return null;
    }

    public function report(?array $user, int $postId): void
    {
        $user = $this->active($user);
        if (!$this->row('SELECT 1 FROM posts WHERE id = ?', [$postId])) {
            throw new Problem('missing');
        }
        $this->run('INSERT OR IGNORE INTO reports VALUES (?, ?)', [$postId, $user['id']]);
    }

    public function moderate(?array $user, string $action, int $id): void
    {
        $this->admin($user);
        match ($action) {
            'lock' => $this->run('UPDATE topics SET locked = 1 - locked WHERE id = ?', [$id]),
            'pin' => $this->run('UPDATE topics SET pinned = 1 - pinned WHERE id = ?', [$id]),
            'ban' => $this->run('UPDATE users SET banned = 1 - banned WHERE id = ? AND is_admin = 0', [$id]),
            'dismiss' => $this->run('DELETE FROM reports WHERE post_id = ?', [$id]),
            default => throw new Problem('missing'),
        };
    }

    public function search(string $query, int $page): array
    {
        $like = '%' . addcslashes(mb_substr(trim($query), 0, 80), '%_\\') . '%';
        return $this->rows(
            "SELECT DISTINCT t.* FROM topics t JOIN posts p ON p.topic_id = t.id
             WHERE t.title LIKE ? ESCAPE '\\' OR p.body LIKE ? ESCAPE '\\'
             ORDER BY t.updated DESC LIMIT " . (self::PER_PAGE + 1) . ' OFFSET ' . (max(1, $page) - 1) * self::PER_PAGE,
            [$like, $like]
        );
    }
}
