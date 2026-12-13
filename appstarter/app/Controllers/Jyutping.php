<?php

namespace App\Controllers;

class Jyutping extends BaseController
{
    /** Initials by group: jyutping, IPA, example character, its jyutping. */
    private const INITIALS = [
        'Lips'                  => [['b', 'p', '巴', 'baa1'], ['p', 'pʰ', '爬', 'paa4'], ['m', 'm', '媽', 'maa1'], ['f', 'f', '花', 'faa1']],
        'Tongue tip'            => [['d', 't', '打', 'daa2'], ['t', 'tʰ', '他', 'taa1'], ['n', 'n', '拿', 'naa4'], ['l', 'l', '啦', 'laa1']],
        'Back of the tongue'    => [['g', 'k', '家', 'gaa1'], ['k', 'kʰ', '卡', 'kaa1'], ['ng', 'ŋ', '牙', 'ngaa4'], ['h', 'h', '蝦', 'haa1']],
        'With rounded lips'     => [['gw', 'kʷ', '瓜', 'gwaa1'], ['kw', 'kʷʰ', '誇', 'kwaa1'], ['w', 'w', '蛙', 'waa1']],
        'Hissing sounds'        => [['z', 'ts', '渣', 'zaa1'], ['c', 'tsʰ', '茶', 'caa4'], ['s', 's', '沙', 'saa1']],
        'Glide'                 => [['j', 'j', '也', 'jaa5']],
    ];

    /** Vowel nuclei (rows) with IPA, and codas (columns). */
    private const NUCLEI = ['aa' => 'aː', 'a' => 'ɐ', 'e' => 'ɛ', 'i' => 'i', 'o' => 'ɔ', 'u' => 'u', 'oe' => 'œ', 'eo' => 'ɵ', 'yu' => 'y'];
    private const CODAS = ['' => '–', 'i' => '-i', 'u' => '-u', 'm' => '-m', 'n' => '-n', 'ng' => '-ng', 'p' => '-p', 't' => '-t', 'k' => '-k'];

    /** Every final, with an example character and its jyutping. */
    private const FINALS = [
        'aa' => '沙 saa1', 'aai' => '街 gaai1', 'aau' => '交 gaau1', 'aam' => '三 saam1', 'aan' => '山 saan1', 'aang' => '坑 haang1', 'aap' => '鴨 aap3', 'aat' => '八 baat3', 'aak' => '白 baak6',
        'ai' => '雞 gai1', 'au' => '狗 gau2', 'am' => '心 sam1', 'an' => '新 san1', 'ang' => '燈 dang1', 'ap' => '濕 sap1', 'at' => '七 cat1', 'ak' => '黑 hak1',
        'e' => '車 ce1', 'ei' => '四 sei3', 'eu' => '掉 deu6', 'em' => '舐 lem2', 'eng' => '鏡 geng3', 'ep' => '夾 gep6', 'ek' => '石 sek6',
        'i' => '詩 si1', 'iu' => '笑 siu3', 'im' => '甜 tim4', 'in' => '天 tin1', 'ing' => '星 sing1', 'ip' => '葉 jip6', 'it' => '熱 jit6', 'ik' => '色 sik1',
        'o' => '歌 go1', 'oi' => '開 hoi1', 'ou' => '好 hou2', 'on' => '安 on1', 'ong' => '江 gong1', 'ot' => '渴 hot3', 'ok' => '學 hok6',
        'u' => '夫 fu1', 'ui' => '杯 bui1', 'un' => '碗 wun2', 'ung' => '東 dung1', 'ut' => '活 wut6', 'uk' => '屋 uk1',
        'oe' => '靴 hoe1', 'oeng' => '香 hoeng1', 'oek' => '腳 goek3',
        'eoi' => '水 seoi2', 'eon' => '春 ceon1', 'eot' => '出 ceot1',
        'yu' => '書 syu1', 'yun' => '完 jyun4', 'yut' => '月 jyut6',
    ];

    /** Rare, colloquial-only finals. */
    private const COLLOQUIAL = ['eu', 'em', 'ep'];

    /** Syllabic nasals, finals with no vowel. */
    private const NASALS = [['m', '唔', 'm4', 'not'], ['ng', '五', 'ng5', 'five']];

    /**
     * Tones: number, name, Chao pitch (start, end), example, its jyutping, meaning.
     * Entering tones (on -p -t -k syllables) are short, and written 1, 3 or 6.
     */
    private const TONES = [
        [1, 'high level', [5, 5], '詩', 'si1', 'poem'],
        [2, 'high rising', [3, 5], '史', 'si2', 'history'],
        [3, 'mid level', [3, 3], '試', 'si3', 'try'],
        [4, 'low falling', [2, 1], '時', 'si4', 'time'],
        [5, 'low rising', [2, 3], '市', 'si5', 'market'],
        [6, 'low level', [2, 2], '事', 'si6', 'matter'],
    ];
    private const ENTERING = [
        [1, 'high, short', [5, 5], '色', 'sik1', 'colour'],
        [3, 'mid, short', [3, 3], '錫', 'sek3', 'tin'],
        [6, 'low, short', [2, 2], '食', 'sik6', 'eat'],
    ];

    public function index()
    {
        $grid = [];
        foreach (self::NUCLEI as $n => $ipa) {
            foreach (self::CODAS as $c => $label) {
                $final = $n . $c;
                if (isset(self::FINALS[$final])) {
                    [$han, $jp] = explode(' ', self::FINALS[$final]);
                    $grid[$n][$c] = ['final' => $final, 'han' => $han, 'jp' => $jp, 'rare' => in_array($final, self::COLLOQUIAL, true)];
                }
            }
        }

        return view('jyutping', [
            'initials' => self::INITIALS,
            'nuclei'   => self::NUCLEI,
            'codas'    => self::CODAS,
            'grid'     => $grid,
            'nasals'   => self::NASALS,
            'tones'    => self::TONES,
            'entering' => self::ENTERING,
            'count'    => count(self::FINALS) + count(self::NASALS),
        ]);
    }
}
