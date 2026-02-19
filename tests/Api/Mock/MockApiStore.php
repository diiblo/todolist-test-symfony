<?php

namespace App\Tests\Api\Mock;

use App\Entity\Item;
use App\Entity\Todo;
use ReflectionProperty;

final class MockApiStore
{
    /** @var array<int, Todo> */
    private static array $todos = [];

    /** @var array<int, Item> */
    private static array $items = [];

    private static int $todoAutoIncrement = 1;
    private static int $itemAutoIncrement = 1;

    public static function reset(): void
    {
        self::$todos = [];
        self::$items = [];
        self::$todoAutoIncrement = 1;
        self::$itemAutoIncrement = 1;
    }

    /**
     * @return list<Todo>|list<Item>
     */
    public static function all(string $class): array
    {
        if ($class === Todo::class) {
            return array_values(self::$todos);
        }

        if ($class === Item::class) {
            return array_values(self::$items);
        }

        return [];
    }

    public static function find(string $class, int $id): Todo|Item|null
    {
        if ($class === Todo::class) {
            return self::$todos[$id] ?? null;
        }

        if ($class === Item::class) {
            return self::$items[$id] ?? null;
        }

        return null;
    }

    public static function save(Todo|Item $resource): Todo|Item
    {
        if ($resource instanceof Todo) {
            $id = $resource->getId();
            if ($id === null) {
                $id = self::$todoAutoIncrement++;
                self::setId($resource, $id);
            }
            self::$todos[$id] = $resource;

            return $resource;
        }

        $id = $resource->getId();
        if ($id === null) {
            $id = self::$itemAutoIncrement++;
            self::setId($resource, $id);
        }
        self::$items[$id] = $resource;

        return $resource;
    }

    public static function remove(Todo|Item $resource): void
    {
        if ($resource instanceof Todo) {
            $id = $resource->getId();
            if ($id !== null) {
                unset(self::$todos[$id]);
            }

            return;
        }

        $id = $resource->getId();
        if ($id !== null) {
            unset(self::$items[$id]);
        }
    }

    /**
     * @throws \ReflectionException
     */
    private static function setId(Todo|Item $resource, int $id): void
    {
        $property = new ReflectionProperty($resource, 'id');
        $property->setValue($resource, $id);
    }
}
