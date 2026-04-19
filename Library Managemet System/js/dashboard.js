document.addEventListener('DOMContentLoaded', function() {
    const borrowButtons = document.querySelectorAll('.btn-borrow');
    
    borrowButtons.forEach(button => {
        button.addEventListener('click', function() {
            const bookId = this.dataset.bookId;
            
            if(confirm('Are you sure you want to borrow this book?')) {
                borrowBook(bookId);
            }
        });
    });
    
    function borrowBook(bookId) {
        const formData = new FormData();
        formData.append('book_id', bookId);
        formData.append('action', 'borrow');
        
        fetch('includes/borrow.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Network error occurred');
        });
    }
});