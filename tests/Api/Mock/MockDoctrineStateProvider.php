<?php

namespace App\Tests\Api\Mock;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;

final class MockDoctrineStateProvider implements ProviderInterface
{
    /**
     * @return object|array<object>|null
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        $class = $operation->getClass();
        if (!\is_string($class)) {
            return null;
        }

        if ($operation instanceof CollectionOperationInterface) {
            return MockApiStore::all($class);
        }

        $id = isset($uriVariables['id']) ? (int) $uriVariables['id'] : null;
        if ($id === null) {
            return null;
        }

        return MockApiStore::find($class, $id);
    }
}
