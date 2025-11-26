let selectedType = '';

function selectAccountType(type) {
    const clickedCard = document.getElementById('card-' + type);
    const panel = document.getElementById('detailsPanel');
    
    // If clicking the same card, toggle panel
    if (selectedType === type && panel.classList.contains('show')) {
        panel.classList.remove('show');
        clickedCard.classList.remove('selected');
        selectedType = '';
        return;
    }
    
    // Remove previous selection
    document.querySelectorAll('.type-card').forEach(card => {
        card.classList.remove('selected');
    });
    
    // Add selection to clicked card
    clickedCard.classList.add('selected');
    selectedType = type;
    
    // Show details panel
    showDetails(type);
}

function showDetails(type) {
    const info = accountTypes[type];
    const panel = document.getElementById('detailsPanel');
    const featuresList = document.getElementById('featuresList');
    const requirementsList = document.getElementById('requirementsList');
    
    // Clear previous content
    featuresList.innerHTML = '';
    requirementsList.innerHTML = '';
    
    // Add features
    info.features.forEach(feature => {
        const li = document.createElement('li');
        li.innerHTML = '<i class="bi bi-check-circle-fill text-success me-2"></i>' + feature;
        featuresList.appendChild(li);
    });
    
    // Add requirements
    info.requirements.forEach(requirement => {
        const li = document.createElement('li');
        li.innerHTML = '<i class="bi ' + requirement.icon + ' text-warning me-2"></i>' + requirement.text;
        requirementsList.appendChild(li);
    });
    
    // Show panel
    panel.classList.add('show');
}

function proceedToQuestionnaire() {
    if (selectedType) {
        console.log('Selected type:', selectedType);
        switch(selectedType) {
            case 'teen':
                window.location.href = 'teen_questionnaire.php';
                break;
            case 'business':
                window.location.href = 'business_questionnaire.php';
                break;
            case 'joint':
                window.location.href = 'joint_questionnaire.php';
                break;
            case 'corporate':
                window.location.href = 'corporate_questionnaire.php';
                break;
            case 'student':
                window.location.href = 'student_questionnaire.php';
                break;
            case 'personal':
            default:
                window.location.href = 'personal_questionnaire.php';
                break;
        }
    } else {
        alert('Please select an account type first.');
    }
}