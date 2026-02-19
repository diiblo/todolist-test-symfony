<?php

namespace App\Tests\Api;

use App\Tests\Api\Mock\MockApiStore;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class ApiResourceMockTest extends WebTestCase
{
    protected function setUp(): void
    {
        MockApiStore::reset();
    }

    public function testTodoCrudFlowWithMockedStateLayer(): void
    {
        $client = static::createClient();
        $router = static::getContainer()->get('router');
        \assert($router instanceof UrlGeneratorInterface);
        $todosCollectionUrl = $router->generate('_api_/todos{._format}_get_collection', ['_format' => 'jsonld']);

        // 1) GET collection: au debut, la liste est vide.
        $client->request('GET', $todosCollectionUrl, server: [
            'HTTP_ACCEPT' => 'application/ld+json',
        ]);
        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent() ?: '[]', true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('member', $data);
        self::assertCount(0, $data['member']);

        // 2) POST: creation d'un todo.
        $client->request('POST', $todosCollectionUrl, server: [
            'CONTENT_TYPE' => 'application/ld+json',
            'HTTP_ACCEPT' => 'application/ld+json',
        ], content: json_encode([
            'title' => 'Mon premier todo',
        ], JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(201);
        $created = json_decode($client->getResponse()->getContent() ?: '[]', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Mon premier todo', $created['title']);
        self::assertArrayHasKey('@id', $created);
        $todoIri = $created['@id'];
        $todoId = (int) basename($todoIri);

        $todoItemUrl = $router->generate('_api_/todos/{id}{._format}_get', ['id' => $todoId, '_format' => 'jsonld']);
        $todoPatchUrl = $router->generate('_api_/todos/{id}{._format}_patch', ['id' => $todoId, '_format' => 'jsonld']);
        $todoDeleteUrl = $router->generate('_api_/todos/{id}{._format}_delete', ['id' => $todoId, '_format' => 'jsonld']);

        // 3) GET item: on relit la ressource creee.
        $client->request('GET', $todoItemUrl, server: [
            'HTTP_ACCEPT' => 'application/ld+json',
        ]);
        self::assertResponseIsSuccessful();
        $fetched = json_decode($client->getResponse()->getContent() ?: '[]', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Mon premier todo', $fetched['title']);

        // 4) PATCH: mise a jour partielle du titre.
        $client->request('PATCH', $todoPatchUrl, server: [
            'CONTENT_TYPE' => 'application/merge-patch+json',
            'HTTP_ACCEPT' => 'application/ld+json',
        ], content: json_encode([
            'title' => 'Todo mis a jour',
        ], JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        $patched = json_decode($client->getResponse()->getContent() ?: '[]', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Todo mis a jour', $patched['title']);

        // 5) DELETE: suppression puis verification que la ressource n'existe plus.
        $client->request('DELETE', $todoDeleteUrl, server: [
            'HTTP_ACCEPT' => 'application/ld+json',
        ]);
        self::assertResponseStatusCodeSame(204);

        $client->request('GET', $todoItemUrl, server: [
            'HTTP_ACCEPT' => 'application/ld+json',
        ]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testItemCrudFlowWithMockedStateLayer(): void
    {
        $client = static::createClient();
        $router = static::getContainer()->get('router');
        \assert($router instanceof UrlGeneratorInterface);
        $itemsCollectionUrl = $router->generate('_api_/items{._format}_get_collection', ['_format' => 'jsonld']);

        // 1) GET collection: aucun item au depart.
        $client->request('GET', $itemsCollectionUrl, server: [
            'HTTP_ACCEPT' => 'application/ld+json',
        ]);
        self::assertResponseIsSuccessful();
        $initial = json_decode($client->getResponse()->getContent() ?: '[]', true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(0, $initial['member']);

        // 2) POST: creation d'un item (createdAt est complete par le processor mock).
        $client->request('POST', $itemsCollectionUrl, server: [
            'CONTENT_TYPE' => 'application/ld+json',
            'HTTP_ACCEPT' => 'application/ld+json',
        ], content: json_encode([
            'name' => 'Item test',
            'content' => 'Contenu de test',
        ], JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(201);
        $created = json_decode($client->getResponse()->getContent() ?: '[]', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Item test', $created['name']);
        self::assertArrayHasKey('@id', $created);
        $itemId = (int) basename($created['@id']);

        $itemGetUrl = $router->generate('_api_/items/{id}{._format}_get', ['id' => $itemId, '_format' => 'jsonld']);
        $itemPatchUrl = $router->generate('_api_/items/{id}{._format}_patch', ['id' => $itemId, '_format' => 'jsonld']);
        $itemDeleteUrl = $router->generate('_api_/items/{id}{._format}_delete', ['id' => $itemId, '_format' => 'jsonld']);

        // 3) GET item: verification de lecture.
        $client->request('GET', $itemGetUrl, server: [
            'HTTP_ACCEPT' => 'application/ld+json',
        ]);
        self::assertResponseIsSuccessful();
        $fetched = json_decode($client->getResponse()->getContent() ?: '[]', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Item test', $fetched['name']);

        // 4) PATCH: update partielle.
        $client->request('PATCH', $itemPatchUrl, server: [
            'CONTENT_TYPE' => 'application/merge-patch+json',
            'HTTP_ACCEPT' => 'application/ld+json',
        ], content: json_encode([
            'name' => 'Item modifie',
        ], JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        $patched = json_decode($client->getResponse()->getContent() ?: '[]', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Item modifie', $patched['name']);

        // 5) DELETE: suppression puis 404 attendu.
        $client->request('DELETE', $itemDeleteUrl, server: [
            'HTTP_ACCEPT' => 'application/ld+json',
        ]);
        self::assertResponseStatusCodeSame(204);

        $client->request('GET', $itemGetUrl, server: [
            'HTTP_ACCEPT' => 'application/ld+json',
        ]);
        self::assertResponseStatusCodeSame(404);
    }
}
