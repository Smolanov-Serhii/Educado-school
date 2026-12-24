<?php defined('ABSPATH') || exit; ?>
<div class="faq">
<?php foreach (ed_test_rows($id,'faq') as $index=>$row): ?>
<details <?= $index===0?'open':'' ?>><summary><h3><?= esc_html($row['query']) ?></h3></summary><p><?= esc_html(strtr($row['reply'],$stats)) ?></p></details>
<?php endforeach; ?>
</div>
