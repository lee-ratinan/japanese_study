<?php

namespace App\Controllers;

use App\Libraries\QuizBuilder;
use App\Models\ReferenceModel;
use App\Models\ReviewModel;

/**
 * Quiz flow: setup → start (questions built and kept in the session) → play (runs in JS, posting each answer) → result.
 */
class Quiz extends BaseController
{
    public function index()
    {
        $ref = new ReferenceModel();
        $mine = $this->myLanguages();
        $codes = array_keys($mine);
        $last = session('quiz_settings') ?? ['mode' => 'meaning', 'count' => 10, 'due_only' => false];
        // fall back to the user's first two languages when the last ones are hidden now
        if (! isset($mine[$last['lang'] ?? ''])) {
            $last['lang'] = $codes[0];
        }
        if (! isset($mine[$last['lang2'] ?? '']) || $last['lang2'] === $last['lang']) {
            $last['lang2'] = $codes[0] === $last['lang'] ? ($codes[1] ?? $codes[0]) : $codes[0];
        }
        $modes = $this->modes();
        if (! isset($modes[$last['mode']])) {
            $last['mode'] = 'meaning';
        }

        return view('quiz/setup', [
            'modes'     => $modes,
            'languages' => $mine,
            'pos'       => $ref->partsOfSpeech(),
            'last'      => $last,
            'stats'     => (new ReviewModel())->stats($this->userId()),
        ]);
    }

    public function start()
    {
        $o = [
            'mode'     => (string) $this->request->getPost('mode'),
            'lang'     => (string) $this->request->getPost('lang'),
            'lang2'    => (string) $this->request->getPost('lang2'),
            'count'    => (int) $this->request->getPost('count') ?: 10,
            'due_only' => (bool) $this->request->getPost('due_only'),
            'pos'      => (int) $this->request->getPost('pos') ?: null,
        ];
        session()->set('quiz_settings', $o);
        if ($o['mode'] === 'cross' && ! isset($this->modes()['cross'])) {
            return redirect()->to('/quiz')->with('error', 'Quizzes across languages need at least two languages. Add another one on your profile.');
        }
        $questions = (new QuizBuilder())->build($this->userId(), $o);
        if (! $questions) {
            return redirect()->to('/quiz')->with('error', $this->emptyReason($o));
        }
        session()->set('quiz', ['mode' => $o['mode'], 'questions' => $questions, 'index' => 0, 'results' => []]);

        return redirect()->to('/quiz/play');
    }

    public function play()
    {
        $quiz = session('quiz');
        if (! $quiz) {
            return redirect()->to('/quiz');
        }
        if ($quiz['index'] >= count($quiz['questions'])) {
            return redirect()->to('/quiz/result');
        }

        // The page runs the quiz in JavaScript. Answers stay on the server, so the
        // browser only gets what it needs to show each question.
        $public = array_map(static fn (array $q) => [
            'ask'        => $q['ask'],
            'prompt'     => $q['prompt'],
            'prompt_sub' => $q['prompt_sub'],
            'kind'       => $q['kind'],
            'options'    => $q['options'] ?? [],
        ], $quiz['questions']);

        return view('quiz/question', [
            'questions' => $public,
            'start'     => $quiz['index'],
            'mode'      => QuizBuilder::MODES[$quiz['mode']][0],
            'spentMs'   => array_sum(array_column($quiz['results'], 'ms')),
        ]);
    }

    /**
     * Records one answer and moves on. Called with fetch(): JSON in, JSON out.
     * Body: {index, answer, ms}. The index guards against a double submit.
     */
    public function answer()
    {
        $quiz = session('quiz');
        if (! $quiz) {
            return $this->response->setStatusCode(409)->setJSON(['error' => 'No quiz in progress.', 'csrf' => csrf_hash()]);
        }
        $body = $this->request->getJSON(true) ?? [];
        $i = $quiz['index'];
        if ((int) ($body['index'] ?? -1) === $i && isset($quiz['questions'][$i])) {
            $q = $quiz['questions'][$i];
            $given = (string) ($body['answer'] ?? '');
            $correct = (new QuizBuilder())->isCorrect($q, $given);
            (new ReviewModel())->record($this->userId(), $q['item_type'], $q['item_id'], $correct, $quiz['mode']);
            // time on this question, as measured in the browser; capped at an hour
            $ms = max(0, min(3_600_000, (int) ($body['ms'] ?? 0)));
            $quiz['results'][$i] = ['given' => $given, 'correct' => $correct, 'ms' => $ms];
            $quiz['index']++;
            session()->set('quiz', $quiz);
        }

        return $this->response->setJSON([
            'next' => $quiz['index'],
            'done' => $quiz['index'] >= count($quiz['questions']),
            'csrf' => csrf_hash(),
        ]);
    }

    public function result()
    {
        $quiz = session('quiz');
        if (! $quiz) {
            return redirect()->to('/quiz');
        }

        return view('quiz/result', [
            'questions' => $quiz['questions'],
            'results'   => $quiz['results'],
            'mode'      => QuizBuilder::MODES[$quiz['mode']][0],
        ]);
    }

    /** The quiz modes this user can play: no cross-language quiz with only one language. */
    private function modes(): array
    {
        $modes = QuizBuilder::MODES;
        if (count($this->myLanguages()) < 2) {
            unset($modes['cross']);
        }

        return $modes;
    }

    private function emptyReason(array $o): string
    {
        $base = 'No questions could be made. ';

        return $base . match ($o['mode']) {
            'form'    => 'Quiz on conjugation needs words in your list that have forms saved (te-form, nai-form…).',
            'cross'   => 'This needs words in your list that share a meaning with a word in the second language.',
            'grammar' => 'Add grammar points to your list first.',
            'reading' => 'This needs words in your list with a reading or romanization.',
            default   => ($o['due_only'] ? 'Nothing is due right now — untick “due only”, or ' : '')
                . 'add a few more words in this language (multiple choice needs at least two).',
        };
    }
}
