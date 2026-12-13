<?php

namespace App\Controllers;

class Thai extends BaseController
{
    /**
     * The 44 consonants by tone class: letter, RTGS+ as initial, RTGS+ as final ('' = never final),
     * IPA as initial, IPA as final, and true for the two obsolete letters.
     * RTGS+ differs from RTGS here only in จ, which is c instead of ch.
     */
    private const CONSONANTS = [
        'mid' => [
            ['ก', 'k', 'k', 'k', 'k̚'], ['จ', 'c', 't', 'tɕ', 't̚'], ['ฎ', 'd', 't', 'd', 't̚'],
            ['ฏ', 't', 't', 't', 't̚'], ['ด', 'd', 't', 'd', 't̚'], ['ต', 't', 't', 't', 't̚'],
            ['บ', 'b', 'p', 'b', 'p̚'], ['ป', 'p', 'p', 'p', 'p̚'], ['อ', '–', '', 'ʔ', ''],
        ],
        'high' => [
            ['ข', 'kh', 'k', 'kʰ', 'k̚'], ['ฃ', 'kh', 'k', 'kʰ', 'k̚', true], ['ฉ', 'ch', '', 'tɕʰ', ''],
            ['ฐ', 'th', 't', 'tʰ', 't̚'], ['ถ', 'th', 't', 'tʰ', 't̚'], ['ผ', 'ph', '', 'pʰ', ''],
            ['ฝ', 'f', '', 'f', ''], ['ศ', 's', 't', 's', 't̚'], ['ษ', 's', 't', 's', 't̚'],
            ['ส', 's', 't', 's', 't̚'], ['ห', 'h', '', 'h', ''],
        ],
        'low' => [
            ['ค', 'kh', 'k', 'kʰ', 'k̚'], ['ฅ', 'kh', 'k', 'kʰ', 'k̚', true], ['ฆ', 'kh', 'k', 'kʰ', 'k̚'],
            ['ง', 'ng', 'ng', 'ŋ', 'ŋ'], ['ช', 'ch', 't', 'tɕʰ', 't̚'], ['ซ', 's', 't', 's', 't̚'],
            ['ฌ', 'ch', '', 'tɕʰ', ''], ['ญ', 'y', 'n', 'j', 'n'], ['ฑ', 'th', 't', 'tʰ', 't̚'],
            ['ฒ', 'th', 't', 'tʰ', 't̚'], ['ณ', 'n', 'n', 'n', 'n'], ['ท', 'th', 't', 'tʰ', 't̚'],
            ['ธ', 'th', 't', 'tʰ', 't̚'], ['น', 'n', 'n', 'n', 'n'], ['พ', 'ph', 'p', 'pʰ', 'p̚'],
            ['ฟ', 'f', 'p', 'f', 'p̚'], ['ภ', 'ph', 'p', 'pʰ', 'p̚'], ['ม', 'm', 'm', 'm', 'm'],
            ['ย', 'y', 'i', 'j', 'j'], ['ร', 'r', 'n', 'r', 'n'], ['ล', 'l', 'n', 'l', 'n'],
            ['ว', 'w', 'o', 'w', 'w'], ['ฬ', 'l', 'n', 'l', 'n'], ['ฮ', 'h', '', 'h', ''],
        ],
    ];

    /** Vowels as short / long pairs on the silent carrier อ, with RTGS+ and IPA. RTGS+ adds a macron to the long one and writes ɔ where RTGS has o. */
    private const VOWEL_PAIRS = [
        ['อะ', 'อา', 'a', 'a'], ['อิ', 'อี', 'i', 'i'], ['อึ', 'อือ', 'ue', 'ɯ'], ['อุ', 'อู', 'u', 'u'],
        ['เอะ', 'เอ', 'e', 'e'], ['แอะ', 'แอ', 'ae', 'ɛ'], ['โอะ', 'โอ', 'o', 'o'], ['เอาะ', 'ออ', 'ɔ', 'ɔ'],
        ['เออะ', 'เออ', 'oe', 'ɤ'], ['เอียะ', 'เอีย', 'ia', 'ia'], ['เอือะ', 'เอือ', 'uea', 'ɯa'], ['อัวะ', 'อัว', 'ua', 'ua'],
    ];

    /** Vowels outside the pairs: form, RTGS+ and what it is, both in rtgs_plus() shorthand. */
    private const VOWEL_EXTRA = [
        ['อำ', 'am', 'a + m'], ['ใอ', 'ai', 'ma3i mu_3an'], ['ไอ', 'ai', "ma3i m'la_i"], ['เอา', 'ao', 'a + w'],
        ['ฤ', 'rue / ri', 'as in ฤดู'], ['ฤๅ', 'ru_e', 'long ฤ'], ['ฦ', 'lue', 'obsolete'], ['ฦๅ', 'lu_e', 'obsolete'],
    ];

    /** Tones: name, Thai name, pitch on the 1–5 scale (two or three points), example, meaning, Thai tone mark, RTGS+ shorthand. */
    private const TONES = [
        ['mid', 'สามัญ', [3, 3], 'ปา', 'throw', '', 'pa_'],
        ['low', 'เอก', [2, 1], 'ป่า', 'forest', '่', 'pa_1'],
        ['falling', 'โท', [3, 4, 1], 'ป้า', 'aunt', '้', 'pa_2'],
        ['high', 'ตรี', [4, 5], 'ป๊า', 'dad (Teochew)', '๊', 'pa_3'],
        ['rising', 'จัตวา', [2, 1, 4], 'ป๋า', 'dad (sugar daddy)', '๋', 'pa_4'],
    ];

