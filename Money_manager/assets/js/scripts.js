document.addEventListener('DOMContentLoaded', function() {
    // Initialize any popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl)
    });

    // Initialize category chart if it exists
    const categoryChartCanvas = document.getElementById('categoryChart');
    if (categoryChartCanvas) {
        const categoryData = JSON.parse(categoryChartCanvas.getAttribute('data-categories'));
        const labels = Object.keys(categoryData).map(key => getCategoryLabel(key));
        const values = Object.values(categoryData);
        
        new Chart(categoryChartCanvas, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: [
                        '#f44336', '#3f51b5', '#4caf50', '#ff9800', '#9c27b0',
                        '#e91e63', '#2196f3', '#8bc34a', '#ff5722', '#673ab7', '#795548'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#fafafa'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let value = context.parsed;
                                let total = context.dataset.data.reduce((acc, val) => acc + val, 0);
                                let percentage = Math.round((value / total) * 100);
                                return `${context.label}: ₹${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    }

    // Function to get category label
    function getCategoryLabel(category) {
        const categories = {
            'food': 'Food & Dining',
            'transportation': 'Transportation',
            'entertainment': 'Entertainment',
            'utilities': 'Utilities',
            'housing': 'Housing',
            'healthcare': 'Healthcare',
            'education': 'Education',
            'personal': 'Personal',
            'shopping': 'Shopping',
            'income': 'Income',
            'other': 'Other'
        };
        
        return categories[category] || category;
    }
    
    // Form validation
    const transactionForm = document.getElementById('transactionForm');
    if (transactionForm) {
        transactionForm.addEventListener('submit', function(event) {
            const amountInput = document.getElementById('amount');
            const descriptionInput = document.getElementById('description');
            
            let isValid = true;
            
            const amountValue = parseFloat(amountInput.value);
            const amountErrorElement = document.getElementById('amountError');
            const descriptionErrorElement = document.getElementById('descriptionError');

            // Validate amount
            if (Number.isNaN(amountValue) || amountValue <= 0) {
                if (amountErrorElement) {
                    amountErrorElement.textContent = 'Amount must be positive';
                }
                isValid = false;
            } else if (amountInput.value.trim() === '') {
                if (amountErrorElement) {
                    amountErrorElement.textContent = 'Amount is required';
                }
                isValid = false;
            } else {
                if (amountErrorElement) {
                    amountErrorElement.textContent = '';
                }
            }

            // Validate description
            if (descriptionInput.value.trim().length < 2) {
                if (descriptionErrorElement) {
                    descriptionErrorElement.textContent = 'Description is required';
                }
                isValid = false;
            } else {
                if (descriptionErrorElement) {
                    descriptionErrorElement.textContent = '';
                }
            }
            
            if (!isValid) {
                event.preventDefault();
            }
        });
    }
    
    // Delete transaction confirmation
    const deleteButtons = document.querySelectorAll('.delete-transaction');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            if (!confirm('Are you sure you want to delete this transaction?')) {
                event.preventDefault();
            }
        });
    });
});