// Keyboard Shortcuts Handler
document.addEventListener('keydown', function(e) {
    // Ignore if user is typing in input/textarea
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
    
    // P: Start period (teacher only)
    if (e.key === 'p' && currentUser?.role === 'teacher') {
        e.preventDefault();
        showStartPeriodModal();
    }
    
    // Escape: Close modals
    if (e.key === 'Escape') {
        const modals = document.querySelectorAll('.modal.show');
        modals.forEach(modal => {
            const instance = bootstrap.Modal.getInstance(modal);
            if (instance) instance.hide();
        });
    }
    
    // Ctrl/Cmd + S: Save (prevent default browser save)
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
    }
});