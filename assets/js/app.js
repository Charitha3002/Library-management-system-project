const app = {
    user: null,

    // --- Authentication ---
    login: function(e) {
        e.preventDefault();
        const email = $('#inputEmail').val();
        const password = $('#inputPassword').val();

        $.post('api/auth.php?action=login', { email, password }, function(response) {
            if (response.status === 'success') {
                app.user = response.data;
                sessionStorage.setItem('user', JSON.stringify(app.user));
                
                if (app.user.role === 'admin' || app.user.role === 'librarian') {
                    window.location.href = 'admin_dashboard.html';
                } else {
                    window.location.href = 'user_dashboard.html';
                }
            } else {
                $('#loginAlert').text(response.message).removeClass('d-none');
            }
        });
    },

    logout: function() {
        $.get('api/auth.php?action=logout', function() {
            sessionStorage.removeItem('user');
            window.location.href = 'index.html';
        });
    },

    checkAuth: function(requiredRole = null) {
        const stored = sessionStorage.getItem('user');
        if (!stored) {
            window.location.href = 'index.html';
            return;
        }
        this.user = JSON.parse(stored);
        
        if (requiredRole === 'admin' && this.user.role === 'user') {
            window.location.href = 'user_dashboard.html';
        }
        
        $('#userNameDisplay, #welcomeName').text(this.user.name);
        $('#displayUserId').text(this.user.id);
    },

    // --- UI Navigation ---
    switchTab: function(tabId) {
        $('[id^="view-"]').addClass('d-none');
        $(`#view-${tabId}`).removeClass('d-none');
        
        $('.nav-link').removeClass('active');
        $(event.currentTarget).addClass('active');

        if(tabId === 'books') this.loadBooks();
        if(tabId === 'transactions') this.loadTransactions();
    },

    // --- Book Management (Admin) ---
    loadBooks: function() {
        $.get('api/books.php?action=list', function(res) {
            const tbody = $('#booksTable tbody');
            tbody.empty();
            let total = 0;
            
            if(res.status === 'success') {
                res.data.forEach(b => {
                    total += parseInt(b.total_copies);
                    let row = `
                        <tr>
                            <td>${b.isbn}</td>
                            <td>${b.title}</td>
                            <td>${b.author}</td>
                            <td><span class="badge bg-primary">${b.available_copies} / ${b.total_copies}</span></td>
                            <td>
                                <button class="btn btn-sm btn-outline-danger" onclick="app.deleteBook(${b.id})"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    `;
                    tbody.append(row);
                });
                $('#statBooks').text(total);
            }
        });
    },

    addBook: function(e) {
        e.preventDefault();
        const data = {
            isbn: $('#bIsbn').val(),
            title: $('#bTitle').val(),
            author: $('#bAuthor').val(),
            category: $('#bCat').val(),
            copies: $('#bCopies').val()
        };

        $.post('api/books.php?action=add', data, function(res) {
            if(res.status === 'success') {
                $('#addBookModal').modal('hide');
                $('#addBookForm')[0].reset();
                app.loadBooks();
            } else {
                alert(res.message);
            }
        });
    },

    deleteBook: function(id) {
        if(confirm("Are you sure you want to delete this book?")) {
            $.post('api/books.php?action=delete', { id }, function(res) {
                if(res.status === 'success') {
                    app.loadBooks();
                } else {
                    alert(res.message);
                }
            });
        }
    },

    // --- Circulation Management (Admin) ---
    loadTransactions: function() {
        $.get('api/transactions.php?action=all_transactions', function(res) {
            const tbody = $('#transactionsTable tbody');
            tbody.empty();
            let issuedCount = 0;
            let totalFines = 0.00;

            if(res.status === 'success') {
                res.data.forEach(t => {
                    if (t.status === 'issued') issuedCount++;
                    if (t.fine_amount > 0) totalFines += parseFloat(t.fine_amount);

                    const statusClass = t.status === 'issued' ? 'bg-warning-light' : 'bg-success-light';
                    let actionBtn = t.status === 'issued' ? `<button class="btn btn-sm btn-success" onclick="app.returnBook(${t.id})">Return</button>` : `<span class="text-muted">Closed</span>`;

                    let row = `
                        <tr>
                            <td>#${t.id}</td>
                            <td>${t.user_name} (ID: ${t.user_id})</td>
                            <td>${t.book_title}</td>
                            <td>${t.due_date}</td>
                            <td><span class="badge-status ${statusClass}">${t.status.toUpperCase()}</span></td>
                            <td>$${parseFloat(t.fine_amount).toFixed(2)}</td>
                            <td>${actionBtn}</td>
                        </tr>
                    `;
                    tbody.append(row);
                });
                $('#statIssued').text(issuedCount);
                $('#statFines').text('$' + totalFines.toFixed(2));
            }
        });
    },

    issueBook: function(e) {
        e.preventDefault();
        const data = {
            user_id: $('#tUserId').val(),
            book_id: $('#tBookId').val()
        };

        $.post('api/transactions.php?action=issue', data, function(res) {
            if(res.status === 'success') {
                $('#issueBookModal').modal('hide');
                $('#issueBookForm')[0].reset();
                app.loadTransactions();
                app.loadBooks();
                alert(res.message);
            } else {
                alert(res.message);
            }
        });
    },

    returnBook: function(transactionId) {
        if(confirm("Process book return?")) {
            $.post('api/transactions.php?action=return', { transaction_id: transactionId }, function(res) {
                if(res.status === 'success') {
                    app.loadTransactions();
                    app.loadBooks();
                    alert(res.message);
                } else {
                    alert(res.message);
                }
            });
        }
    },

    loadCounters: function() {
        // Just loads initial stats
        this.loadBooks();
        this.loadTransactions();
    },

    // --- User Dashboard specific ---
    loadUserDashboard: function() {
        // Load Catalog
        $.get('api/books.php?action=list', function(res) {
            if(res.status === 'success') {
                const tbody = $('#userBooksTable tbody');
                tbody.empty();
                res.data.forEach(b => {
                    const isAvail = parseInt(b.available_copies) > 0;
                    const availabilityText = isAvail ? `${b.available_copies} Available` : 'Out of Stock';
                    const availClass = isAvail ? 'text-success' : 'text-danger';
                    
                    let actBtn = isAvail ? `<button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#checkoutInfoModal">Request Checkout</button>` : `<button class="btn btn-sm btn-secondary disabled">Unavailable</button>`;

                    let row = `
                        <tr>
                            <td>
                                <div class="fw-bold">${b.title}</div>
                                <div class="text-muted small">By ${b.author} | ISBN: ${b.isbn}</div>
                            </td>
                            <td><span class="badge bg-light text-dark">${b.category}</span></td>
                            <td class="fw-500 ${availClass}">${availabilityText}</td>
                            <td>${actBtn}</td>
                        </tr>
                    `;
                    tbody.append(row);
                });
            }
        });

        // Load History
        $.get('api/transactions.php?action=my_history', function(res) {
            if(res.status === 'success') {
                const tbody = $('#myHistoryTable tbody');
                tbody.empty();
                
                if (res.data.length === 0) {
                    tbody.append('<tr><td colspan="5" class="text-center text-muted">No borrowing history found.</td></tr>');
                    return;
                }

                res.data.forEach(t => {
                    const statusClass = t.status === 'issued' ? 'badge bg-warning text-dark' : 'badge bg-success';
                    let row = `
                        <tr>
                            <td>
                                <div class="fw-bold">${t.title}</div>
                                <div class="text-muted small">Tx: #${t.id}</div>
                            </td>
                            <td>${t.issue_date}</td>
                            <td>${t.due_date}</td>
                            <td class="${t.fine_amount > 0 ? 'text-danger fw-bold' : ''}">$${parseFloat(t.fine_amount).toFixed(2)}</td>
                            <td><span class="${statusClass}">${t.status.toUpperCase()}</span></td>
                        </tr>
                    `;
                    tbody.append(row);
                });
            }
        });
    }
};

// Event Listeners initialization
$(document).ready(function() {
    if($('#loginForm').length) {
        $('#loginForm').submit(app.login);
    }
    if($('#addBookForm').length) {
        $('#addBookForm').submit(app.addBook);
    }
    if($('#issueBookForm').length) {
        $('#issueBookForm').submit(app.issueBook);
    }

    // Toggle Sidebar
    $("#sidebarToggle").on("click", function(e) {
        e.preventDefault();
        $("body").toggleClass("sb-sidenav-toggled");
    });

    // Simple Search Filter
    $("#bookSearch").on("keyup", function() {
        var value = $(this).val().toLowerCase();
        $("#userBooksTable tbody tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });
});
