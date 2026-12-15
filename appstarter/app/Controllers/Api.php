<?php

namespace App\Controllers;

use App\Libraries\GeminiReader;
use App\Libraries\JapaneseConjugator;
use App\Models\ReferenceModel;
use App\Models\VocabularyModel;
use RuntimeException;

/** Small JSON helpers for the add-word form. */
class Api extends BaseController
{
    /** GET /api/conjugate?word=食べる&reading=たべる&pos_id=12 → {form_type_id: {form, reading}} */
    public function conjugate()
    {
        $ref = new ReferenceModel();
        $pos = $ref->pos((int) $this->request->getGet('pos_id'));
        $forms = [];
        if ($pos && $pos['conjugation']) {
            $generated = (new JapaneseConjugator())->conjugate(
                (string) $this->request->getGet('word'),
                $this->request->getGet('reading') ?: null,
                $pos['conjugation']
            );
            foreach ($ref->formTypes()['ja'] ?? [] as $type) {
                if (isset($generated[$type['code']])) {
                    $forms[$type['id']] = $generated[$type['code']];
                }
            }
        }

        return $this->response->setJSON(['forms' => (object) $forms]);
    }

    /**
     * GET /api/reading?lang=th&word=ข้าว → {reading: "khā̂o"}, asked of Gemini.
     * GET, like the other helpers here: a POST would rotate the CSRF token and break the form's own submit.
     */
    public function reading()
    {
        $lang = (string) $this->request->getGet('lang');
        $word = trim((string) $this->request->getGet('word'));
        if ($word === '' || mb_strlen($word) > 100) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Enter a word first.']);
        }
        if (! in_array($lang, GeminiReader::languages(), true)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Readings cannot be filled in for this language.']);
        }

        try {
            return $this->response->setJSON(['reading' => (new GeminiReader())->read($lang, $word, $this->userId())]);
        } catch (RuntimeException $e) {
            log_message('error', 'Reading lookup failed: ' . $e->getMessage());

            // the exception code is Gemini's HTTP status (0 when there was no answer at all)
            $message = match ($e->getCode()) {
                503      => 'Sorry, AI service is unavailable. Please try again later.',
                429, 402 => 'Sorry, there is no quota left. Please wait for the quota reset after midnight Pacific Time',
                401, 403 => 'Sorry, something went wrong. This service is not available at the moment.',
                default  => 'Could not get a reading. Try again, or type it in.',
            };

            return $this->response->setStatusCode(502)->setJSON(['error' => $message]);
        }
    }

    public function meanings()
    {
        return $this->response->setJSON(
            (new VocabularyModel())->suggestMeanings((string) $this->request->getGet('q'))
        );
    }
}
