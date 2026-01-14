// Auth check
if (!requireAuth()) {
    throw new Error('Not authenticated');
}

// Update user info
updateUserName();

let allBooks = [];
let currentEditingBookId = null;
let originalIsbn = null; // Store original ISBN to detect changes

// Load books on page load
document.addEventListener('DOMContentLoaded', () => {
    loadBooks();
    setupEventListeners();
});

// Setup event listeners
function setupEventListeners() {
    // Search input
    const searchInput = document.getElementById('searchInput');
    searchInput.addEventListener('input', debounce(filterBooks, 300));
    
    // Genre filter
    const genreFilter = document.getElementById('genreFilter');
    genreFilter.addEventListener('change', filterBooks);
    
    // Book form
    document.getElementById('bookForm').addEventListener('submit', handleBookSubmit);
}

// Load books
async function loadBooks() {
    try {
        UI.showLoading(true);
        document.getElementById('booksGrid').innerHTML = '';
        document.getElementById('emptyState').style.display = 'none';
        
        const response = await API.getBooks();
        allBooks = response.data || [];
        
        UI.showLoading(false);
        
        if (allBooks.length === 0) {
            document.getElementById('emptyState').style.display = 'block';
        } else {
            populateGenreFilter(allBooks);
            displayBooks(allBooks);
        }
    } catch (error) {
        UI.showLoading(false);
        UI.showAlert('Failed to load books: ' + error.message, 'error');
    }
}

// Populate genre filter dynamically
function populateGenreFilter(books) {
    const genreFilter = document.getElementById('genreFilter');
    
    // Get unique genres from books
    const genres = [...new Set(books.map(book => book.genre))].sort();
    
    // Keep the "All Genres" option
    genreFilter.innerHTML = '<option value="">All Genres</option>';
    
    // Add genres from books
    genres.forEach(genre => {
        const option = document.createElement('option');
        option.value = genre;
        option.textContent = genre;
        genreFilter.appendChild(option);
    });
}

// Display books
function displayBooks(books) {
    const booksGrid = document.getElementById('booksGrid');
    booksGrid.innerHTML = '';
    
    if (books.length === 0) {
        document.getElementById('emptyState').style.display = 'block';
        return;
    }
    
    document.getElementById('emptyState').style.display = 'none';
    const userData = TokenManager.getUserData();
    const isLibrarian = userData && userData.roles && userData.roles.includes('ROLE_LIBRARIAN');
    
    books.forEach(book => {
        const bookCard = createBookCard(book, isLibrarian);
        booksGrid.appendChild(bookCard);
    });
}

// Create book card
function createBookCard(book, isLibrarian) {
    const card = document.createElement('div');
    card.className = 'book-card';
    
    const isAvailable = book.copiesAvailable > 0;
    
    card.innerHTML = `
        <div class="book-header">
            <h3 class="book-title">${escapeHtml(book.title)}</h3>
            <p class="book-author">by ${escapeHtml(book.author)}</p>
        </div>
        
        <div class="book-details">
            <div class="book-detail">
                <span class="label">Genre:</span>
                <span class="value">${escapeHtml(book.genre)}</span>
            </div>
            <div class="book-detail">
                <span class="label">ISBN:</span>
                <span class="value">${escapeHtml(book.isbn)}</span>
            </div>
            <div class="book-detail">
                <span class="label">Availability:</span>
                <span class="book-availability ${isAvailable ? 'available' : 'unavailable'}">
                    ${isAvailable ? '✓' : '✗'} ${book.copiesAvailable} of ${book.copiesTotal}
                </span>
            </div>
        </div>
        
        <div class="book-actions">
            ${isLibrarian ? `
                <button class="btn btn-secondary btn-sm" onclick="editBook(${book.id})">
                    ✏️ Edit
                </button>
                <button class="btn btn-danger btn-sm" onclick="deleteBook(${book.id})">
                    🗑️ Delete
                </button>
            ` : isAvailable ? `
                <button class="btn btn-primary" onclick="borrowBook(${book.id})">
                    📖 Borrow Book
                </button>
            ` : `
                <button class="btn btn-secondary" disabled>
                    Not Available
                </button>
            `}
        </div>
    `;
    
    return card;
}

