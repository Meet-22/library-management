// Auth check
if (!requireAuth()) {
    throw new Error('Not authenticated');
}

// Update user info
updateUserName();

// Load borrowings on page load
document.addEventListener('DOMContentLoaded', () => {
    loadBorrowings();
});

// Load borrowings
async function loadBorrowings() {
    try {
        UI.showLoading(true);
        document.getElementById('borrowingsContainer').style.display = 'none';
        document.getElementById('emptyState').style.display = 'none';
        
        const response = await API.getMyBorrowings();
        const borrowings = response.data || [];
        
        UI.showLoading(false);
        
        if (borrowings.length === 0) {
            document.getElementById('emptyState').style.display = 'block';
            return;
        }
        
        document.getElementById('borrowingsContainer').style.display = 'block';
        displayBorrowings(borrowings);
    } catch (error) {
        UI.showLoading(false);
        UI.showAlert('Failed to load borrowings: ' + error.message, 'error');
    }
}

// Display borrowings
function displayBorrowings(borrowings) {
    const activeBorrowings = borrowings.filter(b => b.status === 'borrowed');
    const returnedBorrowings = borrowings.filter(b => b.status === 'returned');
    
    // Update stats
    const overdueCount = activeBorrowings.filter(b => isOverdue(b.dueAt)).length;
    document.getElementById('activeBorrowings').textContent = activeBorrowings.length;
    document.getElementById('overdueBorrowings').textContent = overdueCount;
    
    // Display active borrowings
    const activeList = document.getElementById('activeBorrowingsList');
    activeList.innerHTML = '';
    
    if (activeBorrowings.length === 0) {
        activeList.innerHTML = '<p style="color: var(--text-secondary); text-align: center; padding: 20px;">No active borrowings</p>';
    } else {
        activeBorrowings.forEach(borrowing => {
            activeList.appendChild(createBorrowingCard(borrowing, true));
        });
    }
    
    // Display returned borrowings
    const returnedList = document.getElementById('returnedBorrowingsList');
    returnedList.innerHTML = '';
    
    if (returnedBorrowings.length === 0) {
        returnedList.innerHTML = '<p style="color: var(--text-secondary); text-align: center; padding: 20px;">No borrowing history</p>';
    } else {
        returnedBorrowings.slice(0, 5).forEach(borrowing => {
            returnedList.appendChild(createBorrowingCard(borrowing, false));
        });
    }
}

// Create borrowing card
function createBorrowingCard(borrowing, showActions = true) {
    const card = document.createElement('div');
    card.className = 'borrowing-card';
    
    const overdue = isOverdue(borrowing.dueAt);
    const statusClass = borrowing.status === 'returned' ? 'returned' : (overdue ? 'overdue' : 'active');
    const statusText = borrowing.status === 'returned' ? 'Returned' : (overdue ? 'Overdue' : 'Active');
    
    card.innerHTML = `
        <div class="borrowing-info">
            <h3 class="borrowing-book-title">${escapeHtml(borrowing.book.title)}</h3>
            <div class="borrowing-meta">
                <div class="borrowing-meta-item">
                    <span>👤</span>
                    <span>${escapeHtml(borrowing.book.author)}</span>
                </div>
                <div class="borrowing-meta-item">
                    <span>📅</span>
                    <span>Borrowed: ${formatDate(borrowing.borrowedAt)}</span>
                </div>
                ${borrowing.status === 'borrowed' ? `
                    <div class="borrowing-meta-item">
                        <span>⏰</span>
                        <span>Due: ${formatDate(borrowing.dueAt)}</span>
                    </div>
                ` : `
                    <div class="borrowing-meta-item">
                        <span>✅</span>
                        <span>Returned: ${formatDate(borrowing.returnedAt)}</span>
                    </div>
                `}
            </div>
        </div>
        
        <div class="borrowing-actions">
            <span class="borrowing-status ${statusClass}">
                ${statusClass === 'overdue' ? '⚠️' : statusClass === 'returned' ? '✓' : '📖'} ${statusText}
            </span>
            ${showActions && borrowing.status === 'borrowed' ? `
                <button class="btn btn-success" onclick="returnBook(${borrowing.id})">
                    Return Book
                </button>
            ` : ''}
        </div>
    `;
    
    return card;
}

// Return book
async function returnBook(borrowingId) {
    if (!confirm('Are you sure you want to return this book?')) {
        return;
    }
    
    try {
        const response = await API.returnBook(borrowingId);
        
        if (response.success) {
            UI.showAlert('Book returned successfully!', 'success');
            loadBorrowings();
        }
    } catch (error) {
        UI.showAlert('Failed to return book: ' + error.message, 'error');
    }
}

// Utility functions
function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric' 
    });
}

function isOverdue(dueDate) {
    if (!dueDate) return false;
    return new Date(dueDate) < new Date();
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
