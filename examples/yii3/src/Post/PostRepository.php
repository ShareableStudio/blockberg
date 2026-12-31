<?php

/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

declare(strict_types=1);

namespace App\Post;

use Yiisoft\Db\Connection\ConnectionInterface;

/**
 * Posts in SQLite: id, title and content (serialized block HTML in a plain text column).
 */
final class PostRepository
{
    public function __construct(
        private readonly ConnectionInterface $db,
    ) {
    }

    /**
     * Creates the table; run once by `./yii app:setup`.
     */
    public function createTable(): void
    {
        $this->db->createCommand(
            'CREATE TABLE IF NOT EXISTS post (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, content TEXT NOT NULL)',
        )->execute();
    }

    /**
     * @return list<array{id: int|string, title: string}>
     */
    public function all(): array
    {
        /** @var list<array{id: int|string, title: string}> */
        return $this->db->createCommand('SELECT id, title FROM post ORDER BY id DESC')->queryAll();
    }

    /**
     * @return array{id: int|string, title: string, content: string}|null
     */
    public function find(int $id): ?array
    {
        /** @var array{id: int|string, title: string, content: string}|null */
        return $this->db->createCommand('SELECT id, title, content FROM post WHERE id = :id', [':id' => $id])
            ->queryOne();
    }

    public function save(?int $id, string $title, string $content): int
    {
        if ($id === null) {
            $this->db->createCommand()->insert('post', ['title' => $title, 'content' => $content])->execute();

            return (int) $this->db->getLastInsertId();
        }

        $this->db->createCommand()->update('post', ['title' => $title, 'content' => $content], ['id' => $id])
            ->execute();

        return $id;
    }
}