    /**
     * How each vowel is written in a closed syllable, shown on ก with final น.
     * RTGS+ (rtgs_plus shorthand), open form, closed form, example word, its RTGS+, meaning,
     * whether the shape changes, and an optional note on when the row applies. Short oe, ia, uea and ua are left out: they are very rare with a final.
     */
    private const VOWEL_FINALS = [
        ['a', 'กะ', 'กัน', 'กัน', 'kan', 'each other', true],
        ['a_', 'กา', 'กาน', 'การ', 'ka_n', 'work', false],
        ['i', 'กิ', 'กิน', 'กิน', 'kin', 'eat', false],
        ['i_', 'กี', 'กีน', 'จีน', 'ci_n', 'Chinese', false],
        ['ue', 'กึ', 'กึน', 'ขึ้น', 'khue2n', 'go up', false],
        ['u_e', 'กือ', 'กืน', 'ยืน', 'yu_en', 'stand', true],
        ['u', 'กุ', 'กุน', 'คุณ', 'khun', 'you', false],
        ['u_', 'กู', 'กูน', 'ลูก', 'lu_2k', 'child', false],
        ['e', 'เกะ', 'เก็น', 'เป็น', 'pen', 'to be', true],
        ['e_', 'เก', 'เกน', 'เลข', 'le_2k', 'number', false],
        ['ae', 'แกะ', 'แก็น', 'แข็ง', 'khae4ng', 'strong', true],
        ['a_e', 'แก', 'แกน', 'แดง', 'da_eng', 'red', false],
        ['o', 'โกะ', 'กน', 'คน', 'khon', 'person', true],
        ['o_', 'โก', 'โกน', 'โรง', 'ro_ng', 'hall', false],
        ['ɔ', 'เกาะ', 'ก็อน', 'ล็อก', 'lɔ3k', 'lock', true],
        ['ɔ_', 'กอ', 'กอน', 'นอน', 'nɔ_n', 'sleep', false],
        ['o_e', 'เกอ', 'เกิน', 'เดิน', 'do_en', 'walk', true],
        ['o_e', 'เกอ', 'เกย', 'เลย', 'lo_ei', 'at all', true, 'before ย'],
        ['i_a', 'เกีย', 'เกียน', 'เรียน', 'ri_an', 'study', false],
        ['u_ea', 'เกือ', 'เกือน', 'เมือง', 'mu_eang', 'city', false],
        ['u_a', 'กัว', 'กวน', 'สวน', 'su_4an', 'garden', true],
    ];

    /**
     * Tone rules: for each class, which syllables come out in each tone.
     * live = long vowel or -m -n -ng -i -o, no mark; dead = short vowel or -k -t -p, no mark;
     * ek tho tri chattawa = the four tone marks.
     */
    private const TONE_RULES = [
        'mid'  => ['mid' => ['live'], 'low' => ['dead', 'ek'], 'falling' => ['tho'], 'high' => ['tri'], 'rising' => ['chattawa']],
        'high' => ['mid' => [], 'low' => ['dead', 'ek'], 'falling' => ['tho'], 'high' => [], 'rising' => ['live']],
        'low'  => ['mid' => ['live'], 'low' => [], 'falling' => ['dead-long', 'ek'], 'high' => ['dead-short', 'tho'], 'rising' => []],
    ];

    /**
     * True clusters: the second consonant is only ever r, l or w.
     * Row = first sound; each cell: Thai spellings, an example word, its RTGS+ (rtgs_plus shorthand), meaning.
     */
    private const CLUSTERS = [
        'k'  => ['r' => ['กร', 'กรุง', 'krung', 'capital'], 'l' => ['กล', 'กลาง', 'kla_ng', 'middle'], 'w' => ['กว', 'กว้าง', 'kwa_2ng', 'wide']],
        'kh' => ['r' => ['ขร คร', 'ครู', 'khru_', 'teacher'], 'l' => ['ขล คล', 'คลอง', 'khlɔ_ng', 'canal'], 'w' => ['ขว คว', 'ขวา', 'khwa_4', 'right']],
        't'  => ['r' => ['ตร', 'ตรง', 'trong', 'straight']],
        'p'  => ['r' => ['ปร', 'ประตู', 'pra1tu_', 'door'], 'l' => ['ปล', 'ปลา', 'pla_', 'fish']],
        'ph' => ['r' => ['พร', 'พระ', 'phra3', 'monk'], 'l' => ['ผล พล', 'เพลง', 'phle_ng', 'song']],
    ];

    public function index()
    {
        return view('thai', [
            'consonants' => self::CONSONANTS,
            'pairs'      => self::VOWEL_PAIRS,
            'extra'      => self::VOWEL_EXTRA,
            'tones'      => self::TONES,
            'rules'      => self::TONE_RULES,
            'clusters'   => self::CLUSTERS,
            'vowelFinals' => self::VOWEL_FINALS,
        ]);
    }
}
