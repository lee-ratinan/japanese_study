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
        - Initials as in RTGS: ก k, ข ค ฆ kh, ง ng, ฉ ช ฌ ch, ซ ศ ษ ส s, ญ ย y, ฎ ด d, ฏ ต t,
          ฐ ฑ ฒ ถ ท ธ th, ณ น n, บ b, ป p, ผ พ ภ ph, ฝ ฟ f, ม m, ร r, ล ฬ l, ว w, ห ฮ h.
        - จ is "c" (not "ch"). ฉ ช ฌ stay "ch".
        - อ at the start of a syllable is a silent carrier: write nothing for it.
        - Finals collapse to -k -t -p -n -m -ng, plus ย as -i and ว as -o.
          e.g. ด ต จ ช ซ ศ ษ ส ฎ ฏ ฐ ฑ ฒ ถ ท ธ → -t; บ ป พ ฟ ภ → -p; ข ค ฆ ก → -k; ญ ณ น ร ล ฬ → -n.
        - Clusters: the second consonant is r, l or w (กร kr, ขว khw, ปล pl). ทร, and ร after จ ซ ศ ส,
          are one sound: ทร = s, จร = c, สร = s.
        - Silent letters under ◌์ (the cancel mark) are left out. A leading silent ห (หม หน หย …) or อ (อย) is not written.

        VOWELS
        - Vowel letters: a, i, ue, u, e, ae, oe, ia, uea, ua.
          Other vowels: ำ = am, ใ ไ = ai, เา = ao, ฤ = rue, ฦ = lue.
        - Use "ɔ" for ออ and เอาะ, and "o" for โอ
        - A long vowel takes "¯" right above its FIRST letter: ā ē ī ō ū ɔ̄. Short vowels take nothing. Use ī instead of i¯
        - A half syllable (an unwritten short a linking two consonants, as in ขนม สว่าง ตลาด) is written
          with an apostrophe instead of the vowel: kh'nǒm, s'wā̀ng, t'lā̀t.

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
        - Write the tone by a diacritical mark above the vowel's first letter, above "¯" if the vowel is long:
          no mark = mid, à = low, â = falling, á = high, ǎ = rising. e.g. ข้าว khā̂o, ขาว khā̌o, ฉัน chǎn.
          When the mark is above i, use ì î í ǐ

        SPACING
        - Syllables of one word are written together. Put a space between separate words.
        - Write "-" only between two glottal stops inside a word: a short open syllable followed by a syllable
          starting with อ (สะอาด sà-ā̀t). Otherwise, just join syllables (กระเป๋า kràpǎo).

        EXAMPLES (Thai → reading)
        - จาน → cān
        - ช้าง → chā́ng
        - ขวา → khwā̌
        - โต → tō
        - ตอ → tɔ̄
        - กัน → kan
        - สวน → sū̌an
        - เป็น → pen
        - แข็ง → khǎeng
        - คน → khon
        - ยืน → yūen
        - เดิน → dōen
        - เลย → lōei
        - มือ → mūe
        - ทราย → sāi
        - จริง → cing
        - สร้าง → sā̂ng
        - จันทร์ → can
        - หมา → mā̌
        - อยู่ → yū̀
        - ภูเก็ต → phūkèt
        - สว่าง → s'wā̀ng
        - ขนม → kh'nǒm
        - ตลาด → t'lā̀t.
        - สะอาด → sà-ā̀t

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

    /**
     * Total time a lookup may take, all attempts together: one full wait, plus room for a retry after
     * a quick failure. The web server's timeout must be longer than this (nginx's default is 60 s).
     */
    private const BUDGET = 300;

    /** Longest wait for one answer from Gemini, and for the connection to open. */
    private const TIMEOUT = 280;

    private const CONNECT_TIMEOUT = 10;

    /** Statuses worth one more try: 0 is no answer at all (timeout, network), 503/504 a busy model. */
    private const RETRY_ON = [0, 503, 504];

    /** Seconds to wait before the retry, and the least time that must be left for one to be worth it. */
    private const RETRY_DELAY = 2;

    private const RETRY_MIN = 10;

    /** The reading of $word in $lang, ready to put in the reading field. $userId is only for the log. */
    public function read(string $lang, string $word, ?int $userId = null): string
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
            ] + self::thinking($url),
        ];

        // one try, then at most one retry if the model was busy or did not answer in time,
        // as long as enough of the time budget is left
        $deadline = microtime(true) + self::BUDGET;
        for ($attempt = 1; ; $attempt++) {
            $timeout = (int) min(self::TIMEOUT, $deadline - microtime(true));

            try {
                return $this->attempt($lang, $word, $userId, $url, $key, $payload, $attempt, $timeout);
            } catch (RuntimeException $e) {
                $left = $deadline - microtime(true) - self::RETRY_DELAY;
                if ($attempt >= 2 || ! in_array($e->getCode(), self::RETRY_ON, true) || $left < self::RETRY_MIN) {
                    throw $e;
                }
                sleep(self::RETRY_DELAY);
            }
        }
    }

    /**
     * Turns "thinking" down as far as the model allows: a reading needs no reasoning, and thinking is
     * most of the wait on newer models. Gemini 3 and later take a level, 2.5 a token budget.
     * Older models, or a URL this cannot read, get nothing, so the request stays valid.
     */
    private static function thinking(string $url): array
    {
        if (! preg_match('~/models/gemini-(\d+(?:\.\d+)?)-([a-z]+)~', $url, $m)) {
            return [];
        }
        [, $version, $tier] = $m;
        $flash = str_starts_with($tier, 'flash');

        if (version_compare($version, '3', '>=')) {
            return ['thinkingConfig' => ['thinkingLevel' => $flash ? 'minimal' : 'low']];
        }
        if (version_compare($version, '2.5', '>=') && $flash) {
            return ['thinkingConfig' => ['thinkingBudget' => 0]];
        }

        return [];   // 2.5 Pro cannot turn thinking off
    }

    /** One call to Gemini, logged. The exception code is the HTTP status (0 when nothing came back). */
    private function attempt(string $lang, string $word, ?int $userId, string $url, string $key, array $payload, int $attempt, int $timeout): string
    {
        // one log line per attempt, written whatever happens (see log())
        $entry = [
            'time'      => date('c'),
            'user_id'   => $userId,
            'lang'      => $lang,
            'word'      => $word,
            'attempt'   => $attempt,
            'timeout'   => $timeout,
            'url'       => strtok($url, '?'),   // never the query string, in case a key is ever put there
            'request'   => $payload,
            'status'    => null,
            'ms'        => null,
            'response'  => null,
            'shorthand' => null,
            'reading'   => null,
            'error'     => null,
        ];
        $started = hrtime(true);

        try {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'x-goog-api-key: ' . $key,
                ],
                CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
                CURLOPT_CONNECTTIMEOUT => min(self::CONNECT_TIMEOUT, $timeout),
                CURLOPT_TIMEOUT        => $timeout,
            ]);
            $responseBody = curl_exec($ch);
            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $entry['ms'] = intdiv(hrtime(true) - $started, 1_000_000);
            $entry['status'] = $status;

            if ($responseBody === false) {
                throw new RuntimeException('Could not reach Gemini: ' . curl_error($ch), 0);
            }
            $response = json_decode($responseBody, true);
            // keep the raw body when it is not JSON, so nothing is lost
            $entry['response'] = $response ?? $responseBody;
            if ($status !== 200) {
                // the HTTP status is the exception code, so the caller can tell the user what happened
                throw new RuntimeException('Gemini error ' . $status . ': ' . ($response['error']['message'] ?? 'unknown'), $status);
            }

            $text = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $reading = trim((string) (json_decode($text, true)['reading'] ?? ''));
            if ($reading === '') {
                throw new RuntimeException('Gemini did not return a reading.', 200);
            }
            $entry['shorthand'] = $reading;

            // Thai comes back in shorthand (kha_2o); turn it into RTGS+ with real marks (khā̂o)
            $entry['reading'] = $lang === 'th' ? rtgs_plus($reading) : $reading;

            return $entry['reading'];
        } catch (RuntimeException $e) {
            $entry['error'] = $e->getMessage();

            throw $e;
        } finally {
            $this->log($entry);
        }
    }

    /**
     * Appends one JSON line per call to writable/logs/gemini/reading-YYYY-MM-DD.jsonl, for studying
     * how well the prompts work. A failed write never stops the reading from being returned.
     */
    private function log(array $entry): void
    {
        try {
            $dir = WRITEPATH . 'logs/gemini/';
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            file_put_contents($dir . 'reading-' . date('Y-m-d') . '.jsonl', $line . "\n", FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {
            log_message('error', 'Could not write the Gemini log: ' . $e->getMessage());
        }
    }
}
