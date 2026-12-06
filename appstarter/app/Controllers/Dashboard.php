<?php

namespace App\Controllers;

use App\Models\ReferenceModel;
use App\Models\ReviewModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $review = new ReviewModel();

        return view('dashboard', [
            'stats'     => $review->stats($this->userId()),
            'recent'    => $review->recentWords($this->userId()),
            'languages' => (new ReferenceModel())->languages(),
        ]);
    }
}
