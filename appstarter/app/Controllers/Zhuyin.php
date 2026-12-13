<?php

namespace App\Controllers;

class Zhuyin extends BaseController
{
    /** Initials: zhuyin, pinyin, the syllable it is recited as, and a character for that syllable. */
    private const INITIALS = [
        ['ㄅ', 'b', 'bo', '玻'], ['ㄆ', 'p', 'po', '坡'], ['ㄇ', 'm', 'mo', '摸'], ['ㄈ', 'f', 'fo', '佛'],
        ['ㄉ', 'd', 'de', '得'], ['ㄊ', 't', 'te', '特'], ['ㄋ', 'n', 'ne', '訥'], ['ㄌ', 'l', 'le', '勒'],
        ['ㄍ', 'g', 'ge', '哥'], ['ㄎ', 'k', 'ke', '科'], ['ㄏ', 'h', 'he', '喝'],
        ['ㄐ', 'j', 'ji', '基'], ['ㄑ', 'q', 'qi', '欺'], ['ㄒ', 'x', 'xi', '希'],
        ['ㄓ', 'zh', 'zhi', '知'], ['ㄔ', 'ch', 'chi', '吃'], ['ㄕ', 'sh', 'shi', '詩'], ['ㄖ', 'r', 'ri', '日'],
        ['ㄗ', 'z', 'zi', '資'], ['ㄘ', 'c', 'ci', '雌'], ['ㄙ', 's', 'si', '思'],
    ];

    /** Where each initial is made in the mouth, for grouping. */
    private const INITIAL_GROUPS = [
        'Lips'                => ['ㄅ', 'ㄆ', 'ㄇ', 'ㄈ'],
        'Tongue tip'          => ['ㄉ', 'ㄊ', 'ㄋ', 'ㄌ'],
        'Back of the tongue'  => ['ㄍ', 'ㄎ', 'ㄏ'],
        'Front of the tongue' => ['ㄐ', 'ㄑ', 'ㄒ'],
        'Tongue curled back'  => ['ㄓ', 'ㄔ', 'ㄕ', 'ㄖ'],
        'Behind the teeth'    => ['ㄗ', 'ㄘ', 'ㄙ'],
    ];

    /** Finals: zhuyin, pinyin when it follows an initial, pinyin when it stands alone, a character (or null). */
    private const FINALS = [
        'Single vowels' => [['ㄚ', 'a', 'a', '啊'], ['ㄛ', 'o', 'o', '喔'], ['ㄜ', 'e', 'e', '鵝'], ['ㄝ', 'ê', 'ê', '欸']],
        'Diphthongs'    => [['ㄞ', 'ai', 'ai', '愛'], ['ㄟ', 'ei', 'ei', null], ['ㄠ', 'ao', 'ao', '奧'], ['ㄡ', 'ou', 'ou', '歐']],
        'Nasal'         => [['ㄢ', 'an', 'an', '安'], ['ㄣ', 'en', 'en', '恩'], ['ㄤ', 'ang', 'ang', '昂'], ['ㄥ', 'eng', 'eng', null]],
        'Retroflex'     => [['ㄦ', 'er', 'er', '兒']],
        'Medials'       => [['ㄧ', 'i', 'yi', '衣'], ['ㄨ', 'u', 'wu', '烏'], ['ㄩ', 'ü', 'yu', '魚']],
    ];

