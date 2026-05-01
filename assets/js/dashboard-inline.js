function googleTranslateElementInit() {
    new google.translate.TranslateElement(
        {
            pageLanguage: 'en',
            includedLanguages: 'en,fr',
            layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
            autoDisplay: false
        },
        'google_translate_element'
    );
}

function changeLanguage(lang) {
    const googleTranslateFrame = document.querySelector('.goog-te-combo');
    if (googleTranslateFrame) {
        googleTranslateFrame.value = lang;
        var event = document.createEvent('HTMLEvents');
        event.initEvent('change', true, false);
        googleTranslateFrame.dispatchEvent(event);
    } else {
        window.location.href = window.location.pathname + '#googtrans(en|' + lang + ')';
        window.location.reload();
    }
}

function logout() {
    localStorage.removeItem('user');
    window.location.href = 'login.php';
}

function setActiveMenu(element) {
    document.querySelectorAll('.list-group-item').forEach(item => {
        item.classList.remove('active');
    });
    element.classList.add('active');
}
