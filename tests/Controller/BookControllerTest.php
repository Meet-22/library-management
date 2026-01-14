<?php

namespace App\Tests\Controller;

use App\Tests\WebTestCase;

class BookControllerTest extends WebTestCase
{
    private string $librarianToken;
    private string $userToken;

    protected function setUp(): void
    {
        parent::setUp();

        // Register and login as librarian
        $librarianEmail = 'librarian' . time() . '@example.com';
        $this->client->request('POST', '/api/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Librarian Test',
            'email' => $librarianEmail,
            'password' => 'password123',
            'role' => 'ROLE_LIBRARIAN',
        ]));
        $this->librarianToken = $this->getAuthToken($librarianEmail, 'password123');

        // Register and login as regular user
        $userEmail = 'user' . time() . '@example.com';
        $this->client->request('POST', '/api/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'User Test',
            'email' => $userEmail,
            'password' => 'password123',
            'role' => 'ROLE_USER',
        ]));
        $this->userToken = $this->getAuthToken($userEmail, 'password123');
    }

    public function testCreateBookAsLibrarian(): void
    {
        $this->makeAuthenticatedRequest('POST', '/api/books', [
            'title' => 'Test Book',
            'author' => 'Test Author',
            'genre' => 'Test Genre',
            'isbn' => '9780134685991',
            'publishedAt' => '2024-01-01',
            'copiesTotal' => 10,
            'copiesAvailable' => 10,
        ], $this->librarianToken);

        $this->assertResponseStatusCodeSame(201);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertArrayHasKey('data', $response);
    }

    public function testCreateBookAsUserForbidden(): void
    {
        $this->makeAuthenticatedRequest('POST', '/api/books', [
            'title' => 'Test Book',
            'author' => 'Test Author',
            'genre' => 'Test Genre',
            'isbn' => '9780132350884',
            'publishedAt' => '2024-01-01',
            'copiesTotal' => 10,
            'copiesAvailable' => 10,
        ], $this->userToken);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCreateBookValidationError(): void
    {
        $this->makeAuthenticatedRequest('POST', '/api/books', [
            'title' => '',
            'author' => '',
            'isbn' => 'invalid-isbn',
            'copiesTotal' => -1,
        ], $this->librarianToken);

        $this->assertResponseStatusCodeSame(422);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertNotEmpty($response['errors']);
    }

    public function testListBooks(): void
    {
        $this->makeAuthenticatedRequest('GET', '/api/books', [], $this->userToken);

        $this->assertResponseStatusCodeSame(200);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('pagination', $response);
    }

    public function testSearchBooks(): void
    {
        // Create a book first
        $this->makeAuthenticatedRequest('POST', '/api/books', [
            'title' => 'Searchable Book',
            'author' => 'Search Author',
            'genre' => 'Search Genre',
            'isbn' => '9780321125217',
            'publishedAt' => '2024-01-01',
            'copiesTotal' => 5,
            'copiesAvailable' => 5,
        ], $this->librarianToken);

        // Search for it
        $this->makeAuthenticatedRequest(
            'GET',
            '/api/books?title=Searchable&author=Search',
            [],
            $this->userToken
        );

        $this->assertResponseStatusCodeSame(200);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertNotEmpty($response['data']);
    }

    public function testUpdateBook(): void
    {
        // Create a book
        $this->makeAuthenticatedRequest('POST', '/api/books', [
            'title' => 'Original Title',
            'author' => 'Original Author',
            'genre' => 'Original Genre',
            'isbn' => '9780596007126',
            'publishedAt' => '2024-01-01',
            'copiesTotal' => 5,
            'copiesAvailable' => 5,
        ], $this->librarianToken);

        $createResponse = json_decode($this->client->getResponse()->getContent(), true);
        $bookId = $createResponse['data']['id'];

        // Update it
        $this->makeAuthenticatedRequest('PUT', "/api/books/{$bookId}", [
            'title' => 'Updated Title',
        ], $this->librarianToken);

        $this->assertResponseStatusCodeSame(200);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertEquals('Updated Title', $response['data']['title']);
    }

    public function testDeleteBook(): void
    {
        // Create a book
        $this->makeAuthenticatedRequest('POST', '/api/books', [
            'title' => 'Book to Delete',
            'author' => 'Delete Author',
            'genre' => 'Delete Genre',
            'isbn' => '9781491950357',
            'publishedAt' => '2024-01-01',
            'copiesTotal' => 3,
            'copiesAvailable' => 3,
        ], $this->librarianToken);

        $createResponse = json_decode($this->client->getResponse()->getContent(), true);
        $bookId = $createResponse['data']['id'];

        // Delete it
        $this->makeAuthenticatedRequest('DELETE', "/api/books/{$bookId}", [], $this->librarianToken);

        $this->assertResponseStatusCodeSame(200);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
    }
}
