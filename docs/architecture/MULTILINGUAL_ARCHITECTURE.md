# Архітектура мультимовності

## Перемикач після головного запиту — 16.12.2026

Користувач відкрив EN для гостей і sitemap на production, збережено 220 дозволених ID. `educado_translation_page_ready()` читає post_title/post_content/post_excerpt через підготовлений SELECT із таблиці posts: qTranslate у `the_posts` змінює кешований WP_Post, тому `get_post_field(..., 'raw')` після головного запиту вже не містить вихідних мовних сегментів. ACF-значення також перевіряються із сирих метаданих. Схема БД і правила дозволів не змінені. Регресія `scripts/verify-publication-translated-post-cache.php` відтворює UK-запит як гість і перевіряє дозволену та заборонену EN-головну без записів у БД. Production HTTP: UK/EN головна й італійська сторінка повертають 200 із перемикачем; EN sitemap присутні. Chrome: 1440px і 390px, мобільний список та перехід на EN працюють.

## Виправлення Yoast 15.12.2026

`inc/multilingual-seo.php` також локалізує name/description вузла WebPage у JSON-LD через ті самі SEO-фільтри: schema читає indexable напряму й сама не успадковує фільтри HTML-представлення. На звичайному production URL повторно підтверджено відсутність старого EN-опису, включно з JSON-LD, після інвалідації кешу.

Мовний адаптер title/description/OG/Twitter тепер читає явні SEO-поля й для UK. Старий ранній return для української дозволяв одномовному EN indexable підміняти збережений переклад. Соціальні поля без власного значення використовують локалізований основний title/metadesc; якщо й основне поле порожнє, штатний UK fallback Yoast зберігається. Регресія: `scripts/verify-yoast-language-output.php`, без змін БД. На production для нового запису 1858, відсутнього у локальному знімку, title/metadesc були одночасно лише EN: додано UK/EN-маркери зі збереженням EN. Фінальний HTML звірено за звичайним URL після очищення LiteSpeed; UK title/description/OG українською, EN presenter зберігає попередні тексти. Архітектурний граф не є перевіркою актуальності production-контенту.

Стан на 12 грудня 2026: мультимовність перенесена на production; EN доступна авторизованим для перевірки й глобально прихована від гостей. Поля початкового інвентарю перекладені; написи всередині деяких растрових обкладинок і семантичне SEO залишаються окремою роботою. Актуальні результати — [звіт релізу](../MULTILINGUAL-PRODUCTION-RELEASE-2026-12-12.md), [GitNexus](GITNEXUS.md), [правила редакторів](../instructions/README.md).

```mermaid
flowchart LR
  URL[Мовний URL] --> QTX[qTranslate-XT]
  QTX --> WP[WordPress query]
  WP --> Theme[Шаблони Educado]
  DB[(Posts / postmeta / options / terms)] --> ACF[ACF + qTranslate-модуль]
  ACF --> Theme
  Static[ACF: Тексти статичні] --> Text[educado_text]
  Defaults[static-texts.json] --> Text
  Text --> Theme
  DB --> Yoast[Yoast + мовний адаптер]
  Theme --> HTML[HTML / JSON-LD]
  Yoast --> HTML
```

## Входи та залежності

`functions.php` спочатку підключає `inc/multilingual.php`, потім наявні setup/enqueue/SEO/pricing/market/blog-модулі. Це необхідно, бо шаблони й власні SEO-функції використовують `educado_text()` та `educado_language_value()`.

Публічні root-шаблони, `parts/*.php` і `template/*.php` отримують статичні фрази з каталогу замість вбудованих рядків. `header.php` викликає `educado_language_switcher()`. Вертикальні desktop-кнопки та mobile details dropdown показують доступні цьому відвідувачу мови праворуч від SVG-кнопки зв’язку. Видимі коди — UK / EN, 18 px; внутрішній код української — uk. `educado_language_switcher_languages()` використовується і перемикачем, і шаблоном телефону: без перемикача мобільний телефон у шапці, з ним — fixed поза шапкою.

