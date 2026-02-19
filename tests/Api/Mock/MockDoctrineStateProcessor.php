<?php

namespace App\Tests\Api\Mock;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Item;
use App\Entity\Todo;

final class MockDoctrineStateProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly bool $remove = false,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if (!$data instanceof Todo && !$data instanceof Item) {
            return $data;
        }

        if ($this->remove) {
            MockApiStore::remove($data);

            return null;
        }

        if ($data instanceof Item && $data->getCreatedAt() === null) {
            $data->setCreatedAt(new \DateTimeImmutable());
        }

        return MockApiStore::save($data);
    }
}
