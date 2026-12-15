<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Asks Gemini for the reading of a word, to fill in the reading field on the add-word form.
 * Each language that supports it has its own system instruction below.
 */
class GeminiReader
{
    /**
     * Thai → RTGS+, written in the shorthand rtgs_plus() understands, so Gemini never has to
     * stack combining marks itself. Rules summarised from the Thai reference page (Views/thai.php).
     */
    private const THAI = <<<'PROMPT'
        - You are a deterministic Thai-to-RTGS+ romanizer.
        - Base your output on the Royal Thai General System of Transcription (RTGS), with these RTGS+ changes:

        CONSONANTS
        - Initials as in RTGS: ก k, ข ฃ ค ฅ ฆ kh, ง ng, ฉ ช ฌ ch, ซ ศ ษ ส s, ญ ย y, ฎ ด d, ฏ ต t,
          ฐ ฑ ฒ ถ ท ธ th, ณ น n, บ b, ป p, ผ พ ภ ph, ฝ ฟ f, ม m, ร r, ล ฬ l, ว w, ห ฮ h.
        - จ is "c" (not "ch"). ฉ ช ฌ stay "ch".
        - อ at the start of a syllable is a silent carrier: write nothing for it.
        - Finals collapse to -k -t -p -n -m -ng, plus ย as -i and ว as -o.
          e.g. ด ต จ ช ซ ศ ษ ส ฎ ฏ ฐ ฑ ฒ ถ ท ธ → -t; บ ป พ ฟ ภ → -p; ข ค ฆ ก → -k; ญ ณ น ร ล ฬ → -n.
        - Clusters: the second consonant is r, l or w (กร kr, ขว khw, ปล pl). ทร, and ร after จ ซ ศ ส,
          are one sound: ทร = s, จร = c, สร = s.
        - Silent letters under ◌์ (the cancel mark) are left out. A leading silent ห (หม หน หย …) or อ (อย) is not written.

        VOWELS
        - Vowel letters: a, i, ue (ɯ), u, e, ae (ɛ), o (โอ), ɔ (ออ and เอาะ), oe (เออ), ia, uea, ua.
          Other vowels: ำ = am, ใ ไ = ai, เา = ao, ฤ = rue, ฦ = lue.
        - Use "ɔ" for ออ and เอาะ, and "o" for โอ and short unwritten o (คน khon).
        - A long vowel takes "_" right after its FIRST letter: a_ i_ u_e u_ e_ a_e o_ ɔ_ o_e i_a u_ea u_a.
          Short vowels take nothing.
        - A half syllable (an unwritten short a linking two consonants, as in ขนม สว่าง ตลาด) is written
          with an apostrophe instead of the vowel: kh'no4m, s'wa_1ng, t'la_1t.

        TONES
        - Work out the tone from the first consonant's class, the syllable type and the tone mark:
          * Mid class ก จ ฎ ฏ ด ต บ ป อ; high class ข ฃ ฉ ฐ ถ ผ ฝ ศ ษ ส ห; every other consonant is low class.
            A silent ห before ง ญ น ม ย ร ล ว makes it high class; อ before ย makes it mid class.
          * A live syllable ends in a long vowel or in -m -n -ng -i -o; a dead one ends in a short vowel or in -k -t -p.
          * No mark: mid live → mid; mid dead → low; high live → rising; high dead → low;
            low live → mid; low dead short vowel → high; low dead long vowel → falling.
          * ◌่ mai ek: mid/high → low; low → falling.
          * ◌้ mai tho: mid/high → falling; low → high.
          * ◌๊ mai tri → high. ◌๋ mai chattawa → rising.
        - Write the tone as a digit right after the vowel's first letter, after "_" if the vowel is long:
          no digit = mid, 1 = low, 2 = falling, 3 = high, 4 = rising. e.g. kha_2o, kha_4o, cha4n.

        SPACING
        - Syllables of one word are written together. Put a space between separate words.
        - Write "-" only between two glottal stops inside a word: a short open syllable followed by a syllable
          starting with อ (สะอาด sa1-a_1t). Otherwise just join syllables (กระเป๋า kra1pa4o).

        EXAMPLES (Thai → reading)
        - จาน → ca_n
        - ช้าง → cha_3ng
        - ข้าว → kha_2o
        - ขาว → kha_4o
        - ขวา → khwa_4
        - โต → to_
        - ตอ → tɔ_
        - กัน → kan
        - สวน → su_4an
        - เป็น → pen
        - แข็ง → khae4ng
        - คน → khon
        - ยืน → yu_en
        - เดิน → do_en
        - เลย → lo_ei
        - มือ → mu_e
        - ทราย → sa_i
        - จริง → cing
        - สร้าง → sa_2ng
        - จันทร์ → can
        - หมา → ma_4
        - อยู่ → yu_1
        - ภูเก็ต → phu_ke1t
        - สว่าง → s'wa_1ng
        - ขนม → kh'no4m
        - ตลาด → t'la_1t
        - สะอาด → sa1-a_1t
        - กระเป๋า → kra1pa4o
        - ฉันไปโรงเรียน → cha4n pai ro_ngri_an

        OUTPUT
        - Return ONLY a JSON object of the form {"reading": "<romanized string>"}, with no explanations,
          markdown, or extra punctuation.
        PROMPT;

    private const INSTRUCTIONS = [
        'th' => self::THAI,
    ];

    /** Languages the reading can be filled in for. */
    public static function languages(): array
    {
        return array_keys(self::INSTRUCTIONS);
    }

    /** The reading of $word in $lang, ready to put in the reading field. */
    public function read(string $lang, string $word): string
    {
        $instruction = self::INSTRUCTIONS[$lang] ?? throw new RuntimeException('No reading assistant for this language.');
        $url = (string) env('GEMINI_URL');
        $key = (string) env('GEMINI_API_KEY');
        if ($url === '' || $key === '') {
            throw new RuntimeException('GEMINI_URL and GEMINI_API_KEY must be set in .env.');
        }

        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $instruction]],
            ],
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [['text' => $word]],
                ],
            ],
            // ask for JSON that matches {"reading": "..."}, and keep it deterministic
            'generationConfig' => [
                'temperature'      => 0,
                'responseMimeType' => 'application/json',
                'responseSchema'   => [
                    'type'       => 'OBJECT',
                    'properties' => ['reading' => ['type' => 'STRING']],
                    'required'   => ['reading'],
                ],
            ],
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $key,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT    => 20,
        ]);
        $responseBody = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        if ($responseBody === false) {
            throw new RuntimeException('Could not reach Gemini: ' . $error);
        }
        $response = json_decode($responseBody, true);
        if ($status !== 200) {
            throw new RuntimeException('Gemini error ' . $status . ': ' . ($response['error']['message'] ?? 'unknown'));
        }

        $text = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $reading = trim((string) (json_decode($text, true)['reading'] ?? ''));
        if ($reading === '') {
            throw new RuntimeException('Gemini did not return a reading.');
        }

        // Thai comes back in shorthand (kha_2o); turn it into RTGS+ with real marks (khā̂o)
        return $lang === 'th' ? rtgs_plus($reading) : $reading;
    }
}