`assets/css/multilingual.css` підключається після `ed-main` із версією за mtime. `src/js/utils/form.js` отримує перекладені повідомлення через `educadoI18n`; відповідний `assets/js/main.min.js` зібрано production-конфігурацією Webpack без перезбирання старого CSS. educado_use_legacy_english() зберігає старий прапорець англомовних форм на початковому UK URL для іноземців, як на production. EN/RU читають спільні локалізовані поля.

## Дані

Фізичні таблиці WordPress зберігають початкову структуру: запис, ACF-значення, SEO-метаполе або термін має ті самі ID та ключі. Мовні версії тексту зберігаються в одному значенні. Виняток — назви термінів: WordPress зберігає базову українську назву, а мовні відповідники читаються зі штатної бібліотеки `qtranslate_term_name`; описи термінів містять мовні частини. Це відповідає native редактору qTranslate й не виводить маркери у блогових посиланнях. Repeater-count, image-ID, зв’язки, форматні opt-ID, ціни, валюта розрахунків, slug та URL не перекладаються як вільний текст.

ACF-тексти стандартних і вкладених груп обробляє вбудований qTranslate-модуль. Зображення використовує той самий attachment-ID; `acf/format_value/type=image` локалізує тільки alt/title/caption/description. Атрибути `wp_get_attachment_image()` мають окремий фільтр. Порожні alt не наповнюються вигаданими описами.

Статичні тексти мають стабільний технічний ключ із SHA-256 початкової фрази. Каталог містить source та uk/ru/en; ACF зберігає перевизначення у `options_educado_static_text_<hash>`, службове посилання на поле — у `_options_…`. `educado_text()` повертає збережене значення поточною мовою або відповідну мовну версію з каталогу. Контекстне екранування залишається в споживачі.

## SEO

### Публікація мов

MU-плагін `educado-language-publication.php` виконується до мовного визначення qTranslate; окремі булеві ACF-опції керують гостьовим доступом і Yoast sitemap. `educado_switcher_languages()` повертає всі активні мови для авторизованого користувача та лише публічні для гостя; theme helper використовує його та не виводить перемикач для однієї мови. qtranslate_enabled_languages не звужується глобально: редагування й preview зберігають усі активні локалі.

`qtranslate_detect_language` узгоджує неявний URL/cookie до redirect; початковий REQUEST_URI зберігається до внутрішніх rewrite qTranslate. XML-політика перевіряється на init до раннього Yoast pre_get_posts; гостьові сторінки — на template_redirect, REST — фінальним rest_pre_dispatch після ACF initialize. Авторизований preview отримує noindex/nocache. qtranxf_wp_head обгорнуто вузьким тимчасовим списком публічних hreflang з відновленням глобального стану в finally. wpseo_sitemap_index_links додає дозволені мовні карти, wpseo_sitemap_entry локалізує loc; мовно-небезпечний transient-кеш вимкнений. Зміни опцій очищують LiteSpeed cache. ACF-група на theme-general-settings доступна manage_options, native boolean поля не перекладаються як текст.

Три режими перевірено через native ACF й HTTP; авторизований preview і UI — у Chrome. Деталі, поточний стан EN та обмеження — [LANGUAGE-PUBLICATION.md](../LANGUAGE-PUBLICATION.md). Історичні перевірки нижче передували цій політиці публікації.

Вбудований модуль qTranslate для Yoast залишається активним. Додаткові theme-фільтри з пріоритетом 100 обирають поточну мову з вихідних `_yoast_wpseo_*` для title, metadesc, Open Graph і Twitter; штатні `wpseo_replace_vars()` обробляють змінні. Це запобігає показу старої одномовної indexable-копії після CLI-імпорту. Публічний запит не перезаписує іншу мову в індексованих даних.

