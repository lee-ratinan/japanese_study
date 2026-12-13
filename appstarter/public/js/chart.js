// Reference charts (kana, hangul): show/hide toggles for self-testing, and tap-to-hear.
// The sheet is #chart-sheet; data-voice sets the speech language, data-store the storage key.
(() => {
    const sheet = document.getElementById('chart-sheet');
    if (!sheet) return;
    const tools = document.querySelector('.kana-tools');
    const boxes = tools ? [...tools.querySelectorAll('input[data-hide]')] : [];
    const KEY = sheet.dataset.store || 'chart-hidden';
    let hidden = [];
    try { hidden = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) {}

    const apply = save => {
        const off = boxes.filter(b => !b.checked).map(b => b.dataset.hide);
        boxes.forEach(b => sheet.classList.toggle(b.dataset.hide, !b.checked));
        tools.classList.toggle('hiding', off.length > 0);
        if (save) try { localStorage.setItem(KEY, JSON.stringify(off)); } catch (e) {}
    };
    boxes.forEach(b => {
        if (hidden.includes(b.dataset.hide)) b.checked = false;
        b.addEventListener('change', () => apply(true));
    });
    if (boxes.length) apply(false);

    const synth = window.speechSynthesis;
    sheet.addEventListener('click', e => {
        const b = e.target.closest('.kana');
        if (!b) return;
        b.classList.add('peek');
        setTimeout(() => b.classList.remove('peek'), 1200);
        if (!synth || !b.dataset.say) return;
        synth.cancel();
        const u = new SpeechSynthesisUtterance(b.dataset.say);
        u.lang = sheet.dataset.voice || 'ja-JP';
        u.rate = 0.8;
        synth.speak(u);
    });
})();
