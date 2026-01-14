<?php

namespace App\Tests\Controller;

use App\Tests\WebTestCase;

class BorrowingControllerTest extends WebTestCase
{
    private string $userToken;
    private int $bookId;

    protected function setUp(): void
    {
        parent::setUp();

        // Register and login as librarian to create a book
        $librarianEmail = 'lib' . time() . '@example.com';
        $this->client->request('POST', '/api/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Librarian',
            'email' => $librarianEmail,
            'password' => 'password123',
            'role' => 'ROLE_LIBRARIAN',
        ]));
        $librarianToken = $this->getAuthToken($librarianEmail, 'password123');

        // Create a book with unique ISBN
        $uniqueIsbn = sprintf('978%010d', mt_rand(0, 9999999999));
        // Calculate check digit for valid ISBN-13
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int)$uniqueIsbn[$i] * (($i % 2 == 0) ? 1 : 3);
        }
        $checkDigit = (10 - ($sum % 10)) % 10;
        $uniqueIsbn = substr($uniqueIsbn, 0, 12) . $checkDigit;
        
        $this->makeAuthenticatedRequest('POST', '/api/books', [
            'title' => 'Borrowable Book',
            'author' => 'Borrow Author',
            'genre' => 'Test',
            'isbn' => $uniqueIsbn,
            'publishedAt' => '2024-01-01',
            'copiesTotal' => 2,
            'copiesAvailable' => 2,
        ], $librarianToken);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->bookId = $response['data']['id'] ?? null;

        // Register and login as regular user
        $userEmail = 'borrowuser' . time() . '@example.com';
        $this->client->request('POST', '/api/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Borrow User',
            'email' => $userEmail,
            'password' => 'password123',
            'role' => 'ROLE_USER',
        ]));
        $this->userToken = $this->getAuthToken($userEmail, 'password123');
    }

    public function testBorrowBookSuccess(): void
    {
        $this->makeAuthenticatedRequest('POST', '/api/borrow', [
            'book_id' => $this->bookId,
        ], $this->userToken);

        $this->assertResponseStatusCodeSame(201);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertEquals('Book borrowed successfully', $response['message']);
        $this->assertArrayHasKey('data', $response);
    }

    public function testBorrowBookAlreadyBorrowed(): void
    {
        // Borrow first time
        $this->makeAuthenticatedRequest('POST', '/api/borrow', [
            'book_id' => $this->bookId,
        ], $this->userToken);
        $this->assertResponseStatusCodeSame(201);

        // Try to borrow again
        $this->makeAuthenticatedRequest('POST', '/api/borrow', [
            'book_id' => $this->bookId,
        ], $this->userToken);

        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertStringContainsString('already borrowed', $response['message']);
    }

    public function testBorrowBookNotAvailable(): void
    {
        // Borrow all available copies
        $this->makeAuthenticatedRequest('POST', '/api/borrow', [
            'book_id' => $this->bookId,
        ], $this->userToken);
        $this->assertResponseStatusCodeSame(201);

        // Create another user and borrow second copy
        $user2Email = 'user2' . time() . '@example.com';
        $this->client->request('POST', '/api/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'User Two',
            'email' => $user2Email,
            'password' => 'password123',
            'role' => 'ROLE_USER',
        ]));
        $user2Token = $this->getAuthToken($user2Email, 'password123');

        $this->makeAuthenticatedRequest('POST', '/api/borrow', [
            'book_id' => $this->bookId,
        ], $user2Token);
        $this->assertResponseStatusCodeSame(201);

        // Create third user and try to borrow (no copies available)
        $user3Email = 'user3' . time() . '@example.com';
        $this->client->request('POST', '/api/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'User Three',
            'email' => $user3Email,
            'password' => 'password123',
            'role' => 'ROLE_USER',
        ]));
        $user3Token = $this->getAuthToken($user3Email, 'password123');

        $this->makeAuthenticatedRequest('POST', '/api/borrow', [
            'book_id' => $this->bookId,
        ], $user3Token);

        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertStringContainsString('not available', $response['message']);
    }

    public function testReturnBookSuccess(): void
    {
        // Borrow a book
        $this->makeAuthenticatedRequest('POST', '/api/borrow', [
            'book_id' => $this->bookId,
        ], $this->userToken);

        $borrowResponse = json_decode($this->client->getResponse()->getContent(), true);
        $borrowingId = $borrowResponse['data']['id'];

        // Return the book
        $this->makeAuthenticatedRequest('POST', '/api/return', [
            'borrowing_id' => $borrowingId,
        ], $this->userToken);

        $this->assertResponseStatusCodeSame(200);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertEquals('Book returned successfully', $response['message']);
        $this->assertEquals('returned', $response['data']['status']);
    }

    public function testReturnBookByBookId(): void
    {
        // Borrow a book
        $this->makeAuthenticatedRequest('POST', '/api/borrow', [
            'book_id' => $this->bookId,
        ], $this->userToken);

        // Return the book using book_id
        $this->makeAuthenticatedRequest('POST', '/api/return', [
            'book_id' => $this->bookId,
        ], $this->userToken);

        $this->assertResponseStatusCodeSame(200);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
    }

    public function testReturnBookAlreadyReturned(): void
    {
        // Borrow a book
        $this->makeAuthenticatedRequest('POST', '/api/borrow', [
            'book_id' => $this->bookId,
        ], $this->userToken);

        $borrowResponse = json_decode($this->client->getResponse()->getContent(), true);
        $borrowingId = $borrowResponse['data']['id'];

        // Return the book
        $this->makeAuthenticatedRequest('POST', '/api/return', [
            'borrowing_id' => $borrowingId,
        ], $this->userToken);
        $this->assertResponseStatusCodeSame(200);

        // Try to return again
        $this->makeAuthenticatedRequest('POST', '/api/return', [
            'borrowing_id' => $borrowingId,
        ], $this->userToken);

        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertStringContainsString('already been returned', $response['message']);
    }

    public function testListUserBorrowings(): void
    {
        // Borrow a book
        $this->makeAuthenticatedRequest('POST', '/api/borrow', [
            'book_id' => $this->bookId,
        ], $this->userToken);

        // List borrowings
        $this->makeAuthenticatedRequest('GET', '/api/borrowings', [], $this->userToken);

        $this->assertResponseStatusCodeSame(200);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertIsArray($response['data']);
        $this->assertNotEmpty($response['data']);
    }
}
