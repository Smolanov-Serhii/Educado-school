# Індексація та майбутній перенос мультимовності

Актуальний стан після переносу 12.12.2026 — [звіт production-релізу](MULTILINGUAL-PRODUCTION-RELEASE-2026-12-12.md). EN-поля завершені; EN збережена в режимі перевірки, на production підготовлено 220 ID для публікації. Попередні етапи нижче збережені як історія перевірок.

## Перевірено 12.12.2026

У базах локальної копії й production збережено `blog_public=1`. Глобальна заборона індексації в даних не вмикалася. На production головна, італійська та договір відповідають 200, мають `index, follow` і canonical на `https://educado.school/...`. Обидва sitemap-індекси відповідають 200; production містить UK-карти post/page. Файли robots.txt збігаються за SHA-256, основні сторінки дозволені Google/Bing. `noindex, follow` у HTTP-заголовку XML sitemap є штатною поведінкою Yoast для самої XML-карти, а не забороною індексації її сторінок.

Локальний `noindex, nofollow` додається лише під час роботи `.loc`-копії. Yoast 27.0 свідомо не виводить canonical, якщо robots містить noindex (`Canonical_Presenter::get`); звідси «Not specified» у SEO-розширенні. Збережені SEO-поля й canonical production не видалені. На локалі це очікуване відхилення середовища.

## Межі локального захисту

`educado-local-environment.php` тепер перевіряє одночасно environment=local, home-host `educado-school.loc`/www, назву кореневої папки та HTTP-host. Для CLI окремо перевіряється корінь проекту. На домені або корені production він не додає ні заборони індексації, ні блокування пошти/HTTP — навіть із помилково скопійованою константою local. Пройдено 10 тестів цих комбінацій.

В адмінці `blog_public` читається зі справжнього значення бази; runtime-підміна діє на frontend/CLI. Окремий noindex прихованого EN-preview задається `educado-language-publication.php` й зберігається після майбутнього переносу до явної публікації EN. UK завжди публічна.

## Що не переносити

- Локальний `wp-config.php`, `.osp`/OSPanel-конфігурацію, локальні налаштування PHP/сервера та `.htaccess`.
- `educado-local-environment.php`: він не потрібний production, хоча й захищений перевіркою хоста.
- Файли доступу/SSH, локальні backups, fixtures, логи, page/object caches і transients.
- Повну локальну базу замість production. Переносяться лише перевірені переклади й нові погоджені налаштування з контролем конфліктів та заміною локального домену.

Production `home`, `siteurl`, `blog_public`, початкові UK-дані, robots.txt і поточні серверні правила зберігаються. Нові параметри видимості мов переносити узгоджено з кодом, залишивши EN у режимі перевірки, RU — вимкненою. Коректність і повнота перекладів є окремою умовою публікації.

## Перевірки переносу

Перед переносом — новий read-only знімок і backup production, свіжий контроль UK-даних та конфліктів. Поточна задача production не змінює й перенос не виконує.

На локалі:

```text
wp eval-file scripts/verify-local-environment-guard.php
wp eval-file scripts/verify-seo-release.php local
```

На цільовому production після підготовки релізу:

```text
wp eval-file scripts/verify-seo-release.php production
```

Остання команда відхиляє `.loc`-копію та перевіряє production environment, HTTPS-домени home/siteurl, збережений і фактичний blog_public=1, відсутність локального домену в контенті/метаданих/публічних опціях, Yoast noindex головної та публічність UK/sitemap. Поточний production пройшов її через SSH eval без встановлення файлу або змін даних.

Після фактичного переносу очистити LiteSpeed/CDN-кеші та перевірити зовнішнім HTTP-запитом UK-головну, курс, статтю й юридичну сторінку: 200, index/follow, правильний production canonical, відсутність `.loc`. Перевірити robots.txt, sitemap_index.xml та дочірні карти, EN guest/editor режим, hreflang, форми й мову заявки. CLI-перевірка не замінює ці HTTP-перевірки й не підтверджує заздалегідь майбутній реліз.

Короткий результат поточної перевірки — `translations/seo-release-check.json`; детальні SSH/HTTP-результати збережено поза Git у каталозі локального backup.
