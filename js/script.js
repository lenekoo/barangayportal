// API endpoints
const API_BASE = 'php/';
const ENDPOINTS = {
    BUDGET: 'budget.php',
    PROJECTS: 'projects.php',
    DOCUMENTS: 'documents.php',
    FEEDBACK: 'feedback.php'
};

// Load budget data
async function loadBudgetData() {
    try {
        const response = await fetch(`${API_BASE}${ENDPOINTS.BUDGET}`);
        const data = await response.json();
        updateBudgetUI(data);
        createBudgetChart(data.categories);
    } catch (error) {
        console.error('Error loading budget data:', error);
    }
}

// Load projects
async function loadProjects(category = null) {
    try {
        let url = `${API_BASE}${ENDPOINTS.PROJECTS}`;
        if (category) {
            url += `?category=${category}`;
        }
        
        const response = await fetch(url);
        const projects = await response.json();
        renderProjects(projects);
    } catch (error) {
        console.error('Error loading projects:', error);
    }
}

// Load documents
async function loadDocuments(category = null) {
    try {
        let url = `${API_BASE}${ENDPOINTS.DOCUMENTS}`;
        if (category) {
            url += `?category=${category}`;
        }
        
        const response = await fetch(url);
        const documents = await response.json();
        renderDocuments(documents);
    } catch (error) {
        console.error('Error loading documents:', error);
    }
}

// Submit feedback
async function submitFeedback(formData) {
    try {
        const response = await fetch(`${API_BASE}${ENDPOINTS.FEEDBACK}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'submit',
                ...formData
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Thank you for your feedback!');
            document.getElementById('feedbackForm').reset();
        } else {
            alert('Error submitting feedback. Please try again.');
        }
    } catch (error) {
        console.error('Error submitting feedback:', error);
        alert('Error submitting feedback. Please try again.');
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Load initial data
    loadBudgetData();
    loadProjects();
    loadDocuments();
    
    // Handle feedback form submission
    const feedbackForm = document.getElementById('feedbackForm');
    if (feedbackForm) {
        feedbackForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = {
                category: document.getElementById('category').value,
                subject: document.getElementById('subject').value,
                message: document.getElementById('message').value,
                is_anonymous: document.getElementById('anonymous').checked
            };
            
            submitFeedback(formData);
        });
    }
    
    // Handle project filtering
    const projectFilters = document.querySelectorAll('.project-filter');
    projectFilters.forEach(filter => {
        filter.addEventListener('click', function() {
            const category = this.dataset.category || null;
            loadProjects(category);
            
            // Update active state
            projectFilters.forEach(f => f.classList.remove('active'));
            this.classList.add('active');
        });
    });
    
    // Handle document filtering
    const documentFilters = document.querySelectorAll('.document-filter');
    documentFilters.forEach(filter => {
        filter.addEventListener('click', function() {
            const category = this.dataset.category || null;
            loadDocuments(category);
            
            // Update active state
            documentFilters.forEach(f => f.classList.remove('active'));
            this.classList.add('active');
        });
    });
});