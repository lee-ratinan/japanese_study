<?php

namespace App\Controllers;

use App\Models\GrammarModel;
use App\Models\ReferenceModel;
use App\Models\ReviewModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Grammar extends BaseController
{
    public function index()
    {
        $lang = $this->request->getGet('lang') ?: null;
        $q = $this->request->getGet('q');
        $mine = $this->request->getGet('all') ? false : true;

        return view('grammar/index', [
            'rows'      => (new GrammarModel())->listing($this->userId(), $lang, $q, $mine, array_keys($this->myLanguages())),
            'lang'      => $lang,
            'q'         => $q,
            'mine'      => $mine,
            'languages' => $this->myLanguages(),
        ]);
    }

    public function new()
    {
        return $this->form(null, ['language_code' => $this->defaultLang()], [[], [], []]);
    }

    public function edit(int $id)
    {
        $model = new GrammarModel();
        $g = $model->find($id) ?? throw PageNotFoundException::forPageNotFound();
        $examples = $model->examples($id);
        $examples[] = [];

        return $this->form($id, $g, $examples);
    }

    private function form(?int $id, array $g, array $examples)
    {
        return view('grammar/form', [
            'id' => $id, 'g' => $g, 'examples' => $examples,
            'languages' => $this->pickerLanguages($g['language_code'] ?? null),
        ]);
    }

    public function create()
    {
        [$data, $examples] = $this->input();
        if ($error = $this->check($data)) {
            return redirect()->back()->withInput()->with('error', $error);
        }
        $id = (new GrammarModel())->save(null, $data, $examples, $this->userId());
        (new ReviewModel())->add($this->userId(), 'grammar', $id);

        return redirect()->to('/grammar/' . $id)->with('message', 'Saved and added to your list.');
    }

    public function update(int $id)
    {
        $model = new GrammarModel();
        $model->find($id) ?? throw PageNotFoundException::forPageNotFound();
        [$data, $examples] = $this->input();
        if ($error = $this->check($data)) {
            return redirect()->back()->withInput()->with('error', $error);
        }
        $model->save($id, $data, $examples, $this->userId());

        return redirect()->to('/grammar/' . $id)->with('message', 'Updated.');
    }

    public function show(int $id)
    {
        $model = new GrammarModel();
        $g = $model->find($id) ?? throw PageNotFoundException::forPageNotFound();

        return view('grammar/show', [
            'g'        => $g,
            'examples' => $model->examples($id),
            'progress' => (new ReviewModel())->get($this->userId(), 'grammar', $id),
        ]);
    }

    public function learn(int $id)
    {
        (new GrammarModel())->find($id) ?? throw PageNotFoundException::forPageNotFound();
        (new ReviewModel())->add($this->userId(), 'grammar', $id);

        return redirect()->back()->with('message', 'Added to your list.');
    }

    public function forget(int $id)
    {
        (new ReviewModel())->remove($this->userId(), 'grammar', $id);

        return redirect()->to('/grammar/' . $id)->with('message', 'Removed from your list.');
    }

    private function input(): array
    {
        $data = [
            'language_code' => (string) $this->request->getPost('language_code'),
            'pattern'       => $this->postText('pattern'),
            'meaning_en'    => $this->postText('meaning_en'),
            'connection'    => $this->postText('connection'),
            'explanation'   => $this->postText('explanation'),
            'level'         => $this->postText('level'),
        ];

        return [$data, array_values((array) $this->request->getPost('examples'))];
    }

    private function check(array $data): ?string
    {
        if (! isset((new ReferenceModel())->languages()[$data['language_code']])) {
            return 'Choose a language.';
        }
        if ($data['pattern'] === null || $data['meaning_en'] === null) {
            return 'Pattern and meaning are required.';
        }

        return null;
    }
}