    /** Common syllables, by initial, each with a Traditional character to hear it by. */
    private const SYLLABLES = [
        ''   => 'a 啊 o 喔 e 鵝 ai 愛 ao 奧 ou 歐 an 安 en 恩 ang 昂 er 兒 yi 一 ya 呀 yo 喲 ye 也 yao 要 you 有 yan 煙 yin 音 yang 羊 ying 英 yong 用 yu 魚 yue 月 yuan 元 yun 雲 wu 五 wa 蛙 wo 我 wai 外 wei 為 wan 晚 wen 文 wang 王 weng 翁',
        'b'  => 'ba 八 bo 波 bai 白 bei 北 bao 包 ban 半 ben 本 bang 幫 beng 崩 bi 比 bie 別 biao 表 bian 邊 bin 賓 bing 冰 bu 不',
        'p'  => 'pa 怕 po 婆 pai 拍 pei 配 pao 跑 pou 剖 pan 盤 pen 盆 pang 旁 peng 朋 pi 皮 pie 撇 piao 票 pian 片 pin 品 ping 平 pu 普',
        'm'  => 'ma 媽 mo 摸 me 麼 mai 買 mei 美 mao 貓 mou 某 man 慢 men 門 mang 忙 meng 夢 mi 米 mie 滅 miao 秒 miu 謬 mian 面 min 民 ming 明 mu 木',
        'f'  => 'fa 發 fo 佛 fei 飛 fou 否 fan 飯 fen 分 fang 方 feng 風 fu 夫',
        'd'  => 'da 大 de 的 dai 帶 dei 得 dao 到 dou 都 dan 但 dang 當 deng 等 dong 東 di 地 die 爹 diao 掉 diu 丟 dian 點 ding 定 du 讀 duo 多 dui 對 duan 短 dun 頓',
        't'  => 'ta 他 te 特 tai 太 tao 逃 tou 頭 tan 談 tang 湯 teng 疼 tong 同 ti 體 tie 鐵 tiao 跳 tian 天 ting 聽 tu 土 tuo 脫 tui 推 tuan 團 tun 吞',
        'n'  => 'na 那 ne 呢 nai 奶 nei 內 nao 腦 nan 男 nen 嫩 nang 囊 neng 能 nong 農 ni 你 nie 捏 niao 鳥 niu 牛 nian 年 nin 您 niang 娘 ning 寧 nu 努 nuo 諾 nuan 暖 nü 女 nüe 虐',
        'l'  => 'la 拉 le 樂 lai 來 lei 累 lao 老 lou 樓 lan 藍 lang 狼 leng 冷 long 龍 li 里 lia 倆 lie 列 liao 聊 liu 六 lian 臉 lin 林 liang 兩 ling 零 lu 路 luo 落 luan 亂 lun 論 lü 綠 lüe 略',
        'g'  => 'ga 嘎 ge 歌 gai 該 gei 給 gao 高 gou 狗 gan 乾 gen 跟 gang 剛 geng 更 gong 工 gu 古 gua 瓜 guo 國 guai 怪 gui 貴 guan 關 gun 滾 guang 光',
        'k'  => 'ka 卡 ke 可 kai 開 kao 考 kou 口 kan 看 ken 肯 kang 康 keng 坑 kong 空 ku 哭 kua 誇 kuo 闊 kuai 快 kui 虧 kuan 寬 kun 困 kuang 狂',
        'h'  => 'ha 哈 he 喝 hai 海 hei 黑 hao 好 hou 後 han 漢 hen 很 hang 航 heng 橫 hong 紅 hu 湖 hua 花 huo 火 huai 壞 hui 會 huan 換 hun 婚 huang 黃',
        'j'  => 'ji 雞 jia 家 jie 姐 jiao 叫 jiu 九 jian 見 jin 金 jiang 江 jing 京 jiong 窘 ju 句 jue 覺 juan 卷 jun 軍',
        'q'  => 'qi 七 qia 恰 qie 切 qiao 橋 qiu 秋 qian 錢 qin 親 qiang 強 qing 青 qiong 窮 qu 去 que 缺 quan 全 qun 群',
        'x'  => 'xi 西 xia 下 xie 謝 xiao 小 xiu 休 xian 先 xin 心 xiang 想 xing 星 xiong 兄 xu 需 xue 學 xuan 選 xun 尋',
        'zh' => 'zhi 知 zha 炸 zhe 這 zhai 摘 zhao 找 zhou 周 zhan 站 zhen 真 zhang 張 zheng 正 zhong 中 zhu 豬 zhua 抓 zhuo 桌 zhuai 拽 zhui 追 zhuan 轉 zhun 準 zhuang 裝',
        'ch' => 'chi 吃 cha 茶 che 車 chai 拆 chao 超 chou 抽 chan 產 chen 陳 chang 長 cheng 城 chong 蟲 chu 出 chuo 戳 chuai 揣 chui 吹 chuan 船 chun 春 chuang 床',
        'sh' => 'shi 是 sha 沙 she 蛇 shai 曬 shei 誰 shao 少 shou 手 shan 山 shen 身 shang 上 sheng 生 shu 書 shua 刷 shuo 說 shuai 帥 shui 水 shuan 拴 shun 順 shuang 雙',
        'r'  => 'ri 日 re 熱 rao 繞 rou 肉 ran 然 ren 人 rang 讓 reng 仍 rong 容 ru 如 ruo 若 rui 瑞 ruan 軟 run 潤',
        'z'  => 'zi 字 za 雜 ze 則 zai 在 zei 賊 zao 早 zou 走 zan 讚 zen 怎 zang 髒 zeng 增 zong 總 zu 足 zuo 坐 zui 最 zuan 鑽 zun 尊',
        'c'  => 'ci 次 ca 擦 ce 測 cai 菜 cao 草 cou 湊 can 餐 cen 岑 cang 藏 ceng 層 cong 從 cu 粗 cuo 錯 cui 脆 cuan 竄 cun 村',
        's'  => 'si 四 sa 撒 se 色 sai 賽 sao 掃 sou 搜 san 三 sen 森 sang 桑 seng 僧 song 送 su 素 suo 所 sui 歲 suan 算 sun 孫',
    ];

