<?php

namespace App\Controllers;

class Kana extends BaseController
{
    /**
     * Every hiragana and katakana, side by side.
     * Each cell is [hiragana, katakana, romaji]; null is an empty slot in the grid,
     * and a fourth value of true marks an archaic kana.
     */
    public function index()
    {
        $vowels = ['a', 'i', 'u', 'e', 'o'];

        $basic = [
            ''  => [['あ', 'ア', 'a'], ['い', 'イ', 'i'], ['う', 'ウ', 'u'], ['え', 'エ', 'e'], ['お', 'オ', 'o']],
            'k' => [['か', 'カ', 'ka'], ['き', 'キ', 'ki'], ['く', 'ク', 'ku'], ['け', 'ケ', 'ke'], ['こ', 'コ', 'ko']],
            's' => [['さ', 'サ', 'sa'], ['し', 'シ', 'shi'], ['す', 'ス', 'su'], ['せ', 'セ', 'se'], ['そ', 'ソ', 'so']],
            't' => [['た', 'タ', 'ta'], ['ち', 'チ', 'chi'], ['つ', 'ツ', 'tsu'], ['て', 'テ', 'te'], ['と', 'ト', 'to']],
            'n' => [['な', 'ナ', 'na'], ['に', 'ニ', 'ni'], ['ぬ', 'ヌ', 'nu'], ['ね', 'ネ', 'ne'], ['の', 'ノ', 'no']],
            'h' => [['は', 'ハ', 'ha'], ['ひ', 'ヒ', 'hi'], ['ふ', 'フ', 'fu'], ['へ', 'ヘ', 'he'], ['ほ', 'ホ', 'ho']],
            'm' => [['ま', 'マ', 'ma'], ['み', 'ミ', 'mi'], ['む', 'ム', 'mu'], ['め', 'メ', 'me'], ['も', 'モ', 'mo']],
            'y' => [['や', 'ヤ', 'ya'], null, ['ゆ', 'ユ', 'yu'], null, ['よ', 'ヨ', 'yo']],
            'r' => [['ら', 'ラ', 'ra'], ['り', 'リ', 'ri'], ['る', 'ル', 'ru'], ['れ', 'レ', 're'], ['ろ', 'ロ', 'ro']],
            'w' => [['わ', 'ワ', 'wa'], ['ゐ', 'ヰ', 'wi', true], null, ['ゑ', 'ヱ', 'we', true], ['を', 'ヲ', 'wo']],
            'nn' => [['ん', 'ン', 'n'], null, null, null, null],
        ];

        $voiced = [
            'g' => [['が', 'ガ', 'ga'], ['ぎ', 'ギ', 'gi'], ['ぐ', 'グ', 'gu'], ['げ', 'ゲ', 'ge'], ['ご', 'ゴ', 'go']],
            'z' => [['ざ', 'ザ', 'za'], ['じ', 'ジ', 'ji'], ['ず', 'ズ', 'zu'], ['ぜ', 'ゼ', 'ze'], ['ぞ', 'ゾ', 'zo']],
            'd' => [['だ', 'ダ', 'da'], ['ぢ', 'ヂ', 'ji'], ['づ', 'ヅ', 'zu'], ['で', 'デ', 'de'], ['ど', 'ド', 'do']],
            'b' => [['ば', 'バ', 'ba'], ['び', 'ビ', 'bi'], ['ぶ', 'ブ', 'bu'], ['べ', 'ベ', 'be'], ['ぼ', 'ボ', 'bo']],
            'p' => [['ぱ', 'パ', 'pa'], ['ぴ', 'ピ', 'pi'], ['ぷ', 'プ', 'pu'], ['ぺ', 'ペ', 'pe'], ['ぽ', 'ポ', 'po']],
            'v' => [null, null, ['ゔ', 'ヴ', 'vu'], null, null],
        ];

        // yōon: an i-column kana + small ya / yu / yo
        $combo = [];
        foreach ([
            'k' => ['き', 'キ', 'ky'], 's' => ['し', 'シ', 'sh'], 't' => ['ち', 'チ', 'ch'], 'n' => ['に', 'ニ', 'ny'],
            'h' => ['ひ', 'ヒ', 'hy'], 'm' => ['み', 'ミ', 'my'], 'r' => ['り', 'リ', 'ry'],
            'g' => ['ぎ', 'ギ', 'gy'], 'z' => ['じ', 'ジ', 'j'], 'b' => ['び', 'ビ', 'by'], 'p' => ['ぴ', 'ピ', 'py'],
        ] as $row => [$h, $k, $r]) {
            $combo[$row] = [];
            foreach ([['ゃ', 'ャ', 'a'], ['ゅ', 'ュ', 'u'], ['ょ', 'ョ', 'o']] as [$sh, $sk, $v]) {
                $combo[$row][] = [$h . $sh, $k . $sk, $r . $v];
            }
        }

        // sounds written mostly in katakana, for loanwords
        $extended = [
            ['イェ', 'ye'], ['ウィ', 'wi'], ['ウェ', 'we'], ['ウォ', 'wo'],
            ['ヴァ', 'va'], ['ヴィ', 'vi'], ['ヴェ', 've'], ['ヴォ', 'vo'],
            ['シェ', 'she'], ['ジェ', 'je'], ['チェ', 'che'],
            ['ティ', 'ti'], ['トゥ', 'tu'], ['ディ', 'di'], ['ドゥ', 'du'], ['テュ', 'tyu'], ['デュ', 'dyu'],
            ['ツァ', 'tsa'], ['ツィ', 'tsi'], ['ツェ', 'tse'], ['ツォ', 'tso'],
            ['ファ', 'fa'], ['フィ', 'fi'], ['フェ', 'fe'], ['フォ', 'fo'], ['フュ', 'fyu'],
            ['クァ', 'kwa'], ['グァ', 'gwa'],
        ];

        $small = [
            ['っ', 'ッ', 'doubles the next consonant'],
            ['ゃ', 'ャ', 'small ya'], ['ゅ', 'ュ', 'small yu'], ['ょ', 'ョ', 'small yo'],
            ['ぁ', 'ァ', 'small a'], ['ぃ', 'ィ', 'small i'], ['ぅ', 'ゥ', 'small u'], ['ぇ', 'ェ', 'small e'], ['ぉ', 'ォ', 'small o'],
            ['ゎ', 'ヮ', 'small wa'],
            [null, 'ー', 'long vowel mark'],
        ];

        return view('kana', compact('vowels', 'basic', 'voiced', 'combo', 'extended', 'small'));
    }
}