Власні Course/Product/FAQ/Review schema-функції використовують ACF та `educado_seo_clean_text()`. Остання спочатку обирає мовний текст, а потім видаляє HTML. Hreflang і мовні URL забезпечує qTranslate; фінальна перевірка всіх маршрутів і sitemap ще потрібна.

## Імпорт і межі

`scripts/apply-multilingual-content.php` працює тільки за `WP_ENVIRONMENT_TYPE=local`. Отримує перевірений JSON, звіряє джерело та попередню двомовну версію, пропускає готове значення, інакше використовує native post/meta/option/term API. Цільові п’ять таблиць — InnoDB; зміни огорнуті транзакцією. PHP/WordPress object cache очищується після завершення або відкату. Запуск із `--skip-plugins --skip-themes` запобігає стороннім save/indexing-обробникам під час масового імпорту.

Локальний guard у MU-плагіні блокує листи, зовнішній WordPress HTTP та індексацію лише при збігу environment, локального home-host, кореневої папки й HTTP-host/CLI-контексту. Збережений blog_public=1 не змінюється, в адмінці читається справжнє значення; runtime frontend noindex пояснює відсутній local canonical у Yoast. Production-host не активує guard навіть при помилковому local environment. Десять regression cases і read-only production SEO preflight пройшли; правила переносу — [MULTILINGUAL-SEO-RELEASE.md](../MULTILINGUAL-SEO-RELEASE.md). Масовий імпорт, snapshot-файли та джерела доступу не є production-релізом. Перенос потребує свіжого порівняння production-значень; повне заміщення production-бази не передбачене.

MU-адаптер `educado-qtranslate-compat.php` має бути встановлений до активації qTranslate-XT під час майбутнього релізу. Він розриває рекурсію home_url → qTranslate → wp_login_url → WPS Hide Login → home_url, зберігаючи мовно нейтральний прихований login URL та відновлюючи початкові фільтри. Перевірка `scripts/verify-multilingual.php` охоплює login/network/redirect URL, відновлення фільтрів і повноту статичного каталогу.

## Шапка, банер та відгуки

`header.php` обирає SVG-symbol `ed-svg-speak` / `ed-svg-speak-ru` / `ed-svg-speak-en`: українське «ГОВОРИТИ», російське «ГОВОРИТЬ» та англійське «LET'S TALK». RU/EN літери є SVG-контурами; зовнішній шрифт для їх показу не потрібен. Оригінальна рамка збережена. Семантична кнопка використовує наявний callback popup. Тексти банера читаються з перекладених ACF-полів.

`educado_reviews_items()` повертає вже локалізовані назви й ACF-поля, тому transient має ключ `educado_reviews_items_v2_<language>`. Спільний v1-кеш спричиняв показ українських відгуків на англійській сторінці. `save_post_reviews`, видалення/кошик та `acf/save_post` після збереження очищують усі три мовні кеші. Імпортер із вимкненою темою також очищує їх явно. Ці ж дані використовують картки відгуків та Review JSON-LD. Перевірено повторними HTTP-запитами EN → RU → UK → EN → UK → RU: по 40 відгуків; англійські й російські тексти без українських залишків.

Поточне уточнення 12.12.2026: у qTranslate увімкнено лише `uk`, `en`; RU-дані збережено. `footer.php` підключає `parts/content-mobile-call.php` поза fixed-header: телефонна дія фіксується до viewport на mobile і не стискає рядок шапки. `assets/css/multilingual.css` містить її safe-area відступи та z-index 98 (popup — 999). Перемикач має окремі desktop-посилання і mobile details dropdown; CSS показує тільки відповідний набір. Chrome: 1440/1024/390/320 px, дві мови, без горизонтального переповнення.

## Виявлення пропусків у текстах

`acf/load_field` обгортає тільки текстові default_value, знайдені за точним ключем у статичному каталозі, у мовні частини. Це закриває випадок незбережених полів цін (наприклад, school/bank installments на польській сторінці), які не входили до postmeta-інвентарю. Звичайний ACF/qTranslate format_value обирає поточну мову після підстановки default.

