function changeLanguage(lang) {
    const googleTranslateFrame = document.querySelector('.goog-te-combo');
    if (googleTranslateFrame) {
        googleTranslateFrame.value = lang;
        // Ensure Event constructor is supported in all browsers
        var event;
        if (typeof window.Event === 'function') {
            event = new window.Event('change', { bubbles: true });
        } else {
            event = document.createEvent('Event');
            event.initEvent('change', true, true);
        }
        googleTranslateFrame.dispatchEvent(event);
    }
}

function googleTranslateElementInit() {
    new google.translate.TranslateElement({
        pageLanguage: 'en',
        includedLanguages: 'en,fr',
        layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
        autoDisplay: false
    }, 'google_translate_element');
}
