<?php

namespace App\Controllers;

use App\Libraries\JapaneseConjugator;
use App\Models\ReferenceModel;
use App\Models\VocabularyModel;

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

    public function meanings()
    {
        return $this->response->setJSON(
            (new VocabularyModel())->suggestMeanings((string) $this->request->getGet('q'))
        );
    }
}
