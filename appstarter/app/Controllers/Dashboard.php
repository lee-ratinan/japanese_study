<?php

namespace App\Controllers;

use App\Models\LeaderboardModel;
use App\Models\ReviewModel;
use App\Models\VocabularyModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $review = new ReviewModel();
        $vocab = new VocabularyModel();
        $userId = $this->userId();
        $mine = $this->myLanguages();

        $recent = $review->recentWords($userId);
        $pile = $review->pile($userId);
        $top = $pile[0] ?? null;

        // the word on top of the pile: its meanings and the same word in other languages
        $topMeanings = [];
        $kin = [];
        if ($top) {
            $topMeanings = array_column($vocab->meanings((int) $top['id']), 'meaning_en');
            foreach ($vocab->relatedByMeaning((int) $top['id']) as $words) {
                foreach ($words as $w) {
                    if ($w['language_code'] !== $top['language_code'] && isset($mine[$w['language_code']]) && ! isset($kin[$w['language_code']])) {
                        $kin[$w['language_code']] = $w;
                    }
                }
            }
        }

        return view('dashboard', [
            'stats'       => $review->stats($userId),
            'days'        => $review->answersByDay($userId),
            'recent'      => $recent,
            'recentMeans' => $vocab->meaningSummaries(array_column($recent, 'id')),
            'pile'        => $pile,
            'topMeanings' => $topMeanings,
            'kin'         => array_slice($kin, 0, 4),
            'languages'   => $mine,
            'ranks'       => (new LeaderboardModel())->myRanks($userId),
        ]);
    }
}
