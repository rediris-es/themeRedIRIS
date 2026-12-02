<?php

declare(strict_types=1);

use SimpleSAML\Auth\State;
use SimpleSAML\Module\core\Auth\UserPassBase;
use SimpleSAML\XHTML\Template;
use Symfony\Component\HttpFoundation\Request;

/**
 * Hook ejecutado antes de renderizar cualquier plantilla Twig.
 *
 * @param \SimpleSAML\XHTML\Template $template
 */
function themeRedIRIS_hook_template(Template $template): void
{
    // Solo actuar en la plantilla de loginuserpass
    if ($template->getTemplateName() !== 'core:loginuserpass.twig') {
        \SimpleSAML\Logger::debug("Template is not core:loginuserpass.twig, skipping hook.");
        return;
    }

    $template->data['isMultiAuth'] = false;

    $request = Request::createFromGlobals();
    $authStateId = $request->query->get('AuthState');

    if (empty($authStateId)) {
        return;
    }

    try {
        State::validateStateId($authStateId);
        $state = State::loadState($authStateId, UserPassBase::STAGEID);

        // Si existe esta clave en $state, el usuario llegó a través de multiauth
        if (isset($state['\SimpleSAML\Module\multiauth\Auth\Source\MultiAuth.AuthId'])) {
            $template->data['isMultiAuth'] = true;
            $template->data['multiauthAuthId'] = $state['\SimpleSAML\Module\multiauth\Auth\Source\MultiAuth.AuthId'];
        }
    } catch (\Throwable $e) {
        // Si el estado no es válido o no corresponde a UserPassBase, lo dejamos en false
        $template->data['isMultiAuth'] = false;
    }
}