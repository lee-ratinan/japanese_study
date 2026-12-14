<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Quiz<?= $this->endSection() ?>
<?= $this->section('bodyClass') ?>in-quiz<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="quiz-card" id="quiz">
    <div class="quiz-top">
        <a class="x" href="<?= base_url('quiz') ?>" aria-label="Stop the quiz"><i class="bi bi-x-lg" aria-hidden="true"></i></a>
        <div class="track" role="progressbar" aria-label="Progress" aria-valuemin="0" aria-valuemax="<?= count($questions) ?>" aria-valuenow="<?= $start ?>"><i style="width: 0%"></i></div>
        <span class="clock" aria-label="Time spent"><i class="bi bi-stopwatch" aria-hidden="true"></i> <span id="clock">0:00</span></span>
        <span class="n" id="count"></span>
    </div>
    <h1 class="visually-hidden"><?= esc($mode) ?> quiz</h1>

    <div class="q-card">
        <div class="q-ask" id="ask"></div>
        <div class="quiz-prompt" id="prompt"></div>
        <div class="q-sub" id="sub" hidden></div>
    </div>

    <div class="opts" id="opts" hidden></div>

    <form id="typed" hidden>
        <label class="visually-hidden" for="answer">Your answer</label>
        <input class="form-control form-control-lg quiz-typed mb-3" id="answer" autocomplete="off" autocapitalize="off" spellcheck="false" lang="ja">
        <div class="d-flex gap-2">
            <button class="btn btn-primary btn-lg flex-grow-1">Check</button>
            <button class="btn btn-outline-secondary btn-lg" type="button" id="skip">I don’t know</button>
        </div>
    </form>

    <p class="hint" id="hint"></p>
    <div class="alert alert-danger mt-3" id="error" role="alert" hidden></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script type="application/json" id="quiz-data"><?= json_encode([
    'questions' => $questions,
    'start'     => $start,
    'spentMs'   => $spentMs,
    'answerUrl' => base_url('quiz/answer'),
    'resultUrl' => base_url('quiz/result'),
    'csrf'      => csrf_hash(),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script>
(() => {
    const data = JSON.parse(document.getElementById('quiz-data').textContent);
    const qs = data.questions, total = qs.length;
    const $ = id => document.getElementById(id);
    const el = {
        track: document.querySelector('.track'), count: $('count'), clock: $('clock'),
        ask: $('ask'), prompt: $('prompt'), sub: $('sub'), opts: $('opts'),
        typed: $('typed'), answer: $('answer'), skip: $('skip'), hint: $('hint'), error: $('error'),
    };

    let index = data.start;
    let csrf = data.csrf;
    let spent = data.spentMs;          // time already spent on answered questions (survives a reload)
    let shownAt = performance.now();   // when the current question appeared
    let finished = false;
    let queue = Promise.resolve();     // answers are sent one after another, in order

    const fmt = ms => {
        const s = Math.floor(ms / 1000);
        return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
    };
    const tick = () => { if (!finished) el.clock.textContent = fmt(spent + performance.now() - shownAt); };
    setInterval(tick, 250);

    function show() {
        const q = qs[index];
        el.count.textContent = (index + 1) + ' of ' + total;
        el.track.setAttribute('aria-valuenow', index);
        el.track.firstElementChild.style.width = (index / total * 100) + '%';
        el.ask.textContent = q.ask;
        el.prompt.textContent = q.prompt;
        el.prompt.classList.toggle('text-prompt', [...q.prompt].length > 12 && /[a-z]/i.test(q.prompt));
        el.sub.textContent = q.prompt_sub || '';
        el.sub.hidden = !q.prompt_sub;

        const choice = q.kind === 'choice';
        el.opts.hidden = !choice;
        el.typed.hidden = choice;
        if (choice) {
            el.opts.replaceChildren(...q.options.map((opt, i) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'quiz-option cjk';
                b.innerHTML = '<span class="key"></span><span></span>';
                b.children[0].textContent = i + 1;
                b.children[1].textContent = opt;
                b.addEventListener('click', () => submit(String(i)));
                return b;
            }));
            el.hint.innerHTML = 'Press <kbd>1</kbd> to <kbd>' + q.options.length + '</kbd> to answer';
        } else {
            el.answer.value = '';
            el.answer.focus();
            el.hint.innerHTML = 'Press <kbd>Enter</kbd> to check';
        }
        shownAt = performance.now();
        tick();
    }

    function submit(answer) {
        if (finished) return;
        const ms = Math.round(performance.now() - shownAt);
        spent += ms;
        const body = JSON.stringify({ index, answer, ms });
        const last = index === total - 1;

        // send in the background and go straight on to the next question
        queue = queue.then(() => fetch(data.answerUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
            body,
        })).then(r => r.json().then(j => {
            if (j.csrf) csrf = j.csrf;
            if (!r.ok) throw new Error(j.error || 'The server said ' + r.status);
            return j;
        }));
        queue.catch(err => fail(err));

        if (last) {
            finished = true;
            el.track.firstElementChild.style.width = '100%';
            el.clock.textContent = fmt(spent);
            el.opts.querySelectorAll('button').forEach(b => b.disabled = true);
            el.answer.disabled = true;
            el.hint.textContent = 'Working out your score…';
            queue.then(() => location.assign(data.resultUrl), () => {});
        } else {
            index++;
            show();
        }
    }

    function fail(err) {
        finished = true;
        el.error.innerHTML = 'Your answer could not be saved (<span></span>). <a href="">Reload</a> to carry on from where it stopped.';
        el.error.querySelector('span').textContent = err.message;
        el.error.hidden = false;
    }

    el.typed.addEventListener('submit', e => { e.preventDefault(); submit(el.answer.value); });
    el.skip.addEventListener('click', () => submit(''));
    document.addEventListener('keydown', e => {
        if (e.target.tagName === 'INPUT' || e.ctrlKey || e.metaKey || e.altKey || !/^[1-9]$/.test(e.key)) return;
        const btn = el.opts.hidden ? null : el.opts.querySelectorAll('.quiz-option:not(:disabled)')[+e.key - 1];
        if (btn) { e.preventDefault(); btn.click(); }
    });

    show();
})();
</script>
<?= $this->endSection() ?>
