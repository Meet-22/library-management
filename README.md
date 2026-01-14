# Library Management System

A full-stack library management system built with Symfony (PHP) backend and vanilla JavaScript frontend.

## Features

- **User Authentication**: JWT-based authentication with role-based access control (User/Librarian)
- **Book Management**: Browse, search, filter, and manage books (CRUD operations for librarians)
- **Borrowing System**: Users can borrow and return books
- **Responsive UI**: Modern, mobile-friendly interface

## Tech Stack

**Backend:**
- Symfony 6.4
- MySQL
- Doctrine ORM
- Lexik JWT Authentication Bundle

**Frontend:**
- HTML5, CSS3, Vanilla JavaScript
- No frameworks - pure JavaScript for learning purposes

**Infrastructure:**
- Docker & Docker Compose
- Nginx

## Setup Instructions

### Prerequisites
- Docker & Docker Compose
- Make (optional)

### Quick Start

1. **Clone the repository**
```bash
git clone https://github.com/yourusername/library-management.git
cd library-management
```

2. **Start Docker containers**
```bash
docker-compose up -d
```

3. **Install dependencies**
```bash
docker-compose exec app composer install
```

4. **Generate JWT keys**
```bash
docker-compose exec app php bin/console lexik:jwt:generate-keypair
```

5. **Run database migrations**
```bash
docker-compose exec app php bin/console doctrine:migrations:migrate --no-interaction
```

6. **Load sample data (optional)**
```bash
docker-compose exec app php bin/console doctrine:fixtures:load --no-interaction
```

7. **Access the application**
- Frontend: http://localhost:8000
- API: http://localhost:8000/api

### Test Accounts

**Librarian:**
- Email: `librarian@library.com`
- Password: `password123`

**User:**
- Email: `user@library.com`
- Password: `password123`

## API Endpoints

### Authentication
- `POST /api/register` - Register new user
- `POST /api/login` - Login

### Books
- `GET /api/books` - List all books (public)
- `GET /api/books/{id}` - Get book details (public)
- `POST /api/books` - Create book (librarian only)
- `PUT /api/books/{id}` - Update book (librarian only)
- `DELETE /api/books/{id}` - Delete book (librarian only)

### Borrowing
- `POST /api/borrow` - Borrow a book
- `POST /api/return` - Return a book
- `GET /api/borrowings` - Get user's borrowing history

## Development

### Run tests
```bash
docker-compose exec app php bin/phpunit
```

### Clear cache
```bash
docker-compose exec app php bin/console cache:clear
```

### View logs
```bash
docker-compose logs -f app
```

## Project Structure

```
├── config/              # Symfony configuration
├── src/
│   ├── Controller/      # API controllers
│   ├── Entity/          # Doctrine entities
│   ├── Repository/      # Database repositories
│   ├── Service/         # Business logic
│   ├── DTO/            # Data Transfer Objects
│   └── Security/        # Voters and security logic
├── public/
│   ├── index.html      # Landing page
│   ├── login.html      # Login page
│   ├── dashboard.html  # Book catalog
│   └── assets/
│       ├── css/        # Stylesheets
│       └── js/         # JavaScript modules
├── tests/              # PHPUnit tests
└── docker-compose.yml  # Docker configuration
```