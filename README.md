# Benkyō — language study system

A CodeIgniter 4 app (in `appstarter/`) for recording vocabulary and grammar in Japanese,
Taiwanese Mandarin, Cantonese (and any language you add later), looking words up, and
reviewing them with quizzes.

Runs in the `japanese_study` container from `../docker-compose.yml` at <http://localhost:8204>,
using the shared `personal_mysql` database. All tables are prefixed `study_` (set by
`DBPrefix` in `appstarter/.env`) so they don't collide with the other apps' tables.

## Set-up

```bash
docker exec -w /var/www/html/appstarter japanese_study php spark migrate
docker exec -w /var/www/html/appstarter japanese_study php spark db:seed ReferenceSeeder
docker exec -w /var/www/html/appstarter japanese_study php spark db:seed StarterSeeder   # optional sample words
```

Or, without spark, load the plain SQL versions in `appstarter/app/Database/` in this order:
`study_schema.sql` (tables), `seed_reference.sql` (required) and `seed_starter.sql` (optional).
Use one route or the other: the SQL files don't record themselves in `study_migrations`.

Then open <http://localhost:8204/register> to make an account. Set
`study.allowRegistration=false` in `.env` once everyone has one.

## Data model

```
user ─┬─< user_vocabulary >── vocabulary >──< vocabulary_meaning >── meaning (English, shared)
      │      (box, due_at)        │  │
      │                           │  └──< vocabulary_form >── form_type (te, ta, nai, masu…)
      │                           ├── language (ja, zh-TW, yue…)
      │                           └── part_of_speech (verb → Group 1/2/3, adjective → i/na)
      ├─< user_grammar >── grammar ──< grammar_example
      └─< quiz_log
```

| Table | What it holds |
|---|---|
| `user` | Username + bcrypt password hash. Login is a plain session. |
| `language` | Code, name, and what its reading / romanization columns mean (Kana/Romaji, Zhuyin/Pinyin, Jyutping). Add a row to support a new language. |
| `meaning` | One English meaning, shared by every language and user. |
| `vocabulary` | One word in one language: main form (jisho form for Japanese), reading, romanization, part of speech, level, note. Shared dictionary. |
| `vocabulary_meaning` | Many-to-many: a word has several meanings; a meaning links words across languages (食べる ↔ 吃 ↔ 食 via "to eat"). |
| `form_type` / `vocabulary_form` | Other forms of a word (masu, te, ta, nai, nakatta, potential, volitional, ba, passive, causative, imperative). |
| `part_of_speech` | Two levels: parent (noun, verb, adjective…) and language-specific subtype (Group 1/2/3 verbs, い/な-adjectives) with a `conjugation` class. |
| `grammar` / `grammar_example` | Pattern, one-line meaning (used by the quiz), connection rule, explanation, example sentences. |
| `user_vocabulary` / `user_grammar` | What each user has learned, plus spaced-repetition state. |
| `quiz_log` | Every answer, for accuracy stats. |

Word, reading and form columns use `utf8mb4_bin`: MySQL's `_ci` collations treat
はは = ぱぱ and ハ = は, which would break exact lookups and duplicate checks.

## The three use cases

1. **Add a word just learned** — *Add word*. Pick the language, type the dictionary form and
   reading, pick the part of speech. For Japanese verbs and adjectives the other forms are
   filled in automatically (`app/Libraries/JapaneseConjugator.php`); check and save. English
   meanings autocomplete from the shared list, so typing an existing meaning links the word to
   its equivalents in other languages. If the word is already in the dictionary, it is added to
   your list and any new meanings are merged in.
2. **Look up a word seen again** — the search box searches word, reading, romanization,
   English meaning, and every stored form, so `食べて` finds `食べる` ("te-form of"). Katakana
   input also matches hiragana readings. Results show whether you learned it and how well.
3. **Review** — *Quiz*, with six modes: word → meaning, meaning → word, reading (typed),
   conjugation (typed), across languages, and grammar. Questions come from your own list, most
   overdue first. Spaced repetition uses five Leitner boxes: a right answer moves the item up a
   box (next review in 1, 3, 7, 14, 30 days); a wrong answer sends it back to box 0 (due now).
   Typed answers ignore spaces, katakana vs hiragana, and pinyin/jyutping tone marks or numbers.

## Code map

- `app/Database/Migrations/…CreateStudySchema.php` — the schema above
- `app/Database/Seeds/ReferenceSeeder.php` — languages, parts of speech, form types
- `app/Models/VocabularyModel.php` — dictionary save/search/related words
- `app/Models/ReviewModel.php` — per-user lists, Leitner boxes, stats
- `app/Libraries/QuizBuilder.php` — question generation and answer grading
- `app/Filters/AuthFilter.php` — redirects to `/login` without a session
