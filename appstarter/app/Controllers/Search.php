<?php

namespace App\Controllers;

use App\Models\GrammarModel;
use App\Models\ReferenceModel;
use App\Models\VocabularyModel;

/** "I've seen this word before — what does it mean again?" */
class Search extends BaseController
{
    public function index()
    {
        $q = trim((string) $this->request->getGet('q'));
        $lang = $this->request->getGet('lang') ?: null;
        $vocab = new VocabularyModel();
        $words = $q !== '' ? $vocab->search($q, $lang, $this->userId()) : [];

        return view('search', [
            'q'         => $q,
            'lang'      => $lang,
            'words'     => $words,
            'meanings'  => $vocab->meaningSummaries(array_column($words, 'id')),
            'grammar'   => $q !== '' ? (new GrammarModel())->listing($this->userId(), $lang, $q, false) : [],
            'languages' => (new ReferenceModel())->languages(),
        ]);
    }
}