Search & Filter Pro зберігає підписи поза ACF: postmeta `_search-filter-fields`. Вузький get_post_metadata-адаптер обробляє лише heading, all_items_label, accessibility_label, placeholder, no_results_message, що є в статичному каталозі. Враховано qTranslate-фільтр пріоритету 5: його вже підготовлені метадані обробляються на пріоритеті 20 зі збереженням масиву значень, як вимагає WordPress metadata API. Назви таксономій, значення запитів та конфігурація у БД не змінюються; admin без AJAX виключений. Підписи працюють при початковому показі та оновленні фільтра, перевіреному в Chrome.

Імпортер підтримує UK/EN без додавання непідготовленого RU, зберігає наявні мовні частини і явно перевіряє попередній текст при погодженому виправленні через previous_en. Повторний імпорт поточного каталогу застосував 0 змін. Неперекладені джерела наведені у translations/pending-english.json; статус лишається in-progress.

Блок засновниці на головній: резерв висоти CTA понад 1780 px застосовується лише до EN/RU через html:not([lang^="uk"]). Українське компонування з абсолютним footer відновлено; висоти всіх секцій головної збігаються з production на 1920/1440/390 px. SCSS і served multilingual override синхронізовано.

## Мова заявки та юридичні документи

`educado_form_locale_field()` читає поточну мову і конфігурацію `q_config.locale`, формує `site_locale` після nonce у всіх lead-формах. `src/js/utils/form.js` уже передає hidden-поля в `ed_callback` і FormData форми вакансій, тому окрема JS-збірка для цієї зміни не потрібна. `educado_lead_locale()` приймає лише відомий мовний код, повертає відповідний фактично налаштований locale (uk/en_US), а для відсутнього/невідомого вхідного значення використовує поточну мову. `educado_lead_locale_html()` формує екранований рядок для `inc/wp-func.php::ed_callback` та POST-обробника `page-vacancies.php`. Значення не впливає на адресатів, права доступу або маршрути; cookie не потрібна для розпізнавання явно переданого коду.

Локальні перевірки обох справжніх поштових обробників охоплюють UK/EN із примусово українським контекстом endpoint. MU-guard не дозволяв реальну доставку. Повний HTTP-аудит і перевірка locale-полів охопили 440 відповідей, 1 178 показів форм; після виправлень callback-кнопки та optional shablon PHP-помилок немає.

Повні EN-тексти двох юридичних сторінок імпортуються зі звіркою вихідного значення. Усі HTML-теги й послідовність числових значень збережені. Source CSS `src/scss/components/_content.scss` та поточний override `assets/css/multilingual.css` переносять довгі URL лише в EN/RU; вихідні UK-стилі збережено.

Поточне уточнення mobile dropdown: summary/popup розмітка генерується educado_language_switcher; URL-побудова не змінена. src/js/parts/header.js додає закриття поза списком, Escape/focusout і breakpoint reset; assets/js/main.min.js перезібрано окремо Webpack. CSS до 767 px утворює білу вертикальну капсулу з оливковим кругом поточної мови та кодом іншої; native назви доступні через aria-label. Chrome знову доступний: круглий вигляд 390 px і перехід EN → UK підтверджені.

Burger-меню до 1080 px: header.js вимірює нижню межу шапки після блокування сторінки та записує --ed-menu-top. ResizeObserver і resize/visualViewport підтримують вимір при зміні банера/екрана. CSS починає fixed-панель нижче шапки, обмежує її доступним 100dvh та прокручує саму панель. При відкритому меню body.noscroll лишається overflow:visible, а html блокує прокрутку; це зберігає sticky-шапку split-банера після прокрутки. Burger — button з aria-expanded/controls; закрита панель inert/aria-hidden. Escape, посилання, CTA та перехід desktop закривають меню. Форма відкривається після закриття панелі зі збереженою блокадою прокрутки. SCSS-джерело і served CSS-override синхронізовано; перевірки наведені в MOBILE-HEADER-AUDIT-2026-12-12.md.