// Filter books
function filterBooks() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const genreFilter = document.getElementById('genreFilter').value;
    
    let filtered = allBooks;
    
    if (searchTerm) {
        filtered = filtered.filter(book => 
            book.title.toLowerCase().includes(searchTerm) ||
            book.author.toLowerCase().includes(searchTerm) ||
            book.genre.toLowerCase().includes(searchTerm)
        );
    }
    
    if (genreFilter) {
        filtered = filtered.filter(book => book.genre === genreFilter);
    }
    
    displayBooks(filtered);
}

// Borrow book
async function borrowBook(bookId) {
    if (!confirm('Are you sure you want to borrow this book?')) {
        return;
    }
    
    try {
        const response = await API.borrowBook(bookId);
        
        if (response.success) {
            UI.showAlert('Book borrowed successfully!', 'success');
            loadBooks(); // Reload to update availability
        }
    } catch (error) {
        UI.showAlert('Failed to borrow book: ' + error.message, 'error');
    }
}

// Show add book modal
function showAddBookModal() {
    currentEditingBookId = null;
    originalIsbn = null;
    document.getElementById('modalTitle').textContent = 'Add New Book';
    document.getElementById('bookForm').reset();
    document.getElementById('bookId').value = '';
    document.getElementById('bookModal').classList.add('show');
}

// Edit book
async function editBook(bookId) {
    try {
        const response = await API.getBook(bookId);
        const book = response.data;
        
        currentEditingBookId = bookId;
        originalIsbn = book.isbn; // Store original ISBN
        document.getElementById('modalTitle').textContent = 'Edit Book';
        document.getElementById('bookId').value = book.id;
        document.getElementById('title').value = book.title;
        document.getElementById('author').value = book.author;
        document.getElementById('isbn').value = book.isbn;
        document.getElementById('genre').value = book.genre;
        document.getElementById('copiesTotal').value = book.copiesTotal;
        document.getElementById('copiesAvailable').value = book.copiesAvailable;
        
        document.getElementById('bookModal').classList.add('show');
    } catch (error) {
        UI.showAlert('Failed to load book details: ' + error.message, 'error');
    }
}

// Delete book
async function deleteBook(bookId) {
    if (!confirm('Are you sure you want to delete this book? This action cannot be undone.')) {
        return;
    }
    
    try {
        await API.deleteBook(bookId);
        UI.showAlert('Book deleted successfully!', 'success');
        loadBooks();
    } catch (error) {
        UI.showAlert('Failed to delete book: ' + error.message, 'error');
    }
}

// Handle book form submit
async function handleBookSubmit(e) {
    e.preventDefault();
    
    const bookData = {
        title: document.getElementById('title').value,
        author: document.getElementById('author').value,
        genre: document.getElementById('genre').value,
        copiesTotal: parseInt(document.getElementById('copiesTotal').value),
        copiesAvailable: parseInt(document.getElementById('copiesAvailable').value)
    };
    
    const currentIsbn = document.getElementById('isbn').value;
    
    // For new books, always include ISBN
    // For updates, only include ISBN if it changed
    if (!currentEditingBookId || currentIsbn !== originalIsbn) {
        bookData.isbn = currentIsbn;
    }
    
    const saveBtn = document.getElementById('saveBookBtn');
    
    try {
        UI.setButtonLoading(saveBtn, true);
        
        if (currentEditingBookId) {
            await API.updateBook(currentEditingBookId, bookData);
            UI.showAlert('Book updated successfully!', 'success');
        } else {
            await API.createBook(bookData);
            UI.showAlert('Book created successfully!', 'success');
        }
        
        closeBookModal();
        loadBooks();
    } catch (error) {
        UI.showAlert('Failed to save book: ' + error.message, 'error');
    } finally {
        UI.setButtonLoading(saveBtn, false);
    }
}

// Close book modal
function closeBookModal() {
    document.getElementById('bookModal').classList.remove('show');
    document.getElementById('bookForm').reset();
    currentEditingBookId = null;
    originalIsbn = null;
}

// Utility functions
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Close modal on backdrop click
document.getElementById('bookModal').addEventListener('click', (e) => {
    if (e.target.id === 'bookModal') {
        closeBookModal();
    }
});
