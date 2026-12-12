<?php
/** Local, read-only host/environment regression checks. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') { exit; }
$cases = [
    ['local', 'https://educado-school.loc', 'educado-school.loc', false, 'D:/OSPanel/home/educado-school.loc/', true],
    ['local', 'https://educado-school.loc', 'educado-school.loc:443', false, 'D:/OSPanel/home/educado-school.loc/', true],
    ['local', 'https://educado-school.loc', '', true, 'D:/OSPanel/home/educado-school.loc/', true],
    ['production', 'https://educado.school', 'educado.school', false, '/home/educadoc/educado.school/', false],
    ['local', 'https://educado.school', 'educado.school', false, '/home/educadoc/educado.school/', false],
    ['local', 'https://educado-school.loc', 'educado.school', false, '/home/educadoc/educado.school/', false],
    ['local', 'https://educado-school.loc', '', true, '/home/educadoc/educado.school/', false],
    ['local', 'https://educado-school.loc', 'educado.school', false, 'D:/OSPanel/home/educado-school.loc/', false],
    ['production', 'https://educado-school.loc', 'educado-school.loc', false, 'D:/OSPanel/home/educado-school.loc/', false],
    ['local', 'https://educado.school', 'educado-school.loc', false, 'D:/OSPanel/home/educado-school.loc/', false],
];
foreach ($cases as $case) {
    $expected = array_pop($case);
    if (educado_local_guard_applies(...$case) !== $expected) { WP_CLI::error('Host/environment regression failed.'); }
}
WP_CLI::success(count($cases) . ' host/environment cases passed, including copied local flags on the production host.');
