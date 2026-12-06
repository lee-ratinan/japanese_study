<?php

namespace App\Controllers;

use App\Libraries\QuizBuilder;
use App\Models\ReferenceModel;
use App\Models\ReviewModel;

/**
 * Quiz flow: setup → start (questions built and kept in the session) → play/answer/next → result.
 */
class Quiz extends BaseController
{
    public function index()
    {
        $ref = new ReferenceModel();

        return view('quiz/setup', [
            'modes'     => QuizBuilder::MODES,
            'languages' => $ref->languages(),
            'pos'       => $ref->partsOfSpeech(),
            'last'      => session('quiz_settings') ?? ['mode' => 'meaning', 'lang' => 'ja', 'lang2' => 'zh-TW', 'count' => 10, 'due_only' => false],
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
        $i = $quiz['index'];

        return view('quiz/question', [
            'q'        => $quiz['questions'][$i],
            'number'   => $i + 1,
            'total'    => count($quiz['questions']),
            'result'   => $quiz['results'][$i] ?? null,
            'mode'     => QuizBuilder::MODES[$quiz['mode']][0],
            'score'    => count(array_filter($quiz['results'], fn ($r) => $r['correct'])),
        ]);
    }

    public function answer()
    {
        $quiz = session('quiz');
        if (! $quiz) {
            return redirect()->to('/quiz');
        }
        $i = $quiz['index'];
        // ignore a double submit of the same question
        if (! isset($quiz['results'][$i]) && isset($quiz['questions'][$i])) {
            $q = $quiz['questions'][$i];
            $given = (string) $this->request->getPost('answer');
            $correct = (new QuizBuilder())->isCorrect($q, $given);
            (new ReviewModel())->record($this->userId(), $q['item_type'], $q['item_id'], $correct, $quiz['mode']);
            $quiz['results'][$i] = ['given' => $given, 'correct' => $correct];
            session()->set('quiz', $quiz);
        }

        return redirect()->to('/quiz/play');
    }

    public function next()
    {
        $quiz = session('quiz');
        if ($quiz && isset($quiz['results'][$quiz['index']])) {
            $quiz['index']++;
            session()->set('quiz', $quiz);
        }

        return redirect()->to('/quiz/play');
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
