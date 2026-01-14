<?php

namespace App\Tests\Controller;

use App\Tests\WebTestCase;

class AuthControllerTest extends WebTestCase
{
    public function testRegisterSuccess(): void
    {
        $this->client->request('POST', '/api/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Test User',
            'email' => 'test' . time() . '@example.com',
            'password' => 'password123',
            'role' => 'ROLE_USER',
        ]));

        $this->assertResponseStatusCodeSame(201);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertEquals('User registered successfully', $response['message']);
        $this->assertArrayHasKey('data', $response);
    }

    public function testRegisterValidationError(): void
    {
        $this->client->request('POST', '/api/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'T',
            'email' => 'invalid-email',
            'password' => 'short',
            'role' => 'ROLE_USER',
        ]));

        $this->assertResponseStatusCodeSame(422);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertEquals('Validation failed', $response['message']);
        $this->assertNotEmpty($response['errors']);
    }

    public function testRegisterDuplicateEmail(): void
    {
        $email = 'duplicate' . time() . '@example.com';
        
        // Register first user
        $this->client->request('POST', '/api/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'User One',
            'email' => $email,
            'password' => 'password123',
            'role' => 'ROLE_USER',
        ]));
        $this->assertResponseStatusCodeSame(201);

        // Try to register with same email
        $this->client->request('POST', '/api/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'User Two',
            'email' => $email,
            'password' => 'password123',
            'role' => 'ROLE_USER',
        ]));

        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
    }

    public function testLoginSuccess(): void
    {
        // First register a user
        $email = 'logintest' . time() . '@example.com';
        $password = 'password123';
        
        $this->client->request('POST', '/api/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Login Test',
            'email' => $email,
            'password' => $password,
            'role' => 'ROLE_USER',
        ]));

        // Then login
        $this->client->request('POST', '/api/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => $email,
            'password' => $password,
        ]));

        $this->assertResponseStatusCodeSame(200);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('token', $response);
        $this->assertNotEmpty($response['token']);
    }

    public function testLoginInvalidCredentials(): void
    {
        $this->client->request('POST', '/api/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'nonexistent@example.com',
            'password' => 'wrongpassword',
        ]));

        $this->assertResponseStatusCodeSame(401);
    }
}
