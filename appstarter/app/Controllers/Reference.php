<?php

namespace App\Controllers;

class Reference extends BaseController
{
    /** The reference pages. Add a row here when a new chart page is added. */
    public const PAGES = [
        [
            'path'    => 'kana',
            'lang'    => 'ja',
            'title'   => 'Hiragana & Katakana',
            'native'  => 'ひらがな・カタカナ',
            'summary' => 'Both kana side by side: the basic 46, dakuten, combinations, small kana and loanword sounds.',
            'sample'  => ['あ', 'き', 'し', 'ア', 'キ', 'シ'],
        ],
        [
            'path'    => 'conjugation',
            'lang'    => 'ja',
            'title'   => 'Japanese Conjugation',
            'native'  => '活用',
            'summary' => 'The three verb groups and every common form side by side, Group 1 endings row by row, the て form rules, adjectives, exceptions and casual contractions.',
            'sample'  => ['か', 'き', 'く', 'け', 'こ', 'て'],
        ],
        [
            'path'    => 'zhuyin',
            'lang'    => 'zh-TW',
            'title'   => 'Zhuyin & Pinyin',
            'native'  => '注音・拼音',
            'summary' => 'Bopomofo with pinyin side by side: initials, finals, the four tones and about 400 syllables, each with a character to hear.',
            'sample'  => ['ㄅ', 'ㄆ', 'ㄇ', 'b', 'p', 'm'],
        ],
        [
            'path'    => 'jyutping',
            'lang'    => 'yue',
            'title'   => 'Jyutping',
            'native'  => '粵拼',
            'summary' => 'Cantonese romanization: the 19 initials, every final by vowel and ending, and the six tones with their pitch shapes.',
            'sample'  => ['粵', '拼', '字', 'jyu', 'ping', 'zi'],
        ],
        [
            'path'    => 'hangul',
            'lang'    => 'ko',
            'title'   => 'Hangul',
            'native'  => '한글',
            'summary' => 'Consonants and vowels with their names, the full syllable chart and the seven final sounds.',
            'sample'  => ['ㄱ', 'ㅏ', '가', '나', '한', '글'],
        ],
        [
            'path'    => 'thai',
            'lang'    => 'th',
            'title'   => 'Thai & RTGS+',
            'native'  => 'อักษรไทย',
            'summary' => 'All 44 consonants by tone class with IPA, short and long vowels, the five tones and how to work them out, in RTGS+: RTGS with tone marks and vowel length.',
            'sample'  => ['ก', 'ข', 'ค', 'k', 'kh', 'kh'],
        ],
    ];

    public function index()
    {
        return view('reference', ['pages' => self::PAGES]);
    }
}
