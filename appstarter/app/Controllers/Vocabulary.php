<?php

namespace App\Controllers;

use App\Models\ReferenceModel;
use App\Models\ReviewModel;
use App\Models\VocabularyModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Vocabulary extends BaseController
{
    private const PER_PAGE = 50;

    /** The words this user has learned, or (show=new) dictionary words they have not learned yet. */
    public function index()
    {
        $filters = [
            'show'  => $this->request->getGet('show') === 'new' ? 'new' : '',
            'lang'  => $this->request->getGet('lang'),
            'pos'   => $this->request->getGet('pos'),
            'level' => $this->request->getGet('level'),
            'due'   => $this->request->getGet('due'),
            'sort'  => $this->request->getGet('sort'),
        ];
        $page = max(1, (int) $this->request->getGet('page'));
        [$rows, $total] = (new ReviewModel())->myWords($this->userId(), $filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $ref = new ReferenceModel();

        return view('vocab/index', [
            'rows'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'pages'     => (int) ceil($total / self::PER_PAGE),
            'filters'   => $filters,
            'meanings'  => (new VocabularyModel())->meaningSummaries(array_column($rows, 'id')),
            'languages' => $this->myLanguages(),
            'pos'       => $ref->partsOfSpeech(),
        ]);
    }

    public function new()
    {
        $lang = $this->request->getGet('lang') ?: $this->defaultLang();

        return $this->form(null, [
            'language_code' => $lang,
            'word'          => (string) $this->request->getGet('word'),
        ], [''], []);
    }

    public function edit(int $id)
    {
        $vocab = new VocabularyModel();
        $word = $vocab->find($id) ?? throw PageNotFoundException::forPageNotFound();
        $meanings = array_column($vocab->meanings($id), 'meaning_en') ?: [''];

        return $this->form($id, $word, $meanings, $vocab->forms($id));
    }

    private function form(?int $id, array $word, array $meanings, array $forms)
    {
        $ref = new ReferenceModel();

        return view('vocab/form', [
            'id'        => $id,
            'word'      => $word,
            'meanings'  => old('meanings') ?? $meanings,
            'forms'     => $forms,
            'languages' => $this->pickerLanguages($word['language_code'] ?? null),
            'pos'       => $ref->partsOfSpeech(),
            'formTypes' => $ref->formTypes(),
        ]);
    }

    public function create()
    {
        [$data, $meanings, $forms] = $this->input();
        if ($error = $this->check($data, $meanings)) {
            return redirect()->back()->withInput()->with('error', $error);
        }
        $vocab = new VocabularyModel();
        $review = new ReviewModel();
        session()->set('last_lang', $data['language_code']);

        // the word is already in the shared dictionary: add any new meanings and put it in this user's list
        if ($existing = $vocab->findDuplicate($data['language_code'], $data['word'], $data['reading'])) {
            $vocab->addMeanings((int) $existing['id'], $meanings, $this->userId());
            $review->add($this->userId(), 'vocabulary', (int) $existing['id']);

            return redirect()->to('/words/' . $existing['id'])
                ->with('message', 'This word was already in the dictionary, so it was added to your list (new meanings were merged in).');
        }

        $id = $vocab->save(null, $data, $meanings, $forms, $this->userId());
        $review->add($this->userId(), 'vocabulary', $id);

        if ($this->request->getPost('then') === 'another') {
            return redirect()->to('/words/new?lang=' . rawurlencode($data['language_code']))
                ->with('message', 'Saved “' . $data['word'] . '”. Add the next one.');
        }

        return redirect()->to('/words/' . $id)->with('message', 'Saved and added to your list.');
    }

    public function update(int $id)
    {
        $vocab = new VocabularyModel();
        $vocab->find($id) ?? throw PageNotFoundException::forPageNotFound();
        [$data, $meanings, $forms] = $this->input();
        if ($error = $this->check($data, $meanings, $id)) {
            return redirect()->back()->withInput()->with('error', $error);
        }
        $vocab->save($id, $data, $meanings, $forms, $this->userId());

        return redirect()->to('/words/' . $id)->with('message', 'Updated.');
    }

    public function show(int $id)
    {
        $vocab = new VocabularyModel();
        $word = $vocab->find($id) ?? throw PageNotFoundException::forPageNotFound();
        $ref = new ReferenceModel();

        return view('vocab/show', [
            'word'      => $word,
            'pos'       => $ref->pos($word['pos_id'] ? (int) $word['pos_id'] : null),
            'language'  => $ref->languages()[$word['language_code']],
            'meanings'  => $vocab->meanings($id),
            'related'   => $this->onlyMine($vocab->relatedByMeaning($id)),
            'forms'     => $vocab->forms($id),
            'progress'  => (new ReviewModel())->get($this->userId(), 'vocabulary', $id),
        ]);
    }

    public function learn(int $id)
    {
        (new VocabularyModel())->find($id) ?? throw PageNotFoundException::forPageNotFound();
        (new ReviewModel())->add($this->userId(), 'vocabulary', $id);

        return redirect()->back()->with('message', 'Added to your list.');
    }

    public function forget(int $id)
    {
        (new ReviewModel())->remove($this->userId(), 'vocabulary', $id);

        return redirect()->to('/words/' . $id)->with('message', 'Removed from your list. The word stays in the shared dictionary.');
    }

    private function input(): array
    {
        $data = [
            'language_code' => (string) $this->request->getPost('language_code'),
            'word'          => $this->postText('word'),
            'reading'       => $this->postText('reading'),
            'romanization'  => $this->postText('romanization'),
            'pos_id'        => (int) $this->request->getPost('pos_id') ?: null,
            'level'         => $this->postText('level'),
            'note'          => $this->postText('note'),
        ];
        $meanings = array_values(array_filter(array_map('trim', (array) $this->request->getPost('meanings')), 'strlen'));
        $forms = (array) $this->request->getPost('forms');

        // forms only apply to languages that have form types
        $allowed = array_column((new ReferenceModel())->formTypes()[$data['language_code']] ?? [], 'id');
        $forms = array_intersect_key($forms, array_flip($allowed));

        // Latin-alphabet languages have no separate reading
        if (! lang_has_reading($data['language_code'])) {
            $data['reading'] = null;
            foreach ($forms as &$f) {
                $f['reading'] = null;
            }
            unset($f);
        }

        return [$data, $meanings, $forms];
    }

    private function check(array $data, array $meanings, ?int $id = null): ?string
    {
        if (! isset((new ReferenceModel())->languages()[$data['language_code']])) {
            return 'Choose a language.';
        }
        if ($data['word'] === null) {
            return 'The word is required.';
        }
        if (! $meanings) {
            return 'Add at least one English meaning.';
        }
        if ($id && ($dup = (new VocabularyModel())->findDuplicate($data['language_code'], $data['word'], $data['reading'], $id))) {
            return 'Another entry already has this word and reading (#' . $dup['id'] . ').';
        }

        return null;
    }
}
