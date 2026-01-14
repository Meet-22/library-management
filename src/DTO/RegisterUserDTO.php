<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class RegisterUserDTO
{
    #[Assert\NotBlank(message: 'Name is required')]
    #[Assert\Length(min: 2, max: 255, minMessage: 'Name must be at least 2 characters')]
    public string $name;

    #[Assert\NotBlank(message: 'Email is required')]
    #[Assert\Email(message: 'Invalid email address')]
    public string $email;

    #[Assert\NotBlank(message: 'Password is required')]
    #[Assert\Length(min: 6, minMessage: 'Password must be at least 6 characters')]
    public string $password;

    #[Assert\Choice(choices: ['ROLE_USER', 'ROLE_LIBRARIAN'], message: 'Invalid role')]
    public string $role = 'ROLE_USER';
}
