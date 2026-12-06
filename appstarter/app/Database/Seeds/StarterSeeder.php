<?php

namespace App\Database\Seeds;

use App\Libraries\JapaneseConjugator;
use App\Models\GrammarModel;
use App\Models\ReferenceModel;
use App\Models\VocabularyModel;
use CodeIgniter\Database\Seeder;

/**
 * A small starter dictionary: the same 20 meanings in Japanese, Taiwanese Mandarin and
 * Cantonese, plus a few N5 grammar points. Optional; skips anything already present.
 *   php spark db:seed StarterSeeder
 */
class StarterSeeder extends Seeder
{
    public function run()
    {
        $ref = new ReferenceModel();
        $posId = [];
        foreach ($ref->partsOfSpeech() as $p) {
            $posId[$p['code']] = (int) $p['id'];
        }
        $jaForms = array_column($ref->formTypes()['ja'] ?? [], 'id', 'code');
        $vocab = new VocabularyModel();
        $conj = new JapaneseConjugator();

        // meanings => [ja: [word, kana, romaji, pos], zh-TW: [word, zhuyin, pinyin, pos], yue: [word, jyutping, pos]]
        $rows = [
            [['to eat'], ['食べる', 'たべる', 'taberu', 'v2'], ['吃', 'ㄔ', 'chī', 'verb'], ['食', 'sik6', 'verb']],
            [['to drink'], ['飲む', 'のむ', 'nomu', 'v1'], ['喝', 'ㄏㄜ', 'hē', 'verb'], ['飲', 'jam2', 'verb']],
            [['to go'], ['行く', 'いく', 'iku', 'v1'], ['去', 'ㄑㄩˋ', 'qù', 'verb'], ['去', 'heoi3', 'verb']],
            [['to come'], ['来る', 'くる', 'kuru', 'v3'], ['來', 'ㄌㄞˊ', 'lái', 'verb'], ['嚟', 'lai4', 'verb']],
            [['to study'], ['勉強する', 'べんきょうする', 'benkyou suru', 'v3'], ['學習', 'ㄒㄩㄝˊ ㄒㄧˊ', 'xuéxí', 'verb'], ['讀書', 'duk6 syu1', 'verb']],
            [['to see', 'to look at', 'to watch'], ['見る', 'みる', 'miru', 'v2'], ['看', 'ㄎㄢˋ', 'kàn', 'verb'], ['睇', 'tai2', 'verb']],
            [['to write'], ['書く', 'かく', 'kaku', 'v1'], ['寫', 'ㄒㄧㄝˇ', 'xiě', 'verb'], ['寫', 'se2', 'verb']],
            [['to buy'], ['買う', 'かう', 'kau', 'v1'], ['買', 'ㄇㄞˇ', 'mǎi', 'verb'], ['買', 'maai5', 'verb']],
            [['to read'], ['読む', 'よむ', 'yomu', 'v1'], ['讀', 'ㄉㄨˊ', 'dú', 'verb'], ['讀', 'duk6', 'verb']],
            [['to wait'], ['待つ', 'まつ', 'matsu', 'v1'], ['等', 'ㄉㄥˇ', 'děng', 'verb'], ['等', 'dang2', 'verb']],
            [['to speak', 'to talk'], ['話す', 'はなす', 'hanasu', 'v1'], ['說話', 'ㄕㄨㄛ ㄏㄨㄚˋ', 'shuōhuà', 'verb'], ['講嘢', 'gong2 je5', 'verb']],
            [['to sleep'], ['寝る', 'ねる', 'neru', 'v2'], ['睡覺', 'ㄕㄨㄟˋ ㄐㄧㄠˋ', 'shuìjiào', 'verb'], ['瞓覺', 'fan3 gaau3', 'verb']],
            [['to understand'], ['分かる', 'わかる', 'wakaru', 'v1'], ['懂', 'ㄉㄨㄥˇ', 'dǒng', 'verb'], ['明白', 'ming4 baak6', 'verb']],
            [['water'], ['水', 'みず', 'mizu', 'noun'], ['水', 'ㄕㄨㄟˇ', 'shuǐ', 'noun'], ['水', 'seoi2', 'noun']],
            [['cat'], ['猫', 'ねこ', 'neko', 'noun'], ['貓', 'ㄇㄠ', 'māo', 'noun'], ['貓', 'maau1', 'noun']],
            [['dog'], ['犬', 'いぬ', 'inu', 'noun'], ['狗', 'ㄍㄡˇ', 'gǒu', 'noun'], ['狗', 'gau2', 'noun']],
            [['high', 'tall'], ['高い', 'たかい', 'takai', 'i-adj'], ['高', 'ㄍㄠ', 'gāo', 'adjective'], ['高', 'gou1', 'adjective']],
            [['expensive'], null, ['貴', 'ㄍㄨㄟˋ', 'guì', 'adjective'], ['貴', 'gwai3', 'adjective']],
            [['quiet'], ['静か', 'しずか', 'shizuka', 'na-adj'], ['安靜', 'ㄢ ㄐㄧㄥˋ', 'ānjìng', 'adjective'], ['靜', 'zing6', 'adjective']],
            [['delicious', 'tasty'], ['美味しい', 'おいしい', 'oishii', 'i-adj'], ['好吃', 'ㄏㄠˇ ㄔ', 'hǎochī', 'adjective'], ['好食', 'hou2 sik6', 'adjective']],
        ];

        foreach ($rows as [$meanings, $ja, $zh, $yue]) {
            if ($ja) {
                [$w, $r, $rom, $pos] = $ja;
                $forms = [];
                $conjClass = $ref->pos($posId[$pos])['conjugation'] ?? null;
                foreach ($conjClass ? $conj->conjugate($w, $r, $conjClass) : [] as $code => $f) {
                    $forms[$jaForms[$code]] = $f;
                }
                $this->add($vocab, 'ja', $w, $r, $rom, $posId[$pos], 'N5', $meanings, $forms);
            }
            [$w, $r, $rom, $pos] = $zh;
            $this->add($vocab, 'zh-TW', $w, $r, $rom, $posId[$pos], null, $meanings, []);
            [$w, $r, $pos] = $yue;
            $this->add($vocab, 'yue', $w, $r, null, $posId[$pos], null, $meanings, []);
        }
        // 高い also means expensive
        if ($takai = $vocab->findDuplicate('ja', '高い', 'たかい')) {
            $vocab->addMeanings((int) $takai['id'], ['expensive'], null);
        }

        $grammar = new GrammarModel();
        $points = [
            ['～てもいいです', "It's OK to ~; may ~", 'V-te form + もいいです',
                "Gives or asks for permission. As a question (～てもいいですか) it means \"May I ~?\".\nThe negative answer is usually ～てはいけません (must not).",
                [['写真を撮ってもいいですか。', 'しゃしんをとってもいいですか。', 'May I take a photo?']]],
            ['～てはいけません', 'must not ~', 'V-te form + はいけません',
                'Prohibition. Stronger and more formal than ～ないでください.',
                [['ここでたばこを吸ってはいけません。', 'ここでたばこをすってはいけません。', 'You must not smoke here.']]],
            ['～たことがあります', 'have done ~ before (experience)', 'V-ta form + ことがあります',
                'Talks about having had an experience at some time in the past. Not used for things done routinely or very recently.',
                [['日本へ行ったことがあります。', 'にほんへいったことがあります。', 'I have been to Japan.']]],
            ['～ませんか', "Won't you ~? / Shall we ~? (invitation)", 'V-masu stem + ませんか',
                'A polite invitation. Sounds softer than ～ましょう.',
                [['一緒に映画を見ませんか。', 'いっしょにえいがをみませんか。', "Won't you watch a movie with me?"]]],
            ['～なければなりません', 'must ~; have to ~', 'V-nai form (drop い) + ければなりません',
                'Obligation. In casual speech it often shortens to ～なきゃ.',
                [['薬を飲まなければなりません。', 'くすりをのまなければなりません。', 'I have to take medicine.']]],
        ];
        foreach ($points as [$pattern, $meaning, $connection, $explanation, $examples]) {
            if ($this->db->table('grammar')->where(['language_code' => 'ja', 'pattern' => $pattern])->countAllResults()) {
                continue;
            }
            $grammar->save(null, [
                'language_code' => 'ja', 'pattern' => $pattern, 'meaning_en' => $meaning,
                'connection' => $connection, 'explanation' => $explanation, 'level' => 'N5',
            ], array_map(fn ($e) => ['sentence' => $e[0], 'reading' => $e[1], 'translation_en' => $e[2]], $examples), null);
        }
    }

    private function add(VocabularyModel $vocab, string $lang, string $word, ?string $reading, ?string $rom, int $posId, ?string $level, array $meanings, array $forms): void
    {
        if ($existing = $vocab->findDuplicate($lang, $word, $reading)) {
            $vocab->addMeanings((int) $existing['id'], $meanings, null);

            return;
        }
        $vocab->save(null, [
            'language_code' => $lang, 'word' => $word, 'reading' => $reading, 'romanization' => $rom,
            'pos_id' => $posId, 'level' => $level, 'note' => null,
        ], $meanings, $forms, null);
    }
}
