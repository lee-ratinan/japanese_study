<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;

/**
 * Who knows the most words in each language. A user's score in a language is the
 * number of their words there at Leitner box RANK_BOX or above ("known well").
 *
 * Ranks are shared on ties (1, 2, 2, 4). Only users with a score above 0 are ranked;
 * everyone with at least one word in the language counts as a learner.
 */
class LeaderboardModel
{
    public const RANK_BOX = 4;
    public const TOP = 5;

    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * The board for one language.
     *
     * @return array{learners: int, top: list<array>, me: ?array, climb: ?array}
     *   Each row: user_id, username, display_name, avatar, score, total, boxes [0..5], rank.
     *   `me` is the user's own row (ranked or not), or null when they have no words here.
     *   `climb` says how far the user is from the next place, as in myRanks().
     */
    public function board(string $lang, int $userId): array
    {
        $box = self::RANK_BOX;
        $boxCols = implode(', ', array_map(static fn ($b) => "SUM(uv.box = {$b}) AS b{$b}", range(0, ReviewModel::MAX_BOX)));
        $rows = $this->db->table('user_vocabulary uv')
            ->select("u.id AS user_id, u.username, u.display_name, u.avatar, COUNT(*) AS total, SUM(uv.box >= {$box}) AS score, {$boxCols}", false)
            ->join('vocabulary v', 'v.id = uv.vocabulary_id')
            ->join('user u', 'u.id = uv.user_id')
            ->where('v.language_code', $lang)
            ->groupBy('u.id')
            ->orderBy('score', 'DESC')->orderBy('total', 'DESC')->orderBy('u.display_name', 'ASC')
            ->get()->getResultArray();

        $me = null;
        $ranked = [];
        $prevScore = null;
        $rank = 0;
        foreach ($rows as $i => $r) {
            $r['score'] = (int) $r['score'];
            $r['total'] = (int) $r['total'];
            $r['boxes'] = [];
            for ($b = 0; $b <= ReviewModel::MAX_BOX; $b++) {
                $r['boxes'][$b] = (int) $r['b' . $b];
                unset($r['b' . $b]);
            }
            if ($r['score'] > 0) {
                if ($r['score'] !== $prevScore) {
                    $rank = $i + 1;
                    $prevScore = $r['score'];
                }
                $r['rank'] = $rank;
                $ranked[] = $r;
            } else {
                $r['rank'] = null;
            }
            if ((int) $r['user_id'] === $userId) {
                $me = $r;
            }
        }

        $top = array_slice($ranked, 0, self::TOP);

        return [
            'learners' => count($rows),
            'top'      => $top,
            'me'       => $me,
            'climb'    => $me ? self::climb(array_map('intval', array_column($rows, 'score', 'user_id')), $userId) : null,
        ];
    }

    /**
     * The user's place in every language they study, for Home.
     *
     * @return array<string, array{rank: ?int, learners: int, score: int, need: int, target: ?int}>
     *   `need` more known-well words reach place `target` (null when already 1st or unranked).
     */
    public function myRanks(int $userId): array
    {
        $box = self::RANK_BOX;
        $rows = $this->db->table('user_vocabulary uv')
            ->select("v.language_code, uv.user_id, SUM(uv.box >= {$box}) AS score", false)
            ->join('vocabulary v', 'v.id = uv.vocabulary_id')
            ->whereIn('v.language_code', static fn ($s) => $s->select('v2.language_code')->from('user_vocabulary uv2')
                ->join('vocabulary v2', 'v2.id = uv2.vocabulary_id')->where('uv2.user_id', $userId))
            ->groupBy(['v.language_code', 'uv.user_id'])
            ->get()->getResultArray();

        $byLang = [];
        foreach ($rows as $r) {
            $byLang[$r['language_code']][(int) $r['user_id']] = (int) $r['score'];
        }

        $out = [];
        $chosen = (new ReferenceModel())->chosenCodes($userId);
        foreach ($byLang as $lang => $scores) {
            if ($chosen && ! in_array($lang, $chosen, true)) {
                continue; // a language the user has hidden
            }
            $out[$lang] = ['learners' => count($scores)] + self::climb($scores, $userId);
        }

        return $out;
    }

    /**
     * Where a user stands among everyone's scores, and how to move up.
     *
     * @param array<int, int> $scores user id => score
     *
     * @return array{rank: ?int, score: int, need: int, target: ?int}
     *   `need` more known-well words reach place `target`: 5th when outside the top 5,
     *   else the next place up (null when already 1st, or not ranked yet).
     */
    private static function climb(array $scores, int $userId): array
    {
        $mine = $scores[$userId] ?? 0;
        $higher = array_filter($scores, static fn ($s) => $s > $mine);
        $rank = $mine > 0 ? count($higher) + 1 : null;
        $pass = null;
        if ($rank !== null && $rank > self::TOP) {
            $sorted = array_values($scores);
            rsort($sorted);
            $pass = $sorted[self::TOP - 1];
        } elseif ($rank !== null && $rank > 1) {
            $pass = min($higher);
        }
        $need = $mine === 0 ? 1 : ($pass === null ? 0 : $pass - $mine + 1);
        // ties share a place, so passing a score can land level with someone higher
        $target = $pass === null ? null : count(array_filter($scores, static fn ($s) => $s > $pass + 1)) + 1;

        return ['rank' => $rank, 'score' => $mine, 'need' => $need, 'target' => $target];
    }
}
