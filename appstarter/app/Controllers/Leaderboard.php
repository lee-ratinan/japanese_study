<?php

namespace App\Controllers;

use App\Models\LeaderboardModel;
use App\Models\ReferenceModel;
use App\Models\ReviewModel;

class Leaderboard extends BaseController
{
    public function index()
    {
        $languages = (new ReferenceModel())->languages();
        $userId = $this->userId();
        $lang = (string) $this->request->getGet('lang');

        if (! isset($languages[$lang])) {
            // start on the language the user has the most words in, else the first one
            $mine = (new ReviewModel())->stats($userId)['by_language'];
            uasort($mine, static fn ($a, $b) => (int) $b['total'] <=> (int) $a['total']);
            $lang = array_key_first($mine) ?? array_key_first($languages);
        }

        return view('leaderboard', [
            'languages' => $languages,
            'lang'      => $lang,
            'board'     => (new LeaderboardModel())->board($lang, $userId),
            'userId'    => $userId,
        ]);
    }
}