    /** Pinyin finals → zhuyin. */
    private const FINAL_MAP = [
        'a' => 'ㄚ', 'o' => 'ㄛ', 'e' => 'ㄜ', 'ê' => 'ㄝ', 'ai' => 'ㄞ', 'ei' => 'ㄟ', 'ao' => 'ㄠ', 'ou' => 'ㄡ',
        'an' => 'ㄢ', 'en' => 'ㄣ', 'ang' => 'ㄤ', 'eng' => 'ㄥ', 'ong' => 'ㄨㄥ', 'er' => 'ㄦ',
        'i' => 'ㄧ', 'ia' => 'ㄧㄚ', 'io' => 'ㄧㄛ', 'ie' => 'ㄧㄝ', 'iao' => 'ㄧㄠ', 'iu' => 'ㄧㄡ', 'ian' => 'ㄧㄢ',
        'in' => 'ㄧㄣ', 'iang' => 'ㄧㄤ', 'ing' => 'ㄧㄥ', 'iong' => 'ㄩㄥ',
        'u' => 'ㄨ', 'ua' => 'ㄨㄚ', 'uo' => 'ㄨㄛ', 'uai' => 'ㄨㄞ', 'ui' => 'ㄨㄟ', 'uan' => 'ㄨㄢ', 'un' => 'ㄨㄣ', 'uang' => 'ㄨㄤ',
        'ü' => 'ㄩ', 'üe' => 'ㄩㄝ', 'üan' => 'ㄩㄢ', 'ün' => 'ㄩㄣ',
    ];

    /** Syllables with no initial, spelled with y / w in pinyin. */
    private const YW_MAP = [
        'yi' => 'ㄧ', 'ya' => 'ㄧㄚ', 'yo' => 'ㄧㄛ', 'ye' => 'ㄧㄝ', 'yao' => 'ㄧㄠ', 'you' => 'ㄧㄡ', 'yan' => 'ㄧㄢ',
        'yin' => 'ㄧㄣ', 'yang' => 'ㄧㄤ', 'ying' => 'ㄧㄥ', 'yong' => 'ㄩㄥ',
        'yu' => 'ㄩ', 'yue' => 'ㄩㄝ', 'yuan' => 'ㄩㄢ', 'yun' => 'ㄩㄣ',
        'wu' => 'ㄨ', 'wa' => 'ㄨㄚ', 'wo' => 'ㄨㄛ', 'wai' => 'ㄨㄞ', 'wei' => 'ㄨㄟ', 'wan' => 'ㄨㄢ',
        'wen' => 'ㄨㄣ', 'wang' => 'ㄨㄤ', 'weng' => 'ㄨㄥ',
    ];

    /** Syllable tables, split by the medial, with their columns (zhuyin final => pinyin label). */
    private const TABLES = [
        'open' => ['' => '-i', 'ㄚ' => 'a', 'ㄛ' => 'o', 'ㄜ' => 'e', 'ㄞ' => 'ai', 'ㄟ' => 'ei', 'ㄠ' => 'ao', 'ㄡ' => 'ou', 'ㄢ' => 'an', 'ㄣ' => 'en', 'ㄤ' => 'ang', 'ㄥ' => 'eng', 'ㄦ' => 'er'],
        'i'    => ['ㄧ' => 'i', 'ㄧㄚ' => 'ia', 'ㄧㄛ' => 'io', 'ㄧㄝ' => 'ie', 'ㄧㄠ' => 'iao', 'ㄧㄡ' => 'iu', 'ㄧㄢ' => 'ian', 'ㄧㄣ' => 'in', 'ㄧㄤ' => 'iang', 'ㄧㄥ' => 'ing'],
        'u'    => ['ㄨ' => 'u', 'ㄨㄚ' => 'ua', 'ㄨㄛ' => 'uo', 'ㄨㄞ' => 'uai', 'ㄨㄟ' => 'ui', 'ㄨㄢ' => 'uan', 'ㄨㄣ' => 'un', 'ㄨㄤ' => 'uang', 'ㄨㄥ' => 'ong'],
        'ü'    => ['ㄩ' => 'ü', 'ㄩㄝ' => 'üe', 'ㄩㄢ' => 'üan', 'ㄩㄣ' => 'ün', 'ㄩㄥ' => 'iong'],
    ];

