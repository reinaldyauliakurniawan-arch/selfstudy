<?php
declare(strict_types=1);

/** Component sample page for /unslop checks. Only when APP_DEBUG is on. */
function dev_components(): void
{
    if (!APP_DEBUG) {
        abort(404);
    }
    require_login();
    render('dev/components', [], 'Components');
}
