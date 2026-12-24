<?php
defined('ABSPATH') || exit;
$faq=$en ? [
    ['Is the test free?', 'Yes. You can take the test online and see the result straight away.'],
    ['How long does it take?', 'There are 25 questions. Allow about 15 minutes. There is no timer.'],
    ['Do I need to register?', 'No. You only need to leave contact details if you book a lesson.'],
    ['Will I get a certificate?', 'No. Your result is an estimate to help you choose a course.'],
    ['How accurate is the result?', 'The questions cover grammar, vocabulary and reading. A teacher can check your speaking and listening in a trial lesson.'],
    ['What if I am a complete beginner?', 'You can skip the test and book a trial lesson for beginners.']
] : [
    ['Чи безкоштовний тест?', 'Так. Ти проходиш тест онлайн і одразу бачиш результат.'],
    ['Скільки часу займає тест і скільки в ньому питань?', 'У тесті 25 запитань. Заклади близько 15 хвилин. Таймера немає.'],
    ['Чи потрібна реєстрація?', 'Ні. Контактні дані потрібні лише для запису на урок.'],
    ['Чи отримаю я сертифікат після тесту?', 'Ні. Результат орієнтовний і допоможе вибрати курс.'],
    ['Наскільки точно онлайн-тест визначає рівень?', 'Завдання перевіряють граматику, лексику й читання. На пробному уроці викладач перевірить, як ти говориш і розумієш мову на слух.'],
    ['Що робити, якщо я вчу мову з нуля?', 'Можеш пропустити тест і записатися на пробний урок для початківців.']
];
?>
<div class="faq">
<?php foreach ($faq as $index=>[$question,$answer]): ?>
<details <?= $index===0?'open':'' ?>><summary><h3><?= esc_html($question) ?></h3></summary><p><?= esc_html($answer) ?></p></details>
<?php endforeach; ?>
</div>