    /** Pinyin syllable (no tone) → [initial zhuyin, final zhuyin]. */
    public static function toZhuyin(string $py): array
    {
        if (isset(self::YW_MAP[$py])) {
            return ['', self::YW_MAP[$py]];
        }
        $init = '';
        $zh = '';
        foreach (self::INITIALS as [$z, $p]) {
            if (str_starts_with($py, $p) && strlen($p) > strlen($init)) {
                [$init, $zh] = [$p, $z];
            }
        }
        $rest = substr($py, strlen($init));
        // zhi chi shi ri zi ci si: the initial is written alone
        if ($rest === 'i' && in_array($init, ['zh', 'ch', 'sh', 'r', 'z', 'c', 's'], true)) {
            return [$zh, ''];
        }
        // after j q x, a written u is really ü
        if (in_array($init, ['j', 'q', 'x'], true) && str_starts_with($rest, 'u')) {
            $rest = 'ü' . substr($rest, 1);
        }

        return [$zh, self::FINAL_MAP[$rest] ?? '?'];
    }

    public function index()
    {
        $byPinyin = [];
        foreach (self::INITIALS as [$z, $p, $recite, $han]) {
            $byPinyin[$p] = ['zhuyin' => $z, 'pinyin' => $p, 'recite' => $recite, 'han' => $han];
        }
        $groups = [];
        foreach (self::INITIAL_GROUPS as $label => $members) {
            $groups[$label] = array_values(array_filter($byPinyin, static fn ($i) => in_array($i['zhuyin'], $members, true)));
        }

        // sort every syllable into one of the four tables, row = initial, column = final
        $tables = array_map(static fn () => [], self::TABLES);
        $rowOrder = ['', ...array_column(self::INITIALS, 0)];
        foreach (self::SYLLABLES as $init => $list) {
            $parts = preg_split('/\s+/u', trim($list));
            for ($i = 0; $i < count($parts); $i += 2) {
                [$py, $han] = [$parts[$i], $parts[$i + 1]];
                [$zi, $zf] = self::toZhuyin($py);
                $medial = mb_substr($zf, 0, 1);
                $table = match ($medial) { 'ㄧ' => 'i', 'ㄨ' => 'u', 'ㄩ' => 'ü', default => 'open' };
                $tables[$table][$zi][$zf] = ['zhuyin' => $zi . $zf, 'pinyin' => $py, 'han' => $han];
            }
        }
        foreach ($tables as $t => $rows) {
            // keep the bopomofo order for rows
            uksort($rows, static fn ($a, $b) => array_search((string) $a, $rowOrder, true) <=> array_search((string) $b, $rowOrder, true));
            $tables[$t] = $rows;
        }

        $initialPinyin = array_column(self::INITIALS, 1, 0);

        $tones = [
            ['ˉ', 'ㄇㄚ', 'mā', '媽', '1st', 'high, level', 'mother'],
            ['ˊ', 'ㄇㄚˊ', 'má', '麻', '2nd', 'rising', 'hemp'],
            ['ˇ', 'ㄇㄚˇ', 'mǎ', '馬', '3rd', 'low, dipping', 'horse'],
            ['ˋ', 'ㄇㄚˋ', 'mà', '罵', '4th', 'falling', 'scold'],
            ['˙', '˙ㄇㄚ', 'ma', '嗎', 'Neutral', 'light, short', 'question particle'],
        ];

        return view('zhuyin', [
            'groups'        => $groups,
            'finals'        => self::FINALS,
            'tables'        => $tables,
            'columns'       => self::TABLES,
            'initialPinyin' => $initialPinyin,
            'tones'         => $tones,
        ]);
    }
}
