<?php

namespace App\Tests;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase as BaseWebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

abstract class WebTestCase extends BaseWebTestCase
{
    protected KernelBrowser $client;
    protected ?string $token = null;

    protected function setUp(): void
    {
        $this->client = static::createClient([
            'environment' => 'test',
            'debug' => true,
        ]);
        
        // Clear database before each test
        $this->resetDatabase();
    }
    
    protected function resetDatabase(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        
        $connection = $em->getConnection();
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        $connection->executeStatement('DELETE FROM borrowings');
        $connection->executeStatement('DELETE FROM books');
        $connection->executeStatement('DELETE FROM users');
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
    }

    protected function getAuthToken(string $email, string $password): string
    {
        $this->client->request('POST', '/api/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => $email,
            'password' => $password,
        ]));

        $response = json_decode($this->client->getResponse()->getContent(), true);
        return $response['token'];
    }

    protected function makeAuthenticatedRequest(
        string $method,
        string $uri,
        array $data = [],
        ?string $token = null
    ): void {
        $token = $token ?? $this->token;
        
        $this->client->request($method, $uri, [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], json_encode($data));
    }
}