## Незмінність українського джерела

Read-only SSH export і локальний аудит охопили 659 записів та 32 822 значення. УК-контент, дати, slug, ACF-структура й медіа звірені з production; повні тексти body та SEO — на 220 адресах. Українські Yoast fallback і native get_the_date збережені, review date ties стабілізовані ID ASC. Транзакційний importer відхиляє uk != source, зберігає нетаргетні колонки через wp_insert_post_data та wp_insert_attachment_data, перевіряє readback і legacy slug. Деталі й обмеження — [звірка UK](../UK-PRODUCTION-PARITY-2026-12-12.md).

## Уточнення ТЗ 12.12

Після уточнення ISO-кодів кнопки desktop/mobile та ACF-підписи публікації використовують UK/EN; HTML lang/hreflang і мовні вузли schema — uk/en. Регіональна локаль WordPress en_US збережена для gettext і листів, вона не є ISO-кодом мови для hreflang.

`inc/multilingual-currency.php`: page meta educado_currency_en та окремі *_en числові поля двох structured pricing редакторів → ACF format_value → існуючі pricing models/renderers. Неповні окремі суми означають UAH для всієї сторінки. Три priceCurrency ідентичні display currency. UK-числа не змінюються; companion поля мають власний ACF _name, щоб не перезаписувати оригінал під час форматування.

`inc/multilingual-seo.php`: EN HTML/bloginfo/date та Yoast graph IDs/inLanguage. `educado-language-publication.php` читає сирі мовні сегменти ACF через prepared SELECT, а не поточно-мовний get_post_meta. options_educado_language_pages_en + глобальна видимість визначають гостьовий доступ, hreflang, switch fallback та sitemap. Для auth preview перелік не обмежує перегляд. Гостьові EN blog queries обмежені готовими IDs; REST collections posts/pages закриті, individual routes перевіряють готовність.

[Звірка з ТЗ та залишки](../MULTILINGUAL-SPECIFICATION-REVIEW.md).

## Завершення EN та імпорт на погоджений production

69 залишкових джерел зібрано з авторських текстових відповідників, з перевіркою незмінності HTML-тегів. 74 значення імпортовано локально; повний каталог 4 383 значення. scripts/apply-multilingual-content.php тепер має явний production:educado.school target, перевіряє environment/home/siteurl, вимагає --skip-plugins --skip-themes та InnoDB. Аргумент check-only перевіряє конфлікти без запису. Повна локальна БД не замінює production. EN guest visibility залишається вимкненою, verified page IDs підготовлені окремо від прапорця.

## Мінімальна висота home hero — 12.12.2026

За новою вказівкою користувача `.ed-home-banner` використовує min-height=max(0px,100dvh−фактична висота .ed-header), з fallback 100vh. src/js/pages/home.js вимірює header при ініціалізації, ResizeObserver та resize; promo вже входить у його висоту. Для legacy fixed/absolute header без promo додається окремий margin-top, для sticky — 0. Висота не фіксується: природний контент може збільшувати блок. SCSS-джерело і served multilingual.css синхронізовані, assets/js/main.min.js зібрано Webpack production. Перевірено локально: з promo 1920×1200 — 214+986=1200; без promo 1920×1600 — 160+1440=1600. Mobile EN без promo: header104, min740, природна висота1119; без горизонтального overflow. pokaz_aktivovano після локального тесту відновлено до 1. Зміна геометрії погоджена окремо й навмисно відрізняється від попередньої UK parity baseline.
# Publication admin refinement — 2026-12-12

`educado-publication/admin.php` supplies ACF checkbox choices and a native post editor metabox. `admin.js` adds title/ID search, checked/unchecked filters, counts and edit links; `admin.css` handles bounded list scrolling and mobile rows. Both editors use the original approval option consumed by `educado_translation_page_ready`; no frontend policy or Ukrainian content changes. See [publication controls](../LANGUAGE-PUBLICATION.md).
